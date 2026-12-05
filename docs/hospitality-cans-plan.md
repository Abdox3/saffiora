# علب ضيافة (Hospitality Gift Cans) — Project Plan

## 1. Data Model

```
products
├── id, name_ar, name_en, slug, type [can|hospitality_item], price, sku
├── base_quantity_unit (piece)
├── min_order_qty (nullable int) -- NEW: minimum order quantity per product
├── is_active

can_specs (only for type=can)
├── product_id
├── max_hospitality_items (e.g. 5, 3, 2...)
├── material (wood, etc.)

recommendation_sets -- NEW: replaces the old flat compatibility pivot
├── id, can_product_id, name_ar (e.g. "مجموعة كلاسيكية"), is_active, sort_order

recommendation_set_items -- NEW
├── recommendation_set_id, hospitality_item_product_id, sort_order

product_media (spatie/laravel-medialibrary)
├── product_id, type [image|360_frame], order_index, conversions (thumb/medium/full)

orders
├── id, customer info, delivery_zone_id, status, payment_method [cash_before_order|sham_cash], payment_status, payment_reference

order_items
├── order_id, product_id, quantity, unit_price, linked_can_order_item_id (nullable)

delivery_zones
├── city (Aleppo now), area_name, is_active, base_fee
```

### Fix — Recommendation as sets, not a flat pivot

Previously the plan used a simple many-to-many "which items fit which can" pivot. That doesn't capture "offer the user a curated bundle of 4 specific items" — it only says which items *could* go in the can individually.

**New structure:** a can has zero, one, or many `recommendation_sets`. Each set has exactly as many `recommendation_set_items` as fits the can's `max_hospitality_items` (though a set doesn't have to fill the can completely — you could have a 3-item set for a 4-item can, leaving room for the customer to add one more freely).

In Filament, this becomes a **nested relation manager**: Can → Recommendation Sets → (each set) → Items. Staff can create as many named sets as they want per can ("Classic Set", "Premium Set", "Ramadan Set", etc.), reorder them, and toggle `is_active` to pull a set from rotation without deleting it.

**On the storefront/app:**
- If the can has 0 active sets → skip straight to free item selection (no recommendation shown).
- If it has 1 active set → show it as "Suggested for you" with an "accept" or "customize" option.
- If it has 2+ active sets → show them as swipeable/selectable cards ("Set A", "Set B", "Set C"); user picks one as a starting point, or skips to build their own from scratch.
- Whichever path the user takes, the item picker still enforces `max_hospitality_items` and cascades the can's quantity onto each chosen item, same as before.

### Fix — Minimum order quantity

Add `min_order_qty` directly on `products`. In the Livewire quantity stepper, validate against it — if a customer tries to set quantity below the product's minimum, either clamp it up automatically with a small note ("الحد الأدنى للطلب X قطعة") or block "add to cart" until it's met. Keep this per-product (not global) since it'll mostly apply to specific ضيافة items or bulk-only cans, not everything.

---

## 2. Analytics Plan

Keep this lean at launch — you don't need a BI stack for a single-city v1. Structure it in two tiers:

### Tier 1 — Operational analytics (build this first, lives in Filament)
- **Best-selling can** and **best-selling ضيافة item**, by count and revenue, filterable by date range.
- **Set adoption rate**: % of orders that accepted a recommended set as-is vs. customized vs. built from scratch. This tells you whether your curated sets are actually landing — if adoption is low, your sets are wrong or your defaults are wrong.
- **Item pairing frequency**: which individual items most often get chosen together, even outside a formal set — this is your raw material for creating *new* sets later.
- **Average order value** and **average items per can**.
- **Delivery zone heatmap** (even a simple table sorted by order count per area) — tells you where to focus if you open a second delivery zone.
- **Payment method split** (cash before order vs. Sham Cash) — useful for cash-flow planning and for deciding whether to invest in a smoother Sham Cash flow.
- **Order funnel drop-off**: how many sessions reach "can selected" → "items selected" → "checkout started" → "order placed". Even rough numbers (via simple event logging, not a full analytics suite) will show you where people abandon.

Implementation: a Filament dashboard with widgets querying your own DB directly (aggregation queries, cached hourly) is enough for months. No need for a separate analytics service yet.

### Tier 2 — Growth/marketing analytics (add later, once volume justifies it)
- Repeat-purchase rate and time-between-orders (useful once you have >a few hundred orders).
- Cohort view by acquisition month.
- At this stage, something like a lightweight self-hosted tool (e.g. Plausible/Umami for web traffic) paired with your own DB dashboards is enough — you likely don't need a full data warehouse for a while.

### What to log from day one, even if you don't analyze it yet
Log every event even before you build dashboards for it: page/screen views on key steps, "set viewed", "set accepted", "set customized", "item added/removed", "checkout started". Cheap to log now, expensive to reconstruct later.

---

## 3. Inventory Plan

