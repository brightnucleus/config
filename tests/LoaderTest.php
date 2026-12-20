<?php

namespace BrightNucleus\Config\Tests;

use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Config\Exception\FailedToLoadConfigException;
use BrightNucleus\Config\Loader;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamFile;

/**
 * @covers \BrightNucleus\Config\ConfigFactory
 * @covers \BrightNucleus\Config\Loader
 * @covers \BrightNucleus\Config\Loader\AbstractLoader
 * @covers \BrightNucleus\Config\Loader\JSONLoader
 * @covers \BrightNucleus\Config\Loader\PHPLoader
 * @covers \BrightNucleus\Config\Loader\LoaderFactory
 *
 * @uses \BrightNucleus\Config\AbstractConfig
 * @uses \BrightNucleus\Config\Config
 * @uses \BrightNucleus\Config\Message
 */
final class LoaderTest extends TestCase
{
    public function testFilePrecedenceAndRecursiveMerge(): void
    {
        $root = vfsStream::setup('layers', null, [
            'base.PHP' => '<?php return ["db" => ["host" => "local", "port" => 80], "active" => true];',
            'override.JSON' => '{"db":{"port":443},"active":false,"label":null}',
        ]);
        $php = $root->url() . '/base.PHP';
        $json = $root->url() . '/override.JSON';
        $base = ['db' => ['host' => 'local', 'port' => 80], 'active' => true];
        $override = ['db' => ['port' => 443], 'active' => false, 'label' => null];

        self::assertSame($base, Loader::load($php));
        self::assertSame($override, (new Config($json))->getAll());
        self::assertSame($base, ConfigFactory::createFromFile($php, $json)->getAll());
        self::assertSame($override, ConfigFactory::createFromFile([$php, $json])->getAll());
        self::assertSame($override, ConfigFactory::create($php, $json)->getAll());

        $merged = ['db' => ['host' => 'local', 'port' => 443], 'active' => false, 'label' => null];
        self::assertSame($merged, ConfigFactory::merge($php, $json)->getAll());
        self::assertSame($merged, ConfigFactory::mergeFromFiles([$php, $json])->getAll());
        self::assertSame(80, ConfigFactory::merge($json, $php)->getKey('db.port'));
    }

    public function testCacheIsSharedByFactoriesButDirectLoadsReadTheFile(): void
    {
        $root = vfsStream::setup('cache', null, ['cached.json' => '{"value":1}']);
        $file = $root->getChild('cached.json');
        self::assertInstanceOf(vfsStreamFile::class, $file);
        $first = ConfigFactory::create($file->url());
        $first['value'] = 99;
        $file->setContent('{"value":2}');

        self::assertSame(1, ConfigFactory::mergeFromFiles($file->url())->getKey('value'));
        self::assertSame(2, (new Config($file->url()))->getKey('value'));
    }

    public function testMissingFilesAllowFallbackOrAnEmptyConfig(): void
    {
        $valid = __DIR__ . '/fixtures/config_file.php';
        $missing = __DIR__ . '/fixtures/missing.json';
        self::assertSame([], ConfigFactory::createFromFile($missing)->getAll());
        self::assertSame('test_value', ConfigFactory::createFromFile($missing, null, $valid)->getKey('random_string'));
        self::assertSame('test_value', ConfigFactory::create($valid, $missing, null)->getKey('random_string'));

        $this->expectException(FailedToLoadConfigException::class);
        $this->expectExceptionMessage($missing);
        new Config($missing);
    }

    public function testNullPathInMergeDoesNotEmitADeprecation(): void
    {
        // Record notices directly because the factory catches exceptions during fallback.
        $errors = [];
        set_error_handler(static function ($level, $message) use (&$errors) {
            $errors[] = $message;
            return true;
        });
        try {
            $merged = ConfigFactory::mergeFromFiles([null, __DIR__ . '/fixtures/config_file.php']);
        } finally {
            restore_error_handler();
        }
        self::assertSame([], $errors);
        self::assertSame('test_value', $merged->getKey('random_string'));
    }

    public function testExtensionlessInputHasNoMatchingLoader(): void
    {
        $this->expectException(FailedToLoadConfigException::class);
        $this->expectExceptionMessage('Could not find a suitable loader');
        Loader::load('settings');
    }

    public function testMalformedJsonKeepsThePublishedEmptyResult(): void
    {
        $root = vfsStream::setup('broken', null, ['invalid.json' => '{"key":']);
        $file = $root->url() . '/invalid.json';
        self::assertSame([], Loader::load($file));
        self::assertSame(JSON_ERROR_SYNTAX, json_last_error());
        self::assertSame([], ConfigFactory::createFromFile($file, __DIR__ . '/fixtures/config_file.php')->getAll());
    }

    public function testFileVariablesCannotCloseTheCallersBuffer(): void
    {
        $root = vfsStream::setup('scope', null, [
            'config.php' => '<?php $level = 0; echo "discard"; return ["level" => $level];',
        ]);
        $level = ob_get_level();
        ob_start();
        try {
            echo 'caller';
            self::assertSame(['level' => 0], Loader::load($root->url() . '/config.php'));
            self::assertSame($level + 1, ob_get_level());
            self::assertSame('caller', ob_get_contents());
        } finally {
            if (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testThrowingFileDoesNotLeakOutputOrPoisonTheCache(): void
    {
        $root = vfsStream::setup('failure', null, [
            'throw.php' => '<?php ob_start(); echo "discard"; throw new RuntimeException("broken");',
        ]);
        $file = $root->getChild('throw.php');
        self::assertInstanceOf(vfsStreamFile::class, $file);
        $level = ob_get_level();
        $fallback = ConfigFactory::createFromFile($file->url(), __DIR__ . '/fixtures/config_file.php');
        self::assertSame($level, ob_get_level());
        self::assertSame('test_value', $fallback->getKey('random_string'));

        $file->setContent('<?php return ["fixed" => true];');
        self::assertTrue(ConfigFactory::createFromFile($file->url())->getKey('fixed'));
    }

    public function testPhpSyntaxErrorPropagatesWithTheOriginalBufferLevel(): void
    {
        $root = vfsStream::setup('syntax', null, ['invalid.php' => '<?php return [;']);
        $level = ob_get_level();
        $this->expectException(\ParseError::class);
        try {
            Loader::load($root->url() . '/invalid.php');
        } finally {
            self::assertSame($level, ob_get_level());
        }
    }
}
