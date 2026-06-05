# HJ WhatsApp Tracker

Custom WordPress plugin that shows a floating WhatsApp widget and logs click intent to Zoho CRM before opening the chat.

## Maintainer

- Developer: Milos M.
- Company: healingjourney.travel
- Developer Website: https://www.milos.live
- Plugin Website: https://healingjourney.travel

## Features

- Floating WhatsApp widget for the frontend
- Click tracking before redirecting visitors to WhatsApp Web
- Zoho CRM integration for lead attribution
- Source metadata capture including page URL, referrer, UTM values, and user agent
- Admin settings page for widget and Zoho configuration

## Requirements

- WordPress 5.8+
- PHP 7.4+

## Installation

1. Copy the plugin into `wp-content/plugins/hj-whatsapp-tracker`.
2. Activate `HJ WhatsApp Tracker` from the WordPress admin.
3. Open `Settings > HJ WhatsApp Tracker`.
4. Configure the WhatsApp number and Zoho CRM credentials.

## Stored Data

The plugin stores its configuration in the `hj_whatsapp_tracker_settings` option. Removing the plugin through WordPress runs `uninstall.php` and deletes that option.

## Development Notes

- Main bootstrap file: `hj-whatsapp-tracker.php`
- Admin settings: `includes/class-hj-whatsapp-admin.php`
- Tracking logic: `includes/class-hj-whatsapp-tracker.php`
- Zoho integration: `includes/class-hj-whatsapp-zoho.php`

## Changelog

### 1.0.0

- Initial release