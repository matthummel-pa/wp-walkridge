<?php

defined('ABSPATH') || exit;

/**
 * Tools → Field Map. The pin editor.
 */
final class WRFM_Admin
{
    public static function register_menu(): void
    {
        $hook = add_management_page(
            __('Field Map', 'wr-field-map'),
            __('Field Map', 'wr-field-map'),
            'manage_options',
            'wr-field-map',
            [self::class, 'render_page']
        );

        add_action('admin_enqueue_scripts', function (string $current) use ($hook): void {
            if ($current === $hook) {
                self::enqueue_assets();
            }
        });
    }

    /** @param  array<int|string, string>  $links */
    public static function action_links(array $links): array
    {
        array_unshift($links, sprintf('<a href="%s">%s</a>', esc_url(admin_url('tools.php?page=wr-field-map')), esc_html__('Edit map', 'wr-field-map')));

        return $links;
    }

    private static function enqueue_assets(): void
    {
        WRFM_Plugin::register_leaflet();
        wp_enqueue_style('wrfm-admin', WRFM_URL.'assets/field-map-admin.css', ['wrfm-leaflet'], WRFM_VERSION);
        wp_enqueue_script('wrfm-admin', WRFM_URL.'assets/field-map-admin.js', ['wrfm-leaflet', 'wp-i18n', 'wp-api-fetch'], WRFM_VERSION, ['in_footer' => true]);
        wp_set_script_translations('wrfm-admin', 'wr-field-map');
        wp_add_inline_script('wrfm-admin', 'window.wrfmAdmin = '.wp_json_encode([
            'places' => WRFM_Store::places(),
            'view' => WRFM_Store::view(),
            'sample' => WRFM_Store::sample_places(),
            'max' => WRFM_Store::MAX_PLACES,
            'tiles' => WRFM_Plugin::tiles(false)['map'],
        ], JSON_HEX_TAG | JSON_HEX_AMP).';', 'before');
    }

    /** Pages a pin can link to: tours first, then the other pages. */
    private static function link_choices(): array
    {
        $args = ['post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC'];
        $choices = [];
        foreach (array_merge(post_type_exists('product') ? get_posts(['post_type' => 'product'] + $args) : [], get_posts(['post_type' => 'page'] + $args)) as $post) {
            $choices[(string) get_permalink($post)] = get_the_title($post);
        }

        return $choices;
    }

    public static function render_page(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to edit the map.', 'wr-field-map'));
        }

        $s = WRFM_Store::settings();
        ?>
        <div class="wrap wrfm-admin">
          <h1><?php esc_html_e('Field Map', 'wr-field-map'); ?></h1>
          <p>
            <?php
            printf(
                /* translators: %s: shortcode */
                esc_html__('Add a pin for each stop, then show the map on any page with %s. Nothing changes on your site until you save.', 'wr-field-map'),
                '<code>[wr_field_map]</code>'
            );
        ?>
          </p>
          <noscript><div class="notice notice-error"><p><?php esc_html_e('The map editor needs JavaScript.', 'wr-field-map'); ?></p></div></noscript>

          <form id="wrfm-form">
            <div class="wrfm-admin__bar">
              <button type="submit" class="button button-primary" id="wrfm-save"><?php esc_html_e('Save map', 'wr-field-map'); ?></button>
              <span id="wrfm-status" role="status"></span>
            </div>

            <div class="wrfm-admin__grid">
              <section aria-labelledby="wrfm-h-map">
                <h2 id="wrfm-h-map" class="screen-reader-text"><?php esc_html_e('Map', 'wr-field-map'); ?></h2>
                <div class="wrfm-admin__find">
                  <label for="wrfm-address"><?php esc_html_e('Find an address or place', 'wr-field-map'); ?></label>
                  <input type="search" id="wrfm-address" class="regular-text" autocomplete="off">
                  <button type="button" class="button" id="wrfm-find"><?php esc_html_e('Find', 'wr-field-map'); ?></button>
                  <button type="button" class="button" id="wrfm-add"><?php esc_html_e('Add pin at map center', 'wr-field-map'); ?></button>
                </div>
                <div id="wrfm-map" role="region" aria-label="<?php esc_attr_e('Map editor', 'wr-field-map'); ?>"></div>
                <p class="description"><?php esc_html_e('Drag a pin to move it, or type its latitude and longitude. Address search is by OpenStreetMap’s Nominatim service.', 'wr-field-map'); ?></p>
                <fieldset>
                  <legend><strong><?php esc_html_e('When the page opens, show', 'wr-field-map'); ?></strong></legend>
                  <label><input type="radio" name="view" value="fit"> <?php esc_html_e('All pins (recommended)', 'wr-field-map'); ?></label><br>
                  <label><input type="radio" name="view" value="current"> <?php esc_html_e('The area the map above shows when I save', 'wr-field-map'); ?></label>
                </fieldset>
              </section>

              <section aria-labelledby="wrfm-h-pins">
                <h2 id="wrfm-h-pins"><?php esc_html_e('Pins', 'wr-field-map'); ?> (<span id="wrfm-count">0</span>)</h2>
                <p id="wrfm-none"><?php esc_html_e('No pins yet. Find your first stop on the map, then choose “Add pin at map center”.', 'wr-field-map'); ?></p>
                <ol id="wrfm-pins"></ol>

