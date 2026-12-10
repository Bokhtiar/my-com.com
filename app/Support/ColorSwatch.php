<?php

namespace App\Support;

use App\Models\Product;

/** Colour dots for product cards: option values like "Red" or "Navy Blue" → a hex colour */
class ColorSwatch
{
    private const COLORS = [
        'black' => '#1f1f1f', 'white' => '#ffffff', 'off white' => '#f5f1e8', 'cream' => '#f3ead8', 'ivory' => '#f8f4e6',
        'grey' => '#9ca3af', 'gray' => '#9ca3af', 'charcoal' => '#3f4447', 'silver' => '#c0c4c8',
        'red' => '#c62828', 'maroon' => '#7b1e2b', 'pink' => '#e8a0b4', 'rose' => '#d9768f', 'peach' => '#f4b99a',
        'orange' => '#e67e22', 'yellow' => '#f2c94c', 'mustard' => '#d4a017', 'gold' => '#c9a227',
        'green' => '#2e7d32', 'olive' => '#708238', 'mint' => '#a8dcc0', 'teal' => '#1f7a7a',
        'blue' => '#1e5bb8', 'navy' => '#1d2b4f', 'navy blue' => '#1d2b4f', 'sky blue' => '#87c4e8', 'sky' => '#87c4e8',
        'purple' => '#6b3fa0', 'lavender' => '#b9a7dc', 'brown' => '#7a4b2a', 'tan' => '#c8a27a', 'beige' => '#d9c7a7',
        'khaki' => '#b8a77a', 'camel' => '#b98a52', 'coffee' => '#5b3a29',
    ];

    public static function hex(string $name): ?string
    {
        return self::COLORS[strtolower(trim($name))] ?? null;
    }

    /**
     * Distinct values of the product's colour and size options, from its active variants.
     *
     * @return array{colors: list<string>, sizes: list<string>}
     */
    public static function optionsOf(Product $product): array
    {
        $found = ['colors' => [], 'sizes' => []];
        if (! $product->has_variants) {
            return $found;
        }

        foreach ($product->variants->where('is_active', true) as $variant) {
            foreach ((array) $variant->options as $name => $value) {
                $key = match (strtolower($name)) {
                    'color', 'colour' => 'colors',
                    'size' => 'sizes',
                    default => null,
                };
                if ($key && ! in_array($value, $found[$key], true)) {
                    $found[$key][] = $value;
                }
            }
        }

        return $found;
    }
}
