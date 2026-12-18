<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\VehicleClass;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'captain_kind', 'vehicle_type', 'vehicle_class', 'vehicle_capacity', 'vehicle_plate', 'home_station_id', 'city', 'phone', 'national_id', 'driving_license', 'vehicle_details', 'id_front_path', 'id_back_path', 'current_lat', 'current_lng', 'location_updated_at', 'is_online', 'date_of_birth', 'license_document_path', 'heading', 'avatar_path', 'phone_verified_at'])]
#[Hidden(['password', 'remember_token', 'phone_otp_hash'])]
class User extends Authenticatable
{
    /** Public URL of the uploaded profile photo, or null when the user has none. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? route('users.avatar', $this) : null;
    }

    /** The city rides the user asked for. */
    public function rides()
    {
        return $this->hasMany(Ride::class);
    }

    /** The intercity seats the user booked. */
    public function seatBookings()
    {
        return $this->hasMany(SeatBooking::class);
    }

    /** The photos of the captain's car. */
    public function vehiclePhotos()
    {
        return $this->hasMany(VehiclePhoto::class);
    }

    /** The stand the captain works from. */
    public function homeStation()
    {
        return $this->belongsTo(Station::class, 'home_station_id');
    }

    /** The trips the user drove as captain. */
    public function tripsAsCaptain()
    {
        return $this->hasMany(Trip::class, 'captain_id');
    }

    /** Whether the account is an admin. */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Riders are stored as "passenger" so every existing query keeps working. */
    public function isRider(): bool
    {
        return $this->role === 'passenger';
    }

    /** Whether the account is a captain. */
    public function isCaptain(): bool
    {
        return $this->role === 'driver';
    }

    /** Whether the account is a captain whose documents were approved. */
    public function isApprovedCaptain(): bool
    {
        return $this->isCaptain() && $this->verification_status === 'approved';
    }

    /** city = rides inside a town, centers_station / villages_station = microbus stations. */
    /** Every captain who is not a station captain works the city ride board. */
    public function isCityCaptain(): bool
    {
        return $this->isCaptain() && ! $this->isStationCaptain();
    }

    /** Whether the account is a station captain (centres or villages). */
    public function isStationCaptain(): bool
    {
        return $this->isCaptain() && in_array($this->captain_kind, ['centers_station', 'villages_station'], true);
    }

    /** 'centres', 'villages', or null for a city captain: the service this account works. */
    public function stationService(): ?string
    {
        return match ($this->captain_kind) {
            'centers_station' => 'centres',
            'villages_station' => 'villages',
            default => null,
        };
    }

    /**
     * The station car this account drives: 'turbo' or 'regular', never null.
     *
     * A captain registered before the class existed has none stored, so his seats decide it once:
     * a 15-seat microbus is a turbo, anything else is regular.
     */
    public function vehicleClass(): string
    {
        if (in_array($this->vehicle_class, ['turbo', 'regular'], true)) {
            return $this->vehicle_class;
        }

        return VehicleClass::fromSeats($this->vehicle_capacity);
    }

    /** Seats come with the class: turbo 15, regular 14. */
    public function vehicleSeats(): int
    {
        return VehicleClass::seats($this->vehicleClass());
    }

    /** The car class as the user reads it. */
    public function vehicleClassLabel(): string
    {
        return VehicleClass::label($this->vehicleClass());
    }

    /** The captain's kind as the user reads it. */
    public function captainKindLabel(): string
    {
        return [
            'city' => __('كابتن داخل المدينة'),
            'centers_station' => __('كابتن موقف المراكز'),
            'villages_station' => __('كابتن موقف القرى'),
        ][$this->captain_kind] ?? __('كابتن');
    }

    /**
     * The route name of the screen this account works from: a station captain on the
     * intercity console, a city captain (and riders, admins) on the rides screen.
     */
    public function homeRouteName(): string
    {
        if ($this->isStationCaptain()) {
            return 'captain.trips';
        }

        return 'rides.index';
    }

    /** The role as the user reads it. */
    public function accountLabel(): string
    {
        return match (true) {
            $this->isAdmin() => __('مدير المنصة'),
            $this->isCaptain() => $this->captainKindLabel(),
            default => __('راكب'),
        };
    }

    /** Only the captains whose documents were approved. */
    public function scopeApprovedCaptains($query)
    {
        return $query->where('role', 'driver')->where('verification_status', 'approved');
    }

    /** Only the station captains. */
    public function scopeStationCaptains($query)
    {
        return $this->scopeApprovedCaptains($query)->whereIn('captain_kind', ['centers_station', 'villages_station']);
    }

    /** The city rides the user drove. */
    public function drivenRides()
    {
        return $this->hasMany(Ride::class, 'driver_id');
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Role, verification state, demo flag and wallet balance are set by the app, never by a
     * request payload: they are out of the fillable list and reach the model through here.
     */
    public static function createPrivileged(array $attributes): self
    {
        $user = new self();
        $user->forceFill($attributes)->save();

        return $user;
    }

    /** Creates or updates a privileged account without losing its role. */
    public static function upsertPrivileged(array $keys, array $attributes): self
    {
        $user = static::firstOrNew($keys);
        $user->forceFill($attributes)->save();

        return $user;
    }

    /** A captain counts as live only if the last GPS ping is newer than this. */
    public const ONLINE_WINDOW_MINUTES = 2;

    /**
     * Demo captains are fixtures, not phones: the seeder writes their position once and
     * nothing refreshes it, so the 2-minute rule emptied the rider map a couple of minutes
     * after every demo reset. They stay live while their demo account is switched on.
     */
    public function isLive(): bool
    {
        if (! $this->is_online) {
            return false;
        }

        if ($this->is_demo) {
            return $this->current_lat !== null && $this->current_lng !== null;
        }

        return $this->location_updated_at !== null
            && $this->location_updated_at->gt(now()->subMinutes(self::ONLINE_WINDOW_MINUTES));
    }

    /** Only the captains who sent their location recently. */
    public function scopeLiveDrivers($query)
    {
        $cutoff = now()->subMinutes(self::ONLINE_WINDOW_MINUTES);

        return $query->where('role', 'driver')
            ->where('verification_status', 'approved')
            ->where('is_online', true)
            ->where(function ($q) use ($cutoff) {
                $q->where('location_updated_at', '>=', $cutoff)
                    ->orWhere(function ($demo) {
                        $demo->where('is_demo', true)
                            ->whereNotNull('current_lat')
                            ->whereNotNull('current_lng');
                    });
            });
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
            'tour_seen' => 'array',
            'cancellation_notice_seen_at' => 'datetime',
            'vehicle_capacity' => 'integer',
            'phone_otp_expires_at' => 'datetime',
        ];
    }
}
