=== Walkridge ===
Contributors: matthummel
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: e-commerce, custom-logo, custom-menu, featured-images, footer-widgets, theme-options, translation-ready, one-column, threaded-comments

WooCommerce-ready WordPress theme for licensed-guide battlefield tours — bookable tours, guides, and area pages.

== Description ==

Walkridge is a classic (non-block) Sage 11 WordPress theme for a licensed-guide battlefield tour company: bookable tours via WooCommerce, guide bios, area context, and a contact desk.

Marketing pages are Walkridge Gutenberg blocks (Home, Tours, Guides, Area, Contact, Refund Policy). Add the demo versions as draft pages from **Appearance → Theme Settings → Advanced** or **Tools → Walkridge Blocks**. Buyers change brand, phone, email, hours, and the header button from **Appearance → Theme Settings**. Customizer → Identity is the live-preview twin. Upload a logo on Theme Settings or Site Identity. Booking CTAs point at the WooCommerce shop. **Walkridge Bookings** and **Walkridge Field Map** come with Walkridge Pro. The theme runs without them.

The sample office in the preview is named Walkridge — replace it under Theme Settings. This is a concept theme. Sample phones are 555 numbers (office `(717) 555-0100`). Concept emails use `@walkridge.test`. It is not a live ticket desk, licensed park concession, or payment processor by itself.

Live concept: https://walkridge.matthummel.com/ (may run an older version)
Support: https://github.com/matthummel-pa/wp-walkridge/blob/main/SUPPORT.md
Screenshots: docs/marketplace/screenshots/ in the git repo. Fiction: 555 phones, @walkridge.test.

= Features =

* WooCommerce shop for tour products (theme support + Blade wrapper)
* Theme Settings: graphical identity, contact desk, header, footer, social, Advanced panel
* Updates through Dashboard → Updates (Freemius)
* Customizer Identity remains the live-preview engine for the same theme_mods
* Custom logo on Theme Settings or Site Identity (replaces the compass mark)
* Gutenberg marketing pages: Home, Tours, Guides, Area, Contact, Refund Policy
* WordPress menus (Primary + Footer) with a concept-page fallback
* Self-hosted fonts (Archivo Black, Atkinson Hyperlegible, IBM Plex Mono — SIL OFL)
* Self-hosted Wikimedia / public-domain Gettysburg imagery in `public/images/`
* Translation-ready (`walkridge`)
* Walkridge Pro: Bookings (WooCommerce tour slots), Field Map (interactive map of your stops) and Block Generator

= WordPress.org note =

This theme ships compiled Vite assets and an Acorn/Sage vendor tree. The directory prefers simpler classic or block themes. Treat a WP.org upload as a later lite listing, not a guaranteed first-pass approval. ThemeForest and your own store take the full pack (theme + optional plugins + docs).

== Installation ==

1. Upload `walkridge` to `/wp-content/themes/` (or use the zip from Appearance → Themes → Add New).
2. Activate Walkridge. The folder name must stay `walkridge`.
3. Optional — install and activate WooCommerce for the bookable tour shop. The marketing site, contact form, and blog run without it. If you activate WooCommerce, disable "Coming soon" mode if the shop shows a placeholder screen.
4. Go to Appearance → Theme Settings (identity, logo, Advanced). Customizer is optional.
5. Optional: add the demo pages and tours as drafts from Tools → Walkridge Blocks. Edit and publish the ones you want, then choose your Home page under Settings → Reading.
6. Appearance → Menus — assign Primary and Footer menus.
7. Later versions show under Dashboard → Updates.
8. Walkridge Pro: activate your license, then install Bookings and Field Map from Appearance → Pro Plugins.

Store zips already include `public/build` and `vendor`. After a git clone run `npm run build` and `composer install --no-dev`. Full ThemeForest documentation: Documentation/index.html in the seller pack.

== Frequently Asked Questions ==

= Do I need extra plugins? =

WooCommerce is optional — required only for the bookable tour shop (products, cart, checkout). The theme marketing pages, contact form, and blog run without it. Included with Walkridge Pro: **Walkridge Bookings** (advanced tour slots / party pricing) and **Walkridge Field Map** (interactive area map). Regular SEO tags (title, description, social) ship with the theme; a dedicated SEO plugin is not required.

= Where do I change copy without editing templates? =

Appearance → Theme Settings for brand, phone, email, address, hours, CTA, social, and the concept badge. Page layouts are Walkridge Gutenberg blocks. Customize → Identity is live preview for the same settings.

= Where do I change the phone number? =

Appearance → Theme Settings.

= How do I hide the concept demo badge? =

Theme Settings → Advanced → uncheck “Show concept demo badge.” Uncheck the credit box to drop the footer author line (WordPress.org expects the buyer’s copyright only).

= How do I update the theme? =

Dashboard → Updates. Walkridge Pro needs an active license to get updates. Every zip already includes vendor and compiled assets.

= Are the Bookings and Field Map plugins included in the theme zip? =

They come with Walkridge Pro, not the free theme. Install them from Appearance → Pro Plugins. They are separate plugins, so they stay if you change themes.

