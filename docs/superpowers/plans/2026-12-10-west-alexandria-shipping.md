# West Alexandria Custom Shipping Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship Behavior A West Alexandria district shipping: Codestar-managed places under `prowpsite_panel`, checkout منطقة field for `EGALX`, and `woocommerce_package_rates` replace of paid rates (seed العامرية / الورديان / العجمي @ 120 EGP).

**Architecture:** Standalone WordPress plugin `prowpsite-west-alexandria-shipping` that (1) registers a CSF `group` section onto existing option ID `prowpsite_panel`, (2) adds classic checkout district fields + JS visibility, (3) rewrites package rates when district matches. Live site cannot receive plugin-file writes via MCP (`wp_privileged_files_read_query` off); code ships in the `diamond` repo for deploy, with optional inactive Code Snippets copy after review.

**Tech Stack:** WordPress, WooCommerce, Codestar Framework (CSF) 2.x, vanilla JS on checkout, PHP 7.4+ / WPCS-oriented.

## Global Constraints

- Behavior A only: matched custom price **replaces** paid shipping; never stacks.
- Governorate/state stays **الإسكندرية** / code **`EGALX`** (confirmed live via `/wc/v3/data/countries/EG` and zone 2 location `EG:EGALX`).
- Free shipping / `pickup_location` / `local_pickup` must not be forced to the district price.
- Unknown district → lenient: keep normal rates.
- Seed three places at 120 EGP once if the group is empty; never overwrite admin edits.
- No Hostinger deploy; target Cloudways `drdiamond.store`.
- Do not activate live snippets without explicit user yes.

**Design:** `/cursor/stores/self/docs/west-alexandria-shipping-design.md`  
**Live notes:** Alexandria zone flat rate 60 EGP; existing zone “West of Alexandria” (id 76) also lists `EG:EGALX` with flat 80 — district replace must win after zone calculation when matched.

## File map

| Path | Responsibility |
|------|----------------|
| `plugins/prowpsite-west-alexandria-shipping/prowpsite-west-alexandria-shipping.php` | Plugin bootstrap, constants, loads includes |
| `…/includes/class-plugin.php` | Hooks wiring |
| `…/includes/class-settings.php` | CSF section + seed into `prowpsite_panel` |
| `…/includes/class-matcher.php` | Normalize + match district → row (pure logic) |
| `…/includes/class-checkout-fields.php` | Checkout fields, validation, order meta, enqueue JS |
| `…/includes/class-rates.php` | `woocommerce_package_rates` Behavior A |
| `…/assets/js/checkout-district.js` | Show/hide + trigger `update_checkout` |
| `…/tests/test-matcher.php` | Matcher unit tests (no WP bootstrap) |
| `deploy/codestar-framework/custom/west-alexandria-shipping/README.md` | Optional alternate deploy into CSF `custom/` |

---

### Task 1: Matcher + seed helpers (testable core)

**Files:**
- Create: `plugins/prowpsite-west-alexandria-shipping/includes/class-matcher.php`
- Create: `plugins/prowpsite-west-alexandria-shipping/tests/test-matcher.php`

**Interfaces:**
- Produces: `ProWPSite_West_Alex_Matcher::normalize( string $text ): string`
- Produces: `ProWPSite_West_Alex_Matcher::match( string $district, array $rows ): ?array` — first enabled match; row keys `label`, `match_strings`, `price`, `enabled`
- Produces: `ProWPSite_West_Alex_Matcher::default_seed_rows(): array`

- [ ] **Step 1: Write failing matcher tests**

```php
<?php
require_once dirname( __DIR__ ) . '/includes/class-matcher.php';

$rows = ProWPSite_West_Alex_Matcher::default_seed_rows();
assert( ProWPSite_West_Alex_Matcher::match( 'العامرية', $rows )['price'] == 120 );
assert( ProWPSite_West_Alex_Matcher::match( 'Amreya', $rows )['label'] === 'العامرية' );
assert( ProWPSite_West_Alex_Matcher::match( 'unknown', $rows ) === null );
assert( ProWPSite_West_Alex_Matcher::match( 'العجمي', array_map( function( $r ) {
	if ( 'العجمي' === $r['label'] ) { $r['enabled'] = false; }
	return $r;
}, $rows ) ) === null );
echo "OK\n";
```

- [ ] **Step 2: Run tests — expect fail (class missing)**

Run: `php plugins/prowpsite-west-alexandria-shipping/tests/test-matcher.php`  
Expected: fatal / class not found

- [ ] **Step 3: Implement matcher**

Normalize: trim, collapse whitespace, lowercase Latin via `mb_strtolower`, map Arabic `ي`/`ى` and `ة`/`ه` variants for comparison only. Split `match_strings` on commas, Arabic commas `،`, and newlines. Compare normalized district to each alias. Return first row with truthy `enabled` and numeric `price >= 0`.

- [ ] **Step 4: Re-run tests — expect `OK`**

- [ ] **Step 5: Commit**

```bash
git add plugins/prowpsite-west-alexandria-shipping/includes/class-matcher.php plugins/prowpsite-west-alexandria-shipping/tests/test-matcher.php
git commit -m "feat(west-alex): add district matcher and seed helpers"
```

---

### Task 2: Plugin bootstrap + CSF settings section

