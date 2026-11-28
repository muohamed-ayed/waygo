<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'city', 'phone', 'national_id', 'driving_license', 'vehicle_details', 'id_front_path', 'id_back_path', 'verification_status', 'current_lat', 'current_lng', 'location_updated_at', 'is_online', 'date_of_birth', 'license_document_path', 'heading', 'avatar_path', 'is_demo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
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
        ];
    }
}
