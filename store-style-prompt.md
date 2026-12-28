# Apply the TOWN TECH store style, prompt for your coding AI

Paste this whole file together with `store-theme.css`, `brand-logo.png` and `hero-banner.jpg`.
It tells the AI how to put the finished visual style on every screen of the computer-hardware
store (Laravel API + Vue 3 SPA, Arabic RTL default with an English toggle, prices in EGP).

The style is already decided. The AI's job is to apply it, not to redesign it.

---

## 0. What you are given

- `store-theme.css`, one plain CSS file: tokens, base, and every component the store needs.
  No framework, no build step, no dependencies.
- `brand-logo.png`, the TOWN TECH mark: a neon ring, cyan and magenta, on black.
- `hero-banner.jpg`, the wide neon-city banner, optional, for the home hero.
- This prompt, where each class goes on each screen, and what not to do.
- A rendered preview image showing the header with the real logo, the banner hero, the product
  grid, a product page, the build configurator and a phone frame, plus a light-theme strip.
  That image is the target.

The brand is **TOWN TECH**, a computer-parts and builds shop. The name, the logo and the
colours below are final. Do not restyle them, do not pick a new accent.

### The identity in one paragraph

A near-black navy ground, one electric cyan for actions, one magenta for highlights, a violet
that bridges them. It reads as hardware and neon signage without turning the shop into a poster:
surfaces are flat, colour is used for meaning, and light appears only where it earns its place.
The palette is sampled from the logo:

| Token | Dark (default) | Light | Job |
|---|---|---|---|
| `--bg` / `--bg-deep` | `#0a0b12` / `#06070d` | `#f5f6fa` / `#e9ebf2` | page ground |
| `--surface` | `#0f121c` | `#ffffff` | cards, header, panels |
| `--accent` (cyan) | `#5fc8ff` | `#0b7fb8` | primary action, active, focus, total |
| `--accent-2` (magenta) | `#f4569b` | `#c0276b` | highlight: second badge, secondary button |
| `--accent-3` (violet) | `#b37fef` | `#6d3fc9` | the middle of the brand gradient |
| `--ok` | `#35d68a` | `#0e7a45` | in stock |
| `--warn` | `#f9b234` | `#9a6100` | sale / attention |
| `--danger` | `#ff5a4d` | `#c22b1e` | out of stock, errors |

Cyan, magenta and violet are the brand. Green, amber and red are status, and they must stay
visibly different from the brand hues, never use magenta where you mean "error".

### Where light is allowed

The theme has a glow budget. It is spent in exactly four places:

1. The hero (its radial backdrop, and the primary button sitting on it).
2. `.btn--primary`, a cyan halo, which grows slightly on hover.
3. The active state, the nav underline (a brand-gradient rule), the selected chip, the
   selected gallery thumb.
4. `.build__total-value`, the running total, in cyan with `--glow-text`, above a 1px
   brand-gradient hairline.

Everywhere else is flat: cards, tables, badges, headers, footers, inputs. No glowing borders, no
neon outlines on product cards, no gradient buttons, no gradient text except a single wordmark
or one headline word via `.u-brand-text`. If you are unsure, leave it flat.

---

## 1. Hard rules

1. **Do not rewrite the CSS file.** Drop it in, import it, and use its classes. If something is
   genuinely missing, add a small block at the end of the file in the same naming style. Never
   restyle a component with inline styles or a scoped `<style>`.
2. **No second design system.** No Tailwind, no Bootstrap, no component library. If the project
   already has one, remove it from the storefront views rather than layering on top.
3. **Logical properties only.** Every direction-sensitive rule uses `margin-inline`,
   `padding-inline`, `inset-inline-start`, `border-inline-start`, `text-align: start`. No
   `left` / `right` / `margin-left` anywhere in new CSS. This is what makes the RTL ⇄ LTR
   toggle work without a second stylesheet.
4. **Numbers and prices are LTR and isolated.** Any number, model name, or Latin run inside
   Arabic text goes in `.num` (`direction: ltr; unicode-bidi: isolate;`). Prices use the
   `.price` markup below. This is not cosmetic: without it `650W 80+` and `2×8GB` scramble.
