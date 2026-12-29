# Walkridge support

Setup help and fixes for Walkridge. Live concept: [walkridge.matthummel.com](https://walkridge.matthummel.com/).

## Contents

1. [Where to start](#where-to-start)
2. [Requirements](#requirements)
3. [Install](#install)
4. [Theme Settings](#theme-settings)
5. [Update Theme](#update-theme)
6. [Gutenberg blocks](#gutenberg-blocks)
7. [WooCommerce shop](#woocommerce-shop)
8. [Child theme](#child-theme)
9. [SEO](#seo)
10. [FAQ](#faq)
11. [Troubleshooting](#troubleshooting)
12. [Demo vs your site](#demo-vs-your-site)
13. [How to get help](#how-to-get-help)

---

## Where to start

| Need | Go here |
|---|---|
| Live concept | [walkridge.matthummel.com](https://walkridge.matthummel.com/) |
| Install the theme | [Install](#install) |
| Brand, phone, hours, logo | **Appearance → Theme Settings** · [docs/THEME-SETTINGS.md](docs/THEME-SETTINGS.md) |
| Live preview of the same settings | **Appearance → Customize → Identity** |
| Newer zip | **Appearance → Update Theme** · [docs/UPDATE-THEME.md](docs/UPDATE-THEME.md) |
| Seed page layouts | Theme Settings → Advanced, or **Tools → Walkridge Blocks** · [docs/BLOCKS.md](docs/BLOCKS.md) |

---

## Requirements

| | Minimum |
|---|---|
| WordPress | **6.6** (tested through 6.8) |
| PHP | **8.3** |
| WooCommerce | Optional. Required only to sell bookable tour products |
| Theme folder name | **`walkridge`** |

---

## Install

1. If your download holds several zips, unzip it first.
2. **Appearance → Themes → Add New → Upload Theme** → `walkridge.zip`.
3. Activate. Confirm the directory is `wp-content/themes/walkridge`.
4. Optional: install WooCommerce from wordpress.org. Disable **Coming soon** if the shop shows a placeholder.
5. **Appearance → Theme Settings** — name, phone, email, hours, logo, header CTA.
6. **Appearance → Menus** — Primary and Footer.
7. Publish Pages with slugs `tours`, `guides`, `area`, `contact` (plus a static front page).
8. Seed layouts: Theme Settings → Advanced, or Tools → Walkridge Blocks.

---

## Theme Settings

**Appearance → Theme Settings** is the graphical front door. The same settings are under **Customize → Identity** if you want a live preview.

| Card | What it covers |
|---|---|
| Brand | Site title, office name, subtitle, logo (or compass mark) |
| Contact desk | Phone, email, address, hours |
| Header & booking | CTA label/URL (empty URL uses the Woo shop) |
| Footer & social | Author credit, Twitter/X, Facebook, Instagram, TripAdvisor |
| Advanced (collapsed) | Light/dark default, concept badge, gold accent hex, block seed, Customizer links, Update Theme |

Light parchment is first-run. The header sun/moon control stores a visitor preference in the browser and does not change the site-wide default.

Details: [docs/THEME-SETTINGS.md](docs/THEME-SETTINGS.md).

---

## Update Theme

**Appearance → Update Theme** installs the newest version of the theme.

1. Open **Appearance → Update Theme**.
2. Click **Install latest GitHub Release**, or **Upload ZIP**.

Details: [docs/UPDATE-THEME.md](docs/UPDATE-THEME.md).

---

## Gutenberg blocks

Home, Tours, Guides, Area, Contact, and Refund Policy are built from blocks. Seeded layouts use the **Walkridge** block category (`walkridge/*`). Edit the words in the block editor.

Catalog and seeded page map: [docs/BLOCKS.md](docs/BLOCKS.md). Per-block notes: [docs/blocks/](docs/blocks/).

The editor shows the same colours as your site. The header and footer are hidden while you edit.

---

## WooCommerce shop

WooCommerce is optional. Without it, marketing pages, contact, and the blog still run; booking CTAs fall back to `/shop` or the Theme Settings CTA URL.

With WooCommerce active:

- Sample tours are added as products in a Tours category
- `/tours` includes a product grid so bookings go to product permalinks
- Shop, product, cart, checkout, and account pages match the theme
- Header cart count appears when a cart URL exists

Turn off WooCommerce **Coming soon** mode. Demo prices are fiction. Checkout on the live concept is sample-only.

Bookings and Field Map are separate plugins, **not** part of the theme.

---

## Child theme

Use a child theme (template: `walkridge`) for your own CSS. Activate it after the parent, and keep the parent folder named `walkridge`.

---

## SEO

Native title, description, canonical, Open Graph, and Twitter tags **yield** when Yoast, Rank Math, SEOPress, or AIOSEO is active. No LocalBusiness / NAP schema pack. Put name, address, and phone in Theme Settings and page copy.

---

## FAQ

**Do I need extra plugins?**  
WooCommerce only if you sell tours. Regular SEO ships with the theme. Bookings and Field Map are optional add-on plugins.

**Where do I change the phone number?**  
Appearance → Theme Settings. Demo numbers stay in the `555` range until you replace them.

**How do I hide the concept badge?**  
Theme Settings → Advanced → uncheck “Show concept demo badge.” Uncheck the credit box to drop the footer author line.

**The folder got renamed and assets 404.**  
Rename it back to `walkridge`.

**White screen after install.**  
Check that your host runs PHP 8.3 or newer, then upload a fresh `walkridge.zip`.

**Gutenberg comments leaked as page text (`<!-- wp:walkridge/...` or `&lt;!-- wp:`).**  
Update to 1.7.2. Then re-seed from Tools → Walkridge Blocks and clear your page cache. Re-seeding replaces the text on the sample pages, including your edits, so copy anything you want to keep first.

**Can I use Elementor?**  
The theme is not built around a page builder. Marketing pages expect Walkridge blocks.

---

## Troubleshooting

### Styles are missing or look wrong after an update

Clear your host’s page cache (for example LiteSpeed), and your CDN if you use one.

### You see raw block comments on a page

Update to theme 1.7.2, then re-seed from Tools → Walkridge Blocks. This replaces your edits on the sample pages, so copy them first.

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
