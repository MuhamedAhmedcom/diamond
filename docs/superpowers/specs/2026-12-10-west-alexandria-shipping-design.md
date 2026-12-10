# West Alexandria Custom Shipping — Design Spec

**Status:** Approved decisions → awaiting user review (brainstorming → writing-plans gate)  
**Site:** https://drdiamond.store  
**Admin panel:** `admin.php?page=prowpsite_panel`  
**Task:** DD-13  
**Date:** 2026-12-10  
**Implementation:** Not started (spec only)

---

<div dir="rtl" style="text-align: right;">

## ملخص عربي

عند اختيار المحافظة **الإسكندرية**، يظهر حقل إضافي في صفحة الدفع باسم **منطقة / District**. إذا طابقت قيمة المنطقة أحد صفوف مجموعة Codestar (أماكن الشحن المخصّصة)، **يُستبدل** سعر الشحن العادي لأسكندرية بالسعر المخصّص لذلك الصف (السلوك A). يمكن إضافة أماكن جديدة ديناميكيًا من لوحة `prowpsite_panel` دون تعديل كود. البذرة الأولية: **العامرية، الورديان، العجمي** بسعر **120 جنيهًا** لكل منها.

</div>

## English summary

When the customer selects governorate **الإسكندرية** (Alexandria), checkout shows an extra **منطقة / District** field. If the district value matches a Codestar group row, the **custom rate replaces** the normal Alexandria shipping cost for that package (**Behavior A**). Admins add/edit places under `prowpsite_panel` without code changes. Seed rows: **العامرية، الورديان، العجمي** at **120 EGP** each.

---

## 1. Goals & non-goals

### Goals

1. Charge a distinct shipping price for West Alexandria districts while keeping the WooCommerce governorate/state as الإسكندرية.
2. Let store staff add/edit/disable districts and prices from Codestar (`prowpsite_panel`) without deploying code.
3. Use WooCommerce-standard checkout fields + `woocommerce_package_rates` (or a thin custom shipping method) and WordPress coding standards.
4. Persist the chosen district on the order for fulfillment.

### Non-goals (this phase)

- Changing governorate lists / inventing a separate “West Alexandria” state.
- Replacing the whole shipping plugin stack or zone map.
- ERP sync of shipping rules.
- Block Checkout / Store API field plugins beyond what is required for classic + blocks parity (see §7).
- Implementation code in this document.

---

## 2. Approved decisions (locked)

| ID | Decision |
|----|----------|
| D1 | **Behavior A:** when a district matches an enabled Codestar row, the custom price **replaces** the normal shipping rate(s) for that package — it does not stack on top. |
| D2 | Governorate / state stays **الإسكندرية** (existing EG state). |
| D3 | Add checkout field **منطقة / District** (visible when shipping/billing state is Alexandria). |
| D4 | Match against Codestar **group** rows (label + match strings + price + enabled). |
| D5 | Seed three places at **120 EGP**: العامرية، الورديان، العجمي. |
| D6 | More places are added dynamically via the same Codestar group under **prowpsite_panel**. |
| D7 | Prefer WooCommerce-standard filters/methods and WordPress coding standards (WPCS / modern WC hooks). |

---

## 3. Architecture

```text
Codestar (prowpsite_panel)
  └─ option group: west_alex_districts[]
        label | match_strings | price | enabled
                    │
                    ▼
Checkout: state = الإسكندرية → show District field
                    │
                    ▼
Matcher: normalize district text ↔ match_strings
                    │
         ┌──────────┴──────────┐
         │ match + enabled     │ no match / empty / other state
         ▼                     ▼
 Behavior A: replace      Keep zone’s normal
 package shipping         Alexandria rates
 cost with row.price
```

**Recommended integration shape (best-standard):**

1. **Config layer** — Codestar fields under existing `prowpsite_panel` options (same plugin tree as other ProWPSite custom modules under Codestar Framework `custom/`).
2. **Checkout UI** — WooCommerce checkout field(s) for district.
3. **Calculation** — filter `woocommerce_package_rates` to rewrite rate costs when a match is found (preferred for “replace existing method price” without inventing a parallel zone). Optionally register a dedicated `WC_Shipping_Method` only if product later needs a separate method label in zones; **v1 default is package-rates rewrite**.

---

## 4. Codestar admin UX (`prowpsite_panel`)

### 4.1 Placement

- Page: **WP Admin →** `admin.php?page=prowpsite_panel`
- New section / tab title (suggested):  
  - AR: **شحن غرب الإسكندرية**  
  - EN: **West Alexandria shipping**
- Lives in the same Codestar options framework already used for ERP and other ProWPSite settings (see prior notes: Codestar Framework + `custom/` modules).

### 4.2 Field: repeatable group

**Option key (proposed):** `west_alex_shipping_places`  
**Type:** Codestar `group` (repeatable rows)

