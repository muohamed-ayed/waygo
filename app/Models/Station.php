<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A boarding station or village stop. Coordinates are real coordinates from the
 * governorate research file, never a guess placed in the middle of the desert.
 */
class Station extends Model
{
    /** A stand outside the New Valley: the far end of a long-haul line, never part of this product. */
    public const KIND_EXTERNAL = 'external';

    protected $fillable = [
        'slug', 'name_ar', 'name_en', 'city', 'kind', 'lat', 'lng',
        'is_active', 'sort_order', 'notes', 'source_note',
        'pop_2017', 'local_unit', 'coord_source', 'coord_confidence',
    ];

    /** The types of the stored values. */
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'is_active' => 'boolean',
            'pop_2017' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** Only the stations that are open. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * The governorate only: the app carries people between Dakhla, Kharga and Farafra and their
     * villages. An 'external' stand is a destination outside the New Valley (Sohag, Cairo,
     * Alexandria) that the demo data kept for completeness; it is not part of this product.
     */
    public function scopeInGovernorate(Builder $query): Builder
    {
        return $query->where('kind', '!=', self::KIND_EXTERNAL);
    }

    /** Whether this stand belongs to the governorate this service runs in. */
    public function isInsideGovernorate(): bool
    {
        return $this->kind !== self::KIND_EXTERNAL;
    }

    /** Only the centre stations. */
    public function scopeCenters(Builder $query): Builder
    {
        return $query->where('kind', 'center');
    }

    /**
     * The stands a town's village lines load from: the town terminal or a village stand, never a
     * village stop that happens to run a line of its own (in Dakhla the village stops run lines
     * between themselves and none of them is a stand). Read from the lines, not from a list:
     * in Kharga that is the new regional station, which runs the villages and the centres from
     * one place; in Dakhla the two villages stands.
     */
    public function scopeVillageBoards(Builder $query, string $city): Builder
    {
        return $query->where('city', $city)->where('is_active', true)
            ->where(fn (Builder $stand) => $stand->where('kind', '!=', 'village')
                ->orWhere('name_ar', 'like', 'موقف%'))
            ->whereHas('routesFrom', fn (Builder $route) => $route->where('is_active', true)
                ->whereHas('toStation', fn (Builder $to) => $to->where('kind', 'village')
                    ->where('city', $city)->where('name_ar', 'not like', 'موقف%')));
    }

    /**
     * The one station a town runs both services from, or null when the town has its own village
     * stand. One stand means one entry in the navigation, so the answer has to be exactly one:
     * a town with two village boards is never collapsed into one.
     */
    public static function oneStandForBoth(?string $city): ?Station
    {
        if (! $city) {
            return null;
        }

        $boards = static::query()->villageBoards($city)->get();
        if ($boards->count() !== 1) {
            return null;
        }

        $stand = $boards->first();

        return $stand->kind === 'village' ? null : $stand;
    }

    /** True for a station whose board carries the villages as well as the centres. */
    public function servesVillages(): bool
    {
        return $this->kind !== 'village'
            && $this->routesFrom()->where('is_active', true)->villageLines()->exists();
    }

    /** The lines that leave this station. */
    public function routesFrom()
    {
        return $this->hasMany(IntercityRoute::class, 'from_station_id');
    }

    /** The lines that arrive at this station. */
    public function routesTo()
    {
        return $this->hasMany(IntercityRoute::class, 'to_station_id');
    }

    /** The trips that leave from this station. */
    public function trips()
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * The name this stand is shown under, everywhere a person reads it.
     *
     * A centre stand is known by its town: "Kharga stand", not the registry sentence
     * "the new regional terminal in Kharga city", which ran across three lines on a phone and read
     * like an address. Riders and captains say the town, so the app says it too.
     */
    public function label(): string
    {
        if (app()->getLocale() !== 'en' && $this->kind === 'center' && $this->city) {
            return 'موقف ' . \App\Support\Cities::label($this->city);
        }

        return (string) $this->registryName();
    }

    /** The name as it stands in the registry, untouched: a station's own page and the exports. */
    public function registryName(): string
    {
        return (string) (app()->getLocale() === 'en' ? $this->name_en : $this->name_ar);
    }

    /**
     * The name a card can hold. The official station names are registry names, three lines long on
     * a phone ("taxi stand next to the Islamic complex in Mout city"), so the card drops the
     * registry scaffolding and keeps what a rider actually says out loud. The full name is never
     * lost: it stays on the page header and on the station's own page.
     */
    public function shortLabel(): string
    {
        $name = trim((string) $this->label());

        if (app()->getLocale() === 'en') {
            return $name;
        }

        /* A centre stand is known by its town, not by its registry address: "Mout stand" is what a
           rider says, and it fits one line next to a destination and a price. */
        if ($this->kind === 'center' && $this->city) {
            /* Every centre stand is known by its town: "Kharga stand", not the registry name
               "the new regional terminal in Kharga city", which is a sentence, not a label. */
            return 'موقف ' . \App\Support\Cities::label($this->city);
        }

        $name = preg_replace('/^موقف سيارات الأجرة\s+(بجوار|بمدينة)\s+/u', '', $name) ?? $name;
        $name = preg_replace('/^الموقف الإقليمي الجديد/u', 'الموقف الإقليمي', $name) ?? $name;
        $name = preg_replace('/^موقف القرى (?:جنب|بجانب)\s+\S+$/u', 'موقف القرى', $name) ?? $name;
        $name = preg_replace('/\s+بمدينة\s+\S+$/u', '', $name) ?? $name;

        return trim($name) !== '' ? trim($name) : (string) $this->label();
    }
}
