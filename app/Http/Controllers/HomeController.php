<?php

namespace App\Http\Controllers;

use App\Models\IntercityRoute;
use App\Support\Cities;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Sends the visitor to his home page, or to the landing page. */
    public function __invoke(): RedirectResponse|View
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('landing', ['heroLines' => $this->heroLines()]);
    }

    /**
     * The three fares the hero mockup shows, taken from the priced lines themselves.
     *
     * The mockup used to carry made-up numbers. A number on screen has to come from the fare
     * table, so this reads the cheapest published 2026 lines between a center and another
     * station inside the governorate, one direction each.
     */
    private function heroLines(): array
    {
        try {
            return $this->cheapestPublishedLines();
        } catch (\Throwable $e) {
            return []; // an install whose tables are not there yet still renders the landing
        }
    }

    /** The cheapest published line for each pair, for the landing page. */
    private function cheapestPublishedLines(): array
    {
        return IntercityRoute::query()
            ->with(['fromStation:id,name_ar,name_en,city,kind', 'toStation:id,name_ar,name_en,city,kind'])
            ->where('fare_source', 'published_2026')
            ->where('is_active', true)
            ->whereColumn('from_station_id', '<', 'to_station_id')
            ->get()
            ->filter(fn (IntercityRoute $route) => $route->fromStation
                && $route->toStation
                && $route->fromStation->kind === 'center'
                && $route->toStation->kind !== 'external')
            /* The hero card is 112px wide, so a long village name is clipped and reads as broken.
               Short names first, then the cheapest fare: still real lines, still real prices. */
            ->sortBy(fn (IntercityRoute $route) => [
                mb_strlen($route->toStation->name_ar) > 8 ? 1 : 0,
                (float) $route->official_fare_egp,
            ])
            ->take(3)
            ->map(fn (IntercityRoute $route) => (object) [
                'from_label' => $this->shortLabel($route->fromStation),
                'to_label' => $this->shortLabel($route->toStation),
                'fare' => (float) $route->official_fare_egp,
            ])
            ->values()
            ->all();
    }

    /** A center is known by its center name, a village by its own name, not by its terminal. */
    private function shortLabel($station): string
    {
        return $station->kind === 'center' ? Cities::label($station->city) : $station->name_ar;
    }
}