= Can I use a child theme? =

Yes. The marketplace pack includes `walkridge-child`.

= Does this theme process live tour payments by itself? =

No. WooCommerce (and your payment gateway) handle checkout. Sample products and 555 phones are concept data.

= How do I update from a git clone? =

Pull the branch, run `composer install --no-dev` if needed, then `npm run build`. Keep the install folder named `walkridge`. After Blade edits: `wp acorn view:clear`. Hosted store zips already include compiled assets — do not run npm on the client host unless you are developing from source.

== Screenshots ==

Desktop and mobile captures of version 1.8.0 with the demo content:

1. Homepage — compass mark, hero, Book a Tour. (`docs/marketplace/screenshots/home-desktop.png`, `home-mobile.png`, `home-store-1200x900.png`)
2. Tours — licensed-guide catalog intro. (`tours-desktop.png`)
3. Shop — WooCommerce tour products. (`shop-desktop.png`)
4. Product — walking tour add to cart. (`product-desktop.png`)
5. Guides — licensed-guide concept bios. (`guides-desktop.png`)
6. Area — battlefield context. (`area-desktop.png`)
7. Contact — Theme Settings NAP and FAQ intro. (`contact-desktop.png`)
8. Cart — empty Woo cart (optional). (`cart-desktop.png`)

Theme thumbnail: screenshot.png (1200×900, from the live home crop). README gallery: docs/readme/.

== Branding ==

Original compass mark (header/footer SVG; also `docs/brand/walkridge-mark.svg`):

* Replace with your logo under Appearance → Theme Settings or Customize → Site Identity
* Palette sample: slate `#0c1218` / `#17212c`, gold `#e0be72`, parchment `#f7f1e3`

== Changelog ==

= 1.10.0 =
* New Tour details tab on each product: duration, group size, pace, ages, languages, access, meeting point, cancellation, what is included, stops and questions
* Tour pages show those facts beside the booking button. On phones a bar keeps the price and the button in reach
* Home page patterns for ghost, food and city tours
* Your own tour types become the filter buttons
* Search titles, promises and info lines no longer mention Gettysburg or licensed guides unless you do
* Page sections show even when the script or animation does not run

= 1.9.1 =
* Cart, checkout, account, posts, plain pages and search keep a side margin, readable headings and lists
* Visible borders on contact, comment and search fields
* Tour pages use the full width, and the booking calendar shows all seven days
* Contrast fixes on product tabs, notices and "Choose a date" buttons
* A new install keeps its Appearance menu before you opt in or activate a license
* Walkridge Bookings 1.1.2

= 1.9.0 =
* Pro: Walkridge Field Map 2.0. A working pin editor, maps for any town, guest search and filters, and a printable list of stops
* The Area Map block shows Field Map at full width

= 1.8.1 =
* Security: repaired block content is cleaned again before it shows
* Updated bundled PHP packages
* Walkridge Bookings 1.1.1: safer payment retries and seat counts

= 1.8.0 =
* Free and Pro editions through Freemius
* Pro includes Walkridge Bookings, Walkridge Field Map and the Block Generator
* Activating the theme no longer adds, replaces or publishes anything. Demo pages and tours are opt-in drafts
* Fixed: an empty space at the start of the WooCommerce tour grid

= 1.7.2 =
* Light-theme WCAG 2.2: gold-800 focus rings, placeholder contrast, denser sections, skip link above the sticky bar
* Navbar: later phone CTA, ellipsis on long brand names, hamburger until 1180px so the bar does not overflow
* WooCommerce cart/checkout blocks inherit parchment tokens; footer pay marks include SVG titles
* Demo layout comments use serialize_block / HEX-encoded tags; existing kses-escaped comments are repaired
* Front page keeps an H1 when the home hero block is missing or encoded

= 1.7.1 =
* Short primary-nav labels when WordPress copied long page titles into the menu
* Woo notice templates no longer put phpcs comments next to `?>`; Customizer update control loads its parent class safely
* Light empty-cart block titles and a later hamburger breakpoint so the sticky header does not overflow

= 1.7.0 =
* Light parchment is first paint; stale `wr-theme` dark localStorage is ignored
* Sticky frosted header with cart count, shop link, 44px mobile menu, close control, and focus trap
* WooCommerce shop, product, cart, checkout, and account polish (visible labels, quantity, related tours)
* Header skip link stays above the sticky bar

= 1.6.1 =
* Seed five WooCommerce tour products (Tours category) when WooCommerce is active
* Tours layout includes a WooCommerce product shortcode alongside the tour-grid

= 1.6.0 =
* Light parchment is the default colour theme; dark slate remains a header toggle and Theme Settings option
* WCAG 2.2 contrast pass on light surfaces (body, footer links, Woo notices, gold-on-parchment text)
* Skip link, 44px targets, named payment icons, visible newsletter label
* Denser Gutenberg demo layouts (FAQ, reviews, area facts) on concept pages
* WooCommerce empty shop/cart templates that sell booking a tour

