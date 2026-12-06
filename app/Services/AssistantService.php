<?php

namespace App\Services;

use App\Models\IntercityRoute;
use App\Models\SeatBooking;
use App\Models\Trip;
use App\Models\User;
use App\Support\Cities;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Chat assistant for passengers and captains, grounded in New Valley.
 *
 * Answer chain (first that works wins):
 *  1. Local engine (no key, no account): intent matching in Arabic and English over
 *     resources/assistant/knowledge.json plus a live "nearby places" search.
 *  2. For open-ended questions the local engine cannot answer: an optional AI provider,
 *     Gemini when GEMINI_API_KEY is set, otherwise the anonymous Pollinations text API
 *     (rate limited, best effort). The model gets the matched local facts as context.
 *  3. If every provider fails, the local fallback message with suggestions.
 *
 * Google Places is used for "nearby" questions only when explicitly enabled.
 */
class AssistantService
{
    /** OpenStreetMap / Google type filters per place type. Words and labels live in resources/assistant/lexicon.json. */
    private const PLACE_FILTERS = [
        'pharmacy' => ['osm' => '["amenity"="pharmacy"]', 'google' => 'pharmacy'],
        'hospital' => ['osm' => '["amenity"~"hospital|clinic|doctors"]', 'google' => 'hospital'],
        'restaurant' => ['osm' => '["amenity"~"restaurant|fast_food"]', 'google' => 'restaurant'],
        'cafe' => ['osm' => '["amenity"="cafe"]', 'google' => 'cafe'],
        'fuel' => ['osm' => '["amenity"="fuel"]', 'google' => 'gas_station'],
        'bank' => ['osm' => '["amenity"~"bank|atm"]', 'google' => 'atm'],
        'hotel' => ['osm' => '["tourism"~"hotel|guest_house|hostel"]', 'google' => 'lodging'],
        'market' => ['osm' => '["shop"~"supermarket|convenience|greengrocer"]', 'google' => 'supermarket'],
        'police' => ['osm' => '["amenity"="police"]', 'google' => 'police'],
        'mosque' => ['osm' => '["amenity"="place_of_worship"]', 'google' => 'mosque'],
    ];

    private array $lex;

    private array $kb;

    /** Fresh browser position sent with the question, when the user shared one. */
    private ?array $here = null;

    /** Normalized town and area names, built once per request. */
    private ?array $anchorWords = null;

    public function __construct()
    {
        $path = resource_path('assistant/knowledge.json');
        $this->kb = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        $lexPath = resource_path('assistant/lexicon.json');
        $this->lex = is_file($lexPath) ? (json_decode((string) file_get_contents($lexPath), true) ?: []) : [];
    }

    /**
     * @param  array<int, array{role:string, text:string}>  $history
     * @return array{reply:string, source:string, lang:string, places:array}
     */
    public function answer(User $user, string $message, array $history = [], ?array $here = null): array
    {
        try {
            return $this->answerInner($user, $message, $history, $here);
        } catch (\Throwable $e) {
            report($e);
            $lang = $this->detectLanguage($message);

            return ['reply' => $this->kb['fallback_' . $lang] ?? ($lang === 'en' ? 'I could not get that one just now. Try asking in a different way, or pick one of the suggestions.' : 'مقدرتش أجاوبك على ده دلوقتي. جرّب تسأل بطريقة تانية أو اختار من الاقتراحات.'), 'source' => 'local', 'lang' => $lang, 'places' => []];
        }
    }

    private function answerInner(User $user, string $message, array $history = [], ?array $here = null): array
    {
        $this->here = $here;
        $message = trim(mb_substr($message, 0, 600));
        $lang = $this->detectLanguage($message);
        $norm = $this->normalize($message);

        // 0. The suggested chips always have a curated local answer: they never depend on an AI provider.
        if ($chip = $this->chipAnswer($norm, $user, $lang)) {
            return $chip + ['lang' => $lang, 'record' => false];
        }

        // 0b. A question about the rider's own trip: the live booking is the only honest source,
        //     and a canned fallback there reads as if the app is not listening.
        if ($mine = $this->myTripAnswer($norm, $user, $lang)) {
            return $mine + ['lang' => $lang];
        }

        // 1. Intercity question that names two towns: answer from the app's own lines.
        if ($intercity = $this->intercityAnswer($norm, $lang)) {
            return $intercity + ['lang' => $lang];
        }

        // 2. Live nearby search ("nearest pharmacy").
        if ($type = $this->placeType($norm)) {
            if ($this->asksForNearby($norm) || $this->asksForSuggestion($norm)) {
                $result = $this->nearby($user, $type, $lang);
                if ($result) {
                    return $result + ['lang' => $lang];
                }
            }
        }

        // 2. Local knowledge. A matched entry answers only when its own keywords cover what the
        //    question asks about. Sharing the town name with an entry is not an answer.
        $matches = $this->match($norm, $user);
        $greeting = $this->isGreeting($norm);
        $words = count(preg_split('/\s+/u', $norm, -1, PREG_SPLIT_NO_EMPTY));
        $best = $matches[0] ?? null;
        $answerable = $best && $best['score'] >= 2 && $best['covers'];
        // General-knowledge entries (areas, sights, info) are only a starting point for longer, open-ended
        // questions: those go to the AI provider first (with the local facts as context), local answer if it fails.
        $general = $answerable && in_array($best['entry']['type'], ['area', 'info'], true) && $words >= 4;
        if ($answerable && ! $general) {
            return ['reply' => $this->compose($matches, $lang), 'source' => 'local', 'lang' => $lang, 'places' => []];
        }
        if ($greeting && ! $answerable) {
            return ['reply' => $this->kb['greet_' . $lang] ?? '', 'source' => 'local', 'lang' => $lang, 'places' => [], 'record' => false];
        }

        // 2b. A question about something the app does not cover at all (clothes, phones, general
        //     knowledge). Answer honestly and stop here: handing it to a provider together with the
        //     area facts is what turned "where do I buy clothes in Kharga" into ride and food text.
        if (! $answerable && ($this->offDomain($norm) || $this->shoppingIntent($norm))) {
            return ['reply' => $this->unknownReply($lang), 'source' => 'local', 'lang' => $lang, 'places' => []];
        }

        // 3. Open-ended question: try an AI provider, giving it only the entries that answer the question.
        $context = array_values(array_filter($matches, fn ($m) => $m['covers']));
        $ai = $this->askProvider($user, $message, $history, $context, $lang, $this->mentionsArea($norm));
        if ($ai !== null) {
            return ['reply' => $ai['text'], 'source' => $ai['provider'], 'lang' => $lang, 'places' => []];
        }

        if ($context) {
            return ['reply' => $this->compose($context, $lang), 'source' => 'local', 'lang' => $lang, 'places' => []];
        }

        // 4. A question that names a town and asks about it in general: the town's own entry is the
        //    grounded answer, even when the wording adds words no keyword covers.
        if ($area = $this->areaAnswer($norm, $lang)) {
            return ['reply' => $area, 'source' => 'local', 'lang' => $lang, 'places' => []];
        }

        return ['reply' => $this->unknownReply($lang), 'source' => 'local', 'lang' => $lang, 'places' => []];
    }


