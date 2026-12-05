# نقشة Backend

Laravel 13 application serving three things from one codebase:

- **Storefront** — Livewire 4, Arabic/RTL by default (`/`)
- **Admin panel** — Filament 5, Arabic/RTL (`/admin`)
- **JSON API** — consumed by the Flutter app (`/api/v1`)

## Setup

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm run build          # or `npm run dev` while working on the storefront
php artisan serve
```

Seeded staff (password `password`):

| Email | Role | Sees |
| --- | --- | --- |
| `admin@naqsha.test` | admin | everything, including staff accounts |
| `orders@naqsha.test` | order manager | catalogue, orders, inventory, analytics |
| `packer@naqsha.test` | packer | orders only |

In production, run the scheduler (`php artisan schedule:work`) — it releases stock
reservations whose payment window has expired.

## Language and direction

Arabic is the default for everyone and `Accept-Language` is deliberately ignored: most devices
in the target market report an English OS locale, which would otherwise hand an Arabic-first
storefront to English speakers by accident. English is served only when explicitly chosen,
and switching flips the whole page to LTR.

- Copy lives in `lang/ar/naqsha.php` and `lang/en/naqsha.php`; a test asserts the two files
  have identical keys.
- Product content is stored per language (`name_ar` / `name_en`) and falls back to Arabic, so a
  half-translated catalogue never renders an empty label.
- The Filament panel picks up Arabic and RTL from the package's own translations.
- Layouts use logical CSS properties, so nothing needs per-direction overrides.

## Domain model

```
products ──┬── can_specs                (capacity, material — cans only)
           ├── recommendation_sets ──── recommendation_set_items
           ├── inventory_items
           ├── stock_movements
           └── media                    (gallery + ordered 360° frames)

