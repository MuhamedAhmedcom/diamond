# Alternate deploy into Codestar `custom/`

Preferred install is the standalone plugin:

`wp-content/plugins/prowpsite-west-alexandria-shipping/`

If you instead want files under Codestar Framework (matching older ProWPSite ERP layout):

1. Copy the plugin `includes/` + `assets/` into:

   `wp-content/plugins/codestar-framework/custom/west-alexandria-shipping/`

2. Add a small loader, e.g. `custom/west-alexandria-shipping/load.php`, that defines the same constants and `require`s the classes, then:

   ```php
   add_action( 'plugins_loaded', array( 'ProWPSite_West_Alex_Plugin', 'init' ), 20 );
   ```

3. `require` that loader from `codestar-framework.php` (same pattern as `custom/erp-connection/`).

Do **not** run both the standalone plugin and this custom loader at once.
