<?php

define('ABSPATH', '/tmp');

if (! defined('DB_NAME')) {
    define('DB_NAME', 'wordpress_unit_tests');
}

if (! function_exists('is_admin')) {
    function is_admin()
    {
        return false;
    }
}

if (! function_exists('absint')) {
    function absint($maybeint)
    {
        return (int) $maybeint;
    }
}

if (! function_exists('esc_html')) {
    function esc_html($text)
    {
        return (string) $text;
    }
}

if (! function_exists('wp_unslash')) {
    /**
     * @param mixed $value
     * @return mixed
     */
    function wp_unslash($value)
    {
        if (is_string($value)) {
            return stripslashes($value);
        }

        return $value;
    }
}

if (! function_exists('current_user_can')) {
    /**
     * Unit tests have no users. Settings form handlers call this directly.
     *
     * @param string $capability
     * @return bool
     */
    function current_user_can($capability)
    {
        unset($capability);

        return true;
    }
}

if (! function_exists('sanitize_key')) {
    /**
     * @param string $key
     * @return string
     */
    function sanitize_key($key)
    {
        $key = strtolower((string) $key);

        return preg_replace('/[^a-z0-9_\-]/', '', $key);
    }
}

if (! function_exists('__')) {
    /**
     * @param string $text
     * @param string $domain
     * @return string
     */
    function __($text, $domain = 'default')
    {
        unset($domain);

        return (string) $text;
    }
}

if (! function_exists('add_filter')) {
    /**
     * @param string   $hook_name
     * @param callable $callback
     * @param int      $priority
     * @param int      $accepted_args
     * @return true
     */
    function add_filter($hook_name, $callback, $priority = 10, $accepted_args = 1)
    {
        unset($hook_name, $callback, $priority, $accepted_args);

        return true;
    }
}

use PublishPress\Future\Core\Autoloader;

if (! defined('PUBLISHPRESS_FUTURE_LIB_VENDOR_PATH')) {
    define('PUBLISHPRESS_FUTURE_LIB_VENDOR_PATH', realpath(__DIR__ . '/../../../lib/vendor'));
}

$autoloadFilePath = PUBLISHPRESS_FUTURE_LIB_VENDOR_PATH . '/autoload.php';
if (! class_exists('ComposerAutoloaderInitPublishPressFuture')
    && is_file($autoloadFilePath)
    && is_readable($autoloadFilePath)
) {
    require_once $autoloadFilePath;
}

require_once __DIR__ . '/../../../lib/vendor/publishpress/psr-container/lib/autoload.php';
require_once __DIR__ . '/../../../lib/vendor/publishpress/pimple-pimple/lib/autoload.php';


require_once __DIR__ . '/../../../lib/vendor/woocommerce/action-scheduler/action-scheduler.php';

if (! class_exists('PublishPress\Future\Core\Autoloader')) {
    require_once __DIR__ . '/../../../src/Core/Autoloader.php';
}
Autoloader::register();

if (! function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags($text)
    {
        return strip_tags($text);
    }
}

if (! function_exists('wc_get_order_statuses')) {
    function wc_get_order_statuses()
    {
        return ['wc-pending' => 'Pending', 'wc-completed' => 'Completed'];
    }
}