5. **Two brand colours, each with a job.** Cyan `var(--accent)` acts: primary buttons, the
   active nav item, focus, the running total. Magenta `var(--accent-2)` highlights: the
   secondary button, a "new" or "featured" flag, one emphasised spec. They are never
   interchangeable and never both a primary action on the same screen. Everything else is
   neutral.
6. **Colour comes from tokens.** Never a raw hex in a Vue template or a component style.
   Light and dark both have to work, so a hardcoded colour is a bug.
7. **Dark is the default**, set as `data-theme="dark"` on `<html>`. The toggle writes
   `data-theme` on `<html>` and stores the choice in `localStorage`. Never use
   `prefers-color-scheme` alone.
8. **Fonts:** `var(--font-sans)` for UI and body, `var(--font-display)` for headings only,
   `var(--font-mono)` for SKUs and order numbers. Nothing else. Two weights per screen region
   (400/500 and 600/700), no 300, no 800.
9. **Motion is transform and opacity only**, 120–200 ms. No layout animation, no parallax, no
   auto-playing carousels.
10. **No emoji in the UI.** Icons are inline SVG with `stroke: currentColor`, 18–20 px in
    buttons, 24 px standalone. No icon font.
11. **Glow is a budget, not a decoration.** The four places listed in section 0 are the only
    ones. Use `.glow--sm` / `.glow--md` / `.glow--lg` instead of writing a `box-shadow` by
    hand, and never add a glow to a card, a badge, an input or a table row.
12. **The logo is a file, never a redraw.**
    `<img class="brand__logo" src="/images/brand-logo.png" alt="TOWN TECH">`. Do not trace it
    in SVG, do not recolour it, do not put a glow behind it, do not crop it to anything but the
    disc `.brand__logo` already applies. 32 px minimum, 40 px on desktop, 34 px in the footer.

---

## 2. Install (two steps)

```css
/* resources/css/app.css */
@import "./theme.css";
```

1. Copy `store-theme.css` to `resources/css/theme.css`. It must be imported **first**, before
   any other CSS, so its tokens are available to everything after it.
2. In `resources/views/app.blade.php`:

```html
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
      data-theme="dark">
```

The theme toggle is one line of JS:

```js
document.documentElement.dataset.theme =
  document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'
```

Tokens are defined three ways in the file, on purpose: `:root` = dark, `[data-theme="light"]`
= light, and a `prefers-color-scheme: light` block that only applies when the user has not
chosen a theme yet. Any element can also carry `data-theme` to re-theme a subtree, use that
for the light admin panel inside a dark shell if you build one.

### Brand assets

```
public/images/brand-logo.png    the mark, square, 484 × 484 or larger
public/images/hero-banner.jpg   the neon city banner, ~16:9, for the home hero only
```

The logo art is a ring on black, so the CSS crops it to a disc and the black ground falls into
the header. Keep the file square; do not pre-round or pre-trim it. The wordmark beside it
(`.brand__word`) is optional, use it when the mark is smaller than about 44 px and the letters
inside the ring stop reading.

### The banner hero (optional)

```html
<section class="hero hero--banner" style="--hero-image: url('/images/hero-banner.jpg')">
```

`--hero-scrim` is a two-layer scrim: a pool of near-black where the copy sits, and a vertical
wash that melts the photo into the next section. It is tuned for Arabic, where the copy sits on
the right. For an English `dir="ltr"` layout, override that one token with the radial's x
flipped from `76%` to `24%`, nothing else changes:

```css
[dir="ltr"] {
  --hero-scrim:
    radial-gradient(78% 84% at 24% 32%, rgba(6,7,13,.975) 0%, rgba(6,7,13,.95) 46%,
                    rgba(6,7,13,.55) 78%, rgba(6,7,13,0) 100%),
    linear-gradient(to bottom, rgba(6,7,13,.82) 0%, rgba(6,7,13,.52) 40%,
                    rgba(6,7,13,.62) 72%, rgba(6,7,13,.96) 100%);
}
```

Without the banner the plain `.hero` keeps its flat glow and needs nothing. Either way, no
headline sits on an unscrimmed photo: check the contrast at 320 px, 768 px and 1440 px.