**Files:**
- Create: `plugins/prowpsite-west-alexandria-shipping/prowpsite-west-alexandria-shipping.php`
- Create: `plugins/prowpsite-west-alexandria-shipping/includes/class-plugin.php`
- Create: `plugins/prowpsite-west-alexandria-shipping/includes/class-settings.php`

**Interfaces:**
- Consumes: matcher seed rows
- Produces: CSF section on option ID `prowpsite_panel`, field id `west_alex_shipping_places`
- Produces: `ProWPSite_West_Alex_Settings::get_places(): array`
- Produces: idempotent seed when places empty (`admin_init`)

- [ ] **Step 1: Bootstrap plugin header + autoload includes on `plugins_loaded`**

Require WooCommerce; register settings on `init` priority 20 (after CSF).

- [ ] **Step 2: Implement `CSF::createSection( 'prowpsite_panel', … )` group fields**

Fields: `label` (text), `match_strings` (textarea), `price` (number), `enabled` (switcher, default on). Titles bilingual (AR primary). Helper text explains replace behavior.

- [ ] **Step 3: Seed into `get_option( 'prowpsite_panel' )` if `west_alex_shipping_places` missing/empty; `update_option` once; set flag option `prowpsite_west_alex_seeded`**

- [ ] **Step 4: Manual check notes** — after deploy, open `admin.php?page=prowpsite_panel` and confirm section “شحن غرب الإسكندرية”.

- [ ] **Step 5: Commit**

```bash
git commit -m "feat(west-alex): Codestar group under prowpsite_panel with seed"
```

---

### Task 3: Checkout district field

**Files:**
- Create: `plugins/prowpsite-west-alexandria-shipping/includes/class-checkout-fields.php`
- Create: `plugins/prowpsite-west-alexandria-shipping/assets/js/checkout-district.js`

**Interfaces:**
- Consumes: `ProWPSite_West_Alex_Settings::has_enabled_places(): bool`
- Produces: `billing_district` / `shipping_district` checkout fields
- Produces: order meta `_billing_district` / `_shipping_district`
- Alexandria gate: country `EG` + state `EGALX`

- [ ] **Step 1: Add fields via `woocommerce_checkout_fields` after state; required when Alexandria + enabled places**

- [ ] **Step 2: Validate on `woocommerce_checkout_process` if state EGALX and field empty**

- [ ] **Step 3: Save meta on `woocommerce_checkout_update_order_meta`; show on `woocommerce_admin_order_data_after_billing_address` / shipping**

- [ ] **Step 4: Enqueue JS on checkout: toggle `.prowpsite-district-field` when `#billing_state` / `#shipping_state` is `EGALX`; `$(document.body).trigger('update_checkout')` on district change**

- [ ] **Step 5: Commit**

```bash
git commit -m "feat(west-alex): add منطقة checkout field for EGALX"
```

---

### Task 4: Behavior A package rates

**Files:**
- Create: `plugins/prowpsite-west-alexandria-shipping/includes/class-rates.php`

**Interfaces:**
- Consumes: matcher + settings places + district from POST/session/customer meta
- Hook: `woocommerce_package_rates` priority `100`, 2 args

- [ ] **Step 1: Resolve destination state from `$package['destination']['state']`; abort unless `EGALX`**

- [ ] **Step 2: Resolve district** — prefer shipping district when ship-to-different-address / package uses shipping; else billing; sanitize

- [ ] **Step 3: If free_shipping present in `$rates`, return `$rates` unchanged (free wins)**

- [ ] **Step 4: On match, set `cost` of every rate whose `method_id` is not `free_shipping`, `local_pickup`, or `pickup_location` to `(float) $row['price']`; optionally append label ` — {label}`; clear/recalc taxes via `$rate->taxes` empty so WC can rebuild if needed — prefer setting cost only and leave tax array if WC already computed from cost (document: use `$rate->cost = $price`)**

- [ ] **Step 5: Commit**

```bash
git commit -m "feat(west-alex): replace paid package rates on district match"
```

---

### Task 5: Deploy docs + repo plan copy + PR

**Files:**
- Create: `plugins/prowpsite-west-alexandria-shipping/README.md` (install: upload folder → activate → visit prowpsite_panel)
- Create: `deploy/codestar-framework/custom/west-alexandria-shipping/README.md` (alternate: copy plugin includes + require from CSF bootstrap)
- Copy plan to `docs/superpowers/plans/2026-12-10-west-alexandria-shipping.md`
- Update PR #1 (or follow-on PR) with plugin + plan

- [ ] **Step 1: Write deploy README with Cloudways path and activate steps**

- [ ] **Step 2: Push branch; update PR body with plan path, EGALX note, zone 76 caveat**

- [ ] **Step 3: Optionally create inactive Code Snippet via MCP only if user asks for live paste path — default is plugin deploy from repo**

---

## Manual QA (post-deploy)

1. `prowpsite_panel` shows group; three seed rows @ 120.
2. Non-Alex checkout: no district field.
3. EGALX + العامرية → paid shipping **120** (not 60+120 / not 80+120).
4. EGALX + garbage text → normal zone rate.
5. Free shipping coupon / WDR free shipping → free remains.
6. Order admin shows منطقة.

## Spec coverage check

| Spec item | Task |
|-----------|------|
| Codestar group fields | Task 2 |
| Seed 3 @ 120 | Task 1–2 |
| District checkout field | Task 3 |
| Replace via package_rates | Task 4 |
| Free shipping / pickup edges | Task 4 |
| Deploy without live file MCP | Task 5 |
