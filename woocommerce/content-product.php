<?php

use App\Support\TourDetails;
use App\Support\Tours;

/**
 * Walkridge product card — WooCommerce loop template override.
 * Overrides: woocommerce/templates/content-product.php
 *
 * @see     https://woo.com/document/template-structure/
 */
defined('ABSPATH') || exit;

global $product;

if (empty($product) || ! $product->is_visible()) {
    return;
}

$details = TourDetails::class;
$facts = array_filter([
    $details::text($product, '_wr_duration'),
    $details::text($product, '_wr_capacity'),
    $details::text($product, '_wr_difficulty'),
]);
$cancel = $details::text($product, '_wr_cancel');
$rating = $details::rating($product);

$short_desc = wp_strip_all_tags($product->get_short_description());

/* Photo label: the tour's own label, then its type, then its shop category. */
$badge = $details::text($product, '_wr_kicker') ?: $details::typeLabel($details::text($product, '_wr_category'));
if ($badge === '') {
    $cats = wp_get_post_terms($product->get_id(), 'product_cat', ['fields' => 'names']);
    $badge = (! is_wp_error($cats) && ! empty($cats)) ? (string) reset($cats) : '';
}
?>
<li <?php wc_product_class('woocommerce-loop-product', $product); ?>>

  <!-- Thumbnail -->
  <div class="wr-card__thumb">
    <?php if ($product->get_image_id()) { ?>
      <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>" tabindex="-1" aria-hidden="true">
        <?php echo wp_kses_post($product->get_image('medium', [
            'class' => 'wr-card__img',
            'loading' => 'lazy',
            'alt' => $product->get_name(),
        ])); ?>
      </a>
    <?php } elseif (($photo = Tours::photo($product)) !== '') { ?>
      <img class="wr-card__img" src="<?php echo esc_url($photo); ?>" alt="" loading="lazy" width="768" height="512">
    <?php } else { ?>
      <div class="wr-card__img-placeholder" aria-hidden="true">
        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
      </div>
    <?php } ?>

    <?php if ($badge !== '') { ?>
      <span class="wr-card__badge"><?php echo esc_html($badge); ?></span>
    <?php } ?>
  </div>

  <!-- Card body -->
  <a href="<?php echo esc_url(get_permalink($product->get_id())); ?>"
     class="wr-card__body woocommerce-LoopProduct-link">

    <h2 class="woocommerce-loop-product__title"><?php the_title(); ?></h2>

    <?php if ($rating) { ?>
      <span class="tour-rating"><span aria-hidden="true">★</span> <?php
        /* translators: 1: average rating, 2: number of reviews */
        echo esc_html(sprintf(_n('%1$s out of 5 (%2$d review)', '%1$s out of 5 (%2$d reviews)', $rating['count'], 'walkridge'), $rating['rating'], $rating['count']));
        ?></span>
    <?php } ?>

    <?php if ($facts !== []) { ?>
      <span class="wr-card__chips">
        <?php foreach ($facts as $fact) { ?>
          <span class="chip"><?php echo esc_html($fact); ?></span>
        <?php } ?>
      </span>
    <?php } ?>

    <?php if ($short_desc) { ?>
      <p class="wr-card__excerpt"><?php echo esc_html(wp_trim_words($short_desc, 22, '…')); ?></p>
    <?php } ?>

    <?php woocommerce_template_loop_price(); ?>

    <?php if ($cancel !== '') { ?>
      <span class="tour-cancel"><?php echo esc_html($cancel); ?></span>
    <?php } ?>

  </a>

  <!-- CTA -->
  <div class="wr-card__cta">
    <?php woocommerce_template_loop_add_to_cart(); ?>
  </div>

</li>