| Sub-field key | Type | Required | Purpose |
|---------------|------|----------|---------|
| `label` | text | yes | Admin + optional customer-facing method/line label (e.g. `العامرية`) |
| `match_strings` | textarea or text | yes | One or more match aliases (newline- or comma-separated). Used for matching checkout input (e.g. `العامرية`, `العامريه`, `Amreya`) |
| `price` | number | yes | Flat shipping price in store currency (EGP). Seed = `120` |
| `enabled` | switch / checkbox | yes | When off, row is ignored by matcher |

**Section helper text (AR):**  
<div dir="rtl" style="text-align: right;">أضف أماكن غرب الإسكندرية وأسعارها. عند تطابق حقل «منطقة» في الدفع مع أحد الأسماء، يُستبدل سعر شحن الإسكندرية بهذا السعر.</div>

**Section helper text (EN):**  
Add West Alexandria places and prices. When checkout “District” matches a row, that price **replaces** the normal Alexandria shipping rate.

### 4.3 Seed data (on first install / migration helper)

| label | match_strings (examples) | price | enabled |
|-------|--------------------------|------:|---------|
| العامرية | العامرية، العامريه، Amreya, El Amreya | 120 | on |
| الورديان | الورديان، El Wardian, Wardian | 120 | on |
| العجمي | العجمي، العجمى، Agamy, El Agamy | 120 | on |

Seeding strategy for implementers: if the option is empty on first load after deploy, write these three rows once (idempotent). Do not overwrite admin edits later.

### 4.4 Admin capabilities

- Add / remove / reorder rows in the group UI.
- Disable a place without deleting it (`enabled = off`).
- Change price anytime; checkout uses current option values (no hard-coded prices after seed).

---

## 5. Checkout: District field

### 5.1 Field definition

| Property | Value |
|----------|--------|
| Key | `billing_district` / `shipping_district` (or single `district` mirrored to shipping address — implementer picks one WC-standard pattern and sticks to it) |
| Label AR | منطقة |
| Label EN | District |
| Type | `text` (v1) — free text matched against aliases; optional later: select populated from enabled labels |
| Required | **Yes** when selected state is Alexandria **and** at least one enabled Codestar row exists; otherwise hidden / not required |
| Visibility | Show only when country = EG and state = Alexandria (governorate الإسكندرية) |
| Placement | After state / governorate in billing and shipping address groups |

### 5.2 Classic checkout

- Hook: `woocommerce_checkout_fields` (and/or `woocommerce_default_address_fields` if treating district as address-level).
- Conditionally set `required` / CSS class based on posted/session state.
- JS: toggle visibility when state select changes (theme-compatible; debounce WC checkout update).

### 5.3 Block / Store API checkout (parity)

- Prefer `woocommerce_register_additional_checkout_field` with `location => 'address'` when Blocks checkout is in use, **or** document that v1 targets classic checkout only if Blocks is not primary on Drdiamond.
- Spec requirement: **document which checkout is live** during implementation; if both exist, district must affect rates for both paths.

### 5.4 Persistence

- Save to order meta (e.g. `_shipping_district` / `_billing_district`) and show on admin order screen (`woocommerce_admin_order_data_after_shipping_address`).
- Include in customer emails / packing notes if other custom address fields already do (follow existing ProWPSite patterns).

### 5.5 Matching rules

1. Read district from shipping address if ship-to-different-address; else billing.
2. Normalize: `trim`, collapse internal whitespace, optional Arabic yeh/alef variants normalization for matching only (do not rewrite stored customer text beyond sanitization).
3. Compare case-insensitively for Latin aliases; for Arabic, compare normalized forms against each token in `match_strings`.
4. First enabled matching row wins (document row order = priority).
5. Empty district on Alexandria: do **not** apply custom rate; keep normal shipping; if field is required, checkout validation blocks place-order instead.

---

## 6. Shipping calculation — Behavior A (replace)

### 6.1 Primary hook

```text
add_filter( 'woocommerce_package_rates', …, 100, 2 );
```

High priority so the rewrite runs after zone methods and after common free-shipping hide/show snippets, then applies district logic last (except where edge cases below force otherwise).

### 6.2 Replace algorithm

**Preconditions:** package destination state is Alexandria **and** district matches an enabled Codestar row with numeric `price >= 0`.

**Then (Behavior A):**

1. Identify “normal” paid shipping rates in `$rates` (typical `flat_rate`, `local_pickup` excluded — see edge cases).
2. **Replace** the cost of the selected / primary paid rate(s) with `row.price`:
   - Preferred v1: set **all non-free, non-pickup** rates’ `cost` (and taxes if WC expects recalculation) to the custom price so whichever method remains visible shows 120 (or configured) EGP.
   - Alternative acceptable v1: keep a single flat rate, set its cost to `row.price`, remove other paid rates for that package.
3. Do **not** add `row.price` on top of the existing cost.
4. Update rate label optionally to include district label (e.g. `شحن — العامرية`) for clarity; keep method_id stable if possible so chosen method survives checkout refresh.

**When no match:** leave `$rates` unchanged.

### 6.3 Why not a new zone state?

Approved: keep governorate الإسكندرية. District is orthogonal metadata; matching in Codestar avoids exploding WC shipping zones.

