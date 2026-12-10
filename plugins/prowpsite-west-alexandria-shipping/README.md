# ProWPSite West Alexandria Shipping

WooCommerce + Codestar integration for **West Alexandria** district shipping on [drdiamond.store](https://drdiamond.store).

## Behavior

- Governorate stays **الإسكندرية** (`EGALX`).
- Checkout shows **منطقة / District** when state is Alexandria.
- Matching Codestar rows **replace** paid shipping costs (Behavior A).
- Free shipping and local pickup are left alone.
- Seed: العامرية، الورديان، العجمي @ **120 EGP**.

## Install (Cloudways)

1. Upload folder `prowpsite-west-alexandria-shipping` to `wp-content/plugins/`.
2. Activate **ProWPSite West Alexandria Shipping**.
3. Open `wp-admin/admin.php?page=prowpsite_panel` → section **شحن غرب الإسكندرية**.
4. Confirm three seed places (or add more). Test checkout with `EGALX` + `العامرية`.

Requires active **WooCommerce** and **Codestar Framework** (existing `prowpsite_panel`).

## Alternate path

See `deploy/codestar-framework/custom/west-alexandria-shipping/README.md` if you prefer loading from CSF `custom/` instead of a standalone plugin.
