<?php
/**
 * Plugin Name: WordPress Security Toolkit
 * Description: Login throttling, security hardening and local security activity logging.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: wordpress-security-toolkit
 */
defined('ABSPATH') || exit;
require_once __DIR__ . '/includes/class-security.php';
require_once __DIR__ . '/admin/class-admin.php';
WST_Security::boot();
if (is_admin()) { WST_Admin::boot(); }
register_deactivation_hook(__FILE__, ['WST_Security', 'deactivate']);