---

## 3. Where each class goes

| Screen | Structure |
|---|---|
| **Shell (all pages)** | `.site-header > .container > .site-header__inner` with `.brand` (containing `.brand__logo` and, if needed, `.brand__word`), `.nav > .nav__link`, `.site-header__actions`, `.lang`. Mobile: `.mobile-nav` (fixed bottom, 4 items). `.site-footer` with `.site-footer__grid` and the same `.brand__logo` at 34 px. |
| **Home** | `.hero` (or `.hero.hero--banner` with `--hero-image`) > `.container > .hero__inner`, `.eyebrow`, `h1`, `.lead`, `.btn.btn--primary.btn--lg` + `.btn.btn--outline.btn--lg`, `.hero__trust`. Below: `.section` blocks, each with `.section-head` and a grid. |
| **Catalogue** | `.section-head` (title + count + "see all"), `.row` of `.chip` filters, `.grid--products` of `.p-card`. |
| **Product card** | `.p-card > .p-card__media` (SVG or `<img>`) + `.p-card__badges`, then `.p-card__body` (`.p-card__brand`, `.p-card__title`, `.p-card__spec`), then `.p-card__foot` (`.price` + `.p-card__add`). |
| **Category tile** | `.cat-tile > .cat-tile__icon` + name/count. Use in a `.grid--3` or `.grid--4`. |
| **Product page** | `.breadcrumb`, then `.pdp` (`.gallery__main` + `.gallery__thumbs` on one side, `.buybox` on the other), `.specs` table, `.compat` strip. |
| **Builds / configurator** | `.build > .build__head` + `.build__rows` of `.build-row` (+ `.build-row--empty` for an empty slot) + `.build__total`, then a primary button. On mobile add `.build-bar` (sticky total). |
| **Cart** | `.cart-line` rows, `.summary` panel on the side with `.summary__row` and `.summary__row--total`. |
| **Orders / admin** | `.card`, `.table`, `.badge`, `.alert`. Same tokens, denser spacing. |

---

## 4. Phase A: tokens and base

**Do:** import the file, set `<html>` attributes, delete any existing global stylesheet rules
that fight it (old resets, old font imports, old body background).

**Acceptance:**
- [ ] The page background is `var(--bg)` in both themes, no white flash on load.
- [ ] Toggling `data-theme` changes the whole page with no unstyled element left behind.
- [ ] `rg "margin-left|margin-right|padding-left|padding-right|left:|right:" resources/css`
      returns nothing outside the CSS file you were given.

---

## 5. Phase B: shell

Header: brand at the start, nav next, actions at the end (search, account, cart with
`.icon-btn__count`, `.lang` toggle). Mark the current page with `.nav__link--active`.
Mobile under 900 px: nav hides, `.mobile-nav` appears, `body` gets bottom padding for it.

The brand is `<a class="brand"><img class="brand__logo" src="/images/brand-logo.png"
width="40" height="40" alt="TOWN TECH">`. Set `--logo-h` rather than a width, so the disc keeps
its 1:1 ratio at every size.

**Acceptance:**
- [ ] The logo disc is crisp at 40 px on desktop and 32 px in the mobile header; the ring is
      still legible and nothing is clipped.
- [ ] The logo is never stretched, never recoloured, and never swapped for a text-only
      wordmark on desktop.
- [ ] In Arabic the brand sits on the right; in English on the left. Same markup, no CSS fork.
- [ ] The cart count is legible at 3 digits and does not shift the icon.
- [ ] The header stays usable when the cart has 0 items (hide the badge, keep the button).
- [ ] The language toggle flips `dir` and every page still lays out correctly.

---

## 6. Phase C: catalogue

Card markup, copy this shape exactly:

