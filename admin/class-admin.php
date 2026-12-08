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
    public static function assets($hook) { if ($hook === 'toplevel_page_wst-security') { wp_enqueue_style('wst-admin', plugins_url('../assets/css/admin.css', __FILE__), [], '1.0.1'); } }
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
        // Περιγραφές των διαθέσιμων μηχανισμών προστασίας.
        $modules = [
            'login' => ['Login protection', 'Limit failed login attempts and temporarily block the connection address.', 'lock'],
            'xmlrpc' => ['XML-RPC protection', 'Disable XML-RPC methods. May affect remote publishing and integrations.', 'networking'],
            'enumeration' => ['User enumeration', 'Restrict anonymous core REST user endpoints and numeric author redirects.', 'admin-users'],
            'version' => ['Version hiding', 'Remove public generator version output. Does not prevent all fingerprinting.', 'visibility'],
            'editor' => ['File editor protection', 'Disable the built-in WordPress plugin and theme file editors.', 'editor-code'],
            'headers' => ['Security headers', 'Send basic browser security headers on supported responses.', 'shield'],
            'logging' => ['Activity logging', 'Record recent login events locally without usernames or raw IP addresses.', 'list-view'],
        ];
        $enabled = 0;
        foreach ($modules as $key => $module) { $enabled += (int) !empty($s[$key]); }
        $score = (int) round($enabled / count($modules) * 100);
        $blocked = count(array_filter(WST_Security::state(), static function($v) { return !empty($v['blocked']); }));
        $logs = WST_Security::logs();
        ?>
        <div class="wrap wst">
            <header class="wst-hero">
                <div class="wst-brand"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span><div><p class="wst-eyebrow">WEBSITE PROTECTION / CONTROL CENTER</p><h1>WordPress Security Toolkit</h1><p>Manage your security configuration from one place.</p></div></div>
                <span class="wst-version">VERSION 1.0.1</span>
            </header>
            <?php settings_errors(); ?>
            <nav class="wst-nav" aria-label="Security Toolkit sections">
                <a href="#wst-overview">Overview</a><a href="#wst-protection">Protection</a><a href="#wst-activity">Activity log</a><a href="#wst-system">System information</a>
            </nav>
            <div class="wst-metrics" id="wst-overview">
                <section class="wst-metric"><span class="wst-kicker">CONFIGURATION SCORE</span><strong><?php echo esc_html((string) $score); ?>%</strong><progress max="100" value="<?php echo esc_attr($score); ?>" aria-label="Configuration score"></progress><p>Enabled settings, not a vulnerability assessment.</p></section>
                <section class="wst-metric"><span class="wst-kicker">ACTIVE MODULES</span><strong><?php echo esc_html((string) $enabled); ?><small> / 7</small></strong><p>Protections currently enabled.</p></section>
                <section class="wst-metric"><span class="wst-kicker">TEMPORARY BLOCKS</span><strong><?php echo esc_html((string) $blocked); ?></strong><p>Active login blocks.</p></section>
                <section class="wst-metric"><span class="wst-kicker">RECENT EVENTS</span><strong><?php echo esc_html((string) count($logs)); ?></strong><p>Locally retained login events.</p></section>
            </div>
            <section class="wst-panel" id="wst-protection">
                <div class="wst-heading"><div><h2>Protection settings</h2><p>Choose the modules appropriate for your website. Changes apply after saving.</p></div></div>
                <form method="post" action="options.php">
                    <?php settings_fields('wst_group'); ?>
                    <div class="wst-modules">
                        <?php foreach ($modules as $key => $module): ?>
                            <label class="wst-module">
                                <span class="wst-module-icon dashicons dashicons-<?php echo esc_attr($module[2]); ?>" aria-hidden="true"></span>
                                <span class="wst-module-copy"><strong><?php echo esc_html($module[0]); ?></strong><span><?php echo esc_html($module[1]); ?></span></span>
                                <span class="wst-switch"><input type="checkbox" name="wst_settings[<?php echo esc_attr($key); ?>]" value="1" <?php checked($s[$key], 1); ?>><span class="wst-track" aria-hidden="true"></span></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="wst-login"><h3>Login protection configuration</h3><div class="wst-fields"><label>Attempt limit<input type="number" min="3" max="20" name="wst_settings[limit]" value="<?php echo esc_attr($s['limit']); ?>"></label><label>Block duration (minutes)<input type="number" min="1" max="60" name="wst_settings[minutes]" value="<?php echo esc_attr($s['minutes']); ?>"></label></div>
                    <p class="wst-warning"><span class="dashicons dashicons-warning" aria-hidden="true"></span> Login throttling can block shared IPs. Do not enable behind a reverse proxy unless REMOTE_ADDR is correctly configured by your host. XML-RPC and REST restrictions may affect integrations.</p></div>
                    <div class="wst-actions"><?php submit_button('Save protection settings'); ?></div>
                </form>
            </section>
            <div class="wst-bottom">
                <section class="wst-panel" id="wst-activity"><h2>Activity log</h2><p>Up to 200 events, retained for up to 30 days by daily cleanup. No usernames or raw IPs.</p><div class="wst-table"><table class="widefat striped"><thead><tr><th scope="col">Time</th><th scope="col">Event</th></tr></thead><tbody>
                    <?php if (!$logs): ?><tr><td colspan="2" class="wst-empty">No activity recorded yet.</td></tr><?php endif; ?>
                    <?php foreach ($logs as $log): ?><tr><td><?php echo esc_html(wp_date('Y-m-d H:i:s', $log['time'])); ?></td><td><?php echo esc_html($log['event']); ?></td></tr><?php endforeach; ?>
                </tbody></table></div><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="wst_clear"><?php wp_nonce_field('wst_clear'); ?><?php submit_button('Clear logs and blocks', 'secondary'); ?></form></section>
                <section class="wst-panel" id="wst-system"><h2>System information</h2><p>Current installation environment.</p><dl class="wst-system"><div><dt>WordPress</dt><dd><?php echo esc_html(get_bloginfo('version')); ?></dd></div><div><dt>PHP</dt><dd><?php echo esc_html(PHP_VERSION); ?></dd></div><div><dt>HTTPS</dt><dd><?php echo is_ssl() ? 'Yes' : 'No'; ?></dd></div></dl><p class="wst-note">All modules are opt-in. Test changes on staging before production.</p></section>
            </div>
            <footer class="wst-footer">WordPress Security Toolkit &middot; Open source &middot; v1.0.1</footer>
        </div>
        <?php
    }
}
