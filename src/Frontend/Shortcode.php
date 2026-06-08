<?php

namespace UpcomingCalendarEvents\Frontend;

use UpcomingCalendarEvents\Plugin;

defined('ABSPATH') || exit;

class Shortcode
{
    public function __construct()
    {
        $this->register_shortcode();
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
    }

    public function register_shortcode(): void
    {
        add_shortcode('upcoming_events', [$this, 'render_shortcode']);
    }

    public function register_assets(): void
    {
        wp_register_script(
            'uce-frontend',
            plugins_url('assets/js/upcoming-events.js', dirname(__DIR__, 2) . '/upcoming-calendar-events.php'),
            [],
            Plugin::VERSION,
            true
        );

        wp_register_style(
            'uce-frontend',
            plugins_url('assets/css/upcoming-events.css', dirname(__DIR__, 2) . '/upcoming-calendar-events.php'),
            [],
            Plugin::VERSION
        );
    }

    public function render_shortcode($attributes): string
    {
        $attributes = is_array($attributes) ? $attributes : [];
        $settings = Plugin::get_settings();

        $defaults = [
            'count' => $settings['default_count'],
            'days_ahead' => '',
            'show_description' => false,
            'google_calendar_id' => '',
        ];

        $args = shortcode_atts($defaults, $attributes, 'upcoming_events');
        $count = absint($args['count']);
        $daysAhead = absint($args['days_ahead']);
        $showDescription = $this->normalize_boolean($args['show_description']);
        $calendarId = trim($args['google_calendar_id']);

        if ($daysAhead <= 0 || $calendarId === '') {
            return '<div class="uce-error">' . esc_html__('Please provide both days_ahead and google_calendar_id attributes.', 'upcoming-calendar-events') . '</div>';
        }

        wp_enqueue_script('uce-frontend');
        wp_enqueue_style('uce-frontend');
        wp_localize_script('uce-frontend', 'uceSettings', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('uce_ajax_render'),
        ]);

        $payload = [
            'count' => $count,
            'days_ahead' => $daysAhead,
            'show_description' => $showDescription,
            'google_calendar_id' => $calendarId,
        ];

        return sprintf(
            '<div class="uce-events-container" data-uce-attributes="%s"></div>',
            esc_attr(wp_json_encode($payload))
        );
    }

    private function normalize_boolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $value = sanitize_text_field((string) $value);
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }
}
