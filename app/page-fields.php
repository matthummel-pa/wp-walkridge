<?php

/**
 * Opt-in demo content: sample pages and tour products.
 *
 * Do not hook this to activation, init or admin_init. Those also run on sites that
 * already have content, and admin_init runs for logged-out admin-ajax.php requests.
 */

namespace App;

use App\Support\BlockMigration;
use App\Support\Tours;

/**
 * Create the demo pages and tour products that are missing.
 * Callers check the nonce and capability first.
 *
 * @param  string  $status  'draft', or 'publish' for a throwaway dev site.
 * @return array{pages: int, products: int}
 */
function wr_create_demo_content(string $status = 'draft'): array
{
    return [
        'pages' => BlockMigration::createDemoPages($status),
        'products' => Tours::createDemoProducts($status),
    ];
}

/**
 * Admin notice text for a finished run.
 */
function wr_demo_content_notice(int $pages, int $products): string
{
    if ($pages + $products === 0) {
        return __('Nothing was added. Any demo pages and tours that are already here were left as they are.', 'walkridge');
    }

    return sprintf(
        /* translators: 1: number of draft pages, 2: number of draft tour products */
        __('Draft pages added: %1$d. Draft tours added: %2$d. Edit them, then publish the ones you want. Nothing already on your site was changed.', 'walkridge'),
        $pages,
        $products
    );
}
