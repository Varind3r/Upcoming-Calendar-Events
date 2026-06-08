<?php

namespace UpcomingCalendarEvents\Frontend;

use UpcomingCalendarEvents\Api\GoogleCalendarClient;
use UpcomingCalendarEvents\Plugin;

defined('ABSPATH') || exit;

class AjaxRenderer
{
    public function __construct()
    {
        add_action('wp_ajax_uce_render_events', [$this, 'render_events']);
        add_action('wp_ajax_nopriv_uce_render_events', [$this, 'render_events']);
    }

    public function render_events(): void
    {
        $nonce = $this->get_request_value('nonce');
        if ($nonce === '' || !wp_verify_nonce(sanitize_text_field($nonce), 'uce_ajax_render')) {
            $this->send_error(__('Invalid request.', 'upcoming-calendar-events'));
        }

        $count = absint($this->get_request_value('count', '0'));
        $daysAhead = absint($this->get_request_value('days_ahead', '0'));
        $showDescription = $this->normalize_boolean($this->get_request_value('show_description', 'false'));
        $calendarId = sanitize_text_field($this->get_request_value('google_calendar_id'));

        if ($daysAhead <= 0 || $calendarId === '') {
            $this->send_error(__('Missing required event parameters.', 'upcoming-calendar-events'));
        }

        $settings = Plugin::get_settings();
        $count = $count > 0 ? $count : absint($settings['default_count']);

        $client = new GoogleCalendarClient($settings['api_key']);
        $events = $client->fetchEvents($calendarId, $count, $daysAhead);

        if (is_wp_error($events)) {
            $this->send_error($events->get_error_message());
        }

        $html = $this->render_events_html($events, $showDescription);
        wp_send_json_success(['html' => $html]);
    }

    private function render_events_html(array $events, bool $showDescription): string
    {
        if (empty($events)) {
            return '<div class="uce-no-events">' . esc_html__('No upcoming events found.', 'upcoming-calendar-events') . '</div>';
        }

        $items = '<ul class="uce-events-list">';

        foreach ($events as $event) {
            $items .= '<li>';
            $items .= sprintf('<h3>%s</h3>', esc_html($event['summary']));
            $items .= sprintf('<div class="uce-events-meta">%s</div>', esc_html($this->format_event_time($event)));

            if ($event['location'] !== '') {
                $items .= sprintf('<div class="uce-events-meta">%s</div>', esc_html($event['location']));
            }

            if ($showDescription && $event['description'] !== '') {
                $items .= sprintf(
                    '<div class="uce-event-description">%s</div>',
                    wp_kses_post(nl2br(esc_html($event['description'])))
                );
            }

            $items .= '</li>';
        }

        $items .= '</ul>';
        return '<div class="uce-events-wrapper">' . $items . '</div>';
    }

    private function format_event_time(array $event): string
    {
        if (empty($event['start'])) {
            return __('Time unavailable', 'upcoming-calendar-events');
        }

        try {
            $start = new \DateTime($event['start']);
            $end = $event['end'] !== '' ? new \DateTime($event['end']) : null;
            $format = $start->format('M j, Y g:i a');

            if ($end instanceof \DateTime) {
                if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
                    $format = sprintf('%s - %s', $start->format('M j, Y g:i a'), $end->format('g:i a'));
                } else {
                    $format = sprintf('%s - %s', $start->format('M j, Y g:i a'), $end->format('M j, Y g:i a'));
                }
            }

            return $format;
        } catch (\Exception $exception) {
            return (string) $event['start'];
        }
    }

    private function normalize_boolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $value = sanitize_text_field((string) $value);
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    private function get_request_value(string $key, string $default = ''): string
    {
        $value = wp_unslash($_REQUEST[$key] ?? $default);

        return is_scalar($value) ? (string) $value : $default;
    }

    private function send_error(string $message): void
    {
        wp_send_json_error(['message' => $message]);
    }
}
