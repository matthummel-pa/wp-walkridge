# Theme Settings

**Appearance → Theme Settings** is the graphical front door for Walkridge identity. Buyer summary: [Walkridge support](../SUPPORT.md).

## What you can change

The same settings as the Customizer, shown as visual cards:

- Brand (site title, office name, subtitle, tagline, logo)
- Contact desk (phone, email, address, hours)
- Header & booking (CTA + rails)
- Footer & social
- **Advanced settings** (collapsed): **default colour theme (light parchment is first-run; dark is optional)**, demo badge, author credit, gold accent override, Customizer deep links, demo content, Update Theme

Saving here is the same as saving Identity in the Customizer. The two never fight.

## What you promise

The lines by the booking button and in the footer, one per line, plus the two info strip lines about when tours run and who guides them. The promises show on every page, and the info strip lines wherever you use the Info Strip block. Keep only what is true for your company. Clear a field to hide it.

## Colour theme

**Light parchment is the default.** Theme Settings → Advanced (or Customize → Identity) sets `wr_color_scheme` to `light` or `dark`. The header sun/moon control still lets each visitor switch; that choice is stored in the browser (`wr-color-scheme`) and does not change the site-wide default.

## Logo

The logo picker writes WordPress `custom_logo`. Clearing it returns the compass mark.

## Accent color

Advanced → gold accent override (`wr_accent_color`) injects `--gold-500` / `--gold-600` when a valid hex is saved. Leave empty to keep the bundled slate/gold tokens.

## Demo content

Advanced can add demo versions of Home, Tours, Guides, Area, Contact, and Refund Policy after save, plus five tours when WooCommerce is active. They are added as drafts, and pages you already have are not changed. **Tools → Walkridge Blocks** has the same button.
