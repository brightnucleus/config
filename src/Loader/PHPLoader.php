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

namespace BrightNucleus\Config\Loader;

use BrightNucleus\Config\Exception\FailedToLoadConfigException;
use BrightNucleus\Config\Message;
use Exception;

/**
 * Class PHPLoader.
 *
 * @since   0.4.0
 *
 * @package BrightNucleus\Config\Loader
 * @author  Alain Schlesser <alain.schlesser@gmail.com>
 */
class PHPLoader extends AbstractLoader
{

    /**
     * Check whether the loader is able to load a given URI.
     *
     * @since 0.4.0
     *
     * @param string $uri URI to check.
     *
     * @return bool Whether the loader can load the given URI.
     */
    public static function canLoad($uri)
    {
        return 'php' === strtolower(pathinfo($uri, PATHINFO_EXTENSION));
    }

    /**
     * Load the contents of an resource identified by an URI.
     *
     * @since 0.4.0
     *
     * @param string $uri URI of the resource.
     *
     * @return array|null Raw data loaded from the resource. Null if no data found.
     * @throws FailedToLoadConfigException If the resource could not be loaded.
     */
    protected function loadUri($uri)
    {
        // Restore the caller's buffer even if the included file throws.
        $level = ob_get_level();
        ob_start();
        try {
            return $this->includeFile($uri);
        } catch (Exception $exception) {
            throw new FailedToLoadConfigException(
                sprintf(
                    Message::gettext('Could not include PHP config file "%1$s". Reason: "%2$s".', __NAMESPACE__),
                    $uri,
                    $exception->getMessage()
                ),
                $exception->getCode(),
                $exception
            );
        } finally {
            while (ob_get_level() > $level) {
                if (! ob_end_clean()) {
                    break;
                }
            }
        }
    }

    // Keep variables set by the file out of the buffer cleanup scope.
    private function includeFile($uri)
    {
        return include $uri;
    }

    /**
     * Validate and return the URI.
     *
     * @since 0.4.0
     *
     * @param string $uri URI of the resource to load.
     *
     * @return string Validated URI.
     * @throws FailedToLoadConfigException If the URI does not exist or is not readable.
     */
    protected function validateUri($uri)
    {
        if (! is_readable($uri)) {
            throw new FailedToLoadConfigException(
                sprintf(
                    Message::gettext(
                        'The requested PHP config file "%1$s" does not exist or is not readable.',
                        __NAMESPACE__
                    ),
                    $uri
                )
            );
        }

        return $uri;
    }
}
