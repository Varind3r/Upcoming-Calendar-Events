<?php

namespace UpcomingCalendarEvents\Api;

use UpcomingCalendarEvents\Cache\CacheManager;
use UpcomingCalendarEvents\Plugin;
use WP_Error;

defined('ABSPATH') || exit;

class GoogleCalendarClient
{
    private string $apiKey;

    public function __construct(string $apiKey)
    {
        $this->apiKey = trim($apiKey);
    }

    public static function validateApiKey(string $apiKey)
    {
        $apiKey = trim($apiKey);
        if ($apiKey === '') {
            return new WP_Error('uce_api_key_required', __('A Google API key is required.', 'upcoming-calendar-events'));
        }

        $calendarId = 'en.usa#holiday@group.v.calendar.google.com';
        $query = [
            'key' => $apiKey,
            'maxResults' => 1,
            'timeMin' => gmdate('c'),
            'singleEvents' => 'true',
            'orderBy' => 'startTime',
        ];

        $url = add_query_arg($query, sprintf(
            'https://www.googleapis.com/calendar/v3/calendars/%s/events',
            rawurlencode($calendarId)
        ));

        $response = wp_remote_get($url, [
            'timeout' => 10,
            'headers' => [
                'Accept' => 'application/json',
            ],
            'sslverify' => true,
        ]);

        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            return new WP_Error('uce_api_key_network', sprintf(
                __('Network error validating API key: %s', 'upcoming-calendar-events'),
                $error_message
            ));
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body)) {
            $body = [];
        }

        if ($statusCode === 403 || $statusCode === 401) {
            return new WP_Error('uce_api_key_invalid', __('The Google API key is invalid or does not have Calendar API access. Verify the key in Google Cloud Console and ensure Google Calendar API is enabled.', 'upcoming-calendar-events'));
        }

        if ($statusCode === 400) {
            return new WP_Error('uce_api_key_invalid', __('Bad request from Google API. Check your key format and ensure it is a valid API key (not an OAuth client ID).', 'upcoming-calendar-events'));
        }

        if ($statusCode >= 200 && $statusCode < 300) {
            return true;
        }

        if ($statusCode >= 400) {
            $message = $body['error']['message'] ?? __('Google API returned an error. Check your API key and project settings.', 'upcoming-calendar-events');
            return new WP_Error('uce_api_key_invalid', wp_strip_all_tags($message));
        }

        return true;
    }

    public function fetchEvents(string $calendarId, int $count, int $daysAhead)
    {
        if ($this->apiKey === '') {
            return new WP_Error('uce_api_key_missing', __('Google API key is missing from settings.', 'upcoming-calendar-events'));
        }

        $cacheKey = CacheManager::getCacheKey([
            'calendar_id' => $calendarId,
            'count' => $count,
            'days_ahead' => $daysAhead,
            'api_key' => $this->apiKey,
        ]);

        $cached = CacheManager::get($cacheKey);
        if ($cached !== false) {
            return $cached;
        }

        $query = [
            'key' => $this->apiKey,
            'maxResults' => $count,
            'timeMin' => gmdate('c'),
            'timeMax' => gmdate('c', strtotime("+{$daysAhead} days")),
            'singleEvents' => 'true',
            'orderBy' => 'startTime',
        ];

        $url = add_query_arg($query, sprintf('https://www.googleapis.com/calendar/v3/calendars/%s/events', rawurlencode($calendarId)));

        $response = wp_remote_get($url, [
            'timeout' => 15,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body)) {
            return new WP_Error('uce_api_malformed_response', __('Google Calendar returned a malformed response.', 'upcoming-calendar-events'));
        }

        if ($statusCode >= 400) {
            $message = $body['error']['message'] ?? __('Unable to retrieve calendar events.', 'upcoming-calendar-events');
            return new WP_Error('uce_api_error', wp_strip_all_tags($message));
        }

        $items = $body['items'] ?? [];
        if (!is_array($items)) {
            return new WP_Error('uce_api_malformed_response', __('Google Calendar returned an unexpected events list.', 'upcoming-calendar-events'));
        }
        $results = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $start = is_array($item['start'] ?? null) ? $item['start'] : [];
            $end = is_array($item['end'] ?? null) ? $item['end'] : [];

            $results[] = [
                'id' => $item['id'] ?? '',
                'summary' => $item['summary'] ?? __('Untitled event', 'upcoming-calendar-events'),
                'description' => $item['description'] ?? '',
                'location' => $item['location'] ?? '',
                'start' => $start['dateTime'] ?? $start['date'] ?? '',
                'end' => $end['dateTime'] ?? $end['date'] ?? '',
                'htmlLink' => $item['htmlLink'] ?? '',
            ];
        }

        $cacheDuration = Plugin::get_settings()['cache_minutes'] ?? 60;
        CacheManager::set($cacheKey, $results, max(60, absint($cacheDuration)) * MINUTE_IN_SECONDS);

        return $results;
    }
}
