<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'city', 'phone', 'national_id', 'driving_license', 'vehicle_details', 'id_front_path', 'id_back_path', 'verification_status', 'current_lat', 'current_lng', 'location_updated_at', 'is_online', 'date_of_birth', 'license_document_path', 'heading', 'avatar_path', 'is_demo', 'wallet_balance_egp', 'phone_verified_at'])]
#[Hidden(['password', 'remember_token', 'phone_otp_hash'])]
class User extends Authenticatable
{
    /** Public URL of the uploaded profile photo, or null when the user has none. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? route('users.avatar', $this).'?v='.substr(md5($this->avatar_path), 0, 10) : null;
    }

    public function rides()
    {
        return $this->hasMany(Ride::class);
    }

    public function drivenRides()
    {
        return $this->hasMany(Ride::class, 'driver_id');
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** A captain counts as live only if the last GPS ping is newer than this. */
    public const ONLINE_WINDOW_MINUTES = 2;

    public function isLive(): bool
    {
        return $this->is_online
            && $this->location_updated_at !== null
            && $this->location_updated_at->gt(now()->subMinutes(self::ONLINE_WINDOW_MINUTES));
    }

    public function scopeLiveDrivers($query)
    {
        return $query->where('role', 'driver')
            ->where('verification_status', 'approved')
            ->where('is_online', true)
            ->where('location_updated_at', '>=', now()->subMinutes(self::ONLINE_WINDOW_MINUTES));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'location_updated_at' => 'datetime',
            'date_of_birth' => 'date',
            'is_online' => 'boolean',
            'is_demo' => 'boolean',
            'phone_verified_at' => 'datetime',
            'phone_otp_expires_at' => 'datetime',
        ];
    }
}
