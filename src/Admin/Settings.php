<?php

namespace UpcomingCalendarEvents\Admin;

use UpcomingCalendarEvents\Api\GoogleCalendarClient;
use UpcomingCalendarEvents\Cache\CacheManager;
use UpcomingCalendarEvents\Plugin;

defined('ABSPATH') || exit;

class Settings
{
    private string $optionKey;

    public function __construct()
    {
        $this->optionKey = Plugin::OPTION_KEY;

        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_init', [$this, 'maybe_handle_post']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function register_menu(): void
    {
        add_options_page(
            __('Calendar Events', 'upcoming-calendar-events'),
            __('Calendar Events', 'upcoming-calendar-events'),
            'manage_options',
            'uce-settings',
            [$this, 'render_settings_page']
        );
    }

    public function enqueue_assets(string $hook): void
    {
        if ($hook !== 'settings_page_uce-settings') {
            return;
        }

        wp_enqueue_style(
            'uce-admin-style',
            plugins_url('assets/css/admin.css', dirname(__DIR__, 2) . '/upcoming-calendar-events.php'),
            [],
            Plugin::VERSION
        );
    }

    public function maybe_handle_post(): void
    {
        if (!isset($_POST['uce_settings_submit'])) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        check_admin_referer('uce_settings_save', 'uce_settings_nonce');

        $rawSubmit = wp_unslash($_POST['uce_settings_submit']);
        $submit = is_scalar($rawSubmit) ? sanitize_key((string) $rawSubmit) : '';

        if ($submit === 'refresh') {
            CacheManager::clearAll();
            add_settings_error('uce', 'uce_cache_refreshed', __('Cached calendar responses have been cleared.', 'upcoming-calendar-events'), 'updated');
            return;
        }

        $settings = $this->sanitize_settings($_POST);
        Plugin::update_settings($settings);
        CacheManager::clearAll();

        $validation = GoogleCalendarClient::validateApiKey($settings['api_key']);
        if (is_wp_error($validation)) {
            add_settings_error('uce', 'uce_validation_failed', $validation->get_error_message(), 'error');
        } else {
            add_settings_error('uce', 'uce_validation_success', __('Settings saved and Google API key validated.', 'upcoming-calendar-events'), 'updated');
        }
    }

    public function render_settings_page(): void
    {
        $settings = Plugin::get_settings();
        settings_errors('uce');
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Calendar Events Settings', 'upcoming-calendar-events'); ?></h1>
            <div class="notice notice-info inline">
                <p><?php esc_html_e('To use this plugin, obtain a Google API key from the Google Cloud Console and a public or shared calendar ID from Google Calendar. Enter the API key above, then save and validate.', 'upcoming-calendar-events'); ?></p>
                <p><?php echo wp_kses_post(__('Create an API key under <strong>APIs & Services &rarr; Credentials</strong> and use that key here. Do not use an OAuth client ID/secret for this plugin.', 'upcoming-calendar-events')); ?></p>
                <p><?php echo wp_kses_post(__('Enable the <strong>Google Calendar API</strong> for your project under <strong>APIs & Services &rarr; Library</strong>.', 'upcoming-calendar-events')); ?></p>
                <p><?php echo wp_kses_post(__('Get a calendar ID from Google Calendar settings or see <a href="https://support.google.com/calendar/answer/37082" target="_blank" rel="noopener noreferrer">Google Calendar help</a>.', 'upcoming-calendar-events')); ?></p>
                <p><?php esc_html_e('Use a calendar ID like something@group.calendar.google.com. If your calendar is private, make sure it is shared publicly or accessible to the API key.', 'upcoming-calendar-events'); ?></p>
                <p><?php esc_html_e('After saving, insert the shortcode on any page or post. Example:', 'upcoming-calendar-events'); ?></p>
                <pre style="background:#f5f5f5;border:1px solid #ddd;padding:10px;">[upcoming_events count="10" days_ahead="30" show_description="true" google_calendar_id="something@group.calendar.google.com"]</pre>
            </div>
            <form method="post" action="">
                <?php wp_nonce_field('uce_settings_save', 'uce_settings_nonce'); ?>
                <table class="form-table" role="presentation">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="uce_api_key"><?php esc_html_e('Google API key', 'upcoming-calendar-events'); ?></label></th>
                            <td><input name="uce_api_key" type="text" id="uce_api_key" value="<?php echo esc_attr($settings['api_key']); ?>" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="uce_cache_minutes"><?php esc_html_e('Cache duration (minutes)', 'upcoming-calendar-events'); ?></label></th>
                            <td><input name="uce_cache_minutes" type="number" id="uce_cache_minutes" value="<?php echo esc_attr($settings['cache_minutes']); ?>" class="small-text" min="1" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="uce_default_count"><?php esc_html_e('Default number of events', 'upcoming-calendar-events'); ?></label></th>
                            <td><input name="uce_default_count" type="number" id="uce_default_count" value="<?php echo esc_attr($settings['default_count']); ?>" class="small-text" min="1" /></td>
                        </tr>
                    </tbody>
                </table>
                <p class="submit">
                    <button type="submit" name="uce_settings_submit" value="save" class="button button-primary"><?php esc_html_e('Save and validate', 'upcoming-calendar-events'); ?></button>
                    <button type="submit" name="uce_settings_submit" value="refresh" class="button"><?php esc_html_e('Refresh cache', 'upcoming-calendar-events'); ?></button>
                </p>
            </form>
            <p><?php esc_html_e('The cache is cleared automatically when settings are saved. You can also refresh it manually here.', 'upcoming-calendar-events'); ?></p>
        </div>
        <?php
    }

    private function sanitize_settings(array $raw): array
    {
        return [
            'api_key' => sanitize_text_field($this->get_scalar_input($raw, 'uce_api_key', '')),
            'cache_minutes' => max(1, absint($this->get_scalar_input($raw, 'uce_cache_minutes', 60))),
            'default_count' => max(1, absint($this->get_scalar_input($raw, 'uce_default_count', 5))),
        ];
    }

    private function get_scalar_input(array $raw, string $key, $default): string
    {
        $value = wp_unslash($raw[$key] ?? $default);

        return is_scalar($value) ? (string) $value : (string) $default;
    }
}
