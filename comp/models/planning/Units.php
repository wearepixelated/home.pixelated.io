<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 19:00:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/models/planning/Units.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\models\planning;

/**
 * Quantities and their units. g and kg merge ( stored as g ), ml and l merge ( stored as ml ), any other
 * word ( each, tin, bunch ... ) is its own unit and only adds up with itself.
 */
final class Units
{
    /** Offered in the recipe form. A blank unit means a plain count. */
    public const CHOICES = ['', 'g', 'kg', 'ml', 'l', 'tsp', 'tbsp', 'tin', 'bunch', 'pinch', 'clove', 'slice'];

    private const SYNONYMS = ['gram' => 'g', 'grams' => 'g', 'kilo' => 'kg', 'kilos' => 'kg', 'kilogram' => 'kg',
                              'millilitre' => 'ml', 'millilitres' => 'ml', 'litre' => 'l', 'litres' => 'l', 'cloves' => 'clove',
                              'tins' => 'tin', 'slices' => 'slice', 'each' => ''];

    /**
     * Bring a quantity to its base unit so it can be added to others
     *
     * @param      float   $quantity  The quantity
     * @param      string  $unit      The unit as typed
     *
     * @return     array   [ quantity, unit ] with kg as g and l as ml
     */
    public static function normalise(float $quantity, string $unit): array
    {
        $unit = strtolower(trim($unit));
        $unit = self::SYNONYMS[$unit] ?? $unit;

        return match ($unit) {
            'kg' => [$quantity * 1000, 'g'],
            'l' => [$quantity * 1000, 'ml'],
            default => [$quantity, $unit],
        };
    }

    /** Amounts that can be compared with each other: grams, millilitres and spoons ( a tbsp is 3 tsp ). Anything else ( tin, each, bunch ) can not, as it has no size. */
    private const KINDS = ['g' => ['mass', 1], 'kg' => ['mass', 1000], 'ml' => ['volume', 1], 'l' => ['volume', 1000], 'tsp' => ['spoon', 1], 'tbsp' => ['spoon', 3]];

    /**
     * Is an amount within a limit
     *
     * @return     bool|null  null when the two can not be compared ( different kinds, or a unit with no size ): the caller then takes the cautious side
     */
    public static function within(float $quantity, string $unit, float $limit, string $limit_unit): ?bool
    {
        $a = self::KINDS[strtolower(trim(self::SYNONYMS[strtolower(trim($unit))] ?? $unit))] ?? null;
        $b = self::KINDS[strtolower(trim(self::SYNONYMS[strtolower(trim($limit_unit))] ?? $limit_unit))] ?? null;
        if (!$a || !$b || $a[0] !== $b[0]) {
            return null;
        }
        return $quantity * $a[1] <= $limit * $b[1] + 1e-9;
    }

    /**
     * An amount in grams: a weight is converted, and a tin, an "each", a spoon of this ingredient uses what one of it weighs ( ingredient_weights )
     *
     * @param      array  $weights  unit => grams for one of that unit, for this ingredient ( '' is "each" )
     *
     * @return     float|null  null when it is not a weight and this ingredient has no weight for the unit
     */
    public static function grams(float $quantity, string $unit, array $weights = []): ?float
    {
        $unit = strtolower(trim(self::SYNONYMS[strtolower(trim($unit))] ?? $unit));
        if (isset(self::KINDS[$unit]) && self::KINDS[$unit][0] === 'mass') {
            return $quantity * self::KINDS[$unit][1];
        }
        return isset($weights[$unit]) ? $quantity * (float) $weights[$unit] : null;
    }

    /**
     * How many grams one of a mass unit is ( g: 1, kg: 1000 ), or null for a unit that is not a weight
     */
    public static function massSize(string $unit): ?float
    {
        $k = self::KINDS[strtolower(trim(self::SYNONYMS[strtolower(trim($unit))] ?? $unit))] ?? null;
        return $k && $k[0] === 'mass' ? (float) $k[1] : null;
    }

