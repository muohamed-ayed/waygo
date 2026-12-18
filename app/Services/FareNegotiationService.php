<?php

namespace App\Services;

use App\Exceptions\FareOfferException;
use App\Models\FareOffer;
use App\Models\PlatformSetting;
use App\Models\Trip;
use App\Models\User;

/**
 * Price negotiation for one intercity line.
 *
 * Rules, in order, and nothing else moves a price:
 *  - A line negotiates only when the admin set both a minimum and a maximum band.
 *  - A rider's offer must sit inside that band; the fixed seat price stays the default.
 *  - One offer row per rider per trip, and exactly one counter round.
 *  - When the demo auto-accept switch is on, an offer inside the band is accepted at
 *    once, so a demo never needs a second human to answer.
 *  - Only an accepted offer changes what the rider pays, and it is frozen into the
 *    booking at the moment of booking.
 */
class FareNegotiationService
{
    /** @return array{min: float, max: float}|null null when this line does not negotiate. */
    public function band(Trip $trip): ?array
    {
        $route = $trip->route;
        if (! $route || $route->min_fare_egp === null || $route->max_fare_egp === null) {
            return null;
        }

        $min = (float) $route->min_fare_egp;
        $max = (float) $route->max_fare_egp;

        return $max >= $min ? ['min' => $min, 'max' => $max] : null;
    }

    /** Whether riders may offer a fare. */
    public function enabled(): bool
    {
        return (bool) PlatformSetting::current()->negotiation_enabled;
    }

    /** Whether an offer is accepted without the captain. */
    public function autoAccept(): bool
    {
        return (bool) PlatformSetting::current()->negotiation_auto_accept;
    }

    /** The rider's open offer on this trip. */
    public function current(Trip $trip, User $user): ?FareOffer
    {
        return FareOffer::where('trip_id', $trip->id)->where('user_id', $user->id)->first();
    }

    /** The accepted price for this rider on this trip, or null when there is none. */
    public function agreedPrice(Trip $trip, User $user): ?float
    {
        $offer = $this->current($trip, $user);

        return $offer && $offer->status === 'accepted' ? (float) $offer->final_egp : null;
    }

    /** Records a fare offer from the rider. */
    public function offer(Trip $trip, User $user, float $amount): FareOffer
    {
        if (! $this->enabled()) {
            throw new FareOfferException('السوم مش متاح دلوقتي على الخط ده.');
        }

        $band = $this->band($trip);
        if (! $band) {
            throw new FareOfferException('الخط ده سعره ثابت، مفيش سوم عليه.');
        }

        if (! in_array($trip->status, Trip::BOOKABLE, true)) {
            throw new FareOfferException('الرحلة دي مقفولة، مش هينفع نسوم عليها.');
        }

        $amount = round($amount, 2);
        if ($amount < $band['min'] || $amount > $band['max']) {
            throw new FareOfferException(sprintf(
                __('عرضك لازم يكون بين %s و %s ج.م.'),
                number_format($band['min'], 0),
                number_format($band['max'], 0)
            ));
        }

        $existing = $this->current($trip, $user);
        if ($existing && $existing->status === 'accepted') {
            throw new FareOfferException('السعر متفق عليه بالفعل على الرحلة دي.');
        }
        if ($existing && $existing->status === 'declined') {
            throw new FareOfferException('عرضك اترفض، مفيش سوم تاني على الرحلة دي. احجز بالسعر الرسمي.');
        }
        if ($existing && $existing->status === 'countered') {
            throw new FareOfferException('الكابتن بعتلك سعر بديل، اقبله أو ارفضه.');
        }

        $offer = $existing ?: new FareOffer(['trip_id' => $trip->id, 'user_id' => $user->id]);
        $offer->fill([
            'route_id' => $trip->route_id,
            'offered_egp' => $amount,
            'status' => 'pending',
            'responded_at' => null,
        ])->save();

        if ($this->autoAccept()) {
            return $this->accept($offer);
        }

        return $offer->refresh();
    }

    /** Accepts an offer. */
    public function accept(FareOffer $offer): FareOffer
    {
        if ($offer->status === 'accepted') {
            return $offer;
        }
        if (! $offer->isOpen()) {
            throw new FareOfferException('العرض ده مش مفتوح، مينفعش يتقبل.');
        }

        $offer->update([
            'status' => 'accepted',
            'final_egp' => $offer->askingEgp(),
            'responded_at' => now(),
        ]);

        return $offer->refresh();
    }

    /** Declines an offer. */
    public function decline(FareOffer $offer, ?string $note = null): FareOffer
    {
        if ($offer->status === 'accepted') {
            throw new FareOfferException('العرض متقبل خلاص، مينفعش يترفض.');
        }

        $offer->update([
            'status' => 'declined',
            'note' => $note,
            'responded_at' => now(),
        ]);

        return $offer->refresh();
    }

    /** One counter round only; a second attempt is refused, not silently overwritten. */
    public function counter(FareOffer $offer, float $amount): FareOffer
    {
        if ($offer->counter_used) {
            throw new FareOfferException('العرض ده أخد رد واحد خلاص، مفيش رد تاني.');
        }
        if (! $offer->isOpen()) {
            throw new FareOfferException('العرض ده مش مفتوح، مينفعش يترد عليه.');
        }

        $band = $this->band($offer->trip);
        if (! $band) {
            throw new FareOfferException('الخط ده مش بيسوم.');
        }

        $amount = round($amount, 2);
        if ($amount < $band['min'] || $amount > $band['max']) {
            throw new FareOfferException(sprintf(
                __('الرد لازم يكون بين %s و %s ج.م.'),
                number_format($band['min'], 0),
                number_format($band['max'], 0)
            ));
        }

        $offer->update([
            'status' => 'countered',
            'counter_egp' => $amount,
            'counter_used' => true,
            'responded_at' => now(),
        ]);

        return $offer->refresh();
    }
}
