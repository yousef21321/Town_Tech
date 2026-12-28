# Apply the store style — prompt for your coding AI

Paste this whole file together with `store-theme.css`. It tells the AI how to put the
finished visual style on every screen of the computer-hardware store (Laravel API + Vue 3
SPA, Arabic RTL default with an English toggle, prices in EGP).

The style is already decided. The AI's job is to apply it, not to redesign it.

---

## 0. What you are given

- `store-theme.css` — one plain CSS file: tokens, base, and every component the store needs.
  No framework, no build step, no dependencies.
- This prompt — where each class goes on each screen, and what not to do.
- A rendered preview image showing the home hero, the product grid, a product page, the build
  configurator and a phone frame. That image is the target.

The shop name used in the preview ("Pixel Parts") is a placeholder. Use the real name.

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
5. **One accent colour.** `var(--accent)` is for primary actions, the active nav item, focus
   rings, and the "in build" state. Everything else is neutral. No second brand colour.
6. **Colour comes from tokens.** Never a raw hex in a Vue template or a component style.
   Light and dark both have to work, so a hardcoded colour is a bug.
7. **Dark is the default**, set as `data-theme="dark"` on `<html>`. The toggle writes
   `data-theme` on `<html>` and stores the choice in `localStorage`. Never use
   `prefers-color-scheme` alone.
8. **Fonts:** `var(--font-sans)` for UI and body, `var(--font-display)` for headings only,
   `var(--font-mono)` for SKUs and order numbers. Nothing else. Two weights per screen region
   (400/500 and 600/700) — no 300, no 800.
9. **Motion is transform and opacity only**, 120–200 ms. No layout animation, no parallax, no
   auto-playing carousels.
10. **No emoji in the UI.** Icons are inline SVG with `stroke: currentColor`, 18–20 px in
    buttons, 24 px standalone. No icon font.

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
chosen a theme yet. Any element can also carry `data-theme` to re-theme a subtree — use that
for the light admin panel inside a dark shell if you build one.

---

## 3. Where each class goes

| Screen | Structure |
|---|---|
| **Shell (all pages)** | `.site-header > .container > .site-header__inner` with `.brand`, `.nav > .nav__link`, `.site-header__actions`, `.lang`. Mobile: `.mobile-nav` (fixed bottom, 4 items). `.site-footer` with `.site-footer__grid`. |
| **Home** | `.hero > .container > .hero__inner`, `.eyebrow`, `h1`, `.lead`, `.btn.btn--primary.btn--lg` + `.btn.btn--outline.btn--lg`, `.hero__trust`. Below: `.section` blocks, each with `.section-head` and a grid. |
| **Catalogue** | `.section-head` (title + count + "see all"), `.row` of `.chip` filters, `.grid--products` of `.p-card`. |
| **Product card** | `.p-card > .p-card__media` (SVG or `<img>`) + `.p-card__badges`, then `.p-card__body` (`.p-card__brand`, `.p-card__title`, `.p-card__spec`), then `.p-card__foot` (`.price` + `.p-card__add`). |
| **Category tile** | `.cat-tile > .cat-tile__icon` + name/count. Use in a `.grid--3` or `.grid--4`. |
| **Product page** | `.breadcrumb`, then `.pdp` (`.gallery__main` + `.gallery__thumbs` on one side, `.buybox` on the other), `.specs` table, `.compat` strip. |
| **Builds / configurator** | `.build > .build__head` + `.build__rows` of `.build-row` (+ `.build-row--empty` for an empty slot) + `.build__total`, then a primary button. On mobile add `.build-bar` (sticky total). |
| **Cart** | `.cart-line` rows, `.summary` panel on the side with `.summary__row` and `.summary__row--total`. |
| **Orders / admin** | `.card`, `.table`, `.badge`, `.alert`. Same tokens, denser spacing. |

---

## 4. Phase A — tokens and base

**Do:** import the file, set `<html>` attributes, delete any existing global stylesheet rules
that fight it (old resets, old font imports, old body background).

**Acceptance:**
- [ ] The page background is `var(--bg)` in both themes, no white flash on load.
- [ ] Toggling `data-theme` changes the whole page with no unstyled element left behind.
- [ ] `rg "margin-left|margin-right|padding-left|padding-right|left:|right:" resources/css`
      returns nothing outside the CSS file you were given.

---

## 5. Phase B — shell

Header: brand at the start, nav next, actions at the end (search, account, cart with
`.icon-btn__count`, `.lang` toggle). Mark the current page with `.nav__link--active`.
Mobile under 900 px: nav hides, `.mobile-nav` appears, `body` gets bottom padding for it.

