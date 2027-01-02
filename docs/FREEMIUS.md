# Selling Walkridge through Freemius

Freemius handles checkout, sales tax, license keys, downloads and updates. The theme stays GPLv2 or later.

| Edition | What it has |
| --- | --- |
| **Walkridge (free)** | The full theme: all 22 blocks, demo page layouts, WooCommerce tours, Theme Settings |
| **Walkridge Pro** | Everything in free, plus the Walkridge Bookings and Walkridge Field Map plugins and Tools → Block Generator. Email support and a year of updates |

Freemius product `48940`, store `21514`. Pro plan `86435`, billed yearly: 1 site $59.99, 5 sites $99.99, unlimited $199.99. Free plan `86433`.

## How the split works

- This repo is the Pro build. Pro-only code lives in `app/pro__premium_only/`.
- `walkridge_is_pro()` in `functions.php` is the one gate: the Pro folder exists and the license allows premium code. With Freemius off, the folder alone is enough.
- Freemius builds the free version from the Pro upload. It drops the folder named by `@fs_premium_only` in `style.css`.
- Keep the array in `fs_dynamic_init()` literal. The Freemius deployment scanner reads it from the file and rejects constants.
- Bookings and Field Map stay separate plugins, so buyers keep their bookings if they change themes. The Pro zip carries them as zips, and **Appearance → Pro Plugins** installs, updates and activates them.
- Blocks made with the Block Generator keep rendering after a downgrade to free. Only the screen that edits them goes away.

## Updates

Freemius installs get updates from Freemius. The GitHub updater (**Appearance → Update Theme**) shows only when Freemius is off, so a free site is never offered a GitHub build.

Freemius is off on `walkridge.matthummel.com`. To turn it off anywhere else, add this to `wp-config.php`:

```php
define('WALKRIDGE_FREEMIUS_ID', '');
```

## Releasing

One-time setup in GitHub → Settings → Secrets and variables → Actions:

- Secret `FREEMIUS_API_TOKEN`: the product's API Bearer token (Freemius → Settings → API & Keys). Not the secret key.
- Variable `FREEMIUS_PRODUCT_ID`: `48940`.

Each release:

1. Bump `Version:` in `style.css` and `Stable tag` in `readme.txt`, and add a `CHANGELOG.md` entry. If a companion plugin changed, bump its own `Version:` too, or buyers won't see an Update button.
2. Merge to `main`, then push the tag yourself: `git tag v1.10.0 && git push origin v1.10.0`. A tag made by another workflow does not start this one.
3. `release-freemius.yml` attaches the free zip to the GitHub Release and uploads the Pro zip to Freemius as pending. The repo is public, so the Pro zip is never attached.
4. In Freemius → Deployment, install both generated zips on a test site, then set the version to Released.

To upload by hand, run `bin/build-theme-zip.sh` and add `dist-theme/walkridge-pro.zip` under Freemius → Deployment → Add New Version.
