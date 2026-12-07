<?php

namespace App\Enums;

/**
 * Store colour themes. Each one swaps the primary (buttons, links) and accent (offers, prices)
 * CSS colour variables from resources/css/app.css on the shop pages.
 */
enum StoreTheme: string
{
    case Sage = 'sage';
    case Ocean = 'ocean';
    case Forest = 'forest';
    case Royal = 'royal';
    case Rose = 'rose';
    case Charcoal = 'charcoal';

    private const TERRACOTTA = ['#fdf4ee', '#fbe4d3', '#f6c6a5', '#efa06e', '#e77f45', '#d9652a', '#b94f20', '#963e1d'];

    private const GOLD = ['#fdf7ec', '#faeacb', '#f4d293', '#edb55a', '#e69b33', '#d7801c', '#b96315', '#974a15'];

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Shades 50…900 */
    public function primary(): array
    {
        return match ($this) {
            self::Sage => ['#eff6f4', '#d7e9e4', '#b0d3ca', '#82b7ab', '#5a9a8c', '#3f7e71', '#31655b', '#29524a', '#23433d', '#1e3833'],
            self::Ocean => ['#eef6fb', '#d5e9f5', '#abd2ea', '#78b4db', '#4a93c7', '#2f77ad', '#245f8f', '#1f4e75', '#1c4161', '#1a3751'],
            self::Forest => ['#f0f7ee', '#dcecd7', '#bbdab1', '#91c183', '#6aa55b', '#4e8a40', '#3d6e33', '#32582b', '#2a4725', '#243c21'],
            self::Royal => ['#f4f2fb', '#e6e1f6', '#cdc3ed', '#ad9ce0', '#8e75d0', '#7458bb', '#5f459f', '#4e3983', '#42316b', '#392b59'],
            self::Rose => ['#fcf1f3', '#f8dfe4', '#f0bfca', '#e595a7', '#d66b84', '#c24d69', '#a33b55', '#873146', '#712b3d', '#612837'],
            self::Charcoal => ['#f3f4f5', '#e3e5e8', '#c7cbd1', '#a2a9b3', '#7b8491', '#5e6774', '#4a525d', '#3d434c', '#33383f', '#2b2f35'],
        };
    }

    /** Shades 50…700 */
    public function accent(): array
    {
        return match ($this) {
            self::Royal, self::Rose => self::GOLD,
            default => self::TERRACOTTA,
        };
    }

    /** Colour shown on the picker swatch */
    public function swatch(): string
    {
        return $this->primary()[6];
    }

    /** CSS that overrides the theme variables, e.g. "--color-primary-600:#245f8f;…" */
    public function cssVariables(): string
    {
        $steps = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900];
        $css = '';
        foreach ($this->primary() as $i => $hex) {
            $css .= "--color-primary-{$steps[$i]}:{$hex};";
        }
        foreach ($this->accent() as $i => $hex) {
            $css .= "--color-accent-{$steps[$i]}:{$hex};";
        }

        return $css;
    }
}
