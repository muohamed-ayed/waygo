<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VehiclePhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Vehicle photo intake: the checks that stop a script, a bomb or a traversal name.
 */
class VehiclePhotoTest extends TestCase
{
    use RefreshDatabase;

    private function captain(): User
    {
        return User::factory()->create([
            'role' => 'driver',
            'captain_kind' => 'centers_station',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'verification_status' => 'approved',
        ]);
    }

    public function test_a_real_image_is_re_encoded_to_jpeg_on_the_private_disk(): void
    {
        Storage::fake('local');
        $captain = $this->captain();

        $file = UploadedFile::fake()->image('front.png', 2400, 1600);

        $photo = app(\App\Services\VehiclePhotoService::class)->store($captain, 'front', $file);

        $this->assertSame('image/jpeg', $photo->mime_type);
        $this->assertLessThanOrEqual(1600, $photo->width);
        $this->assertLessThanOrEqual(1600, $photo->height);
        $this->assertStringStartsWith('vehicle-photos/' . $captain->id . '/', $photo->path);
        $this->assertStringNotContainsString('front.png', $photo->path);
        Storage::disk('local')->assertExists($photo->path);
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_a_script_renamed_as_a_jpg_is_rejected(): void
    {
        Storage::fake('local');
        $captain = $this->captain();

        $file = UploadedFile::fake()->createWithContent('evil.jpg', "<?php echo 'pwned'; ?>");

        try {
            app(\App\Services\VehiclePhotoService::class)->store($captain, 'front', $file);
            $this->fail('A non-image must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('photo', $e->errors());
        }

        $this->assertSame(0, VehiclePhoto::count());
    }

    public function test_an_oversized_image_is_rejected(): void
    {
        Storage::fake('local');
        $captain = $this->captain();

        $file = UploadedFile::fake()->create('big.jpg', 6000, 'image/jpeg');

        try {
            app(\App\Services\VehiclePhotoService::class)->store($captain, 'front', $file);
            $this->fail('Over 5 MB must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('photo', $e->errors());
        }
    }

    public function test_the_uploaded_file_name_is_never_used_on_disk(): void
    {
        Storage::fake('local');
        $captain = $this->captain();

        $file = UploadedFile::fake()->image('../../etc/passwd.jpg', 400, 300);

        $photo = app(\App\Services\VehiclePhotoService::class)->store($captain, 'back', $file);

        $this->assertStringNotContainsString('..', $photo->path);
        $this->assertMatchesRegularExpression('#^vehicle-photos/\d+/back-[a-f0-9]{16}\.jpg$#', $photo->path);
    }

    public function test_replacing_a_side_keeps_one_row_and_deletes_the_old_file(): void
    {
        Storage::fake('local');
        $captain = $this->captain();
        $service = app(\App\Services\VehiclePhotoService::class);

        $first = $service->store($captain, 'side', UploadedFile::fake()->image('a.jpg', 300, 200));
        $second = $service->store($captain, 'side', UploadedFile::fake()->image('b.jpg', 300, 200));

        $this->assertSame(1, VehiclePhoto::where('user_id', $captain->id)->where('side', 'side')->count());
        $this->assertNotSame($first->path, $second->path);
        Storage::disk('local')->assertMissing($first->path);
        Storage::disk('local')->assertExists($second->path);
    }

    public function test_an_unknown_side_is_rejected(): void
    {
        Storage::fake('local');
        $captain = $this->captain();

        $this->expectException(ValidationException::class);
        app(\App\Services\VehiclePhotoService::class)->store($captain, 'roof', UploadedFile::fake()->image('a.jpg', 100, 100));
    }

    public function test_the_upload_route_stores_the_photo_for_the_signed_in_captain(): void
    {
        Storage::fake('local');
        $captain = $this->captain();

        $this->actingAs($captain)
            ->post(route('captain.vehicle.photo', 'front'), ['photo' => UploadedFile::fake()->image('front.jpg', 800, 600)])
            ->assertRedirect();

        $this->assertSame(1, VehiclePhoto::where('user_id', $captain->id)->count());
    }

    public function test_a_rider_cannot_use_the_captain_upload_route(): void
    {
        Storage::fake('local');
        $rider = User::factory()->create([
            'role' => 'passenger', 'email_verified_at' => now(), 'phone_verified_at' => now(),
        ]);

        $this->actingAs($rider)
            ->post(route('captain.vehicle.photo', 'front'), ['photo' => UploadedFile::fake()->image('front.jpg', 200, 200)])
            ->assertForbidden();
    }
}