orders ──── order_items                 (can rows; items link back via linked_can_order_item_id)
delivery_zones
analytics_events
```

A can has zero, one, or many **recommendation sets** — named, reorderable, individually
toggleable bundles.

## The buying flow

Two steps, and the can is committed between them:

1. **`/cans/{slug}`** — the can and how many of it. "أضف العلبة إلى السلة" puts an *unfilled*
   can line in the cart and goes straight to step two.
2. **`/cart/{line}/fill`** — the curated sets and the free item picker, on one screen. Taking a
   set and picking items by hand are two ways of answering the same question, so they sit side
   by side rather than behind separate steps.

Committing the can first is what lets the filling step price minimums correctly: `min_order_qty`
applies to the order, so an item with a minimum of four is four pieces in one can but two pieces
each across two. The can count has to be known before that can be worked out.

Every change on the filling screen is written to the cart as it happens, so leaving the page
never loses work, and reopening a line restores it — including whether a set was taken as-is,
which is what the bundle discount depends on.

A can left unfilled is flagged in the cart and again at checkout, but does not block the order:
an empty can is a real product at a real price. Flip that in `CheckoutPage` if you would rather
refuse it.

Whichever path a customer takes, the picker enforces the can's capacity, respects each
product's `min_order_qty`, and cascades the can quantity onto every item inside it.

## Inventory

Every stock change is written as a `stock_movements` row — counters are never decremented
directly, so damage and shrinkage stay traceable.

```
order placed   → reserve      (reserved_stock up, on-hand untouched)
payment verified → reservation stops expiring
order packed   → sale         (on-hand down, reservation cleared)
cancelled      → release      (reservation returned, or goods returned if already committed)
window expired → released automatically by the hourly scheduled task
```

Stock is reserved **at placement, not at payment**, because both payment methods leave a gap
between the two; without a reservation the shop would oversell during it.
`NAQSHA_RESERVATION_HOURS` controls how long an unverified reservation holds stock.

A recommendation set is only offered when every item in it is in stock — otherwise the shop
recommends something the warehouse cannot fulfil.

## Admin theme

The panel uses a custom Filament theme (`resources/css/filament/admin/theme.css`). Filament's
stock build contains only its own `fi-*` classes, so Tailwind utilities used in custom panel
views need this theme to be generated at all. It scans `app/Filament/**` and
`resources/views/filament/**` — put custom panel views under those paths and run `npm run build`
after adding classes.

## Product photography

Staff shoot products with the phone they already have. Open a product in the admin panel and
press **تصوير المنتج** (`/admin/products/{id}/capture`).

**What you need:** something that turns (a lazy Susan, or the printable paper dial the studio
generates), a plain light background, and a way to prop the phone up. The phone must not move —
the product turns, the camera does not.

**The shoot:** pick 12, 16, 24 or 36 shots. The studio shows a live viewfinder with the first
frame held faintly over it so each later shot lines up, and an auto mode that snaps on a timer
and beeps, so you can watch the product instead of the screen.

**What the server does with them** (`SpinGenerator`):

1. Corrects EXIF rotation and flattens each frame onto white.
2. Trims each frame against its own background to find the product, takes the **union** of
   those boxes, pads and squares it, and crops every frame to that one window. Framing and
   scale then stay put across the turn. Per-frame cropping would look worse — a product's
   silhouette changes as it rotates, so the crop would chase it.
3. Falls back to a plain centre crop when the background was never plain enough to trim.
4. Scales down (never up) to a uniform square and stores the frames in shot order.
5. Publishes the whole turn as **one looping animated WebP** (GIF where the host cannot write
   animated WebP), used on catalogue cards, in the app's list rows, and anywhere a spin has to
   travel as a single file.

**Two capture paths.** Browsers only hand a page the live camera over HTTPS or on localhost, so
over plain HTTP on a phone the studio falls back to the phone's own camera app through a file
input. Same result; shots are ordered by file name.

**Uploads are one request per frame.** A full turn comfortably exceeds PHP's default 8 MB
`post_max_size`, so a single batch would fail on a stock install; and on a flaky connection a
dropped frame costs one retry instead of the whole shoot. Frames are downscaled in the browser
before they leave the phone. Abandoned shoots are swept hourly by the scheduler.

Photos taken elsewhere still work: upload them on the product's edit page and press
**إعادة توليد الصورة المتحركة** in the studio to build the animation from them.

## Analytics

Tier 1 lives at `/admin/analytics`: best sellers, set adoption rate, item pairing frequency,
average order value, items per can, orders by zone, payment split, purchase funnel, and gross
margin on goods. All of it is aggregation queries against our own tables, cached hourly.

Events are logged from day one (`analytics_events`) whether or not a dashboard reads them yet
— they are cheap now and impossible to reconstruct later. The Flutter app posts the same event
names through `POST /api/v1/events`, so one funnel covers both channels.

## API

| Method | Path | Notes |
| --- | --- | --- |
| `GET` | `/api/v1/bootstrap` | brand, locales, currency, payment methods, zones — one round trip |
| `GET` | `/api/v1/cans` | can list with capacity and availability |
| `GET` | `/api/v1/cans/{slug}` | can detail plus its available recommendation sets |
| `GET` | `/api/v1/items` | hospitality items |
| `GET` | `/api/v1/delivery-zones` | active zones |
| `POST` | `/api/v1/orders` | place an order (throttled) |
| `GET` | `/api/v1/orders/{number}?phone=` | lookup, gated on the phone that placed it |
| `POST` | `/api/v1/events` | batched funnel events |

Locale comes from `?locale=` or the `X-Naqsha-Locale` header; `X-Naqsha-Session` groups an app
session's events.

Order requests carry only identifiers and quantities. Prices, capacity limits, minimum order
quantities and whether a set was taken as-is are all recomputed server-side, so a tampered
request cannot set its own price or overfill a can.

## Tests

```sh
php artisan test
./vendor/bin/pint
```

102 tests cover the stock lifecycle, the two-step buying flow, the filler's capacity and
minimum-order rules, the spin generator and capture studio,
checkout validation and throttling, the API's re-pricing guarantees, the analytics
aggregations, role separation in the panel, and Arabic/RTL defaults.
# saffiora
