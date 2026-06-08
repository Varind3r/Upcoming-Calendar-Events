<?php
/**
 * Plugin Name: Upcoming Calendar Events
 * Plugin URI:  https://example.com/upcoming-calendar-events
 * Description: Display upcoming Google Calendar events with a shortcode, admin settings, Ajax rendering, and cache management.
 * Version:     1.0.0
 * Author:      Plugin Developer
 * Author URI:  https://example.com
 * Text Domain: upcoming-calendar-events
 * Domain Path: /languages
 */

defined('ABSPATH') || exit;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    add_action('admin_notices', function () {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__('Upcoming Calendar Events plugin requires Composer autoload. Run composer install in the plugin folder.', 'upcoming-calendar-events')
        );
    });
    return;
}

function uce_run_plugin(): void
{
    $plugin = new UpcomingCalendarEvents\Plugin();
    $plugin->run();
}

uce_run_plugin();