= 1.5.0 =
* Cumulative production release of restored marketing pages, Walkridge Gutenberg blocks, Area Map, output escaping, and GitHub Release updates
* Home, Tours, Guides, Area, Contact, and Refund Policy layouts as Gutenberg blocks (not Blade/page meta)
* Walkridge block collection in theme blocks/ with inspector options (size, type, color, images)
* Area Map: coordinates or ZIP, OSM/Nominatim, theme icon colors and layouts
* Security: escaped/sanitized/authorized theme output; phpcs:ignore comments no longer print as HTML
* Appearance → Themes / Update Theme install compiled walkridge.zip from the GitHub Release
* Live site: https://walkridge.matthummel.com/

= 1.4.1 =
* Security: escape, sanitize, and authorize block and Blade output
* Fix phpcs:ignore comments leaking into page HTML
* Theme updates install the compiled walkridge.zip from the GitHub Release

= 1.4.0 =
* Gutenberg blocks in theme blocks/{slug}/ with a Walkridge inserter collection
* Area Map block (coordinates or ZIP; theme-colored icons and layouts)
* Block SOP docs in docs/blocks/

= 1.3.1 =
* Live site: https://walkridge.matthummel.com/
* Local Sage setup matches Acreline: bin/setup-wp.sh then wp server on ~/wp port 8080
* Vite 8, Acorn 6, DEVELOPMENT.md and AGENTS.md for clone and Cloud Agent boots
* Customizer update-info control no longer fatals on the front end

= 1.2.0 =
* Appearance → Theme Settings graphical interface with Advanced panel (same theme_mods as Customizer)
* Appearance → Update Theme replaces Theme Status; zip + GitHub installers stay
* New Gutenberg blocks: Contact Desk, FAQ List, Guide Roster, Area Facts
* Contact page is block content only (form no longer hardcoded in Blade)
* Seeded layouts for Home, Tours, Guides, Area, Contact, Refund Policy
* Documentation: SUPPORT.md, docs/THEME-SETTINGS.md, docs/UPDATE-THEME.md, docs/BLOCKS.md

= 1.1.0 =
* WooCommerce is now optional — marketing site, contact form, and blog run without it
* Gutenberg blocks upgraded to API v3 with ServerSideRender, InspectorControls, MediaUpload, HeadingLevelDropdown, AlignmentControl, and URLInput
* Editor CSS mirrors theme design tokens and critical layout rules for accurate block preview
* Native SEO: noindex on 404 / search pages, og:image dimensions + alt, twitter:site handle
* Contact form: optional phone field, translated sprintf strings, trimmed phone logic
* Translation strings: full walkridge.pot generated; translator comments on all sprintf calls
* CSS bloat removed (~1,100 lines of dead rules); JS bloat removed (~74 lines); PHP bloat removed (~118 lines)
* Inline styles converted to semantic CSS classes
* Accessibility: aria-label localised on navigation elements, rel="nofollow noopener" on external credit link, payment icon SVG aria hygiene
* window.hgForms renamed to window.wrForms (namespace alignment)
* Self-hosted font OFL.txt attribution added
* Style.css Theme URI, Version, and Tags updated for marketplace submission

= 1.0.0 =
* Marketplace readiness: GPLv2+ packaging, Customizer Identity, accessibility pass, self-hosted fonts and Wikimedia images
* Docs hub under docs/marketplace/, child theme starter, companion plugin headers GPLv2+
* Removed insecure exec-based rebuild path from theme runtime
* Text domain and install folder `walkridge`

== Developer notes ==

Git is Sage 11 source (Blade, Vite 8, Acorn). Store and host zips already include compiled assets — do not run Composer or npm on the client host.

Local clone checklist: https://github.com/matthummel-pa/wp-walkridge/blob/main/README.md

Do not rename the install folder (Vite `base` depends on `walkridge`). Version in style.css must match this Stable tag.

== Documentation ==

Source hub: `docs/marketplace/` plus GitHub `README.md` and `SUPPORT.md`. Seller packs should copy those into `Documentation/` rather than a second HTML tree.

GitHub: README.md, SUPPORT.md, docs/marketplace/. Live site: https://walkridge.matthummel.com/

== Resources ==

* Archivo Black, SIL Open Font License, self-hosted in resources/fonts/
* Atkinson Hyperlegible, SIL Open Font License, self-hosted
* IBM Plex Mono, SIL Open Font License, self-hosted
* Sage / Acorn, Roots, MIT, https://roots.io/sage/
* Gettysburg cannon photograph — National Archives / Wikimedia Commons (public domain / U.S. government work), bundled as public/images/gettysburg-cannon.jpg
* Wentz farm photograph — Wikimedia Commons (public domain / U.S. government work), bundled as public/images/wentz-farm.jpg
* Downtown Gettysburg photograph — Wikimedia Commons (public domain / U.S. government work), bundled as public/images/downtown-gettysburg.jpg
* Compass brand mark SVG language — Matt Hummel, GPLv2 or later
* WooCommerce — Automattic, GPLv3 (optional dependency; not bundled)
