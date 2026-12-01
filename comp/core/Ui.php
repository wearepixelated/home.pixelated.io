<?php

/*------------------------------------------------------------------------------

 * @Author:  Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:    2026-11-27 21:30:00
 * @File:    /srv/http/pixelated/home.pixelated.io/comp/core/Ui.php
 * @Project: home.pixelated.io

------------------------------------------------------------------------------*/

namespace homeadmin\core;

use homeadmin\models\Diet;
use homeadmin\models\PersonPhoto;
use homeadmin\models\Recipe;
use homeadmin\models\RecipePhoto;

/**
 * The small pieces every page draws the same way: icons, a person's badge, a dish's picture.
 * One place, so a change ( a new icon, a photo in the badge ) reaches every page.
 */
final class Ui
{
    private const ICONS = [
        'today' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="3.5"/>',
        'planner' => '<rect x="3" y="4.5" width="18" height="16" rx="3"/><path d="M3 10h18M8 2.5v4M16 2.5v4"/>',
        'shopping' => '<path d="M3.5 9h17l-1.7 9.6a2 2 0 0 1-2 1.7H7.2a2 2 0 0 1-2-1.7L3.5 9zM8 9l3-5.5M16 9l-3-5.5"/>',
        'recipes' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15zM4 20.5A2.5 2.5 0 0 0 6.5 23H20"/>',
        'away' => '<rect x="3" y="7.5" width="18" height="13" rx="3"/><path d="M9 7.5V4h6v3.5"/>',
        'people' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c2 .6 3.2 2.2 3.5 5.2"/>',
        'lockShut' => '<rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'lockOpen' => '<rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 7.5-2"/>',
        'heart' => '<path d="M12 20.5s-8-4.9-8-11A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8 2.5c0 6.1-8 11-8 11z"/>',
        'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'chevronLeft' => '<path d="M14.5 5.5L8 12l6.5 6.5"/>',
        'chevronRight' => '<path d="M9.5 5.5L16 12l-6.5 6.5"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'checkCircle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 9.5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'theme' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
        'alert' => '<path d="M12 3.5l9.5 16.5h-19L12 3.5zM12 10v4.5M12 17.5v.01"/>',
        'more' => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
        'dice' => '<rect x="3.5" y="3.5" width="17" height="17" rx="4"/><circle cx="8.5" cy="8.5" r="1"/><circle cx="15.5" cy="15.5" r="1"/><circle cx="12" cy="12" r="1"/>',
        'edit' => '<path d="M4 20h4.2L19.4 8.8a2.4 2.4 0 0 0-3.4-3.4L4.8 16.6 4 20zM14.5 7l3.5 3.5"/>',
        'camera' => '<path d="M4 8h3l1.5-2.5h7L17 8h3a1.5 1.5 0 0 1 1.5 1.5v9A1.5 1.5 0 0 1 20 20H4a1.5 1.5 0 0 1-1.5-1.5v-9A1.5 1.5 0 0 1 4 8z"/><circle cx="12" cy="13.5" r="3.5"/>',
    ];

    /** The hues a dish's plate takes when it has no photo, picked from its id so it never changes */
    private const PLATE_HUES = [18, 38, 92, 150, 335, 275];

    public static function e(mixed $value): string
    {
        return Tools::e($value);
    }

    /**
     * The hidden CSRF input for a form. Every POST form on every page uses this one.
     */
    public static function csrf(): string
    {
        return Application::$app->controller->csrfField();
    }

    public static function icon(string $name, string $class = ''): string
    {
        return '<svg class="icon' . ($class !== '' ? ' ' . self::e($class) : '') . '" viewBox="0 0 24 24" aria-hidden="true">' . (self::ICONS[$name] ?? '') . '</svg>';
    }

    /**
     * Previous and next arrows for a paged range ( a week ): two round links, the same everywhere they are used
     *
     * @param      string  $previous  where the previous one is
     * @param      string  $next      where the next one is
     * @param      string  $noun      what is being stepped through, for the screen reader ( "week" )
     */
    public static function stepper(string $previous, string $next, string $noun = 'week'): string
    {
        return '<span class="stepper">'
            . '<a class="round step step-prev" href="' . self::e($previous) . '" aria-label="Previous ' . self::e($noun) . '" rel="prev">' . self::icon('chevronLeft') . '</a>'
            . '<a class="round step step-next" href="' . self::e($next) . '" aria-label="Next ' . self::e($noun) . '" rel="next">' . self::icon('chevronRight') . '</a>'
            . '</span>';
    }

    /** Which pips each face of the die has, by name ( top / middle / bottom, left / centre / right ) */
    private const DIE_FACES = [
        1 => ['c'],
        2 => ['tl', 'br'],
        3 => ['tl', 'c', 'br'],
        4 => ['tl', 'tr', 'bl', 'br'],
        5 => ['tl', 'tr', 'c', 'bl', 'br'],
        6 => ['tl', 'tr', 'ml', 'mr', 'bl', 'br'],
    ];

