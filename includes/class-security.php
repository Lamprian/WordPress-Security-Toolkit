<?php
defined('ABSPATH') || exit;

final class WST_Security {
    const OPTIONS = 'wst_settings';
    const LOG = 'wst_activity';
    const STATE = 'wst_login_state';
    public static function defaults() {
        return ['login'=>0,'xmlrpc'=>0,'enumeration'=>0,'version'=>0,'editor'=>0,'headers'=>0,'logging'=>0,'limit'=>5,'minutes'=>15];
    }
    public static function settings() {
        return wp_parse_args((array) get_option(self::OPTIONS, []), self::defaults());
    }
    public static function boot() {
        $s = self::settings();
        if ($s['login']) {
            add_filter('authenticate', [__CLASS__, 'check_login'], 99, 3);
        }
        if ($s['login'] || $s['logging']) {
            add_action('wp_login_failed', [__CLASS__, 'failed'], 10, 2);
            add_action('wp_login', [__CLASS__, 'success'], 10, 2);
        }
        if ($s['xmlrpc']) {
            add_filter('xmlrpc_enabled', '__return_false');
            add_filter('xmlrpc_methods', '__return_empty_array');
        }
        if ($s['enumeration']) {
            add_action('template_redirect', [__CLASS__, 'author_redirect']);
            add_filter('rest_pre_dispatch', [__CLASS__, 'rest_users'], 10, 3);
        }
        if ($s['version']) {
            remove_action('wp_head', 'wp_generator');
            add_filter('the_generator', '__return_empty_string');
        }
        if ($s['editor']) {
            add_filter('map_meta_cap', [__CLASS__, 'editor_caps'], 10, 2);
        }
        if ($s['headers']) { add_action('send_headers', [__CLASS__, 'headers']); }
        add_action('wst_daily_cleanup', [__CLASS__, 'cleanup']);
        if (!wp_next_scheduled('wst_daily_cleanup')) { wp_schedule_event(time()+3600, 'daily', 'wst_daily_cleanup'); }
    }
    // Χρησιμοποιούμε μόνο τη διεύθυνση του άμεσου συνδέσμου, όχι μη αξιόπιστα proxy headers.
    private static function key() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return filter_var($ip, FILTER_VALIDATE_IP) ? hash_hmac('sha256', $ip, wp_salt('auth')) : '';
    }
    public static function state() {
        $now = time();
        return array_filter((array) get_option(self::STATE, []), static function($v) use ($now) { return is_array($v) && ($v['until'] ?? 0) > $now; });
    }
    public static function check_login($user, $username, $password) {
        if ($username === '' || $password === '') { return $user; }
        $key = self::key(); $state = self::state();
        if ($key && !empty($state[$key]['blocked'])) { return new WP_Error('wst_blocked', __('Too many login attempts. Try again later.', 'wordpress-security-toolkit')); }
        return $user;
    }
    public static function failed($username, $error = null) {
        if (is_wp_error($error) && $error->get_error_code() === 'wst_blocked') { return; }
        $s = self::settings();
        if (!$s['login']) { self::log('Failed login'); return; }
        $key = self::key(); if (!$key) { return; } $state = self::state();
        if (!isset($state[$key]) && count($state) >= 1000) { return; }
        $entry = $state[$key] ?? ['count'=>0,'until'=>time()+($s['minutes']*60),'blocked'=>false];
        if ($entry['blocked']) { return; }
        $entry['count']++;
        if ($entry['count'] >= $s['limit']) { $entry['blocked'] = true; $entry['until'] = time()+($s['minutes']*60); self::log('IP temporarily blocked'); }
        $state[$key] = $entry; update_option(self::STATE, $state, false);
        self::log('Failed login');
    }
    public static function success($username, $user) {
        if (self::settings()['login']) { $key = self::key(); $state = self::state(); unset($state[$key]); update_option(self::STATE, $state, false); }
        self::log('Successful login');
    }
    public static function log($event) {
        if (!self::settings()['logging']) { return; }
        $logs = (array) get_option(self::LOG, []);
        array_unshift($logs, ['time'=>time(),'event'=>$event]);
        update_option(self::LOG, array_slice($logs, 0, 200), false);
    }
    public static function logs() {
        return array_filter((array) get_option(self::LOG, []), static function($v) { return ($v['time'] ?? 0) > time()-30*DAY_IN_SECONDS; });
    }
    public static function cleanup() { update_option(self::STATE, self::state(), false); update_option(self::LOG, self::logs(), false); }
    public static function deactivate() { wp_clear_scheduled_hook('wst_daily_cleanup'); delete_option(self::STATE); }
    public static function author_redirect() {
        if (!is_user_logged_in() && isset($_GET['author']) && is_author()) { wp_safe_redirect(home_url('/')); exit; }
    }
    public static function rest_users($result, $server, $request) {
        if (!is_user_logged_in() && preg_match('~^/wp/v2/users(?:/|$)~', $request->get_route())) { return new WP_Error('wst_rest_users', __('Authentication required.', 'wordpress-security-toolkit'), ['status'=>401]); }
        return $result;
    }
    public static function editor_caps($caps, $cap) {
        return in_array($cap, ['edit_plugins','edit_themes','edit_files'], true) ? ['do_not_allow'] : $caps;
    }
    public static function headers() {
        if (headers_sent()) { return; }
        header('X-Content-Type-Options: nosniff', true);
        header('Referrer-Policy: strict-origin-when-cross-origin', true);
    }
}
