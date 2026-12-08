<?php
defined('ABSPATH') || exit;
final class WST_Admin {
    public static function boot() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_init', [__CLASS__, 'register']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('admin_post_wst_clear', [__CLASS__, 'clear']);
    }
    public static function menu() { add_menu_page('Security Toolkit', 'Security Toolkit', 'manage_options', 'wst-security', [__CLASS__, 'render'], 'dashicons-shield-alt', 81); }
    public static function assets($hook) { if ($hook === 'toplevel_page_wst-security') { wp_enqueue_style('wst-admin', plugins_url('../assets/css/admin.css', __FILE__), [], '1.0.0'); } }
    public static function register() { register_setting('wst_group', WST_Security::OPTIONS, ['sanitize_callback'=>[__CLASS__, 'sanitize'], 'default'=>WST_Security::defaults()]); }
    public static function sanitize($input) {
        $input = is_array($input) ? $input : []; $out = WST_Security::defaults();
        foreach (['login','xmlrpc','enumeration','version','editor','headers','logging'] as $key) { $out[$key] = empty($input[$key]) ? 0 : 1; }
        $out['limit'] = max(3, min(20, absint($input['limit'] ?? 5)));
        $out['minutes'] = max(1, min(60, absint($input['minutes'] ?? 15)));
        if (!$out['login']) { delete_option(WST_Security::STATE); }
        return $out;
    }
    public static function clear() {
        if (!current_user_can('manage_options')) { wp_die('Forbidden', '', ['response'=>403]); }
        check_admin_referer('wst_clear');
        delete_option(WST_Security::LOG); delete_option(WST_Security::STATE);
        wp_safe_redirect(admin_url('admin.php?page=wst-security')); exit;
    }
    public static function render() {
        if (!current_user_can('manage_options')) { return; }
        $s = WST_Security::settings();
        $modules = ['login'=>'Login protection','xmlrpc'=>'Disable XML-RPC methods','enumeration'=>'Restrict public user enumeration','version'=>'Hide generator version','editor'=>'Disable file editor','headers'=>'Basic security headers','logging'=>'Login activity logging'];
        $enabled = 0; foreach ($modules as $key=>$label) { $enabled += (int) !empty($s[$key]); }
        $blocked = count(array_filter(WST_Security::state(), static function($v) { return !empty($v['blocked']); }));
        ?>
        <div class="wrap wst"><h1>WordPress Security Toolkit <small>v1.0.0</small></h1>
        <p>Enable only the protections appropriate for your website. All modules are opt-in.</p>
        <?php settings_errors(); ?>
        <div class="wst-grid"><section><h2>Configuration score</h2><strong class="wst-number"><?php echo esc_html((string) round($enabled/7*100)); ?>%</strong><p>Enabled modules: <?php echo esc_html((string)$enabled); ?>/7. Not a vulnerability assessment.</p></section><section><h2>Temporary blocks</h2><strong class="wst-number"><?php echo esc_html((string)$blocked); ?></strong><p>Direct connection addresses, stored as keyed hashes.</p></section></div>
        <section><h2>Protection settings</h2><form method="post" action="options.php"><?php settings_fields('wst_group'); ?>
        <?php foreach ($modules as $key=>$label): ?><label class="wst-setting"><input type="checkbox" name="wst_settings[<?php echo esc_attr($key); ?>]" value="1" <?php checked($s[$key],1); ?>> <?php echo esc_html($label); ?></label><?php endforeach; ?>
        <p>Login throttling can block shared IPs. Do not enable behind a reverse proxy unless REMOTE_ADDR is correctly configured by your host. XML-RPC and REST restrictions may affect integrations.</p>
        <p><label>Attempt limit <input type="number" min="3" max="20" name="wst_settings[limit]" value="<?php echo esc_attr($s['limit']); ?>"></label> <label>Block minutes <input type="number" min="1" max="60" name="wst_settings[minutes]" value="<?php echo esc_attr($s['minutes']); ?>"></label></p><?php submit_button(); ?></form></section>
        <section><h2>Activity log</h2><p>Up to 200 events, retained for up to 30 days by daily cleanup. No usernames or raw IPs.</p><table class="widefat striped"><thead><tr><th>Time</th><th>Event</th></tr></thead><tbody><?php foreach (WST_Security::logs() as $log): ?><tr><td><?php echo esc_html(wp_date('Y-m-d H:i:s', $log['time'])); ?></td><td><?php echo esc_html($log['event']); ?></td></tr><?php endforeach; ?></tbody></table>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="wst_clear"><?php wp_nonce_field('wst_clear'); ?><?php submit_button('Clear logs and blocks','secondary'); ?></form></section>
        <section><h2>System information</h2><p>WordPress: <?php echo esc_html(get_bloginfo('version')); ?> | PHP: <?php echo esc_html(PHP_VERSION); ?> | HTTPS: <?php echo is_ssl() ? 'Yes' : 'No'; ?></p></section></div><?php
    }
}
