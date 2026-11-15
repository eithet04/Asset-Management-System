<?php

namespace App\Support;

use App\Models\Category;

/**
 * Picks an icon for an asset from its category's code or name.
 * Categories have no icon field, so we match on common words; anything
 * unknown gets the general "assets" box icon.
 */
class AssetIcon
{
    /** Keyword (lower case) => icon name. Checked in order, first match wins. */
    private const KEYWORDS = [
        'laptop' => 'laptop',
        'notebook' => 'laptop',
        'tablet' => 'tablet',
        'ipad' => 'tablet',
        'phone' => 'phone',
        'mobile' => 'phone',
        'monitor' => 'monitor',
        'display' => 'monitor',
        'screen' => 'monitor',
        'desktop' => 'desktop',
        'computer' => 'desktop',
        'pc' => 'desktop',
        'printer' => 'printer',
        'scanner' => 'printer',
        'server' => 'server',
        'network' => 'server',
        'router' => 'server',
        'switch' => 'server',
        'camera' => 'camera',
        'projector' => 'projector',
        'headset' => 'headset',
        'headphone' => 'headset',
        'furniture' => 'furniture',
        'chair' => 'furniture',
        'desk' => 'furniture',
        'table' => 'furniture',
        'vehicle' => 'vehicle',
        'car' => 'vehicle',
        'van' => 'vehicle',
        'truck' => 'vehicle',
    ];

    public static function for(?Category $category): string
    {
        if (! $category) {
            return 'assets';
        }

        return self::forText($category->code.' '.$category->name);
    }

    public static function forText(?string $text): string
    {
        $words = preg_split('/[^a-z0-9]+/', strtolower((string) $text), -1, PREG_SPLIT_NO_EMPTY);

        foreach (self::KEYWORDS as $keyword => $icon) {
            foreach ($words as $word) {
                if ($word === $keyword || $word === $keyword.'s' || $word === $keyword.'es') {
                    return $icon;
                }
            }
        }

        return 'assets';
    }
}
