# Changelog

## Unreleased

## 1.10.0 — 2027-01-02

Tour pages that answer what people ask before they book, and a theme that fits any town.

Tours

- New **Tour details** tab on every WooCommerce product: duration, group size, pace, price unit, cancellation, tour type, photo label, evening look, ages, languages, accessibility, meeting point with a map link, what's included, not included, what to bring, stops and questions. The cards already showed some of these, but there was no screen to set them
- The tour page shows the facts above the booking button, your promises below it, then what's included, the stops and the questions. An empty field shows nothing, except that duration and meeting point fall back to the ones in Walkridge Bookings
- On phones, the bottom bar on a tour page shows the price and goes to the calendar or the button
- Tour cards use the tour's photo, show its cancellation line, and show a rating only when the tour has real WooCommerce reviews
- Tour Grid filter buttons come from your own tour types. They were always "Historical" and "After dark"
- Tours with stops print TouristTrip data, and visible questions print FAQPage data. The `walkridge/structured_data` filter changes or removes it

Any town, any kind of tour

- Home page patterns for ghost and evening tours, food tours, and city and history walks. They hold no made-up numbers
- The home page search title and the default descriptions use your name and tagline. They said "Licensed Gettysburg Tours" on every site. **Check your home page title after updating**, or set the Header tagline in Theme Settings
- New **What you promise** card in Theme Settings for the lines by the booking button, in the footer and in the info strip. "Free cancellation" is no longer there by default. Add it if it is your policy
- The notes about a sample address and phone number show only with the concept badge on

Design

- The Home hero puts the buttons above the two path cards, so they are on screen without scrolling
- Phones drop the second Book button from the header, so the company name fits. The concept badge no longer covers the text
- Sections are visible by default. They used to stay blank until the script ran, and tall ones stayed blank on phones until well into view. Nothing moves when the visitor asks for less motion
- Tour facts are plain gold and slate. The blue, purple and green labels are gone
- Demo Tours page lists each tour once, and demo copy no longer explains WooCommerce. The sample "4.9★ average rating" is gone

## 1.9.1 — 2027-01-02

Display fixes found while testing 1.9.0 on WordPress 7.2 with WooCommerce 11.4.2. None of them were caused by WordPress 7.2. Results: `docs/qa/wordpress-7.2.md`.

- Cart, checkout, account, posts, plain pages, archives, search and the 404 page keep a side margin. Headings, lists, links and quotes outside the theme's own sections are styled
- Checkout field labels are readable in dark mode. They were cream on white
- Paragraphs and lists on plain pages keep a readable width on screens wider than about 1440px
- The show-password eye is visible in dark mode, and the icon on WooCommerce notices no longer covers the text
- Contact, comment and search fields have a visible border
- Tour pages use the full width on desktop. WooCommerce's column widths had squeezed the photo and the booking form
- Product tabs, notices, "per person" price notes and the "Choose a date" buttons meet 4.5:1 contrast in light and dark
- The footer signup no longer shows a developer note to visitors
- The Page intro pattern no longer prints `\n` on the page
- A page that starts with the Home hero or Page intro block has one h1, not two
- A new install keeps Menus, Widgets, Customize and Theme Settings under Appearance. Freemius takes over the menu item it is given until the site opts in, skips or activates a license, and that was the whole Appearance menu. It is now Theme Settings only
- The free zip from `bin/build-theme-zip.sh` no longer opens on a license key screen
- `tests/browser/compat.mjs` checks all of this on a throwaway site

Walkridge Bookings 1.1.2

- The calendar shows all seven days on narrow screens, and days without a tour are readable
- "Choose a date" buttons say the same thing to screen readers as they do on screen
- Checked with WooCommerce 11.4

## 1.9.0 — 2027-01-01

Field Map rebuilt.

Walkridge Field Map 2.0.0

- Rebuilt pin editor (Tools → Field Map). Add, drag, reorder, hide and delete pins, find an address, and save everything at once. The 1.x editor looked for parts of the page that didn't exist
- Works for any town. New maps start empty, and the Gettysburg pins are a sample you can load. Sites already showing them keep them
- The map and the list of places now show on the page instead of behind a button, and the list works without JavaScript
- Guests can search, filter by category, get directions, and build a list of stops to open in Google Maps or print
- Pins and popups work by keyboard
- Printed lists use your site name and your own contact line. They used to carry a sample phone number and address
- Leaflet is now included in the plugin. The PDF library that loaded from another site is gone
- The Area Map block shows Field Map at full width

## 1.8.1 — 2027-01-01

Security and booking fixes.

- Security: content the theme repairs after WordPress escaped its block markup is cleaned again before it shows
- Updated bundled Composer packages and the build tools. `composer audit` and `npm audit` report no known issues

Walkridge Bookings 1.1.1

- Guests can't pay a failed order for a departure that has already left
- Seats taken back for a payment retry are released again if the guest hasn't ticked the terms box or chosen a payment method
- The one-time seat recount finishes before new bookings start, and still runs if the plugin was deactivated during the update

## 1.8.0 — 2027-01-01

