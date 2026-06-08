<?php

namespace UpcomingCalendarEvents;

defined('ABSPATH') || exit;

class Plugin
{
    public const VERSION = '1.0.0';
    public const OPTION_KEY = 'uce_settings';

    public function run(): void
    {
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('init', [$this, 'init_components']);
    }

    public function load_textdomain(): void
    {
        load_plugin_textdomain(
            'upcoming-calendar-events',
            false,
            dirname(plugin_basename(dirname(__DIR__) . '/upcoming-calendar-events.php')) . '/languages'
        );
    }

    public function init_components(): void
    {
        new Admin\Settings();
        new Frontend\Shortcode();
        new Frontend\AjaxRenderer();
    }

    public static function get_settings(): array
    {
        $defaults = [
            'api_key' => '',
            'cache_minutes' => 60,
            'default_count' => 5,
        ];

        return wp_parse_args(get_option(self::OPTION_KEY, []), $defaults);
    }

    public static function update_settings(array $settings): bool
    {
        $settings = wp_parse_args($settings, self::get_settings());
        return update_option(self::OPTION_KEY, $settings);
    }

    public static function clear_all_cache(): void
    {
        Cache\CacheManager::clearAll();
    }
}
