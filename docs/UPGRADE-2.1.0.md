# Version 2.1.0: new design

## What changed

- New colours, type and icons across every screen. No emoji left in the interface.
- "My shift today" shows the day as a timeline: rostered shift, hours worked, breaks and the current time.
- Clock in and clock out need a press and hold (under a second), so a pocket tap records nothing. Keyboard users press Enter as before.
- Phones get a bottom bar (Home, Rota, Leave, Pay or Team, More), a swipe-to-close menu, and lists shown as cards.
- The home page plays one example shift.
- Animation switches off for anyone who has "reduce motion" turned on.

## Upgrading

From 2.0.1: back up, upload the new files over the old ones, keep your own `.env`, `storage/` and `public/uploads/`. There is no database change.

From 2.0.0 or older: follow UPGRADE-2.0.1.md first, including deleting `public/assets/`.

Then reload the site with a hard refresh so the browser picks up the new styles.

If your brand colour is still the old default blue (#1d4ed8), the site now shows the new green. Any other colour you chose is kept. To go blue again, pick a slightly different blue in Branding and settings.

## Credits

Icons: Lucide (ISC). Fonts: Bricolage Grotesque and Atkinson Hyperlegible (SIL Open Font License). Licence files are in `resources/icons/` and `public/static/fonts/`.