Free and Pro editions, sold through Freemius.

- Freemius SDK for licenses and updates (product 48940)
- Walkridge Pro adds Walkridge Bookings, Walkridge Field Map and the Block Generator. The free version keeps every block and layout
- Appearance → Pro Plugins installs, updates and activates the two companion plugins
- The GitHub updater is hidden when Freemius handles updates
- Smaller download: about 11 MB, without docs images and dev files

Activating the theme no longer adds, replaces or publishes anything.

- Fixed: activation and ordinary admin requests could replace the content of Home, Tours, Guides, Area, Contact and Refund Policy pages, publish drafts, and add demo tours to the shop
- Demo pages and tours are now added as drafts, only from Theme Settings → Advanced or Tools → Walkridge Blocks. Existing pages are never changed
- Moving old page fields into blocks now only touches pages with no content, and keeps the old fields
- The theme no longer creates menus, sets the front page, or sets the WooCommerce refund page
- Fixed: an empty space at the start of the WooCommerce tour grid
- New screenshots, and the README and support guide now cover Free and Pro

Walkridge Bookings 1.1.0

- Security: tours could be added to the cart with no slot, a wrong or past slot, zero or negative guests, or more guests than seats. Every route into the cart now uses one check, and the cart is checked again before payment
- Seats are reserved in one step before payment, so two guests can't buy the last one
- Bookings made through the Checkout block are now saved and take seats
- Failed orders give their seats back. Retrying the payment takes them again, or stops before the guest is charged if they were resold. A payment already under way when that happens gets an "Over capacity" note
- Seat counts are corrected once when you update
- Tickets and emails say "awaiting payment" until the order is paid
- The cancellation policy you set now shows in the booking widget, which used to promise "Full refund 24+ hours" on every site
- Shop managers can save booking settings
- Removed the placeholder bridges for YITH, Tyche, Amelia and WooCommerce Bookings. They hid your dates and never saved bookings
- Shop buttons on bookable tours say "Choose a date" and open the tour page
- Draft tours no longer show in the public booking API

Walkridge Field Map 1.0.1

- The monument search box shows again in the Area Map block
- Removed stray template comments from the page; map height accepts only plain CSS lengths

Theme permissions and releases

- The GitHub installers need the update and install themes permissions
- Release workflow actions are pinned to exact commits

## 1.7.2 — 2026-09-21

Live WCAG 2.2 + light-theme UX pass (local theme only).

- Navbar: brand name ellipsis, phone from 1280px, desktop nav at 1180px, auto header height so actions do not clip
- Skip link stays `position: fixed` on focus; light `:focus-visible` uses gold-800 on parchment
- Denser `.section` padding; mobile sticky-book no longer covers footer; Woo cart/checkout block tokens on light
- Reviews expose a text star rating; footer pay SVGs have `<title>` plus `aria-label`
- Seeders: `serialize_block` / `JSON_HEX_TAG` comments, `wp_slash` on save; piped FAQ/review rows recover stripped `\n`
- Repair existing kses-encoded or en-dash `<!-- wp:` comments (`wr_demo_layouts_v5`); `the_content` normalizes then strips leftover encoded markup
- Front page fallback H1 if home-hero is missing

## 1.7.1 — 2026-09-21

Live error hunt after 1.7.0.

- Primary nav: if a menu item still uses the page title (`Gettysburg Battlefield Tours`, etc.), show the short label (`Tours`). Custom titles stay.
- `UpdateInfoControl` requires `WP_Customize_Control` before extending it so a stray autoload cannot fatal the front end.
- Woo notice overrides: phpcs ignores stay above echo (never after `?>`); string or array notice payloads both kses.
- Sticky header: desktop nav at 1120px; empty Woo cart block titles follow light/dark ink.

## 1.7.0 — 2026-09-19

Navbar, WooCommerce, and light-default follow-up on 1.6.x.

- First paint stays light (`data-theme="light"`). Stale `wr-theme` and `wr-color-scheme` dark values are ignored; only a new header toggle writes `wr-theme-pref`. Dark remains optional.
- Sticky frosted header: logo + name, primary nav + Shop, Book CTA, Woo cart count, theme toggle. Skip link `z-index` sits above the bar.
- Mobile menu: Close control, 44px targets, cart link, theme toggle, existing focus trap + `aria-expanded`.
- Woo shop / product / cart / checkout / account: visible field labels, quantity label, related tours heading, account nav, 44px buttons.
- Light navbar contrast: ink on parchment, gold-800 brand subtitle.

## 1.6.1 — 2026-09-19

WooCommerce tour catalog seed for new installs.

- `Tours::ensureProducts()` creates five published simple products (USD demo prices) in a Tours category when WooCommerce is active
- Tours Gutenberg layout adds a `[products]` shop grid so bookings go to product permalinks / add-to-cart, not static cards only
- Fallback tour cards show concept prices when Woo is off

## 1.6.0 — 2026-09-19

Light default, WCAG 2.2 contrast, denser demo pages, Woo empty states.

### Checked (WCAG 2.2)

