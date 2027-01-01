# Marketplace pack

Walkridge is sold through Freemius as Free and Pro: see [FREEMIUS.md](../FREEMIUS.md). These are the listing notes and store images. Buyer-facing install and troubleshooting live in [SUPPORT.md](../../SUPPORT.md). Pitch and screenshots: [README.md](../../README.md).

## What to ship

| Piece | Where |
|---|---|
| Free zip | `bin/build-theme-zip.sh` → `dist-theme/walkridge-free.zip`, attached to the GitHub Release |
| Pro zip | The same script → `dist-theme/walkridge-pro.zip`, uploaded to Freemius only |
| Child theme | `child-theme/` |
| Documentation | Copy `README.md`, `SUPPORT.md`, and this folder into `Documentation/` of the outer pack |
| Screenshots | [`screenshots/`](screenshots/) — version 1.8.0, 1440 desktop, 390 mobile, 1200×900 store crops |
| Compass mark | [`../brand/walkridge-mark.svg`](../brand/walkridge-mark.svg) |

Do not commit either zip to `main`. Do not put this developer hub inside a theme zip, and do not bundle WooCommerce. Bookings and Field Map go in the Pro zip only.

## Screenshots

Captured on 2027-01-01 from a local WordPress 7.2 and WooCommerce 11.4.2 site running theme **1.8.0** with the demo pages and tours, in the light theme. Tour photos are the public domain images bundled with the theme. Portfolio write-up: [matthummel.com/projects/walkridge](https://matthummel.com/projects/walkridge/).

| File | Viewport | Route |
|---|---|---|
| `home-desktop.png` | ~1440×900 | `/` |
| `home-mobile.png` | ~390×844 | `/` |
| `home-store-1200x900.png` | 1200×900 | `/` |
| `tours-desktop.png` / `tours-mobile.png` / `tours-store-1200x900.png` | | `/tours/` |
| `shop-desktop.png` / `shop-mobile.png` / `shop-store-1200x900.png` | | `/shop/` |
| `product-desktop.png` / `product-mobile.png` / `product-store-1200x900.png` | | walking-tour product |
| `guides-*` | | `/guides/` |
| `area-*` | | `/area/` |
| `contact-*` | | `/contact/` |
| `cart-*` | | `/cart/` (empty Woo cart) |

README embeds a subset from [`../readme/`](../readme/).

## Honesty for the listing

- Concept demo. `555` phones, `@walkridge.test`.
- Sample reviews on the live site are labeled as sample. Do not invent star ratings.
- Sage + Acorn is a ThemeForest / own-store product. WordPress.org is a later lite listing, not a promised first-pass approval.
