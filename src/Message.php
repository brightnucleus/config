<?php

/**
 * Bright Nucleus Config Component.
 *
 * @package   BrightNucleus\Config
 * @author    Alain Schlesser <alain.schlesser@gmail.com>
 * @license   MIT
 * @link      http://www.brightnucleus.com/
 * @copyright 2016-2017 Alain Schlesser, Bright Nucleus
 */

namespace BrightNucleus\Config;

/** @internal */
final class Message
{
    public static function gettext(string $message, string $namespace = __NAMESPACE__): string
    {
        // Preserve the original lookup order for both Config and Config\Loader.
        $translator = $namespace . '\_';
        if (function_exists($translator)) {
            return $translator($message);
        }

        return function_exists('_') ? \_($message) : $message;
    }
}
