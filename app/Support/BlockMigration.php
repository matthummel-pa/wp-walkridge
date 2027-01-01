<?php

namespace App\Support;

/**
 * Creates the opt-in demo pages, moves legacy wr_page_* post meta into
 * Walkridge blocks, and normalizes block markup for rendering.
 *
 * Nothing here runs on its own. Every write starts from a button an
 * administrator clicks, and no method replaces content a page already has.
 */
class BlockMigration
{
    /**
     * Post meta that marks a page as demo content. Its value is the layout key.
     */
    public const DEMO_META = '_wr_demo_page';

    /**
     * Add the demo layouts as new pages. Existing pages are never edited,
     * published or replaced.
     *
     * A layout is skipped when its demo page already exists, or when the page at
     * that address already uses Walkridge blocks.
     *
     * @param  string  $status  'draft', or 'publish' for a throwaway dev site.
     * @return int Pages created.
     */
    public static function createDemoPages(string $status = 'draft'): int
    {
        $pages = [
            'home' => __('Home', 'walkridge'),
            'tours' => __('Tours', 'walkridge'),
            'guides' => __('Our Guides', 'walkridge'),
            'area' => __('The Area', 'walkridge'),
            'contact' => __('Contact', 'walkridge'),
            'refund-policy' => __('Refund Policy', 'walkridge'),
        ];
        $created = 0;

        foreach ($pages as $key => $title) {
            if (self::demoPageExists($key)) {
                continue;
            }

            $content = DemoLayouts::forSlug($key, PageFields::defaultsForSlug($key));
            $id = self::withoutKses(static fn () => wp_insert_post([
                'post_type' => 'page',
                'post_status' => $status === 'publish' ? 'publish' : 'draft',
                'post_title' => $title,
                // WordPress leaves draft slugs as they are, even when a live page has
                // the same one. Ask for the slug a published page would get instead.
                'post_name' => wp_unique_post_slug($key, 0, 'publish', 'page', 0),
                'post_content' => wp_slash($content),
                'meta_input' => [self::DEMO_META => $key],
            ], true));

            if (! is_wp_error($id) && $id > 0) {
                $created++;
            }
        }

        return $created;
    }

    private static function demoPageExists(string $key): bool
    {
        $frontId = $key === 'home' ? (int) get_option('page_on_front') : 0;
        $page = $frontId > 0 ? get_post($frontId) : get_page_by_path($key);
        if ($page instanceof \WP_Post && str_contains($page->post_content, '<!-- wp:walkridge/')) {
            return true;
        }

        // 'any' leaves out the trash, so a demo page someone threw away can be made again.
        return get_posts([
            'post_type' => 'page',
            'post_status' => 'any',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'meta_key' => self::DEMO_META,
            'meta_value' => $key,
        ]) !== [];
    }

    /**
     * Move leftover page fields into a page intro block. Only touches pages that
     * have those fields and no content yet. The old fields stay in place.
     *
     * @return array{migrated: int, skipped: int}
     */
    public static function migrateAll(): array
    {
        $results = ['migrated' => 0, 'skipped' => 0];

        $pages = get_posts([
            'post_type' => 'page',
            'post_status' => 'any',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ]);

        foreach ($pages as $postId) {
            $results[self::migrate((int) $postId) ? 'migrated' : 'skipped']++;
        }

        return $results;
    }

    public static function migrate(int $postId): bool
    {
        $post = get_post($postId);
        if (! $post instanceof \WP_Post || $post->post_type !== 'page' || trim($post->post_content) !== '') {
            return false;
        }

        $intro = [
            'eyebrow' => PageFields::meta($postId, PageFields::EYEBROW),
            'heading' => PageFields::meta($postId, PageFields::HEADING),
            'intro' => PageFields::meta($postId, PageFields::INTRO),
        ];
        if (implode('', $intro) === '') {
            return false;
        }

        // Only the page's own words. No demo sections.
        return self::updatePostContent($postId, DemoLayouts::pageIntro($intro));
    }

    public static function contentNeedsBlockRepair(string $content): bool
    {
        if ($content === '') {
            return false;
        }

        $enDash = "\u{2013}";
        $emDash = "\u{2014}";

        return str_contains($content, '&lt;!-- wp:')
            || str_contains($content, '&lt;!-- /wp:')
            || str_contains($content, '<!'.$enDash)
            || str_contains($content, $enDash.'>')
            || str_contains($content, '<!'.$emDash)
            || str_contains($content, $emDash.'>')
            || (bool) preg_match('/<!-- wp:[^>]*<(?:p|em|strong|br|span|div)/i', $content);
    }

    public static function unescapeBlockComments(string $content): string
    {
        return self::normalizeBlockMarkup($content);
    }

    /**
     * ASCII comment delimiters + HEX-encoded tags inside block JSON.
     */
    public static function normalizeBlockMarkup(string $content): string
    {
        $enDash = "\u{2013}";
        $emDash = "\u{2014}";
        $content = str_replace(
            ['<!'.$enDash, $enDash.'>', '<!'.$emDash, $emDash.'>'],
            ['<!--', '-->', '<!--', '-->'],
            $content
        );

        if (
            str_contains($content, '&lt;!-- wp:')
            || str_contains($content, '&lt;!-- /wp:')
            || str_contains($content, '/--&gt;')
        ) {
            // Decoding undoes the escaping done on save, so clean the result again. This also
            // cleans block attributes, and allows what a Contributor could have saved directly.
            $content = wp_kses_post(html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (function_exists('wp_strip_custom_css_from_blocks')) {
                // WordPress 7.0+. Saving strips custom block CSS for the same users. Expects slashes.
                $content = wp_unslash(wp_strip_custom_css_from_blocks(wp_slash($content)));
            }
        }

        if (! function_exists('parse_blocks') || ! function_exists('serialize_blocks')) {
            return $content;
        }

        if (! str_contains($content, '<!-- wp:')) {
            return $content;
        }

        return serialize_blocks(parse_blocks($content));
    }

    /**
     * Save block markup with wp_slash, so JSON `\n` / `\u003c` survive the
     * wp_unslash WordPress runs on save.
     */
    private static function updatePostContent(int $postId, string $content): bool
    {
        $result = self::withoutKses(static fn () => wp_update_post([
            'ID' => $postId,
            'post_content' => wp_slash($content),
        ], true));

        return ! is_wp_error($result) && $result > 0;
    }

    /**
     * Run a save without kses, which would encode the theme's `<!-- wp:` comments.
     * kses_init() then puts back the filters the current user should have.
     */
    private static function withoutKses(callable $save): mixed
    {
        kses_remove_filters();

        try {
            return $save();
        } finally {
            kses_init();
        }
    }
}