    /**
     * The rolling die: a cube of six pip faces. At rest it shows one face flat; 97_home.script.js tumbles it onto another when a
     * roll button is pressed ( [data-die-roll] ). Ported from the Pathfinder die on jtcguitar.com ( pf-* classes there, die-* here ).
     */
    public static function die(int $face = 1): string
    {
        $faces = '';
        foreach (self::DIE_FACES as $n => $pips) {
            $faces .= '<span class="die-face die-face-' . $n . '">' . implode('', array_map(fn($p) => '<span class="die-pip die-pip-' . $p . '"></span>', $pips)) . '</span>';
        }
        return '<span class="die" aria-hidden="true"><span class="die-tilt"><span class="die-cube" data-face="' . $face . '">' . $faces . '</span></span></span>';
    }

    /**
     * A person as a round badge: their picture, or their initial
     *
     * @param      array  $person  row with name, hue, photo
     * @param      bool   $away    drawn dashed, for someone not eating
     */
    public static function badge(array $person, bool $away = false): string
    {
        $photo = PersonPhoto::url($person['photo'] ?? null);
        $inner = $photo
            ? '<img src="' . self::e($photo) . '" alt="" width="96" height="96">'
            : self::e(mb_strtoupper(mb_substr((string) $person['name'], 0, 1)));
        return '<span class="badge' . ($away ? ' away' : '') . ($photo ? ' has-photo' : '') . '" data-hue="' . self::e($person['hue']) . '">' . $inner . '</span>';
    }

    /**
     * A person as a small dot in their colour, or their picture when they have one: who is eating a meal, at a glance
     *
     * @param      array  $person  row with hue, photo
     * @param      bool   $away    drawn dashed and faded, for someone not eating
     */
    public static function pip(array $person, bool $away = false): string
    {
        $photo = PersonPhoto::url($person['photo'] ?? null);
        // data-tip is the hover label ( .pips .pip in _extra.scss ): who it is, and that they are away when they are
        return '<i class="pip' . ($away ? ' away' : '') . ($photo ? ' has-photo' : '') . '" data-hue="' . self::e($person['hue']) . '" data-tip="' . self::e(($person['name'] ?? '') . ($away ? ', away' : '')) . '">'
            . ($photo ? '<img src="' . self::e($photo) . '" alt="" width="48" height="48" loading="lazy" decoding="async">' : '') . '</i>';
    }

    /**
     * A dish's picture: the photo, or a plate in a colour taken from its id with the first letter
     *
     * @param      array   $recipe  row with id, name, and image ( the file name ) if it has a photo
     * @param      string  $class   extra classes
     * @param      bool    $lazy    lazy load ( for a long list )
     */
    public static function dish(array $recipe, string $class = '', bool $lazy = false): string
    {
        $hue = self::PLATE_HUES[((int) ($recipe['id'] ?? 0)) % count(self::PLATE_HUES)];
        $letter = self::e(mb_strtoupper(mb_substr(Recipe::title($recipe['name'] ?? '?'), 0, 1)));
        $photo = RecipePhoto::url($recipe['image'] ?? null);
        if ($photo) {
            return '<span class="thumb ' . self::e($class) . '" style="--h:' . $hue . '" data-letter="' . $letter . '"><img src="' . self::e($photo) . '" alt="" ' . ($lazy ? 'loading="lazy" ' : '') . 'decoding="async"></span>';
        }
        return '<span class="thumb plate ' . self::e($class) . '" style="--h:' . $hue . '"><b>' . $letter . '</b></span>';
    }

    /**
     * "Photo: who took it ( source )" under a picture. The source is only linked when it is an https address.
     */
    public static function credit(?string $credit, ?string $source): string
    {
        if (!$credit) {
            return '';
        }
        $link = ($source && str_starts_with($source, 'https://') && filter_var($source, FILTER_VALIDATE_URL))
            ? ' ( <a class="link-grow" href="' . self::e($source) . '" target="_blank" rel="noopener noreferrer">source</a> )' : '';
        return '<p class="credit">Photo: ' . self::e($credit) . $link . '</p>';
    }

    /**
     * A recipe's diet flags as small chips: only the ones it meets ( everything is vegan, which is not shown )
     *
     * @param      array  $row  anything with gluten_free, garlic_free, low_fodmap
     */
    public static function needs(array $row): string
    {
        $out = '';
        foreach (Diet::FLAGS as $key => $label) {
            // no alliums says no garlic as well, so the garlic chip would be a repeat
            if (!empty($row[$key]) && !($key === 'garlic_free' && !empty($row['allium_free']))) {
                $out .= '<span class="pill need need-' . $key . '">' . self::e($label) . '</span>';
            }
        }
        return $out !== '' ? $out : '<span class="pill need">' . self::e(Diet::ANIMAL[$row['animal'] ?? 'vegan'] ?? 'Vegan') . '</span>';
    }

    /**
     * The same as plain words: "Gluten free, garlic free"
     */
    public static function needsText(array $row): string
    {
        $words = [];
        foreach (Diet::FLAGS as $key => $label) {
            if (!empty($row[$key]) && !($key === 'garlic_free' && !empty($row['allium_free']))) {
                $words[] = $key === 'low_fodmap' ? $label : lcfirst($label);
            }
        }
        return $words ? ucfirst(implode(', ', $words)) : (Diet::ANIMAL[$row['animal'] ?? 'vegan'] ?? 'Vegan');
    }

    /**
     * "Tue 24 Nov"
     */
    public static function nice(string $date): string
    {
        return date('D j M', strtotime($date));
    }
}
