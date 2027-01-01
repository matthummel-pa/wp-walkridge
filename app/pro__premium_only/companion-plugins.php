<?php

/**
 * Appearance → Pro Plugins.
 *
 * Bookings and Field Map stay real plugins, so a buyer's bookings and settings
 * survive a theme switch. The Pro zip carries each one as a zip next to this file
 * (bin/build-theme-zip.sh writes plugins/*.zip and plugins/manifest.json). This
 * screen installs, updates and activates them with the WordPress plugin upgrader.
 */

namespace App;

defined('ABSPATH') || exit;

const WR_PRO_PLUGINS_PAGE = 'wr-pro-plugins';

/**
 * The two companion plugins and the versions bundled in this zip.
 *
 * @return array<string, array{name: string, description: string, file: string, zip: string, version: string, needs_woo: bool}>
 */
function wr_pro_plugins(): array
{
    $dir = __DIR__.'/plugins';
    $manifest = is_readable($dir.'/manifest.json')
        ? json_decode((string) file_get_contents($dir.'/manifest.json'), true) // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file in this theme
        : [];
    $manifest = is_array($manifest) ? $manifest : [];

    $plugins = [
        'walkridge-bookings' => [
            'name' => __('Walkridge Bookings', 'walkridge'),
            'description' => __('Date and time slots, party-size pricing and seat limits for WooCommerce tours.', 'walkridge'),
            'needs_woo' => true,
        ],
        'walkridge-field-map' => [
            'name' => __('Walkridge Field Map', 'walkridge'),
            'description' => __('Interactive map of your stops, with a pin editor, a list guests can search and a printable route.', 'walkridge'),
            'needs_woo' => false,
        ],
    ];

    foreach ($plugins as $slug => $plugin) {
        $plugins[$slug] = $plugin + [
            'file' => $slug.'/'.$slug.'.php',
            'zip' => $dir.'/'.$slug.'.zip',
            'version' => (string) ($manifest[$slug] ?? ''),
        ];
    }

    return $plugins;
}

/** Installed version, or an empty string when the plugin is not installed. */
function wr_pro_plugin_installed_version(string $file): string
{
    if (! function_exists('get_plugins')) {
        require_once ABSPATH.'wp-admin/includes/plugin.php';
    }

    return (string) (get_plugins()[$file]['Version'] ?? '');
}

add_action('admin_menu', function (): void {
    add_theme_page(
        __('Walkridge Pro Plugins', 'walkridge'),
        __('Pro Plugins', 'walkridge'),
        'install_plugins',
        WR_PRO_PLUGINS_PAGE,
        __NAMESPACE__.'\\wr_render_pro_plugins_page'
    );
});

