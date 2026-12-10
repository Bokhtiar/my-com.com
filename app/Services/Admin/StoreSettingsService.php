<?php

namespace App\Services\Admin;

use App\Enums\StoreTemplate;
use App\Enums\StoreTheme;
use App\Models\Store;
use App\Services\ImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * A store's own shop info (name, logo, contact, delivery charges, social links, colours).
 * Saved in stores.settings; empty values fall back to config/shop.php defaults.
 */
class StoreSettingsService
{
    /** Setting key => config('shop.*') key it replaces on the store's pages */
    public const CONFIG_KEYS = [
        'tagline' => 'shop.tagline',
        'phone' => 'shop.contact.phone',
        'email' => 'shop.contact.email',
        'address' => 'shop.contact.address',
        'delivery_inside_dhaka' => 'shop.delivery_charge.inside_dhaka',
        'delivery_outside_dhaka' => 'shop.delivery_charge.outside_dhaka',
        'facebook' => 'shop.social.facebook',
        'instagram' => 'shop.social.instagram',
        'youtube' => 'shop.social.youtube',
    ];

    public function __construct(private ImageService $images) {}

    /**
     * Saves the fields that are in $data; others stay as they are (the setup wizard sends a few at a time).
     *
     * @param  array{name?: string, theme?: string, remove_logo?: bool, logo?: UploadedFile}  $data  plus CONFIG_KEYS
     */
    public function update(Store $store, array $data): void
    {
        $settings = $store->settings ?? [];

        foreach (array_keys(self::CONFIG_KEYS) as $key) {
            if (array_key_exists($key, $data)) {
                $settings[$key] = $data[$key];
            }
        }
        if (array_key_exists('flash_sale_ends_at', $data)) {
            $settings['flash_sale_ends_at'] = filled($data['flash_sale_ends_at'])
                ? Carbon::parse($data['flash_sale_ends_at'])->toIso8601String()
                : null;
        }
        if (isset($data['template'])) {
            $settings['template'] = StoreTemplate::from($data['template'])->value;
        }
        if (isset($data['theme'])) {
            $settings['theme'] = StoreTheme::from($data['theme'])->value;
        }

        $logo = $settings['logo'] ?? null;
        if (($data['logo'] ?? null) instanceof UploadedFile) {
            $logo = $this->images->replace($logo, $data['logo'], 'logo');
        } elseif (! empty($data['remove_logo'])) {
            $this->images->delete($logo);
            $logo = null;
        }
        $settings['logo'] = $logo;

        $store->name = $data['name'] ?? $store->name;
        $store->settings = $settings;
        $store->save();
    }

    /** The owner finished (or skipped) the first-time setup */
    public function markOnboarded(Store $store): void
    {
        $store->update(['settings' => array_merge($store->settings ?? [], ['onboarded_at' => now()->toIso8601String()])]);
    }

    public function isOnboarded(Store $store): bool
    {
        return filled($store->setting('onboarded_at'));
    }

    /** Makes config('shop.*') show this store's info, so every page and service uses it */
    public function applyToConfig(Store $store): void
    {
        // Start from the defaults, so one store's values never stay for the next store
        config(['shop' => app('shop.defaults')]);

        $values = ['shop.name' => $store->name];

        foreach (self::CONFIG_KEYS as $settingKey => $configKey) {
            if (filled($store->setting($settingKey))) {
                $values[$configKey] = $store->setting($settingKey);
            }
        }

        config($values);
    }

    /** When the home page Flash Sale ends (null = no countdown set) */
    public function flashSaleEndsAt(Store $store): ?Carbon
    {
        $value = $store->setting('flash_sale_ends_at');

        return filled($value) ? Carbon::parse($value) : null;
    }

    public function theme(Store $store): StoreTheme
    {
        return StoreTheme::tryFrom((string) $store->setting('theme')) ?? StoreTheme::Sage;
    }
}
