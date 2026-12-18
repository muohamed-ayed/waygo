<?php

namespace App\Services;

use App\Models\User;
use App\Models\VehiclePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Vehicle photo intake.
 *
 * The rules that matter are enforced here, not in the browser:
 *  - the file must decode as a real image (getimagesize), so a renamed .php or .svg is
 *    rejected no matter what extension or Content-Type the client sent;
 *  - only JPEG/PNG/WebP are accepted and the image is re-encoded through GD, which drops
 *    EXIF, embedded scripts and any polyglot payload;
 *  - the stored name is generated, never taken from the uploaded file name, so path
 *    traversal and executable names are impossible;
 *  - files go to the private disk and are served only by an authorised controller.
 */
class VehiclePhotoService
{
    public const SIDES = ['front', 'side', 'back', 'interior'];
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MAX_EDGE = 1600;

    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    /** Stores one vehicle photo for the captain. */
    public function store(User $user, string $side, UploadedFile $file): VehiclePhoto
    {
        if (! in_array($side, self::SIDES, true)) {
            throw ValidationException::withMessages(['side' => 'نوع الصورة غير معروف.']);
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages(['photo' => 'الملف لم يصل كاملًا، جرّب تاني.']);
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages(['photo' => 'حجم الصورة أكبر من 5 ميجا.']);
        }

        $path = $file->getRealPath();
        $info = $path ? @getimagesize($path) : null;
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['photo' => 'الملف مش صورة حقيقية (JPG أو PNG أو WebP).']);
        }

        if (! function_exists('imagejpeg')) {
            // Without GD there is no way to decode and re-encode, and we never store raw uploads.
            throw ValidationException::withMessages(['photo' => 'معالجة الصور غير متاحة على هذا السيرفر دلوقتي.']);
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            throw ValidationException::withMessages(['photo' => 'نوع الصورة غير مسموح.']);
        }

        $image = $this->decode($path, $info[2]);
        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'الصورة تالفة، جرّب صورة تانية.']);
        }

        [$image, $width, $height] = $this->fit($image, (int) $info[0], (int) $info[1]);

        // Re-encode: a fresh JPEG byte stream from the decoded pixels, nothing carried over.
        $target = 'vehicle-photos/' . $user->id . '/' . $side . '-' . bin2hex(random_bytes(8)) . '.jpg';
        ob_start();
        imagejpeg($image, null, 82);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        Storage::disk('local')->put($target, $bytes);

        $existing = VehiclePhoto::where('user_id', $user->id)->where('side', $side)->first();
        if ($existing && $existing->path !== $target) {
            Storage::disk('local')->delete($existing->path);
        }

        return VehiclePhoto::updateOrCreate(
            ['user_id' => $user->id, 'side' => $side],
            [
                'path' => $target,
                'mime_type' => 'image/jpeg',
                'byte_size' => strlen($bytes),
                'width' => $width,
                'height' => $height,
            ]
        );
    }

    /** Decodes the uploaded image. */
    private function decode(string $path, int $type)
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => null,
        } ?: null;
    }

    /** @return array{0:\GdImage,1:int,2:int} */
    private function fit(\GdImage $image, int $width, int $height): array
    {
        $longest = max($width, $height);
        if ($longest <= self::MAX_EDGE) {
            return [$image, $width, $height];
        }

        $scale = self::MAX_EDGE / $longest;
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        return [$canvas, $newWidth, $newHeight];
    }
}
