<?php

namespace BrightNucleus\Config\Tests;

use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigInterface;
use BrightNucleus\Config\ConfigSchema;
use BrightNucleus\Config\Exception\FailedToLoadConfigException;
use BrightNucleus\Config\Exception\FailedToResolveConfigException;
use BrightNucleus\Config\Exception\KeyNotFoundException;

/**
 * @covers \BrightNucleus\Config\AbstractConfig
 * @covers \BrightNucleus\Config\Config
 * @covers \BrightNucleus\Config\ConfigSchema
 *
 * @uses \BrightNucleus\Config\AbstractConfigSchema
 * @uses \BrightNucleus\Config\Message
 */
final class CompatibilityTest extends TestCase
{
    public function testNativeSerializationPreservesDataFlagsAndDelimiter(): void
    {
        $config = new Config(['db' => ['app.name' => 'example']], null, null, ':');
        $restored = unserialize(serialize($config));

        self::assertInstanceOf(ConfigInterface::class, $restored);
        self::assertInstanceOf(Config::class, $restored);
        self::assertSame($config->__serialize(), $restored->__serialize());
        self::assertSame(\ArrayObject::ARRAY_AS_PROPS, $restored->getFlags());
        self::assertSame('example', $restored->getKey('db:app.name'));
    }

    public function testSerializationCanBeOverriddenByExistingSubclasses(): void
    {
        if (PHP_VERSION_ID < 80100) {
            $config = new class (['key' => 'value']) extends Config {
                public function __serialize(): array
                {
                    return parent::__serialize();
                }

                public function __unserialize(array $data): void
                {
                    parent::__unserialize($data);
                }
            };
        } else {
            // PHP 8.1+ allows overrides without ArrayObject's tentative return types.
            $config = new class (['key' => 'value']) extends Config {
                #[\ReturnTypeWillChange]
                public function __serialize()
                {
                    return parent::__serialize();
                }

                #[\ReturnTypeWillChange]
                public function __unserialize(array $data)
                {
                    parent::__unserialize($data);
                }
            };
        }

        // Anonymous classes cannot be serialized directly. Round-trip their data.
        $data = serialize($config->__serialize());
        $copy = clone $config;
        $copy['key'] = 'changed';
        $copy->__unserialize(unserialize($data));
        self::assertSame('value', $copy->getKey('key'));
    }

    public function testLiteralPunctuationDoesNotOverrideNestedPaths(): void
    {
        $values = [
            'key' => ['with' => ['dots' => 'nested']],
            'key.with.dots' => 'literal',
            'countries' => ['Virgin Islands, U.S.' => 'VI'],
        ];
        $config = new Config($values);
        self::assertSame('nested', $config->getKey('key.with.dots'));
        self::assertSame('literal', $config['key.with.dots']);
        self::assertSame('VI', $config->getKey('countries')['Virgin Islands, U.S.']);

        $literal = new Config($values, null, null, '/');
        self::assertSame('literal', $literal->getKey('key.with.dots'));
        self::assertSame('VI', $literal->getKey('countries', 'Virgin Islands, U.S.'));
    }

    public function testMissingKeyBelowAScalarOrNull(): void
    {
        $config = new Config(['db' => ['port' => 80, 'user' => null]]);
        self::assertTrue($config->hasKey('db.user'));
        self::assertNull($config->getKey('db.user'));
        self::assertFalse($config->hasKey('db.user.name'));
        self::assertFalse($config->hasKey('db.port.value'));

        $this->expectException(KeyNotFoundException::class);
        $this->expectExceptionMessage('db->port->value');
        $config->getKey('db', 'port', 'value');
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     * @covers \BrightNucleus\Config\Message
     */
    public function testApplicationTranslatorsRemainScopedToTheirNamespaces(): void
    {
        require __DIR__ . '/fixtures/translators.php';

        try {
            (new Config([]))->getKey('missing');
            self::fail('Expected a missing key.');
        } catch (KeyNotFoundException $exception) {
            self::assertSame('Clé inconnue : missing', $exception->getMessage());
        }

        $this->expectException(FailedToLoadConfigException::class);
        $this->expectExceptionMessage('Format inconnu : missing.ini');
        new Config('missing.ini');
    }

    public function testSchemaResolvesTopLevelKeysOnly(): void
    {
        $schema = new ConfigSchema([
            'db' => [
                'required' => true,
                'default' => ['host' => 'localhost'],
                'type' => 'array',
                'validate' => static function () {
                    throw new \LogicException('The schema has no callback rule.');
                },
            ],
            'optional' => [],
        ]);

        self::assertSame(['db' => ['host' => 'localhost']], (new Config([], $schema))->getAll());
        $custom = new Config(['db' => ['port' => 80]], $schema);
        self::assertSame(['port' => 80], $custom->getKey('db'));
        self::assertSame('value', (new Config(['db' => 'value'], $schema))->getKey('db'));

        $this->expectException(FailedToResolveConfigException::class);
        $this->expectExceptionMessage('unknown');
        new Config(['unknown' => true], $schema);
    }
}