### 6.4 Optional `WC_Shipping_Method`

Only if replace-via-filter proves fragile with installed shipping plugins. Spec default remains **package_rates rewrite**. If a custom method is introduced later, it must still read the same Codestar group and still implement Behavior A (not additive).

---

## 7. Edge cases

| Scenario | Expected behavior |
|----------|-------------------|
| Other governorates | District field hidden; no custom rates. |
| Alexandria + unmatched district text | Normal Alexandria rates; if required field filled with unknown value → either keep normal rates **or** show validation “منطقة غير معروفة” — **decision for implementers: keep normal rates (lenient)** unless product asks for strict select. Spec default: **lenient** (text field + aliases; unknown → normal rate). |
| Alexandria + empty district | If required: block checkout. If not required: normal rates. Spec: required when enabled rows exist. |
| Free shipping coupon / WC free_shipping method available | **Free shipping wins.** Do not force 120 EGP over an eligible free_shipping rate. Custom replace applies only to paid rates; if after other plugins only free_shipping (+ optional pickup) remains, leave that set. |
| Advanced Discount Rules / “Free shipping for two pieces” (existing store rules) | Same as free shipping: if a free shipping rate is present and eligible, do not replace it with 120. |
| Local pickup | Do not convert pickup into paid district shipping. Leave `local_pickup` / `pickup_location` rates intact; replace only delivery flat/table rates. |
| Multiple packages | Evaluate district per package destination. |
| Disabled Codestar row | Ignored by matcher. |
| Price `0` | Treated as free custom district rate (cost 0), still a replace of paid rates — distinct from WC free_shipping method. Prefer using free_shipping rules for promotions instead of 0-price rows unless admin explicitly wants it. |
| Cached rates | After changing options or district, ensure session/cart shipping cache invalidates (`wc_delete_product_transients` not enough — bump shipping packages via standard WC checkout update). |
| Taxes on shipping | If shipping is taxable, let WC tax APIs recompute from the new cost; do not hardcode tax. |
| Currency | Store is EGP; store price as number in options; format with `wc_price` only for display. |
| RTL / Arabic UI | Labels and admin section in Arabic; match strings support Arabic orthographic variants in seed. |

---

## 8. File / module placement (for the future plan — not implementing now)

Expected home (aligned with existing ProWPSite custom under Codestar):

```text
wp-content/plugins/codestar-framework/custom/
  west-alexandria-shipping/
    class-west-alexandria-shipping.php   # bootstrap, hooks
    settings.php                         # Codestar section + group fields
    checkout-fields.php                  # district field + validation + order meta
    rates.php                            # woocommerce_package_rates Behavior A
```

Register from the same Codestar bootstrap path used by `erp-connection` / other `custom/` modules. Text domain: existing ProWPSite / theme domain if already used; otherwise `prowpsite`.

**Repo note:** the `diamond` git workspace may hold the design/plan copies; live PHP lives on the Cloudways site under Codestar Framework (not Hostinger).

---

## 9. Security & coding standards

- Sanitize: `sanitize_text_field` on district; numeric cast/absint/floatval for price in admin save (Codestar + explicit validate).
- Escape: `esc_html` / `esc_attr` on output.
- Capability: options page already gated by Codestar/`manage_options` (or panel’s existing cap) — do not expose settings via public REST without nonce/cap.
- Nonces: use WC checkout flow; no custom public AJAX unless needed for select suggestions.
- Follow WordPress Coding Standards and WooCommerce hook patterns; no jQuery-only new code if the stack is moving to vanilla (match existing ProWPSite checkout scripts).

---

## 10. Testing checklist (for later implementation plan)

1. Admin: open `prowpsite_panel`, see section, seed three rows at 120, add a fourth place, disable one.
2. Checkout Cairo (or non-Alex): no district field; rates unchanged.
3. Checkout Alexandria + العامرية: paid shipping shows **120**, not Alexandria default + 120.
4. Checkout Alexandria + unknown district: normal rate (lenient).
5. Free shipping coupon / 2-piece free shipping rule: free shipping remains; 120 not forced.
6. Local pickup still available and not priced as district rate.
7. Order admin shows saved منطقة.
8. Change Codestar price to 150 → new carts show 150 without code deploy.

---

## 11. Open points resolved by this spec

| Topic | Resolution |
|-------|------------|
| Additive vs replace | **Replace (Behavior A)** |
| New governorate vs district field | **District field; state stays الإسكندرية** |
| Config UI | **Codestar group under prowpsite_panel** |
| Seed | **العامرية، الورديان، العجمي @ 120 EGP** |
| Engine | **`woocommerce_package_rates` rewrite (default)** |
| Unknown district | **Lenient → normal Alexandria rates** |
| Free shipping | **Free shipping / eligible free rates win over custom replace** |

---

## 12. Gate

This document is the **approved design write-up**.  

**Next step after user approval:** invoke writing-plans → implementation plan only (no code until the plan is approved).

**Do not implement** until the user explicitly approves this spec file.

---

### Review request

Please review this file and confirm or request changes before the implementation plan is written.
