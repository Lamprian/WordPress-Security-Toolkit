# Manual staging checklist
- Activate and confirm all modules are off; check frontend and wp-admin.
- Enable logging alone; test successful and failed logins.
- Enable login protection with a separate browser and a recovery path via hosting file manager. Verify configured threshold, expiry and clear action.
- Enable XML-RPC restrictions and test any remote publishing integrations.
- Verify anonymous REST user requests and numeric author redirects; confirm normal authenticated REST access.
- Verify generator output and file-editor access; inspect HTTP headers.
- Test settings as administrator and non-administrator; verify nonce checks.
- Test mobile layout, WooCommerce login/checkout and Elementor editor if installed.
- Deactivate and uninstall; verify options and scheduled event cleanup.

Executed: PHP syntax checks only. All manual checks remain pending.