    /**
     * "Is the car full?", "has it left?", "was my trip cancelled?" answered from the rider's
     * own booking and trip, not from the knowledge base.
     */
    private function myTripAnswer(string $norm, User $user, string $lang): ?array
    {
        $aboutTrip = preg_match('/رحلتي|حجزي|تذكرتي|عربيتي|كاملة|كامل|فاضل|اتلغت|اتلغى|اتحركت|اتحركنا|العربية/u', $norm)
            || preg_match('/my (trip|booking|seat)|is it full|has it left|cancelled/u', $norm);
        if (! $aboutTrip) {
            return null;
        }

        // A question about the lines in general is answered by the line lookup, not by one booking.
        if (preg_match('/من .+ (إلى|ل) .+/u', $norm)) {
            return null;
        }

        $booking = SeatBooking::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if (! $booking) {
            return [
                'reply' => $lang === 'en'
                    ? 'You have no intercity booking yet. Open the station board and pick a car.'
                    : 'مالكش حجز على الخطوط السريعة لسه. افتح لوحة الموقف واختار عربية.',
                'source' => 'local',
                'places' => [],
            ];
        }

        $trip = $booking->trip;
        $line = trim(($trip?->route?->fromStation?->name_ar ?? '') . ' ← ' . ($trip?->route?->toStation?->name_ar ?? ''));
        $seat = $booking->seat_no;

        $reply = match (true) {
            $booking->status === 'cancelled' => $lang === 'en'
                ? 'That booking is cancelled and the seat went back to the car.'
                : 'حجزك على خط ' . $line . ' ملغي، والمقعد اتحرر.',
            $trip === null => $lang === 'en'
                ? 'That booking is not attached to a running trip right now.'
                : 'حجزك مش مربوط برحلة شغالة دلوقتي.',
            $trip->status === 'cancelled' => $lang === 'en'
                ? 'The trip was cancelled. The deposit goes back to your wallet.'
                : 'الرحلة على خط ' . $line . ' اتلغت، والعربون بيرجع على المحفظة.',
            $trip->status === 'arrived' => $lang === 'en'
                ? 'The trip has arrived. If you have not boarded, call the captain from your ticket.'
                : 'الرحلة وصلت. لو لسه مركبتش، كلم الكابتن من صفحة التذكرة.',
            $trip->status === 'departed' => $lang === 'en'
                ? 'The car left at ' . $trip->departs_at?->format('H:i') . '. Your seat ' . $seat . ' is confirmed.'
                : 'العربية اتحركت الساعة ' . $trip->departs_at?->format('H:i') . '، وحجزك مؤكد على مقعد ' . $seat . '.',
            $trip->seatsLeft() <= 0 => $lang === 'en'
                ? 'The car is full, but your seat ' . $seat . ' is confirmed. It leaves at ' . $trip->departs_at?->format('H:i') . '.'
                : 'العربية كاملة، بس حجزك مؤكد على مقعد ' . $seat . ' والتحرك ' . $trip->departs_at?->format('H:i') . '.',
            default => $lang === 'en'
                ? 'Your seat ' . $seat . ' is confirmed on the ' . $line . ' line. ' . $trip->seatsLeft() . ' seats are still free; it leaves at ' . $trip->departs_at?->format('H:i') . '.'
                : 'حجزك مؤكد على مقعد ' . $seat . ' على خط ' . $line . '. فاضل ' . $trip->seatsLeft() . ' مقعد، والتحرك ' . $trip->departs_at?->format('H:i') . '.',
        };

        return ['reply' => $reply, 'source' => 'local', 'places' => []];
    }

