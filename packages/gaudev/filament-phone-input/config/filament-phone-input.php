<?php

return [
    'default_country' => env('FILAMENT_PHONE_INPUT_DEFAULT_COUNTRY', 'US'),
    'asset_base_url' => env('FILAMENT_PHONE_INPUT_ASSET_URL', 'https://cdn.jsdelivr.net/npm/intl-tel-input@29.5.13/dist'),
    'load_utils' => true,
    'lookup_country_by_ip' => false,
    'ip_lookup_url' => 'https://ipapi.co/json/',
    'remember_country_cookie' => null,
    'country_name_locale' => app()->getLocale(),
    'number_display_format' => 'NATIONAL',
    'output_format' => 'E164',
    'placeholder_number_policy' => 'POLITE',
    'placeholder_number_type' => 'MOBILE',
    'country_selector_mode' => 'AUTO',
    'show_flags' => true,
    'country_search' => true,
    'separate_dial_code' => true,
    'strict_mode' => true,
    'format_as_you_type' => true,
    'ui_translations' => [],
];