function wr_render_pro_plugins_page(): void
{
    if (! current_user_can('install_plugins')) {
        wp_die(esc_html__('You do not have permission to install plugins.', 'walkridge'));
    }

    $notices = [
        'done' => ['success', __('Plugin installed and activated.', 'walkridge')],
        'missing' => ['error', __('That plugin is not bundled in this copy of the theme. Download Walkridge Pro again from your account.', 'walkridge')],
        'woo' => ['error', __('Install and activate WooCommerce first. Walkridge Bookings needs it.', 'walkridge')],
        'failed' => ['error', __('WordPress could not install the plugin. Check that wp-content/plugins is writable, then try again.', 'walkridge')],
        'activate' => ['error', __('The plugin is installed but could not be activated. Try activating it from the Plugins screen.', 'walkridge')],
    ];
    $status = isset($_GET['wr_pro']) ? sanitize_key(wp_unslash((string) $_GET['wr_pro'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag

    echo '<div class="wrap">';
    echo '<h1>'.esc_html__('Walkridge Pro Plugins', 'walkridge').'</h1>';
    echo '<p>'.esc_html__('These two plugins come with Walkridge Pro. They keep working, with your data, if you change themes.', 'walkridge').'</p>';

    if (isset($notices[$status])) {
        echo '<div class="notice notice-'.esc_attr($notices[$status][0]).'" role="'.($notices[$status][0] === 'error' ? 'alert' : 'status').'"><p>'.esc_html($notices[$status][1]).'</p></div>';
    }

    echo '<table class="widefat striped" style="max-width:960px"><caption class="screen-reader-text">'.esc_html__('Plugins included with Walkridge Pro', 'walkridge').'</caption>';
    echo '<thead><tr><th scope="col">'.esc_html__('Plugin', 'walkridge').'</th><th scope="col">'.esc_html__('Installed', 'walkridge').'</th><th scope="col">'.esc_html__('Included', 'walkridge').'</th><th scope="col">'.esc_html__('Action', 'walkridge').'</th></tr></thead><tbody>';

    foreach (wr_pro_plugins() as $slug => $plugin) {
        $installed = wr_pro_plugin_installed_version($plugin['file']);
        $active = $installed !== '' && is_plugin_active($plugin['file']);
        $newer = $installed !== '' && $plugin['version'] !== '' && version_compare($plugin['version'], $installed, '>');

        $label = '';
        if ($installed === '') {
            /* translators: %s: plugin name */
            $label = __('Install and activate %s', 'walkridge');
        } elseif ($newer) {
            /* translators: %s: plugin name */
            $label = __('Update %s', 'walkridge');
        } elseif (! $active) {
            /* translators: %s: plugin name */
            $label = __('Activate %s', 'walkridge');
        }

        echo '<tr><th scope="row"><strong>'.esc_html($plugin['name']).'</strong><p class="description">'.esc_html($plugin['description']).'</p></th>';
        echo '<td>'.esc_html($installed !== '' ? $installed : __('Not installed', 'walkridge')).'</td>';
        echo '<td>'.esc_html($plugin['version'] !== '' ? $plugin['version'] : __('Not in this copy', 'walkridge')).'</td><td>';

        if ($label === '') {
            echo esc_html__('Active', 'walkridge');
        } else {
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            echo '<input type="hidden" name="action" value="wr_pro_plugin">';
            echo '<input type="hidden" name="plugin" value="'.esc_attr($slug).'">';
            wp_nonce_field('wr_pro_plugin_'.$slug);
            echo '<button type="submit" class="button button-primary">'.esc_html(sprintf($label, $plugin['name'])).'</button></form>';
        }

        echo '</td></tr>';
    }

    echo '</tbody></table></div>';
}

/** Redirect back to the Pro Plugins screen with a status flag. */
function wr_pro_plugins_redirect(string $status): never
{
    wp_safe_redirect(add_query_arg(['page' => WR_PRO_PLUGINS_PAGE, 'wr_pro' => $status], admin_url('themes.php')));
    exit;
}

add_action('admin_post_wr_pro_plugin', function (): void {
    $slug = isset($_POST['plugin']) ? sanitize_key(wp_unslash((string) $_POST['plugin'])) : '';
    check_admin_referer('wr_pro_plugin_'.$slug);

    if (! current_user_can('install_plugins') || ! current_user_can('activate_plugins')) {
        wp_die(esc_html__('You do not have permission to install plugins.', 'walkridge'), '', ['response' => 403]);
    }

    $plugin = wr_pro_plugins()[$slug] ?? null;
    if ($plugin === null) {
        wr_pro_plugins_redirect('missing');
    }
    if ($plugin['needs_woo'] && ! class_exists('WooCommerce')) {
        wr_pro_plugins_redirect('woo');
    }

    $installed = wr_pro_plugin_installed_version($plugin['file']);
    $needsFiles = $installed === ''
        || ($plugin['version'] !== '' && version_compare($plugin['version'], $installed, '>'));

    if ($needsFiles) {
        if (! is_readable($plugin['zip'])) {
            wr_pro_plugins_redirect('missing');
        }

        require_once ABSPATH.'wp-admin/includes/file.php';
        require_once ABSPATH.'wp-admin/includes/misc.php';
        require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';

        // overwrite_package lets the same path install and update.
        $upgrader = new \Plugin_Upgrader(new \Automatic_Upgrader_Skin);
        $result = $upgrader->install($plugin['zip'], ['overwrite_package' => true]);
        if ($result !== true) {
            wr_pro_plugins_redirect('failed');
        }
        wp_clean_plugins_cache();
    }

    if (! is_plugin_active($plugin['file']) && is_wp_error(activate_plugin($plugin['file']))) {
        wr_pro_plugins_redirect('activate');
    }

    wr_pro_plugins_redirect('done');
});