    /**
     * A question that names two of the app's towns ("how do I get from Kharga to Dakhla",
     * "how much is the seat") is answered with the real line, the seat price and the next
     * departure. Without this the knowledge base answers about the first town only.
     */
    private function intercityAnswer(string $norm, string $lang): ?array
    {
        $best = null;
        $bestScore = PHP_INT_MAX;
        foreach ($this->intercityLines() as $line) {
            $fromAt = $this->townPosition($norm, $line['from_aliases']);
            $toAt = $this->townPosition($norm, $line['to_aliases']);
            if ($fromAt < 0 || $toAt < 0 || $fromAt === $toAt) {
                continue;
            }
            // Prefer the line whose start town is mentioned first: "from Kharga to Dakhla"
            // must answer the Kharga to Dakhla line, not its reverse.
            $score = $fromAt < $toAt ? $fromAt : 1000 + $toAt;
            if ($score < $bestScore) {
                $best = $line;
                $bestScore = $score;
            }
        }
        if ($best) {
            $line = $best;

            $price = $line['price'];
            $minutes = $line['minutes'];
            $next = Trip::query()
                ->where('route_id', $line['route_id'])
                ->where('status', 'scheduled')
                ->where('departs_at', '>=', now())
                ->orderBy('departs_at')
                ->first();
            $seats = $next ? max(0, (int) $next->capacity - (int) $next->seats_taken) : 0;
            $time = $next ? $next->departs_at->format('H:i') : null;
            $link = $next ? route('intercity.trip', $next->id) : route('intercity.station', $line['from_slug']);

            if ($lang === 'en') {
                $reply = "Line {$line['from_en']} to {$line['to_en']}: seat price {$price} EGP";
                $reply .= $minutes ? " and about {$minutes} minutes on the road." : '.';
                $reply .= $time
                    ? " Next departure {$time} with {$seats} seats left. Book here: {$link}"
                    : " No departure is scheduled right now, but the line runs: {$link}";
            } else {
                $reply = "خط {$line['from_ar']} ← {$line['to_ar']}: سعر المقعد {$price} جنيه";
                $reply .= $minutes ? "، والمدة حوالي {$minutes} دقيقة." : '.';
                $reply .= $time
                    ? " أقرب رحلة {$time} وفيه {$seats} مقعد متاح. تحجز من هنا: {$link}"
                    : " مفيش رحلة مجدولة دلوقتي، بس الخط شغال: {$link}";
            }

            return ['reply' => $reply, 'source' => 'local', 'places' => [], 'link' => $link];
        }

        return null;
    }

    /** Active intercity lines with the town names a rider might type, cached for ten minutes. */
    private function intercityLines(): array
    {
        return Cache::remember('assistant:intercity:lines', now()->addMinutes(10), function () {
            return IntercityRoute::query()
                ->active()
                ->with(['fromStation:id,slug,name_ar,name_en,city', 'toStation:id,slug,name_ar,name_en,city'])
                ->get()
                ->filter(fn ($route) => $route->fromStation && $route->toStation)
                ->map(fn ($route) => [
                    'route_id' => $route->id,
                    'from_slug' => $route->fromStation->slug,
                    'from_ar' => Cities::label($route->fromStation->city) ?: $route->fromStation->name_ar,
                    'to_ar' => Cities::label($route->toStation->city) ?: $route->toStation->name_ar,
                    'from_en' => $route->fromStation->name_en ?: $route->fromStation->name_ar,
                    'to_en' => $route->toStation->name_en ?: $route->toStation->name_ar,
                    'from_aliases' => $this->townAliases($route->fromStation),
                    'to_aliases' => $this->townAliases($route->toStation),
                    'price' => (int) round((float) ($route->seat_price_egp ?: $route->official_fare_egp)),
                    'minutes' => (int) ($route->duration_minutes ?? 0),
                ])
                ->values()
                ->all();
        });
    }

    /**
     * The names a rider might type for a station: the city, the full station name, and the
     * name without the "موقف" prefix or the parenthesised area, e.g. "موقف الخارجة (حي المروة)"
     * also matches "الخارجة".
     */
    private function townAliases($station): array
    {
        $raw = [
            (string) $station->city,
            Cities::label($station->city) ?: '',
            (string) $station->name_ar,
            (string) $station->name_en,
        ];
        foreach ([$station->name_ar, $station->name_en] as $name) {
            $name = (string) $name;
            $stripped = trim(preg_replace('/\s*\([^)]*\)/u', '', $name));
            $stripped = trim(preg_replace('/^(موقف|محطة|station|stop)\s+/u', '', $stripped));
            $raw[] = $stripped;
            if (preg_match('/\(([^)]+)\)/u', $name, $m)) {
                $raw[] = trim($m[1]);
            }
        }

        $aliases = [];
        foreach ($raw as $name) {
            $norm = $this->normalize($name);
            if (mb_strlen($norm) < 3) {
                continue;
            }
            $aliases[] = $norm;
            $bare = preg_replace('/^ال/u', '', $norm);
            if ($bare !== $norm && mb_strlen($bare) >= 3) {
                $aliases[] = $bare;
            }
            // "El Kharga" and "Al Kharga" are also typed as plain "Kharga".
            $short = preg_replace('/^(el|al)\s+/u', '', $norm);
            if ($short !== $norm && mb_strlen($short) >= 4) {
                $aliases[] = $short;
            }
        }

        return array_values(array_unique($aliases));
    }

    /** Where in the text this town is named, or -1 when it is not named. */
    private function townPosition(string $norm, array $aliases): int
    {
        $at = -1;
        foreach ($aliases as $alias) {
            if ($alias === '') {
                continue;
            }
            $pos = mb_strpos($norm, $alias);
            if ($pos !== false && ($at < 0 || $pos < $at)) {
                $at = $pos;
            }
        }

        return $at;
    }

