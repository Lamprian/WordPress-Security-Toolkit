<?php
defined('WP_UNINSTALL_PLUGIN') || exit;
// Καθαρισμός των δεδομένων του plugin κατά την απεγκατάσταση.
function wst_uninstall_site() {
    foreach (['wst_settings','wst_activity','wst_login_state'] as $option) { delete_option($option); }
    wp_clear_scheduled_hook('wst_daily_cleanup');
}
if (is_multisite()) {
    foreach (get_sites(['fields'=>'ids','number'=>0]) as $id) { switch_to_blog($id); wst_uninstall_site(); restore_current_blog(); }
} else { wst_uninstall_site(); }