- Contrast of body, links, buttons, footer, map chrome, and Woo notices on **light** (default) and dark
- Keyboard: skip link, `:focus` / `:focus-visible` gold ring, mobile nav trap (existing)
- Names: payment SVG `aria-label`s, theme toggle pressed state, form labels
- Target size: header toggle, hamburger, primary buttons ≥44×44
- Landmarks: banner / main / contentinfo (existing); heading colour on light headings

### Fixed

- Light is first-run (`data-theme="light"`, Theme Settings + Customizer `wr_color_scheme`, default `light`). Dark stays optional. Header toggle stores `wr-color-scheme` in the browser.
- Light `--color-ink-soft` darkened to `#3c2d1c` (~7:1 on `#f7f1e3`). Gold-on-parchment body/links use `--gold-800` (`#6b521f`) instead of `--gold-300`/`--gold-500`.
- Footer pay marks sit on white wells with strokes (Visa/Mastercard/Amex/Discover readable on light and dark).
- Newsletter has a visible label; skip link shows on `:focus` as well as `:focus-visible`.
- Woo notices, empty shop, empty cart, and “Woo off” shop wrapper use Walkridge tokens and point guests to `/tours`.
- Concept pages reseed (`wr_demo_layouts_v4`) with extra FAQ / reviews / area-facts / journal blocks. 555 phones and `@walkridge.test` unchanged.

## 1.5.0 — 2026-09-19

Cumulative production zip of all recent Walkridge work:

- Restored Hallowed Ground marketing copy as Gutenberg layouts (home, tours, guides, area, contact, refund policy)
- Walkridge block collection in `blocks/{slug}/` with inspector settings (size, typography, color, images)
- Area Map block: coordinates or ZIP, OSM embed, theme-colored icons, split/stack layouts
- Block SOP docs and screenshots in `docs/blocks/`
- Escape, sanitize, and authorize theme/block output; phpcs:ignore comments no longer render as HTML
- Appearance → Themes and Update Theme install `walkridge.zip` from the GitHub Release
- Sage local loop: `bin/setup-wp.sh` then `wp server` on `~/wp:8080`
- Live site [walkridge.matthummel.com](https://walkridge.matthummel.com/)

## 1.4.1 — 2026-09-19

- Escape, sanitize, and authorize theme and block output (WordPress.Security)
- Stop `phpcs:ignore` comments after `?>` from rendering as homepage HTML
- Appearance → Themes and Update Theme install the compiled zip from the GitHub Release (`walkridge.zip`)

## 1.4.0 — 2026-09-19

- Gutenberg blocks packaged in theme `blocks/{slug}/` with `block.json` and a Walkridge inserter collection
- New `walkridge/area-map` block (Hallowed Ground location grid: static pin, embed, or Field Map plugin)
- Area Map location can be set by coordinates or ZIP code; map icons and layout follow Walkridge gold / lantern / parchment / brick tokens
- SOP for every block in `docs/blocks/` with screenshots
- Area page seed uses the area map block

## 1.3.1 — 2026-09-18

- Live site is [walkridge.matthummel.com](https://walkridge.matthummel.com/)
- Local Sage setup matches Acreline: `bin/setup-wp.sh` then `wp server` on `~/wp:8080` (SQLite drop-in before install)
- Vite 8 + laravel-vite-plugin 3 + Acorn 6; Gutenberg editor packages pinned like Acreline
- Cloud/agent notes in `AGENTS.md`; developer loop in `DEVELOPMENT.md`
- `bin/install-php-tools.sh` installs PHP 8.3, Composer, and WP-CLI when they are missing

## 1.3.0 — 2026-09-18

- Restored full Hallowed Ground marketing copy as Gutenberg layouts (home, tours, guides, area, contact)
- New blocks: timeline, card grid, reviews, journal cards, town grid, copy section
- Home hero again includes path cards, stats, and place-name marquee
- Concept pages auto-seed when empty; one-time v2 reseed of demo layouts
- Gutenberg `walkridge/refund-policy` block replaces the Refund Policy custom-field metabox
- Page intro copy is no longer written to `wr_page_*` post meta
- Restore Sage toolchain files (`composer.json`, `package.json`, `vite.config.js`, `bin/`)
- Static HTML preview: `bin/preview-static.sh` serves `dist/`
- Local images fall back to public-domain Wikimedia stills when `public/images/` is missing
- `theme.json` no longer requires a Vite build to exist

## 1.2.0 — 2026-09-12

- Graphical **Appearance → Theme Settings** with Advanced panel; writes the same theme_mods as Customize → Identity
- **Appearance → Update Theme** (replaces Theme Status) with status cards, zip install, GitHub pull
- Gutenberg blocks: Contact Desk, FAQ List, Guide Roster, Area Facts
- Contact page is block-only; seeded layouts for all concept pages
- Docs: SUPPORT.md, docs/THEME-SETTINGS.md, docs/UPDATE-THEME.md, docs/BLOCKS.md

## 1.1.0

- WooCommerce optional; Gutenberg API v3; native SEO; marketplace CSS/JS/PHP cleanup

## 1.0.0

- Marketplace-ready Sage 11 concept theme