Given you have two very different product types (durable cans vs. consumable ضيافة items), treat inventory in two tracks:

### Stock model
```
inventory_items
├── product_id, current_stock, reorder_threshold, reorder_qty, unit_cost, last_restocked_at

stock_movements
├── product_id, order_id (nullable), type [restock|sale|damage|return|adjustment], quantity, note, created_at
```

Every stock change (sale, restock, damage write-off, manual correction) goes through `stock_movements` so you have a full audit trail — don't just decrement a counter directly. This matters a lot for a food/gift business where damage and shrinkage happen.

### Operational rules
- **Reserve stock at order placement**, not at payment confirmation — since cash-before-order and Sham Cash both have a gap between "order placed" and "payment verified," you risk overselling if you only decrement stock after payment. Reserve on order, release the reservation automatically if payment isn't confirmed within a set window (e.g. 24–48 hours).
- **Low-stock alerts in Filament** (simple notification or dashboard badge when `current_stock <= reorder_threshold`) — critical for the wooden cans especially, since those likely have longer lead times to restock/produce than packaged ضيافة items.
- **Set-level availability check**: before showing a recommendation set as available, check that *all* items in it are in stock — otherwise you're recommending something you can't fulfill. This is a good use for your analytics data too: if a popular set keeps going out of stock, that's a signal to increase its reorder quantity or safety stock.
- **Perishability**: if any ضيافة items are food items with shelf life, add an `expiry_date` batch-tracking layer eventually (FIFO picking) — not needed for v1 but worth designing the schema so it's not a rewrite later (e.g. `stock_batches` table you can introduce without touching `inventory_items`).

### Forecasting (manual at first)
With Tier 1 analytics in place (best-sellers, pairing frequency), you can eyeball reorder quantities weekly. Once order volume is steady, a simple moving-average reorder suggestion (e.g. "average weekly sales × lead time × safety factor") is enough — no need for anything more sophisticated early on.

---

## 4. Financing Plan

This covers both the **cash-flow mechanics of the payment methods you chose** and a basic **startup cost structure**.

### Cash flow mechanics
Since both payment methods (cash before order, Sham Cash) settle *before* you ship, you're in a favorable cash-flow position compared to cash-on-delivery — you're not fronting inventory risk on unpaid orders. Structure your finances around that advantage:
- **Segregate a small "inventory float"** — money kept aside specifically for restocking, separate from profit you take out. Since payments come in before you ship, it's tempting to treat every incoming payment as available cash; discipline here early prevents a stock-out crisis later.
- **Reconciliation cadence**: since Sham Cash verification is manual, do a daily reconciliation (not weekly) between orders marked "payment_verified" in Filament and the actual Sham Cash merchant dashboard/bank statements — catching a mismatch after a week is much harder to trace than after a day.
- **Track cost per order**, not just cost per product: packaging materials, delivery cost, any Sham Cash merchant fee, and a reasonable allocation of your fixed costs (storage, staff time) — this is what tells you your *real* margin per can, not just the item markup.

### Startup cost buckets to plan for
- **Initial inventory**: wooden can production/purchase (likely your highest per-unit cost and longest lead time — order this first), ضيافة item stock, packaging materials (bags + printed logo, ordered in bulk for per-unit savings).
- **Photography/media**: proper product photography and 360° frame shoots for each can and item — budget this as a one-time cost per SKU, since it's expensive to redo (also ties back to the "backups" point from before).
- **Delivery**: whether you're using an in-house rider or a third-party courier for Aleppo — model both the per-delivery cost and whether a flat delivery fee to the customer covers it or needs subsidizing early to encourage adoption.
- **Working capital buffer**: enough to cover at least one full restock cycle without relying on incoming order payments, so a slow week doesn't stall your ability to fulfill orders that do come in.
- **Tech costs**: hosting (even lightweight, budget for it given the slow-internet target market means your server responsiveness matters more, not less), SMS/WhatsApp notification costs if you add those, domain/SSL.

### Pricing structure worth deciding early
- Whether can price + item prices are additive (simple, transparent) or whether a "set" gets a small bundle discount to incentivize accepting your curated recommendation over building custom — a bundle discount is a good lever to drive `set adoption rate` up, which also simplifies your fulfillment (fewer unique combinations to pack).
- Decide your minimum order quantities (see schema fix above) with margin in mind — items with a low per-unit price probably need a higher `min_order_qty` to be worth the packing/delivery overhead per order.

---

## 5. Recap of Other Considerations (from initial plan)
- WhatsApp Business integration for order confirmation/support.
- Returns/damage policy, decided before the first complaint.
- Role separation in Filament (packer / order manager / admin).
- RTL correctness tested end-to-end early (Filament, Livewire, Flutter).
- DB + media backups (especially expensive-to-redo 360 photography).
- Basic fraud/spam protection on checkout since there's no payment gateway gate.
