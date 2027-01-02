# Walkridge on WordPress 7.2

**Date:** January 2, 2027
**Result:** passed, after the fixes in 1.9.1
**Tested by:** Claude Code, for Matt Hummel

## Versions

| | |
| --- | --- |
| WordPress | 7.2, clean install |
| Walkridge | 1.9.0 (first run), then 1.9.1, Free and Pro zips from `bin/build-theme-zip.sh` |
| WooCommerce | 11.4.2 |
| Walkridge Bookings / Field Map | 1.1.1 then 1.1.2 / 2.0.0 |
| PHP / database | 8.3.6 / MariaDB 10.11.14 |
| Browser | Chromium, run by Playwright |
| Debug | `WP_DEBUG` and `WP_DEBUG_LOG` on |

## Method

1. Install the Free zip, activate it, add the demo content, publish it.
2. Install the Pro zip over it, then Bookings and Field Map from Appearance → Pro Plugins.
3. Run `tests/browser/compat.mjs`. It opens 17 pages at 320, 390 and 1280px in light and dark, runs axe-core with the WCAG 2.2 A and AA rules, inserts every block and pattern in the editor, saves and reopens them, and opens the admin screens.
4. Do the purchase and form steps below.
5. Read the debug log.

## Results

| Check | 1.9.0 | 1.9.1 |
| --- | --- | --- |
| Automated checks, Pro, Freemius switched off | 399 passed, 240 failed | 643 passed, 0 failed |
| Automated checks, Free, Freemius on | not run | 641 passed, 3 failed before the Appearance menu fix; 644 passed, 0 failed after |
| Wider checks added after code review (filled checkout, 1920px screen, h1 cases), Free and Pro | not run | 790 passed, 7 failed before the last fixes; 797 passed, 0 failed after, in both |
| Freemius screen on a new Free install: opens, Skip works, Theme Settings loads | not run | passed |
| All 22 blocks insert, preview, save and reopen | passed | passed |
| Book a date and pay through the block checkout | passed | passed |
| Booking refused when it would oversell a departure | passed | not repeated |
| Contact form | passed | not repeated |
| Newsletter form, classic cart and checkout, child theme, image upload, Field Map on a page | not run | passed |
| PHP errors or deprecations from the theme or its plugins | none found | none found |

34 of the 240 failures were the test's own mistake: it did not know that dark mode has no `data-theme` attribute. Many others repeat across all four page sizes. The rest were layout and contrast faults in the theme. None were traced to WordPress 7.2.

The first runs had Freemius switched off, which hid one fault: until the owner opted in, skipped or activated a license, Menus, Widgets, Customize and Theme Settings were missing from Appearance. A check for that is now part of the test.

The log does hold one deprecation, `WP_User_Query` with `who`. It comes from a request to WordPress's own users endpoint, not from this theme.

## Limits

- One server, one browser engine. Safari, Firefox and real phones were not tested.
- No paid gateway. Orders used cash on delivery.
- The network was closed, so map tiles, avatars, update checks, opting in to Freemius and activating a license were not tested.
- No other plugins were active.
- Automated accessibility checks find only some problems. A manual keyboard and VoiceOver pass is still needed.
- Upgrades from an older live site were not tested.
