# WordPress Security Toolkit

A lightweight, modular WordPress security hardening plugin. Version 1.0.1.

## Features
- Full-width responsive admin dashboard with metric cards and accessible module switches.
- Configurable login throttling and temporary login blocks (not a network firewall).
- Disable XML-RPC methods, restrict anonymous core REST user endpoints and numeric author redirects.
- Remove generator version output; disable built-in file editors.
- Basic HTTP security headers: nosniff and strict-origin-when-cross-origin.
- Local login activity log, configuration score and system information.

## Installation
Upload the release ZIP through Plugins > Add New > Upload Plugin, activate it, and open Security Toolkit. Enable modules individually on a staging site first. Requires WordPress 6.4+ and PHP 7.4+ (declared targets, not a tested compatibility matrix).

## Safety and limitations
All modules are disabled initially. Login protection uses the direct REMOTE_ADDR, not forwarded headers; leave it off behind a proxy unless the host correctly restores client addresses. Shared IPs may be blocked. Deactivate the plugin via WP-CLI or rename its directory using hosting file management to recover access. Login counters and logs use bounded WordPress options and are not atomic under concurrent requests; this is a basic best-effort control, not a distributed rate limiter. No protection against every enumeration path, version fingerprinting, or distributed attacks is claimed. XML-RPC restrictions can break integrations. The score measures enabled settings, not actual security. Test with your theme, REST integrations and WooCommerce. No live WordPress testing has been performed. Intended for single-site installation; network activation has not been validated.

## Data
Up to 1000 active address hashes and 200 recent log entries are stored locally in WordPress options. Logs are pruned after 30 days by daily WP-Cron (which depends on site traffic). No external telemetry. Uninstall deletes settings, counters and logs. Deactivation clears login blocks.

## Roadmap
See ROADMAP.md. Future versions are proposals, not commitments.

## License
GPL-2.0-or-later.