```html
<article class="p-card">
  <div class="p-card__media">
    <img src="…" alt="…" loading="lazy">
    <div class="p-card__badges">
      <span class="badge badge--ok badge--dot">متوفر</span>
      <span class="badge badge--sale">خصم 9%</span>
    </div>
  </div>
  <div class="p-card__body">
    <span class="p-card__brand lat">MSI</span>
    <h3 class="p-card__title">كارت شاشة MSI Ventus RTX 4060 Ti 8GB</h3>
    <span class="p-card__spec">GDDR6 · 244mm · 8-pin</span>
  </div>
  <div class="p-card__foot">
    <span class="price"><span class="price__num">24,900</span><span class="price__cur">ج.م</span></span>
    <button class="p-card__add" aria-label="أضف للسلة">…</button>
  </div>
</article>
```

Rules that matter here:
- Product photos sit on `--media-bg`, `object-fit: contain`, `aspect-ratio: 1/1`, 16% padding.
  Never crop a part photo; never put a photo on a coloured background.
- Badges go top-**start**: `badge--ok` in stock (green), `badge--out` out of stock (red),
  `badge--sale` for a discount (amber), `badge--accent` for an in-progress state such as
  "in build" (cyan), `badge--accent-2` for "new" or "exclusive" (magenta, one per screen at
  most). Maximum two badges on one card.
- Out-of-stock cards get `.p-card--out` and a disabled add button.
- Prices always show the currency as `.price__cur`, never inside the number. Old price is
  `.price.price--old` and sits after the new price in the DOM.
- The grid is `.grid--products` (auto-fill, 240 px minimum). Do not hand-write column counts.

**Acceptance:**
- [ ] Six cards and five cards both look intentional, no stretched or half-empty last row.
- [ ] A long Arabic title clamps to two lines and every card in the row stays the same height.
- [ ] `24,900 ج.م` never renders as `900,24` and never breaks the currency onto its own line.
- [ ] Keyboard focus on `.p-card__add` shows the accent ring.

---

## 7. Phase D: product page

Two columns: media and specs on the start side, `.buybox` on the end side, collapsing to one
column under 900 px.

Order inside `.buybox`: brand line → `h1.buybox__title` → stock/sale badges → `.buybox__price`
(current + old) → `.compat` (compatibility line) → `.buybox__actions` (`.qty` + primary button)
→ delivery/warranty row. Put the specs in a `.specs` table, label in `th`, value in `td`,
numbers in `.num`.

**Acceptance:**
- [ ] Every part page shows a compatibility line. Green `.compat` when it fits, `.compat--warn`
      when it needs a bigger PSU or case, `.compat--bad` when it does not fit at all.
- [ ] The buy button is full width on mobile and never wraps its label.
- [ ] The gallery has a visible selected state (`.gallery__thumb--active`).

---

## 8. Phase E: builds (the most important screen)

A build is a list of part rows plus a total that is always visible. Two modes, one component:

- **Ready-made build** (created in admin): rows are fixed, show the part and its price, and the
  total is the build price. No remove buttons, use the 4-column row by setting
  `style="--build-cols: 24px 44px minmax(0,1fr) auto"` on the `.build` wrapper.
- **Customer build**: every row has a remove button (5-column default), plus one
  `.build-row--empty` per missing slot ("أضف كيسة").

Row markup:

```html
<div class="build-row">
  <span class="build-row__idx">4</span>
  <span class="build-row__thumb"><img src="…" alt=""></span>
  <span>
    <span class="build-row__name">MSI RTX 4060 Ti 8GB</span>
    <span class="build-row__spec">كارت الشاشة · 244mm</span>
  </span>
  <span class="build-row__price">24,900</span>
  <button class="build-row__remove" aria-label="شيل القطعة">×</button>
</div>
```

The total:

```html
<div class="build__total">
  <div>
    <div class="build__total-label">الإجمالي</div>
    <div class="build__total-note">6 قطع · شامل التركيب</div>
  </div>
  <div class="build__total-value">49,950 <small>ج.م</small></div>
</div>
```

Rules:
- The total is computed on the server **and** mirrored in the Vue state. Never let the number
  on screen be the source of truth for the price charged.
- `.build__total-value` is cyan with a soft glow above a 1px brand-gradient hairline. It is the
  only number on the site that glows, and it is the only place a gradient rule is allowed
  besides the active nav underline and `.neon-rule`. Do not add the glow to the row prices, the
  cart subtotal or the order total in admin.