**Acceptance:**
- [ ] In Arabic the brand sits on the right; in English on the left. Same markup, no CSS fork.
- [ ] The cart count is legible at 3 digits and does not shift the icon.
- [ ] The header stays usable when the cart has 0 items (hide the badge, keep the button).
- [ ] The language toggle flips `dir` and every page still lays out correctly.

---

## 6. Phase C — catalogue

Card markup — copy this shape exactly:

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
- Badges go top-**start**: `badge--ok` in stock, `badge--out` out of stock, `badge--sale` for a
  discount, `badge--accent` for "new". Maximum two badges on one card.
- Out-of-stock cards get `.p-card--out` and a disabled add button.
- Prices always show the currency as `.price__cur`, never inside the number. Old price is
  `.price.price--old` and sits after the new price in the DOM.
- The grid is `.grid--products` (auto-fill, 240 px minimum). Do not hand-write column counts.

**Acceptance:**
- [ ] Six cards and five cards both look intentional — no stretched or half-empty last row.
- [ ] A long Arabic title clamps to two lines and every card in the row stays the same height.
- [ ] `24,900 ج.م` never renders as `900,24` and never breaks the currency onto its own line.
- [ ] Keyboard focus on `.p-card__add` shows the accent ring.

---

## 7. Phase D — product page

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

## 8. Phase E — builds (the most important screen)

A build is a list of part rows plus a total that is always visible. Two modes, one component:

- **Ready-made build** (created in admin): rows are fixed, show the part and its price, and the
  total is the build price. No remove buttons — use the 4-column row by setting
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
- Update the total without a page reload or a layout jump: same width, tabular numerals.
- On mobile, add `.build-bar` so the total and the add button stay on screen while scrolling.
- Empty slots are visible, dashed, and clickable. A build with an empty slot cannot be added to
  the cart — show the reason in a `.compat--warn` strip, not an alert popup.

**Acceptance:**
- [ ] Adding or removing a part changes the total immediately and the rows do not reflow.
- [ ] The total reads correctly in RTL (`49,950 ج.م`) and in LTR.
- [ ] A build with a missing required part cannot be added to the cart.
- [ ] On a 390 px phone the total is visible without scrolling.

---

## 9. Phase F — cart, checkout, orders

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

## 10. Phase G — admin

Same tokens, denser rhythm. Tables use `.table`; page sections use `.card` with `.card__head`
and `.card__foot`. Status is always `.badge` + text, never colour alone. Destructive actions
use `.btn--danger` and ask for confirmation. The build editor reuses the exact storefront
`.build` markup so what the admin sees is what the customer gets.

**Acceptance:**
- [ ] Admin works in light and dark.
- [ ] Numbers in tables are tabular so columns line up.
- [ ] Every list has an `.empty` state.

---

## 11. Phase H — finish

- Focus ring on every interactive element (it is in the base layer — do not remove it).
- `prefers-reduced-motion` is honoured (already in the file — do not override it).
- Images: `loading="lazy"` below the fold, `width`/`height` set to avoid layout shift.
- 404, error and loading states styled with `.empty`, `.alert`, `.skeleton`.
- Print stylesheet only for the order/invoice page.

---

## 12. Don't

- Don't add a second accent colour, a gradient (the hero glow is the only one), or a glow.
- Don't put text on top of product photos.
- Don't use `border-radius` values outside the token scale.
- Don't centre-align body copy or prices.
- Don't animate anything on scroll.
- Don't add a dark/light stylesheet fork — the tokens handle it.
- Don't invent Arabic copy in the components; pull it from the translations file.
- Don't set `Content-Type` by hand on multipart uploads, and don't build image URLs from
  `/storage/` on the site host — both are known bugs from the previous project.

---

## 13. Definition of done

1. The five screens in the preview image match the preview at 1440 px, in dark and light.
2. The whole store works at 390 px with no horizontal scroll.
3. Arabic is the default and English is a complete second pass — no missing translations, no
   broken layout when `dir="ltr"`.
4. No raw hex, no `!important` outside the file you were given, no inline colour styles.
5. `rg "left:|right:" resources/css resources/js` finds nothing directional in new code.

## 14. Report back with

- A screenshot of each of the five screens in dark and in light.
- The result of the two `rg` checks in Phase A and the one in Definition of done.
- Anything you had to add to the CSS file, and why.
- Anything in the preview you could not reproduce, with the reason.
