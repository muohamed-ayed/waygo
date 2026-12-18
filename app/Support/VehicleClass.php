<?php

namespace App\Support;

/**
 * The two station cars: turbo and regular.
 *
 * The seat count is part of the class, never a number somebody types: turbo seats 15, regular
 * seats 14. Every screen reads the class from the captain's account, so the console, the
 * trip row and the boarding limit can never disagree about how many seats the car has.
 */
final class VehicleClass
{
    public const TURBO = 'turbo';

    public const REGULAR = 'regular';

    private const SEATS = [self::TURBO => 15, self::REGULAR => 14];

    /** Anything that is not a turbo reads as regular: the smaller car, never the bigger one. */
    public static function normalize(?string $class): string
    {
        return $class === self::TURBO ? self::TURBO : self::REGULAR;
    }

    /** The seat count of a car class. */
    public static function seats(?string $class): int
    {
        return self::SEATS[self::normalize($class)];
    }

    /** For a captain registered before the class existed: 15 seats or more is a turbo. */
    public static function fromSeats(?int $seats): string
    {
        return (int) $seats >= self::SEATS[self::TURBO] ? self::TURBO : self::REGULAR;
    }

    /** The car class as the user reads it. */
    public static function label(?string $class): string
    {
        return self::normalize($class) === self::TURBO ? __('ميكروباص تيربو') : __('ميكروباص عادي');
    }

    /** value => label, for the signup and vehicle forms. */
    public static function options(): array
    {
        return [
            self::REGULAR => self::label(self::REGULAR),
            self::TURBO => self::label(self::TURBO),
        ];
    }
}