- Update the total without a page reload or a layout jump: same width, tabular numerals.
- On mobile, add `.build-bar` so the total and the add button stay on screen while scrolling.
- Empty slots are visible, dashed, and clickable. A build with an empty slot cannot be added to
  the cart, show the reason in a `.compat--warn` strip, not an alert popup.

**Acceptance:**
- [ ] Adding or removing a part changes the total immediately and the rows do not reflow.
- [ ] The total reads correctly in RTL (`49,950 ج.م`) and in LTR.
- [ ] A build with a missing required part cannot be added to the cart.
- [ ] On a 390 px phone the total is visible without scrolling.

---

## 9. Phase F: cart, checkout, orders

- Cart rows: `.cart-line` (72 px media, name + meta, qty, line total).
- Order summary: `.summary` panel with `.summary__row` per line and `.summary__row--total`.
  Shipping shows the real rate per governorate; a zero total is a bug, not a style.
- Empty cart: `.empty` with an icon, one sentence, and one button back to the catalogue.
- Order confirmation: `.card` with order number in `.mono`, status as `.badge`.

**Acceptance:**
- [ ] Subtotal + shipping = total, in both themes, at 320 px and at 1440 px.
- [ ] Every form field has a `.label`, and errors use `.help.help--error` under the field.
- [ ] No spinner replaces the page; use `.skeleton` blocks in place of content.

---

## 10. Phase G: admin

Same tokens, denser rhythm. Tables use `.table`; page sections use `.card` with `.card__head`
and `.card__foot`. Status is always `.badge` + text, never colour alone. Destructive actions
use `.btn--danger` and ask for confirmation. The build editor reuses the exact storefront
`.build` markup so what the admin sees is what the customer gets.

**Acceptance:**
- [ ] Admin works in light and dark.
- [ ] Numbers in tables are tabular so columns line up.
- [ ] Every list has an `.empty` state.

---

## 11. Phase H: finish

- Focus ring on every interactive element (it is in the base layer, do not remove it).
- `prefers-reduced-motion` is honoured (already in the file, do not override it).
- Images: `loading="lazy"` below the fold, `width`/`height` set to avoid layout shift.
- 404, error and loading states styled with `.empty`, `.alert`, `.skeleton`.
- Print stylesheet only for the order/invoice page.

---

## 12. Don't

- Don't invent a third brand colour, and don't use cyan and magenta as two primary actions on
  one screen.
- Don't glow anything outside the four places in section 0. No neon card borders, no gradient
  buttons, no coloured drop shadows on hover.
- Don't redraw, recolour, rotate or add a glow behind the logo, and don't use it as a repeating
  background or a watermark over product photos.
- Don't put text on top of product photos.
- Don't use `border-radius` values outside the token scale.
- Don't centre-align body copy or prices.
- Don't animate anything on scroll.
- Don't add a dark/light stylesheet fork, the tokens handle it.
- Don't invent Arabic copy in the components; pull it from the translations file.
- Don't set `Content-Type` by hand on multipart uploads, and don't build image URLs from
  `/storage/` on the site host, both are known bugs from the previous project.

---

## 13. Definition of done

1. The six screens in the preview image match the preview at 1440 px, in dark and light: the
   header with the real logo, the banner hero, the product grid, the product page, the build
   configurator with its glowing total, and the phone frame.
2. A search for `box-shadow` in new component code finds nothing outside the utilities in the
   CSS file, the glow budget is respected.
3. The banner hero's Arabic headline is readable at 320 px, 768 px and 1440 px, and the logo is
   legible at 32 px.
4. The whole store works at 390 px with no horizontal scroll.
5. Arabic is the default and English is a complete second pass, no missing translations, no
   broken layout when `dir="ltr"`.
6. No raw hex, no `!important` outside the file you were given, no inline colour styles.
7. `rg "left:|right:" resources/css resources/js` finds nothing directional in new code.

## 14. Report back with

- A screenshot of each of the six screens in dark and in light.
- One line confirming where glow appears in your build, and that nothing else glows.
- The result of the two `rg` checks in Phase A and the one in Definition of done.
- Anything you had to add to the CSS file, and why.
- Anything in the preview you could not reproduce, with the reason.
