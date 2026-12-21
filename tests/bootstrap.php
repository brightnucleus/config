<?php
/**
 * PHPUnit bootstrap file.
 *
 * Enable all error reporting including deprecations
 * to catch PHP 8.1+ deprecation notices.
 */

// Enable all error reporting including deprecations
error_reporting(E_ALL);

// Load composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Check the version-specific ArrayObject contract before any test loads Config.
if (!class_exists(\BrightNucleus\Config\Config::class)) {
    throw new RuntimeException('Failed to autoload Config.');
}
