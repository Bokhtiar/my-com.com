<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Soft SVG placeholder pictures for demo and sample data (no real photos needed).
 */
class PlaceholderImageService
{
    /**
     * Writes the SVG to the public disk and returns its path.
     *
     * @param  array{0: string, 1: string}  $colors  [background, foreground]
     * @param  string  $kind  product | alt | category | banner
     */
    public function make(string $path, int $w, int $h, array $colors, string $label, string $kind = 'product'): string
    {
        [$bg, $fg] = $colors;
        $initials = e(collect(explode(' ', $label))->filter(fn ($word) => ctype_alpha($word[0] ?? ''))->take(2)->map(fn ($word) => strtoupper($word[0]))->implode(''));
        $cx = intdiv($w, 2);
        $cy = intdiv($h, 2);
        $r = intdiv($w * 26, 100);
        $font = intdiv($w * 17, 100);

        $body = match ($kind) {
            'banner' => <<<SVG
                <rect width="{$w}" height="{$h}" fill="{$bg}"/>
                <circle cx="1250" cy="300" r="260" fill="{$fg}" opacity=".35"/>
                <circle cx="1450" cy="120" r="140" fill="{$fg}" opacity=".25"/>
                <circle cx="1050" cy="520" r="120" fill="#ffffff" opacity=".35"/>
                SVG,
            'alt' => <<<SVG
                <rect width="{$w}" height="{$h}" fill="{$bg}"/>
                <rect x="160" y="160" width="480" height="480" rx="120" fill="{$fg}" opacity=".18"/>
                <text x="50%" y="52%" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif" font-size="180" font-weight="700" fill="{$fg}" opacity=".8">{$initials}</text>
                SVG,
            default => <<<SVG
                <rect width="{$w}" height="{$h}" fill="{$bg}"/>
                <circle cx="{$cx}" cy="{$cy}" r="{$r}" fill="{$fg}" opacity=".16"/>
                <text x="50%" y="52%" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif" font-size="{$font}" font-weight="700" fill="{$fg}">{$initials}</text>
                SVG,
        };

        Storage::disk('public')->put($path, "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$w}\" height=\"{$h}\" viewBox=\"0 0 {$w} {$h}\">{$body}</svg>");

        return $path;
    }
}
