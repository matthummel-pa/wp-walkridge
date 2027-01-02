<?php

use App\Providers\ThemeServiceProvider;
use Roots\Acorn\Application;

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
*/

if (! file_exists($composer = __DIR__.'/vendor/autoload.php')) {
    wp_die(
        wp_kses(
            __('Error locating autoloader. Please run <code>composer install</code>.', 'walkridge'),
            ['code' => []]
        )
    );
}

require $composer;

/*
|--------------------------------------------------------------------------
| Licensing and updates (Freemius)
|--------------------------------------------------------------------------
|
| See docs/FREEMIUS.md. This repo is the Pro build. Code under
| app/pro__premium_only/ is Pro-only; Freemius strips it from the free version.
| The public key is not a secret. Never put the secret key or an API token here.
|
| To run without a license screen, define WALKRIDGE_FREEMIUS_ID as '' in
| wp-config.php. The concept demo host is off by default.
|
*/

if (! defined('WALKRIDGE_FREEMIUS_ID')) {
    define('WALKRIDGE_FREEMIUS_ID', '48940');
}

if (! function_exists('walkridge_fs')) {
    /**
     * The Freemius instance, or null when Freemius is switched off.
     *
     * @return Freemius|null
     */
    function walkridge_fs()
    {
        global $walkridge_fs;

        $isDemo = wp_parse_url(home_url(), PHP_URL_HOST) === 'walkridge.matthummel.com';
        $enabled = WALKRIDGE_FREEMIUS_ID !== '' && ! $isDemo && function_exists('fs_dynamic_init');

        // walkridge/freemius_enabled: return false to skip the license screen.
        if (! apply_filters('walkridge/freemius_enabled', $enabled)) {
            return null;
        }

        if (! isset($walkridge_fs)) {
            // Keep this array inline with literal values. The Freemius deployment
            // scanner reads it from this file and rejects constants.
            $walkridge_fs = fs_dynamic_init([
                'id' => '48940',
                'slug' => 'walkridge',
                'type' => 'theme',
                'public_key' => 'pk_99aa68440be8f3b592aace00b3750',
                // Freemius flips is_premium to false in the free version it generates.
                'is_premium' => true,
                'premium_suffix' => 'Pro',
                'has_premium_version' => true,
                'has_addons' => false,
                'has_paid_plans' => true,
                'is_org_compliant' => false,
                // Our own screen, not 'themes.php': until the site opts in, Freemius replaces
                // this menu item, and that removed every screen under Appearance.
                'menu' => [
                    'slug' => 'wr-theme-settings',
                    'parent' => ['slug' => 'themes.php'],
                    'account' => true,
                    'support' => false,
                ],
            ]);
        }

        return $walkridge_fs;
    }

    if (walkridge_fs()) {
        do_action('walkridge_fs_loaded');
    }
}

if (! function_exists('walkridge_is_pro')) {
    /**
     * Whether Pro features run on this install. The one gate for Pro code.
     *
     * Always false in the free zip, which has no Pro folder. With Freemius on, a
     * license must allow premium code. With Freemius off (dev checkout, concept
     * demo), the Pro folder alone is enough.
     */
    function walkridge_is_pro(): bool
    {
        if (! is_file(__DIR__.'/app/pro__premium_only/pro.php')) {
            return false;
        }

        $fs = walkridge_fs();

        // walkridge/is_pro: cannot turn Pro on in the free zip, which ships no Pro code.
        return (bool) apply_filters('walkridge/is_pro', $fs === null || $fs->can_use_premium_code());
    }
}

/*
|--------------------------------------------------------------------------
| Register The Bootloader
|--------------------------------------------------------------------------
*/

Application::configure()
    ->withProviders([
        ThemeServiceProvider::class,
    ])
    ->boot();

/*
|--------------------------------------------------------------------------
| Register Sage Theme Files
|--------------------------------------------------------------------------
*/

collect(['setup', 'filters', 'theme-updater', 'admin', 'customizer', 'theme-settings', 'marketplace', 'forms', 'page-fields', 'block-options', 'blocks', 'blocks-content', 'shop', 'tour-details'])
    ->each(function ($file) {
        if (! locate_template($file = "app/{$file}.php", true, true)) {
            wp_die(
                wp_kses(
                    /* translators: %s is replaced with the relative file path */
                    sprintf(__('Error locating <code>%s</code> for inclusion.', 'walkridge'), esc_html($file)),
                    ['code' => []]
                )
            );
        }
    });

/*
|--------------------------------------------------------------------------
| Walkridge Pro
|--------------------------------------------------------------------------
|
| Loaded from this theme's own folder, never from a child theme. The free
| version has no such folder.
|
*/

if (walkridge_is_pro()) {
    require_once __DIR__.'/app/pro__premium_only/pro.php';
}