    /**
     * The units an amount in $unit can be compared with, each with how many of $unit it is ( for SQL that does the same comparison in the database )
     *
     * @return     array  unit => multiplier into $unit ( g => 1, kg => 1000 ); empty when $unit has no size
     */
    public static function comparable(string $unit): array
    {
        $kind = self::KINDS[strtolower(trim(self::SYNONYMS[strtolower(trim($unit))] ?? $unit))] ?? null;
        if (!$kind) {
            return [];
        }
        $out = [];
        foreach (self::KINDS as $name => [$k, $size]) {
            if ($k === $kind[0]) {
                $out[$name] = $size / $kind[1];   // 1 of $name is this many of $unit
            }
        }
        return $out;
    }

    /** Things you buy whole: a list rounds them up ( 1.25 tins is 2 tins, 3.75 avocados is 4 ) */
    private const WHOLE = ['', 'tin', 'bunch', 'clove', 'slice'];

    /**
     * A quantity for people to read: 1500 g is 1.5 kg. Things bought whole round up to a whole one, weights and
     * volumes round up to the next gram or millilitre, the rest keep up to two decimals.
     *
     * @param      float   $quantity  The quantity in its base unit
     * @param      string  $unit      The base unit
     *
     * @return     string  eg "1.5 kg", "2 tin", "300 g"
     */
    public static function display(float $quantity, string $unit): string
    {
        if (in_array($unit, self::WHOLE, true) || $unit === 'g' || $unit === 'ml') {
            // a tiny excess from the scaling ( 250.0000001 g ) must not tip it up a whole unit
            $quantity = ceil(round($quantity, 3));
        }

        if ($unit === 'g' && $quantity >= 1000) {
            [$quantity, $unit] = [$quantity / 1000, 'kg'];
        } elseif ($unit === 'ml' && $quantity >= 1000) {
            [$quantity, $unit] = [$quantity / 1000, 'l'];
        }

        $number = rtrim(rtrim(number_format(round($quantity, 2), 2, '.', ''), '0'), '.');

        return trim($number . ' ' . $unit);
    }

    /**
     * An amount to COOK with, not to buy: kept close to what the recipe says, in the fractions a cook uses.
     * ( A shopping list rounds up to whole things; a recipe does not: it needs 1 and a quarter tins, you buy 2. )
     *
     * Weights and volumes go to the nearest 5 once they are 50 or more, spoons and counts to the nearest quarter.
     *
     * @param      float   $quantity  amount, in the unit given
     * @param      string  $unit      as stored
     * @param      bool    $whole     an ingredient that cannot be split: rounds up to a whole one
     *
     * @return     string  eg "1\u{00BD} tin", "65 g", "\u{00BE} tsp", "1\u{00BC}" ( a plain count )
     */
    public static function scaled(float $quantity, string $unit, bool $whole = false): string
    {
        [$quantity, $unit] = self::normalise($quantity, $unit);

        // a thing that cannot be used in part ( a tortilla ) rounds UP: you cannot cook 1 and a quarter of them
        if ($whole && $unit !== 'g' && $unit !== 'ml') {
            return trim(max(1, (int) ceil(round($quantity, 3))) . ' ' . $unit);
        }

        if ($unit === 'g' || $unit === 'ml') {
            $quantity = $quantity >= 50 ? round($quantity / 5) * 5 : round($quantity);
            return self::display(max(1.0, $quantity), $unit);
        }

        $quarters = max(1, (int) round($quantity * 4));
        $whole = intdiv($quarters, 4);
        $fraction = [0 => '', 1 => "\u{00BC}", 2 => "\u{00BD}", 3 => "\u{00BE}"][$quarters % 4];
        return trim(($whole > 0 ? $whole : '') . $fraction . ' ' . $unit);
    }
}