                <fieldset id="wrfm-edit" hidden>
                  <legend><h3><?php esc_html_e('Edit pin', 'wr-field-map'); ?></h3></legend>
                  <p><label for="wrfm-title"><?php esc_html_e('Name (required)', 'wr-field-map'); ?></label>
                    <input type="text" id="wrfm-title" data-field="title" class="widefat" maxlength="120"></p>
                  <p><label for="wrfm-blurb"><?php esc_html_e('Short description', 'wr-field-map'); ?></label>
                    <textarea id="wrfm-blurb" data-field="blurb" class="widefat" rows="3"></textarea></p>
                  <p><label for="wrfm-category"><?php esc_html_e('Category', 'wr-field-map'); ?></label>
                    <input type="text" id="wrfm-category" data-field="category" class="widefat" maxlength="40" list="wrfm-categories" aria-describedby="wrfm-category-help">
                    <datalist id="wrfm-categories"></datalist>
                    <span class="description" id="wrfm-category-help"><?php esc_html_e('Your own words, such as “Meeting point” or “Parking”. Each category gets its own color and guests can filter by it.', 'wr-field-map'); ?></span></p>
                  <p><label for="wrfm-link"><?php esc_html_e('Link', 'wr-field-map'); ?></label>
                    <input type="text" id="wrfm-link" data-field="link" class="widefat" list="wrfm-links" inputmode="url" aria-describedby="wrfm-link-help">
                    <datalist id="wrfm-links">
                      <?php foreach (self::link_choices() as $url => $label) { ?>
                        <option value="<?php echo esc_attr($url); ?>"><?php echo esc_html($label); ?></option>
                      <?php } ?>
                    </datalist>
                    <span class="description" id="wrfm-link-help"><?php esc_html_e('Optional. Start typing to pick one of your tours or pages.', 'wr-field-map'); ?></span></p>
                  <p><label for="wrfm-linkLabel"><?php esc_html_e('Link text', 'wr-field-map'); ?></label>
                    <input type="text" id="wrfm-linkLabel" data-field="linkLabel" class="widefat" maxlength="80" placeholder="<?php esc_attr_e('See details', 'wr-field-map'); ?>"></p>
                  <div class="wrfm-admin__pair">
                    <p><label for="wrfm-lat"><?php esc_html_e('Latitude', 'wr-field-map'); ?></label>
                      <input type="number" id="wrfm-lat" data-field="lat" step="any" min="-90" max="90"></p>
                    <p><label for="wrfm-lng"><?php esc_html_e('Longitude', 'wr-field-map'); ?></label>
                      <input type="number" id="wrfm-lng" data-field="lng" step="any" min="-180" max="180"></p>
                  </div>
                  <p><label><input type="checkbox" data-field="visible"> <?php esc_html_e('Show this pin to visitors', 'wr-field-map'); ?></label></p>
                  <p><button type="button" class="button button-link-delete" id="wrfm-delete"><?php esc_html_e('Delete this pin', 'wr-field-map'); ?></button></p>
                </fieldset>
              </section>
            </div>

            <h2><?php esc_html_e('Map settings', 'wr-field-map'); ?></h2>
            <table class="form-table" role="presentation">
              <tr><th scope="row"><label for="wrfm-heading"><?php esc_html_e('Heading', 'wr-field-map'); ?></label></th>
                <td><input type="text" id="wrfm-heading" data-setting="heading" class="regular-text" value="<?php echo esc_attr($s['heading']); ?>"></td></tr>
              <tr><th scope="row"><label for="wrfm-intro"><?php esc_html_e('Intro text', 'wr-field-map'); ?></label></th>
                <td><textarea id="wrfm-intro" data-setting="intro" class="large-text" rows="2"><?php echo esc_textarea($s['intro']); ?></textarea></td></tr>
              <tr><th scope="row"><?php esc_html_e('Options', 'wr-field-map'); ?></th>
                <td><fieldset><legend class="screen-reader-text"><?php esc_html_e('Options', 'wr-field-map'); ?></legend>
                  <label><input type="checkbox" data-setting="stops" <?php checked($s['stops']); ?>> <?php esc_html_e('Let guests build and print their own list of stops', 'wr-field-map'); ?></label><br>
                  <label><input type="checkbox" data-setting="satellite" <?php checked($s['satellite']); ?>> <?php esc_html_e('Offer a satellite view (images from Esri; check that their terms fit your site)', 'wr-field-map'); ?></label><br>
                  <label><input type="checkbox" data-setting="monuments" <?php checked($s['monuments']); ?>> <?php esc_html_e('Gettysburg only: show battlefield monuments', 'wr-field-map'); ?></label>
                </fieldset></td></tr>
              <tr><th scope="row"><label for="wrfm-contact"><?php esc_html_e('Contact line for printed lists', 'wr-field-map'); ?></label></th>
                <td><input type="text" id="wrfm-contact" data-setting="contact" class="regular-text" value="<?php echo esc_attr($s['contact']); ?>" placeholder="<?php esc_attr_e('Phone, email or address', 'wr-field-map'); ?>"></td></tr>
              <tr><th scope="row"><?php esc_html_e('Copy or start over', 'wr-field-map'); ?></th>
                <td>
                  <button type="button" class="button" id="wrfm-export"><?php esc_html_e('Export pins', 'wr-field-map'); ?></button>
                  <label class="button" for="wrfm-import"><?php esc_html_e('Import pins', 'wr-field-map'); ?></label>
                  <input type="file" id="wrfm-import" class="screen-reader-text" accept=".json,application/json">
                  <button type="button" class="button" id="wrfm-sample"><?php esc_html_e('Load Gettysburg sample', 'wr-field-map'); ?></button>
                  <p class="description"><?php esc_html_e('Import and sample replace the pins above. Your live map stays the same until you save.', 'wr-field-map'); ?></p>
                </td></tr>
            </table>
          </form>
        </div>
        <?php
    }
}
