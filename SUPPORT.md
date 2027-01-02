# Walkridge support

Setup help and fixes for Walkridge. Live concept: [walkridge.matthummel.com](https://walkridge.matthummel.com/).

## Contents

1. [Where to start](#where-to-start)
2. [Requirements](#requirements)
3. [Install](#install)
4. [Theme Settings](#theme-settings)
5. [Updates](#updates)
6. [Gutenberg blocks](#gutenberg-blocks)
7. [WooCommerce shop](#woocommerce-shop)
8. [Walkridge Pro](#walkridge-pro)
9. [Child theme](#child-theme)
10. [SEO](#seo)
11. [FAQ](#faq)
12. [Troubleshooting](#troubleshooting)
13. [Demo vs your site](#demo-vs-your-site)
14. [How to get help](#how-to-get-help)

---

## Where to start

| Need | Go here |
|---|---|
| Live concept | [walkridge.matthummel.com](https://walkridge.matthummel.com/) |
| Install the theme | [Install](#install) |
| Brand, phone, hours, logo | **Appearance → Theme Settings** · [Theme settings](docs/THEME-SETTINGS.md) |
| Live preview of the same settings | **Appearance → Customize → Identity** |
| Update the theme | **Dashboard → Updates** · [Updating the theme](docs/UPDATE-THEME.md) |
| Add demo pages and tours | Theme Settings → Advanced, or **Tools → Walkridge Blocks** · [Blocks guide](docs/BLOCKS.md) |

---

## Requirements

| | Minimum |
|---|---|
| WordPress | **6.6** (tested through 7.2) |
| PHP | **8.3** |
| WooCommerce | Optional. Required only to sell bookable tour products |
| Theme folder name | **`walkridge`** |

---

## Install

1. If your download holds several zips, unzip it first.
2. **Appearance → Themes → Add New → Upload Theme** → `walkridge-free.zip` or your Pro zip.
3. Activate. Confirm the directory is `wp-content/themes/walkridge`.
4. Optional: install WooCommerce from wordpress.org. Disable **Coming soon** if the shop shows a placeholder.
5. **Appearance → Theme Settings** — name, phone, email, hours, logo, header CTA.
6. Optional: add the demo pages and tours as drafts, from Theme Settings → Advanced or Tools → Walkridge Blocks. Edit them, then publish the ones you want.
7. **Settings → Reading** — choose your Home page.
8. **Appearance → Menus** — Primary and Footer. Until you assign menus, the header and footer link to `/tours`, `/guides`, `/area`, and `/contact`, so publish those pages or set your own menus.

Activating the theme does not add, change, or publish anything. If a page already uses an address such as `/contact`, the demo draft gets its own address (`/contact-2`) and your page stays as it is.

---

## Theme Settings

**Appearance → Theme Settings** is the graphical front door. The same settings are under **Customize → Identity** if you want a live preview.

| Card | What it covers |
|---|---|
| Brand | Site title, office name, subtitle, logo (or compass mark) |
| Contact desk | Phone, email, address, hours |
| Header & booking | CTA label/URL (empty URL uses the Woo shop) |
| Footer & social | Author credit, Twitter/X, Facebook, Instagram, TripAdvisor |
| Advanced (collapsed) | Light/dark default, concept badge, gold accent hex, demo content, Customizer links, updates |

Light parchment is first-run. The header sun/moon control stores a visitor preference in the browser and does not change the site-wide default.

Details: [Theme settings](docs/THEME-SETTINGS.md).

---

## Updates

New versions show under **Dashboard → Updates**, like other themes. Walkridge Pro needs an active license to get them. An update replaces the theme files. Your pages and settings stay.

**Appearance → Update Theme** shows only on sites where Freemius is switched off.

Details: [Updating the theme](docs/UPDATE-THEME.md).

---

## Gutenberg blocks

Home, Tours, Guides, Area, Contact, and Refund Policy are built from blocks. The demo layouts use the **Walkridge** block category (`walkridge/*`). Edit the words in the block editor.

Catalog and demo page map: [Blocks guide](docs/BLOCKS.md). Per-block notes: [Block notes](docs/blocks/).

The editor shows the same colours as your site. The header and footer are hidden while you edit.

---

## WooCommerce shop

WooCommerce is optional. Without it, marketing pages, contact, and the blog still run; booking CTAs fall back to `/shop` or the Theme Settings CTA URL.

With WooCommerce active:

- Five sample tours can be added as draft products in a Tours category. Publish the ones you want
- `/tours` includes a product grid so bookings go to product permalinks
- Shop, product, cart, checkout, and account pages match the theme
- Header cart count appears when a cart URL exists

**Tour details.** Open a product and choose the **Tour details** tab. Fill in what you know and leave the rest empty. Empty fields stay off the page, except that an empty duration or meeting point uses the one from Walkridge Bookings. Stops and questions take one per line, with `|` between the two parts:

```text
Market Square | Where the story starts
Does it run in the rain? | Yes, bring a jacket.
```

Tours with the same **Tour type** share a filter button on the Tour Grid block.

Turn off WooCommerce **Coming soon** mode. Demo prices are fiction. Checkout on the live concept is sample-only.

---

## Walkridge Pro

Pro adds three things to the free theme:

- **Walkridge Bookings**: date and time slots for WooCommerce tours
- **Walkridge Field Map**: an interactive map of your stops, with a list guests can search
- **Block Generator** (Tools → Block Generator): custom blocks without writing PHP

After you activate your license, go to **Appearance → Pro Plugins** to install Bookings and Field Map. Bookings needs WooCommerce. Both are separate plugins, so they stay installed if you change themes.

### Set up Field Map

1. Go to **Tools → Field Map**. A new map starts empty. **Load Gettysburg sample** gives you 11 pins to look at.
2. Find an address, or move the map, then choose **Add pin at map center**. Drag the pin to adjust it.
3. Give it a name. Description, category and link are optional. Pins with the same category share a color, and guests can filter by category.
4. Choose **Save map**. Nothing changes on your site before that.
5. Show it with the **Area Map** block (map type: Interactive Field Map plugin) or `[wr_field_map]` on any page.

Shortcode options: `height="480px"`, `category="Parking"`, `heading="no"`, `list="no"`, and `lat`, `lng` and `zoom` to open on one spot.

Guests can add places to **My stops**, open the route in Google Maps (in parts after five stops, because of a limit on phones), and print the list or save it as a PDF. The list stays in their own browser.

Map images come from OpenStreetMap, so a visitor's browser contacts its servers when the map comes near the screen. The optional satellite view uses Esri. Address search in the editor uses Nominatim. Mention these in your privacy policy. OpenStreetMap's free tiles are meant for modest traffic; a busy site can switch to another provider with the `wrfm_tiles` filter.

Updating from 1.x keeps your saved pins. A site that never saved a map keeps the Gettysburg pins it was already showing, as long as the plugin is active when you update. If it was switched off, choose **Load Gettysburg sample** to get them back. Your 1.x pins are also kept in the `wrfm_places_1x_backup` option.

---

## Child theme

Use a child theme (template: `walkridge`) for your own CSS. Activate it after the parent, and keep the parent folder named `walkridge`.

---

## SEO

Native title, description, canonical, Open Graph, and Twitter tags **yield** when Yoast, Rank Math, SEOPress, or AIOSEO is active. No LocalBusiness / NAP schema pack. Put name, address, and phone in Theme Settings and page copy.

---

## FAQ

**Do I need extra plugins?**  
WooCommerce only if you sell tours. Regular SEO ships with the theme. Bookings and Field Map come with Walkridge Pro and are optional.

**Where do I change the phone number?**  
Appearance → Theme Settings. Demo numbers stay in the `555` range until you replace them.

**How do I hide the concept badge?**  
Theme Settings → Advanced → uncheck “Show concept demo badge.” Uncheck the credit box to drop the footer author line.

**The folder got renamed and assets 404.**  
Rename it back to `walkridge`.

**White screen after install.**  
Check that your host runs PHP 8.3 or newer, then upload a fresh copy of the theme zip.

**Gutenberg comments leaked as page text (`<!-- wp:walkridge/...` or `&lt;!-- wp:`).**  
Update to the latest version, then clear your page cache. The theme repairs these comments as the page loads, and your text stays as it is.

**Can I use Elementor?**  
The theme is not built around a page builder. Marketing pages expect Walkridge blocks.

---

## Troubleshooting

### Styles are missing or look wrong after an update

Clear your host’s page cache (for example LiteSpeed), and your CDN if you use one.

### You see raw block comments on a page

Update to the latest version, then clear your page cache. Your text stays as it is.

### Shop shows “Coming soon”

Turn off Coming soon in the WooCommerce settings.

### The theme will not start

WalkRidge needs PHP 8.3 and WordPress 6.6 or newer.

---

## Demo vs your site

| Demo | Your site |
|---|---|
| `555` phones, `@walkridge.test` | Real NAP in Theme Settings |
| Sample reviews labeled as sample | Your guests, or empty the reviews block |
| Concept badge on the canvas | Hide in Theme Settings → Advanced |
| Live checkout is fiction | Real Woo payments + tax/shipping |
| Gettysburg sample text | Your battlefield, your licensing, your prices |

Do not present the live concept as a working ticket office. Do not invent guest reviews.

---

## How to get help

Use [GitHub Issues](https://github.com/matthummel-pa/wp-walkridge/issues). It is public, so leave out guest details and passwords. Include:

1. Theme version (Appearance → Themes)
2. WordPress version, PHP version, and whether WooCommerce is active
3. Your web host
4. What you did, what you expected, and what happened

This theme does **not** include paid plugin support SLAs, live booking inventory, or park-concession licensing.
