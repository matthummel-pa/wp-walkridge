<?php
/**
 * [wr_field_map] output. The list is real HTML, so it works before the map loads,
 * without JavaScript, and for search engines.
 *
 * @var string $id
 * @var string $height
 * @var string $class
 * @var bool $show_heading
 * @var bool $show_list
 * @var array<string, mixed> $settings
 * @var list<array<string, mixed>> $places
 * @var array<string, float>|null $view
 */
defined('ABSPATH') || exit;

$categories = array_values(array_unique(array_filter(array_column($places, 'category'))));
$color = fn (string $category): int => ((int) array_search($category, $categories, true)) % 6;
$map_label = $settings['heading'] !== '' ? $settings['heading'] : __('Map of our stops', 'wr-field-map');
$stops = $settings['stops'] && $show_list;
$data = [
    'places' => array_map(fn ($p) => array_diff_key($p, ['visible' => 1]) + ['color' => $color($p['category'])], $places),
    'view' => $view,
    'tiles' => self::tiles($settings['satellite']),
    'monuments' => $settings['monuments'] ? rest_url('wr-field-map/v1/monuments') : '',
    'stops' => $stops,
    'site' => wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES),
    'contact' => $settings['contact'],
];
?>
<div class="wrfm <?php echo esc_attr($class); ?>" id="<?php echo esc_attr($id); ?>" data-wrfm style="--wrfm-height:<?php echo esc_attr($height); ?>">
  <?php if ($show_heading && ($settings['heading'] !== '' || $settings['intro'] !== '')) { ?>
    <div class="wrfm__head">
      <?php if ($settings['heading'] !== '') { ?>
        <h2><?php echo esc_html($settings['heading']); ?></h2>
      <?php } ?>
      <?php if ($settings['intro'] !== '') { ?>
        <p><?php echo wp_kses(nl2br(esc_html($settings['intro'])), ['br' => []]); ?></p>
      <?php } ?>
    </div>
  <?php } ?>

  <div class="wrfm__grid<?php echo $show_list ? '' : ' wrfm__grid--map'; ?>">
    <div class="wrfm__map-wrap">
      <div class="wrfm__map" data-wrfm-map role="region" aria-label="<?php echo esc_attr($map_label); ?>"></div>
      <noscript><p class="wrfm__note"><?php esc_html_e('Turn on JavaScript to see the map.', 'wr-field-map'); ?></p></noscript>
    </div>

    <?php if ($show_list) { ?>
      <div class="wrfm__side">
        <div class="wrfm__tools" data-wrfm-tools hidden>
          <?php if (count($places) > 5 || $settings['monuments']) { ?>
            <p>
              <label for="<?php echo esc_attr($id); ?>-search"><?php esc_html_e('Find a place', 'wr-field-map'); ?></label>
              <input id="<?php echo esc_attr($id); ?>-search" type="search" autocomplete="off" data-wrfm-search>
            </p>
          <?php } ?>
          <?php if (count($categories) > 1) { ?>
            <p>
              <label for="<?php echo esc_attr($id); ?>-cat"><?php esc_html_e('Show', 'wr-field-map'); ?></label>
              <select id="<?php echo esc_attr($id); ?>-cat" data-wrfm-cat>
                <option value=""><?php esc_html_e('All places', 'wr-field-map'); ?></option>
                <?php foreach ($categories as $category) { ?>
                  <option><?php echo esc_html($category); ?></option>
                <?php } ?>
              </select>
            </p>
          <?php } ?>
        </div>

        <div class="wrfm__scroll" role="region" tabindex="0" aria-label="<?php esc_attr_e('List of places', 'wr-field-map'); ?>">
          <ol class="wrfm__list" data-wrfm-list>
            <?php foreach ($places as $i => $p) { ?>
              <li data-id="<?php echo esc_attr($p['id']); ?>">
                <span class="wrfm__num wrfm-c<?php echo esc_attr((string) $color($p['category'])); ?>" aria-hidden="true"><?php echo esc_html((string) ($i + 1)); ?></span>
                <div>
                  <h3><button type="button" class="wrfm__pick" data-wrfm-pick><?php echo esc_html($p['title']); ?></button></h3>
                  <?php if ($p['category'] !== '') { ?>
                    <span class="wrfm__cat"><?php echo esc_html($p['category']); ?></span>
                  <?php } ?>
                  <?php if ($p['blurb'] !== '') { ?>
                    <p><?php echo wp_kses(nl2br(esc_html($p['blurb'])), ['br' => []]); ?></p>
                  <?php } ?>
                  <?php if ($p['link'] !== '') { ?>
                    <a href="<?php echo esc_url($p['link']); ?>"><?php echo esc_html($p['linkLabel'] !== '' ? $p['linkLabel'] : __('See details', 'wr-field-map')); ?><span class="screen-reader-text">: <?php echo esc_html($p['title']); ?></span></a>
                  <?php } ?>
                </div>
              </li>
            <?php } ?>
          </ol>
        </div>

        <?php if ($stops) { ?>
          <section class="wrfm__stops" data-wrfm-stops aria-labelledby="<?php echo esc_attr($id); ?>-stops" hidden>
            <h3 id="<?php echo esc_attr($id); ?>-stops"><?php esc_html_e('My stops', 'wr-field-map'); ?> (<span data-wrfm-stop-count>0</span>)</h3>
            <ol data-wrfm-stop-list></ol>
            <p class="wrfm__actions">
              <a class="wrfm__btn" data-wrfm-route href="https://www.google.com/maps" target="_blank" rel="noopener"><?php esc_html_e('Open route in Google Maps', 'wr-field-map'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'wr-field-map'); ?></span></a>
              <button type="button" class="wrfm__btn wrfm__btn--quiet" data-wrfm-print><?php esc_html_e('Print or save as PDF', 'wr-field-map'); ?></button>
            </p>
          </section>
        <?php } ?>
        <p class="wrfm__note" role="status" data-wrfm-status></p>
      </div>
    <?php } ?>
  </div>
  <script type="application/json" data-wrfm-data><?php echo wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
</div>
