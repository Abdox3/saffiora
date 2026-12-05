# Implementation notes

Companion to [`hospitality-cans-plan.md`](hospitality-cans-plan.md): what was built, the
decisions that were not spelled out in the plan, and what is deliberately still open.

## Decisions the plan left open

**Arabic wins over `Accept-Language`.** The obvious implementation — honour the browser's
language header — would serve English to most visitors, because devices in the target market
commonly report an English OS locale. Arabic is the default for everyone; English is served
only when someone explicitly chooses it. Both middlewares (`SetLocale`, `SetApiLocale`) are
written this way and there is a test for it.

**Stock is committed when an order is packed,** not when it is paid. Payment verification only
removes the reservation's expiry. Packing is when goods physically leave the shelf, which is
the moment on-hand stock should actually drop.

**The bundle discount only applies to a set taken as-is.** Accepting a curated set earns the
discount; editing it afterwards silently reclassifies the line as `set_customized` and drops
the discount. This is what makes the set adoption rate a real signal rather than a label the
customer chose, and it gives the discount something to incentivise. The API recomputes this
from what was actually ordered, so the client cannot claim a set it did not buy.

**Minimum order quantity is enforced against the whole order, not the single can.** An item
with a minimum of four is added at four pieces in one can, but at two pieces each when the
customer orders two cans. Where the minimum cannot fit the remaining capacity at all, the item
is blocked with a message rather than silently clamped. The plan sanctioned either behaviour;
this combination is the one that never produces an unorderable cart.

**A recommendation set cannot stock an item below that item's own minimum.** Enforced where
sets are built, in the Filament repeater, because such a set could never be ordered.

**The admin panel needs a custom Filament theme.** Filament v5 ships ~855 semantic `fi-*`
classes and no Tailwind utilities at all, so utility classes in custom panel views (the capture
studio, the analytics page, the order breakdown, the set thumbnails) render unstyled against
the stock build. `resources/css/filament/admin/theme.css` compiles Tailwind over Filament's
preset, scanning `app/Filament/**` and `resources/views/filament/**`. Any new custom panel view
belongs under one of those paths, or its classes will not be generated.

**The can is committed to the cart before it is filled.** The alternative — build the whole
thing, then add it — reads fine but cannot price minimums: `min_order_qty` applies to the
order, so the per-can minimum depends on how many cans there are. Committing the can first
makes that number known. It also means a customer who abandons mid-fill still has the can they
chose, rather than nothing.

**Sets and the picker share one screen.** They are two ways of answering the same question, so
putting them behind separate steps forces a customer who half-likes a set to go backwards. The
filling screen shows the sets first and the full picker underneath; applying a set fills the
picker, and editing from there silently becomes a customization.

**The filling screen writes through to the cart on every change.** Nothing is held in component
state waiting for a save, so closing the tab, navigating away or reopening the line all behave
the same. Set acceptance survives the round trip, which is what the bundle discount hangs on.

**An unfilled can is flagged, not blocked.** It is a real product at a real price, so refusing
to sell one would be wrong; ordering one by accident would be worse. The cart and the checkout
both say so plainly, and neither stops the order.

**Sets are shown as pictures, with names as the fallback.** A curated set is chosen by what is
in it, so every surface renders its items as thumbnails. Until photography is done there is
nothing to show, and a grid of identical placeholders reads worse than a plain list — so
`RecommendationSet::hasItemImages()` (and `hasItemImages` in the app) switches back to names
when no item in the set has been photographed.

**A spin is cropped with one shared window, not per frame.** Each frame is trimmed to find
the product and the *union* of those boxes is used for all of them. Cropping each frame to its
own trim is the tempting version and it looks worse: a product's silhouette changes as it
turns, so the framing chases it and the product appears to slide and pulse. A shared window
means what moves on screen is the product actually turning.

**Captured frames are never upscaled.** A tight crop enlarged back to full size would spend
bytes on a slow connection to show detail the camera never captured.

**Capture uploads one frame per request.** A full turn exceeds PHP's default `post_max_size`,
so a single batch would fail on a stock install with a confusing error, and a dropped frame on
a flaky connection would cost the whole shoot rather than one retry.

**Recommendation sets are a relation manager with a nested items repeater,** rather than
Filament's nested-resource routing. Same capability — named sets per can, reorderable,
individually toggleable, items managed inside each — with less framework surface to break.

## What is deliberately not built

- **Tier 2 analytics** (repeat-purchase rate, cohorts, web traffic tooling). The plan defers
  these until volume justifies them. The event log needed to compute them later is already
  being written.
- **`stock_batches` / FIFO expiry picking.** Not needed for v1. `inventory_items` and
  `stock_movements` are shaped so a batch layer can be added without rewriting either.
- **Cost per order beyond goods.** `order_items.unit_cost` snapshots product cost at sale time,
  and the analytics page reports gross margin from it. Packaging, delivery cost, Sham Cash
  merchant fees and fixed-cost allocation are real per-order costs, but they need figures the
  business has to supply — inventing them would produce a confidently wrong margin.
- **Moving-average reorder suggestions.** The plan calls for eyeballing reorder quantities
  first. Best-sellers, pairing frequency and low-stock badges are in place to support that.
- **WhatsApp Business API.** The storefront and order confirmation link out via `wa.me` when
  `NAQSHA_WHATSAPP_NUMBER` is set. Templated order confirmations through the Business API are a
  separate integration.
- **Database and media backups.** Flagged in the plan and genuinely important. Reshooting is
  now cheap enough that losing the media is no longer a disaster, but it is still infrastructure
  rather than application code and depends on where this gets hosted. Set it up before the
  first real order.
- **Background removal.** The generator crops in on the product but does not cut it out. Doing
  that reliably needs a model, and a bad mask on a wooden can looks worse than an honest plain
  background. Shoot against white instead.

## Operational requirements

- Run `php artisan schedule:work` in production. Without it, expired reservations hold stock
  forever and abandoned capture sessions are never swept.
- Serve the panel over HTTPS if staff should get the live viewfinder rather than the
  camera-roll fallback. Both paths produce the same spin.
- `FILESYSTEM_DISK=public` and `php artisan storage:link` are required for product media.
- Set the Sham Cash account number (and optionally its QR code) under **Store Settings** in the
  admin panel. Until one is set, Sham Cash is not offered at checkout. `NAQSHA_SHAM_CASH_ACCOUNT`
  is only a fallback. Set `NAQSHA_WHATSAPP_NUMBER` to enable the support links.
- Sham Cash verification is manual by design. A transfer reference the customer types does not
  move the order on: it stays in the "بانتظار الدفع" tab until staff match it against the
  merchant dashboard, and it is not auto-cancelled while it waits. Reconcile daily.
- Cash is collected on delivery (or at the counter on pickup). Cash orders go straight to
  preparation, can ship unpaid, never expire, and are recorded as paid when staff mark them
  delivered.
- Order pages open only for the browser that placed the order, the signed-in owner, the signed
  link in our emails, or someone who types the order's phone number.

## Spam and fraud protection

There is no payment gateway gating checkout, so: web checkout is rate-limited per session and
IP, `POST /api/v1/orders` is throttled, order lookup requires the phone number that placed the
order, and every order payload is re-priced server-side.