    private function chipAnswer(string $norm, User $user, string $lang): ?array
    {
        $byId = fn (string $id) => collect($this->kb['entries'] ?? [])->firstWhere('id', $id);
        $text = null;
        if (preg_match('/(شارك|مشارك|share).*(رحل|trip)|(رحل|trip).*(شارك|share)/u', $norm)) {
            $text = ($byId('safety')[$lang] ?? null);
        } elseif (preg_match('/ارقام الطوارئ|emergency numbers/u', $norm)) {
            $text = ($byId('emergency')[$lang] ?? null);
        }

        return $text ? ['reply' => $text, 'source' => 'local', 'places' => []] : null;
    }

    /** Which providers are usable right now (shown to admins and used in diagnostics). */
    public function providers(): array
    {
        $chain = app(AssistantProviders::class);

        return [
            'local' => 'ready',
            'chain' => $chain->chain(),
            'state' => $chain->status(),
            'google_places' => $this->googlePlacesEnabled(),
        ];
    }

    /* ------------------------------------------------------------------ *
     |  Language and matching
     * ------------------------------------------------------------------ */

    private function detectLanguage(string $text): string
    {
        return preg_match('/[\x{0600}-\x{06FF}]/u', $text) ? 'ar' : 'en';
    }

    /** Lowercase, strip Arabic diacritics and unify letter variants so matching is forgiving. */
    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);
        $text = strtr($text, ["\u{0623}" => "\u{0627}", "\u{0625}" => "\u{0627}", "\u{0622}" => "\u{0627}", "\u{0649}" => "\u{064A}", "\u{0629}" => "\u{0647}", "\u{0624}" => "\u{0648}", "\u{0626}" => "\u{064A}"]);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function isGreeting(string $norm): bool
    {
        foreach ($this->lex['greet_words'] ?? [] as $w) {
            if (preg_match('/(^|\s)' . preg_quote($this->normalize($w), '/') . '(\s|$)/u', $norm)) {
                return true;
            }
        }

        return false;
    }

    private function placeType(string $norm): ?string
    {
        foreach ($this->lex['place_types'] ?? [] as $key => $def) {
            foreach ($def['words'] as $w) {
                if (str_contains($norm, $this->normalize($w))) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** "I need clothes, suggest somewhere" is a request for places even without the word "nearest". */
    private function asksForSuggestion(string $norm): bool
    {
        foreach ($this->lex['suggest_words'] ?? [] as $w) {
            if (str_contains($norm, $this->normalize($w))) {
                return true;
            }
        }

        return false;
    }

    private function asksForNearby(string $norm): bool
    {
        foreach ($this->lex['nearby_words'] ?? [] as $w) {
            if (str_contains($norm, $this->normalize($w))) {
                return true;
            }
        }

        return false;
    }

    /** Score every knowledge entry against the question and return the best ones. */
    private function match(string $norm, User $user): array
    {
        $city = Cities::zoneSlug($user->city ?? '') ?? '';
        $scored = [];

        foreach ($this->kb['entries'] ?? [] as $entry) {
            if (empty($entry['ar']) || empty($entry['en']) || ! isset($entry['kw_ar'], $entry['kw_en'])) {
                continue; // an entry without text can never answer
            }
            $score = 0;
            foreach (array_merge($entry['kw_ar'], $entry['kw_en']) as $kw) {
                $kw = $this->normalize($kw);
                if ($kw === '' || mb_strlen($kw) < 2) {
                    continue;
                }
                // Very short keywords must be whole words so a short word does not match inside another word.
                $hit = mb_strlen($kw) <= 3
                    ? (bool) preg_match('/(^|\s)' . preg_quote($kw, '/') . '(\s|$)/u', $norm)
                    : str_contains($norm, $kw);
                if ($hit) {
                    $score += mb_strlen($kw) >= 5 ? 3 : 2;
                }
            }
            if ($score === 0) {
                continue;
            }
            if ($entry['city'] === $city && $city !== '') {
                $score += 1;
            }
            // Captain-only answers rank lower for passengers and the other way round.
            if ($entry['type'] === 'captain' && $user->role !== 'driver') {
                $score -= 1;
            }
            if ($entry['type'] === 'help' && $user->role === 'driver') {
                $score -= 1;
            }
            $scored[] = ['entry' => $entry, 'score' => $score, 'covers' => $this->coversQuestion($norm, $entry)];
        }

        // An entry that covers the question outranks a higher score that only shares a word with it.
        usort($scored, function ($a, $b) {
            if ($a['covers'] !== $b['covers']) {
                return $a['covers'] ? -1 : 1;
            }

            return $b['score'] <=> $a['score'];
        });

        return array_slice($scored, 0, 3);
    }

    /**
     * The words of the question that name a subject. Question words, fillers, generic verbs
     * ("where", "buy", "عايز") and place names carry no subject, so they are dropped.
     *
     * @return array<int, string>
     */
    private function subjectTokens(string $norm): array
    {
        $stop = array_map(fn ($w) => $this->normalize((string) $w), $this->lex['stop_words'] ?? []);
        $out = [];
        foreach (preg_split('/\s+/u', $norm, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            // Strip surrounding punctuation with a Unicode class: a byte-based trim eats the
            // first and last byte of an Arabic word and the word stops matching anything.
            $token = (string) preg_replace('/^[\p{P}\p{S}]+|[\p{P}\p{S}]+$/u', '', $token);
            if (mb_strlen($token) < 3 || in_array($token, $stop, true)) {
                continue;
            }
            if ($this->isAnchor($token)) {
                continue;
            }
            $out[$token] = true;
        }

        return array_keys($out);
    }

    /** Town and area names say where a question is about, not what it asks, so they prove nothing. */
    private function anchors(): array
    {
        if ($this->anchorWords !== null) {
            return $this->anchorWords;
        }

        $words = [];
        foreach ($this->kb['entries'] ?? [] as $entry) {
            if (($entry['type'] ?? '') !== 'area') {
                continue;
            }
            foreach (array_merge($entry['kw_ar'] ?? [], $entry['kw_en'] ?? []) as $kw) {
                $kw = $this->normalize((string) $kw);
                if (mb_strlen($kw) >= 3) {
                    $words[$kw] = true;
                }
            }
        }

        return $this->anchorWords = array_keys($words);
    }

    private function isAnchor(string $token): bool
    {
        // "للداخلة" and "بالخارجة" are the same place as "الداخلة" and "الخارجة": strip the
        // Arabic preposition the speaker attached before comparing.
        $forms = [$token];
        foreach (['ولل', 'وبال', 'وال', 'فال', 'بال', 'كال', 'لل', 'ال', 'و', 'ف', 'ب', 'ل', 'ك'] as $prefix) {
            if (str_starts_with($token, $prefix) && mb_strlen($token) > mb_strlen($prefix) + 2) {
                $forms[] = mb_substr($token, mb_strlen($prefix));
            }
        }
        foreach ($this->anchors() as $anchor) {
            foreach ($forms as $form) {
                if ($form === $anchor || str_contains($form, $anchor) || str_contains($anchor, $form)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Does the question name a town or area? Area facts are only useful context when it does. */
    private function mentionsArea(string $norm): bool
    {
        foreach ($this->anchors() as $anchor) {
            if (mb_strlen($anchor) >= 4 && str_contains($norm, $anchor)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A knowledge entry answers the question only when its own keywords cover every subject word.
     * "Where do I buy clothes in Kharga?" shares Kharga with the area entry and asks about clothes:
     * the area entry cannot answer it, and treating it as a match is what made the assistant compose
     * ride and food text for a clothes question.
     */
    private function coversQuestion(string $norm, array $entry): bool
    {
        $keywords = [];
        foreach (array_merge($entry['kw_ar'] ?? [], $entry['kw_en'] ?? []) as $kw) {
            $kw = $this->normalize((string) $kw);
            if (mb_strlen($kw) >= 3) {
                $keywords[] = $kw;
            }
        }

        foreach ($this->subjectTokens($norm) as $token) {
            $covered = false;
            foreach ($keywords as $kw) {
                if (str_contains($token, $kw) || str_contains($kw, $token)) {
                    $covered = true;
                    break;
                }
            }
            if (! $covered) {
                return false;
            }
        }

        return true;
    }

    /** A subject the app does not cover at all: shopping for goods, phones, make-up and the like. */
    private function offDomain(string $norm): bool
    {
        foreach ($this->lex['off_domain'] ?? [] as $word) {
            $word = $this->normalize((string) $word);
            if (mb_strlen($word) >= 3 && str_contains($norm, $word)) {
                return true;
            }
        }

        return false;
    }

    /** "Where do I buy ...": the app sells rides, not goods, so a shopping question is answered honestly. */
    private function shoppingIntent(string $norm): bool
    {
        foreach (['اشتري', 'اجيب', 'الاقي', 'بدور علي', 'ادور علي', 'shop', 'store', 'buy', 'purchase'] as $word) {
            $word = $this->normalize($word);
            if (mb_strlen($word) >= 3 && str_contains($norm, $word)) {
                return true;
            }
        }

        return false;
    }

    /** The knowledge-base text of the town the question names, if it names one. */
    private function areaAnswer(string $norm, string $lang): ?string
    {
        foreach ($this->kb['entries'] ?? [] as $entry) {
            if (($entry['type'] ?? '') !== 'area') {
                continue;
            }
            foreach (array_merge($entry['kw_ar'] ?? [], $entry['kw_en'] ?? []) as $kw) {
                $kw = $this->normalize((string) $kw);
                if (mb_strlen($kw) >= 4 && str_contains($norm, $kw)) {
                    $text = trim((string) ($entry[$lang] ?? $entry['ar'] ?? ''));

                    return $text === '' ? null : $text;
                }
            }
        }

        return null;
    }

    /** The honest answer when there is nothing grounded to say. */
    private function unknownReply(string $lang): string
    {
        return (string) ($this->kb['unknown_' . $lang] ?? $this->kb['unknown_ar'] ?? '');
    }

    private function compose(array $matches, string $lang): string
    {
        $parts = [$matches[0]['entry'][$lang] ?? $matches[0]['entry']['ar'] ?? ($this->kb['fallback_' . $lang] ?? '')];
        // Add a second answer only when it is about as relevant as the first.
        if (isset($matches[1]) && ($matches[1]['covers'] ?? true) && $matches[1]['score'] >= $matches[0]['score'] - 1 && $matches[1]['score'] >= 3) {
            if (! empty($matches[1]['entry'][$lang])) { $parts[] = $matches[1]['entry'][$lang]; }
        }

        return implode("\n\n", $parts);
    }

    /* ------------------------------------------------------------------ *
     |  Nearby places
     * ------------------------------------------------------------------ */

    private function nearby(User $user, string $type, string $lang): ?array
    {
        [$lat, $lng, $anchor] = $this->here ? [$this->here[0], $this->here[1], 'gps'] : $this->anchor($user);
        if ($lat === null) {
            return null;
        }

        /* Clothes shops are not in our data at all. Inventing one, or reaching out to a third party for
           it, are both wrong: say we do not hold it and offer the nearest thing we do hold. */
        if ($type === 'clothes') {
            $near = $this->localNearby($lat, $lng, 'market');
            $where = $this->lex['msg'][($this->here ? 'where_gps_' : 'where_city_') . $lang];
            $head = $lang === 'en'
                ? 'I do not have clothes shops in ' . $where . '. What I do have nearby:'
                : 'مفيش عندي محلات هدوم مسجّلة ' . $where . '. أقرب حاجة عندي:';
            if (! $near) {
                return ['reply' => ($lang === 'en' ? 'I do not have clothes shops in ' . $where . ' yet.' : 'مفيش عندي محلات هدوم مسجّلة ' . $where . ' لحد دلوقتي.'), 'source' => 'places', 'places' => []];
            }
            $lines = [];
            foreach ($near as $p) {
                $lines[] = '- ' . $p['name'] . ' (' . $this->distanceLabel($p['distance_m'], $lang) . ')';
            }

            return ['reply' => $head . "\n" . implode("\n", $lines), 'source' => 'places', 'places' => $near];
        }

        $filter = self::PLACE_FILTERS[$type];
        /* Our own places file first: it is on disk, it never leaves the device's network, and for the
           categories it covers it is the honest answer. Only a category it does not hold falls back
           to a live lookup. */
        $places = $this->localNearby($lat, $lng, $type)
            ?? ($this->googlePlacesEnabled()
                ? ($this->googleNearby($lat, $lng, $filter['google']) ?? $this->osmNearby($lat, $lng, $filter['osm']))
                : $this->osmNearby($lat, $lng, $filter['osm']));

        $msg = $this->lex['msg'];
        $label = $this->lex['place_types'][$type]['label_' . $lang];
        $where = $msg[($anchor === 'gps' ? 'where_gps_' : 'where_city_') . $lang];
        $fill = fn (string $tpl) => str_replace(['{label}', '{where}'], [$label, $where], $tpl);

        if (! $places) {
            /* A dead end is what makes an assistant feel broken. When we hold nothing for this
               category, offer the nearest thing we do hold, and say plainly what is missing. */
            $alt = ['pharmacy' => 'hospital', 'fuel' => 'market', 'police' => 'hospital'][$type] ?? null;
            $near = $alt ? $this->localNearby($lat, $lng, $alt) : null;
            if ($near) {
                $head = $lang === 'en'
                    ? 'I do not have ' . $label . ' saved ' . $where . '. The closest thing I do have:'
                    : 'مفيش عندي ' . $label . ' مسجّلة ' . $where . '، بس أقرب حاجة عندي:';
                $lines = [];
                foreach ($near as $p) {
                    $lines[] = '- ' . $p['name'] . ' (' . $this->distanceLabel($p['distance_m'], $lang) . ')';
                }

                return ['reply' => $head . "\n" . implode("\n", $lines), 'source' => 'places', 'places' => $near];
            }

            /* Nothing of that kind anywhere near him, and no stand-in either. Say what we do
               not hold, and put the nearest places we do hold in front of him: a list of what
               exists beats a line about the map. */
            $any = $this->localNearestAny($lat, $lng, 3);
            if ($any) {
                $head = $lang === 'en'
                    ? 'I do not have ' . $label . ' saved ' . $where . '. What I do have nearest:'
                    : 'مفيش عندي ' . $label . ' مسجّلة ' . $where . '، بس أقرب حاجة عندي:';
                $lines = [];
                foreach ($any as $p) {
                    $lines[] = '- ' . $p['name'] . ' (' . $this->distanceLabel($p['distance_m'], $lang) . ')';
                }

                return ['reply' => $head . "\n" . implode("\n", $lines), 'source' => 'places', 'places' => $any];
            }

            return ['reply' => $fill($msg['missing_' . $lang] ?? $msg['none_' . $lang]), 'source' => 'places', 'places' => []];
        }

        $lines = [];
        foreach ($places as $p) {
            $lines[] = '- ' . $p['name'] . ' (' . $this->distanceLabel($p['distance_m'], $lang) . ')';
        }

        return ['reply' => $fill($msg['head_' . $lang]) . "\n" . implode("\n", $lines) . "\n\n" . $msg['tail_' . $lang], 'source' => 'places', 'places' => $places];
    }

    /** The categories our shipped places file actually holds, by assistant type. */
    private const LOCAL_KINDS = [
        'restaurant' => ['restaurant'],
        'cafe' => ['cafe'],
        'hotel' => ['hotel', 'guest_house'],
        'bank' => ['bank'],
        'hospital' => ['hospital'],
        'market' => ['convenience'],
        'mosque' => ['place_of_worship'],
    ];

    /** The nearest places we hold at all, whatever their kind: what to offer when his own kind is missing. */
    private function localNearestAny(float $lat, float $lng, int $limit = 3): ?array
    {
        $path = public_path('geo/places.json');
        if (! is_file($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);
        // A town or a neighbourhood is an area, not somewhere he can be dropped off.
        $skip = ['town', 'neighbourhood', 'village', 'city', 'region'];
        $out = [];
        foreach (($data['features'] ?? []) as $f) {
            $kind = $f['properties']['kind'] ?? '';
            if (in_array($kind, $skip, true)) {
                continue;
            }
            $c = $f['geometry']['coordinates'] ?? null;
            if (! is_array($c) || count($c) < 2) {
                continue;
            }
            $d = (int) RoutingService::haversineMeters($lat, $lng, (float) $c[1], (float) $c[0]);
            if ($d > 40000) {
                continue;
            }
            $out[] = ['name' => $f['properties']['name'] ?? '', 'lat' => (float) $c[1], 'lng' => (float) $c[0], 'distance_m' => $d];
        }
        if (! $out) {
            return null;
        }
        usort($out, fn ($a, $b) => $a['distance_m'] <=> $b['distance_m']);

        return array_slice($out, 0, $limit);
    }

    /** Nearest places of this type from public/geo/places.json, or null when we do not hold it. */
    private function localNearby(float $lat, float $lng, string $type): ?array
    {
        $kinds = self::LOCAL_KINDS[$type] ?? null;
        if (! $kinds) {
            return null;
        }
        $path = public_path('geo/places.json');
        if (! is_file($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);
        $out = [];
        foreach (($data['features'] ?? []) as $f) {
            $p = $f['properties'] ?? [];
            if (! in_array($p['kind'] ?? '', $kinds, true)) {
                continue;
            }
            $c = $f['geometry']['coordinates'] ?? null;
            if (! is_array($c) || count($c) < 2) {
                continue;
            }
            $d = (int) RoutingService::haversineMeters($lat, $lng, (float) $c[1], (float) $c[0]);
            if ($d > 40000) {
                continue;
            }
            $out[] = ['name' => $p['name'] ?? '', 'lat' => (float) $c[1], 'lng' => (float) $c[0], 'distance_m' => $d];
        }
        if (! $out) {
            return null;
        }
        usort($out, fn ($a, $b) => $a['distance_m'] <=> $b['distance_m']);

        return array_slice($out, 0, 5);
    }

    /** Where to search: the user's fresh GPS fix, otherwise the centre of their city. */
    private function anchor(User $user): array
    {
        if ($user->current_lat !== null && $user->location_updated_at && $user->location_updated_at->gt(now()->subMinutes(30))) {
            return [(float) $user->current_lat, (float) $user->current_lng, 'gps'];
        }
        $zone = \App\Models\Zone::where('slug', Cities::zoneSlug($user->city ?? ''))->first();
        if ($zone) {
            return [(float) $zone->center_lat, (float) $zone->center_lng, 'city'];
        }

        return [null, null, 'none'];
    }

    private function osmNearby(float $lat, float $lng, string $filter): ?array
    {
        $key = 'waygo.assist.osm.' . md5($filter . round($lat, 2) . round($lng, 2));

        return Cache::remember($key, now()->addMinutes(30), function () use ($lat, $lng, $filter) {
            $query = sprintf('[out:json][timeout:8];nwr%s(around:12000,%F,%F);out center 40;', $filter, $lat, $lng);
            foreach (['https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter'] as $url) {
                try {
                    $res = Http::timeout(9)->withHeaders(['User-Agent' => 'waygo-demo/1.0'])->asForm()->post($url, ['data' => $query]);
                    if (! $res->successful()) {
                        continue;
                    }
                    $out = [];
                    foreach ($res->json('elements', []) as $el) {
                        $plat = $el['lat'] ?? ($el['center']['lat'] ?? null);
                        $plng = $el['lon'] ?? ($el['center']['lon'] ?? null);
                        $name = $el['tags']['name:ar'] ?? $el['tags']['name'] ?? $el['tags']['name:en'] ?? null;
                        if ($plat === null || ! $name) {
                            continue;
                        }
                        $out[] = ['name' => $name, 'lat' => $plat, 'lng' => $plng, 'distance_m' => (int) RoutingService::haversineMeters($lat, $lng, $plat, $plng)];
                    }
                    usort($out, fn ($a, $b) => $a['distance_m'] <=> $b['distance_m']);

                    return array_slice($out, 0, 5);
                } catch (\Throwable $e) {
                    Log::info('assistant overpass failed: ' . $e->getMessage());
                }
            }

            return null;
        });
    }

    private function googlePlacesEnabled(): bool
    {
        return (bool) config('waygo.assistant.google_places') && (bool) config('services.google_maps.key');
    }

    private function googleNearby(float $lat, float $lng, string $type): ?array
    {
        $key = 'waygo.assist.g.' . md5($type . round($lat, 2) . round($lng, 2));
        if (($hit = Cache::get($key)) !== null) {
            return $hit;
        }
        foreach ([4000.0, 20000.0] as $radius) {
            try {
                $res = Http::timeout(8)->withHeaders([
                    'X-Goog-Api-Key' => (string) config('services.google_maps.key'),
                    'X-Goog-FieldMask' => 'places.displayName,places.location,places.formattedAddress,places.rating,places.currentOpeningHours.openNow',
                ])->post('https://places.googleapis.com/v1/places:searchNearby', [
                    'includedTypes' => [$type],
                    'maxResultCount' => 5,
                    'rankPreference' => 'DISTANCE',
                    'languageCode' => 'ar',
                    'locationRestriction' => ['circle' => ['center' => ['latitude' => $lat, 'longitude' => $lng], 'radius' => $radius]],
                ]);
                if (! $res->successful()) {
                    return null;
                }
                $out = [];
                foreach ($res->json('places', []) as $p) {
                    $plat = $p['location']['latitude'] ?? null;
                    $plng = $p['location']['longitude'] ?? null;
                    $name = $p['displayName']['text'] ?? null;
                    if ($plat !== null && $name) {
                        $out[] = ['name' => $name, 'lat' => $plat, 'lng' => $plng, 'distance_m' => (int) RoutingService::haversineMeters($lat, $lng, $plat, $plng),
                            'address' => $p['formattedAddress'] ?? null, 'rating' => $p['rating'] ?? null, 'open' => $p['currentOpeningHours']['openNow'] ?? null];
                    }
                }
                if ($out) {
                    usort($out, fn ($a, $b) => $a['distance_m'] <=> $b['distance_m']);
                    Cache::put($key, $out, now()->addMinutes(30));

                    return $out;
                }
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    private function distanceLabel(int $m, string $lang): string
    {
        $msg = $this->lex['msg'];
        if ($m < 1000) {
            return $m . ' ' . $msg['m_' . $lang];
        }

        return number_format($m / 1000, 1) . ' ' . $msg['km_' . $lang];
    }

    /* ------------------------------------------------------------------ *
     |  AI providers (optional)
     * ------------------------------------------------------------------ */

    private function systemPrompt(User $user, array $matches, string $lang, bool $areaFacts = true): string
    {
        // Keep the prompt small enough for free tiers: the matched entries plus the area facts.
        $entries = collect($this->kb['entries'] ?? []);
        $matchedIds = collect($matches)->pluck('entry.id')->filter()->all();
        $facts = $entries
            ->filter(fn ($e) => ($areaFacts && ($e['type'] ?? '') === 'area') || in_array($e['id'] ?? '', $matchedIds, true))
            ->unique('id')
            ->take(10)
            ->map(function ($e) use ($lang) {
                $text = $e[$lang === 'ar' ? 'ar' : 'en'] ?? ($e['en'] ?? '');
                $text = trim(preg_replace('/\s+/u', ' ', (string) $text));

                return $text === '' ? null : '- ' . mb_substr($text, 0, 260);
            })
            ->filter()
            ->implode("\n");

        $city = Cities::label($user->city ?? '') ?: 'New Valley';

        return "You are the in-app assistant of WAYGO, a local ride-hailing app in New Valley Governorate, Egypt (El Kharga, Dakhla/Mut, Farafra, Paris, Balat). "
            . "The user is a " . ($user->role === 'driver' ? 'captain (driver)' : 'passenger') . " in {$city}. "
            . "Answer in " . ($lang === 'ar' ? 'simple Egyptian Arabic' : 'English') . ", warm and practical, usually 3 to 6 short sentences, with a short list when it helps. "
            . "Answer only what WAYGO and travel in New Valley cover: trips and intercity lines, seat prices, stations, payment, promo codes, the user's own booking, and places nearby. "
            . "If the question is about anything else (shopping for clothes or goods, food shopping, recipes, schoolwork, general knowledge, other countries or cities), reply with exactly this sentence and nothing else: \"" . $this->unknownReply($lang) . "\" "
            . "Never answer an off-topic question with ride, booking or food suggestions, and never ask a follow-up question that is not about what the user asked. "
            . "For New Valley recommend concrete, well-known places by name: Kharga (Temple of Hibis, Bagawat Necropolis, Qasr el-Ghweita, Deir el-Kashef, Kharga Museum), Dakhla and Mut (Al-Qasr old town, Deir el-Hagar, Bir Tarfawi area, Mut hot springs, Bashendi tombs), Farafra (White Desert, Crystal Mountain, Bir Sitta hot spring, Badr's Museum), Paris and Balat (old Balat town). Mention the best time of day, rough travel time between oases, and carrying water and a charged phone for desert trips. "
            . "Do not invent phone numbers, exact prices or opening hours of shops or restaurants; for the nearest pharmacy, cafe, hospital or station tell the user to ask for 'nearest' places and the app will list real ones with distances. "
            . "Never promise a fare: fares are calculated in the app from distance and ride type (economy, comfort, XL, motorcycle). "
            . "WAYGO also has: cash or wallet payment, promo codes, saved places, tips, support tickets, trip sharing by link, star ratings both ways, and trip chat. Mention them only when relevant. "
            . "Emergency numbers in Egypt: ambulance 123, police 122, fire 180, tourist police 126. "
            . ($facts !== '' ? "\nFacts you must stay consistent with:\n{$facts}" : '');
    }

    private function askProvider(User $user, string $message, array $history, array $matches, string $lang, bool $areaFacts = true): ?array
    {
        if (! $this->providerBudgetAllows($user)) {
            return null;
        }

        $system = $this->systemPrompt($user, $matches, $lang, $areaFacts);
        $cacheKey = 'waygo.assist.ans.' . md5(implode('|', [
            $user->role, (string) $user->city, $lang, $areaFacts ? 'area' : 'plain', mb_strtolower(trim($message)),
        ]));
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['text'])) {
            return $cached + ['cached' => true];
        }

        $out = app(AssistantProviders::class)->ask($system, $history, $message);
        if ($out === null) {
            return null;
        }

        $result = ['text' => $out['text'], 'provider' => $out['provider']];
        Cache::put($cacheKey, $result, now()->addMinutes(30));
        $this->spendProviderBudget($user);

        return $result;
    }

    /**
     * Free-tier keys have a daily quota, so the app keeps its own budget in front of them:
     * per user per hour and a global daily cap. Over budget, the local grounded engine answers.
     */
    private function providerBudgetAllows(User $user): bool
    {
        try {
            $hour = 'waygo.assist.rl.' . $user->id . '.' . now('UTC')->format('YmdH');
            $day = 'waygo.assist.rl.day.' . now('UTC')->format('Ymd');
            $perUser = (int) ($this->cfg('per_user_per_hour') ?? 40);
            $perDay = (int) ($this->cfg('global_per_day') ?? 1200);

            return (int) Cache::get($hour, 0) < $perUser && (int) Cache::get($day, 0) < $perDay;
        } catch (\Throwable $e) {
            return true;
        }
    }

    private function spendProviderBudget(User $user): void
    {
        try {
            $hour = 'waygo.assist.rl.' . $user->id . '.' . now('UTC')->format('YmdH');
            $day = 'waygo.assist.rl.day.' . now('UTC')->format('Ymd');
            Cache::put($hour, (int) Cache::get($hour, 0) + 1, now()->addHour());
            Cache::put($day, (int) Cache::get($day, 0) + 1, now()->addDay());
        } catch (\Throwable $e) {
            // budget counters are best effort
        }
    }

    private function cfg(string $key)
    {
        return config('waygo.assistant.' . $key);
    }

    private function clean(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : mb_substr($text, 0, 1200);
    }
}
