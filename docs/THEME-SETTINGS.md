# Theme Settings

**Appearance → Theme Settings** is the graphical front door for Walkridge identity. Buyer summary: [Walkridge support](../SUPPORT.md).

## What you can change

The same settings as the Customizer, shown as visual cards:

- Brand (site title, office name, subtitle, tagline, logo)
- Contact desk (phone, email, address, hours)
- Header & booking (CTA + rails)
- Footer & social
- **Advanced settings** (collapsed): **default colour theme (light parchment is first-run; dark is optional)**, demo badge, author credit, gold accent override, Customizer deep links, block seeding, Update Theme

Saving here is the same as saving Identity in the Customizer. The two never fight.

## Colour theme

**Light parchment is the default.** Theme Settings → Advanced (or Customize → Identity) sets `wr_color_scheme` to `light` or `dark`. The header sun/moon control still lets each visitor switch; that choice is stored in the browser (`wr-color-scheme`) and does not change the site-wide default.

## Logo

The logo picker writes WordPress `custom_logo`. Clearing it returns the compass mark.

## Accent color

Advanced → gold accent override (`wr_accent_color`) injects `--gold-500` / `--gold-600` when a valid hex is saved. Leave empty to keep the bundled slate/gold tokens.

## Block seed

Advanced can seed concept page layouts after save. That overwrites Home, Tours, Guides, Area, Contact, and Refund Policy with Walkridge Gutenberg blocks. Use **Tools → Walkridge Blocks** for migrate-only runs.
