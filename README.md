# Bright Nucleus Config Component

[![PHP Version Require](http://poser.pugx.org/brightnucleus/config/require/php)](https://packagist.org/packages/brightnucleus/config)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/brightnucleus/config/badges/quality-score.png?b=main)](https://scrutinizer-ci.com/g/brightnucleus/config/?branch=main)
[![Code Coverage](https://coveralls.io/repos/github/brightnucleus/config/badge.svg?branch=main)](https://coveralls.io/github/brightnucleus/config?branch=main)
[![Build Status](https://github.com/brightnucleus/config/actions/workflows/testing.yml/badge.svg?branch=main)](https://github.com/brightnucleus/config/actions/workflows/testing.yml)
[![Codacy Badge](https://app.codacy.com/project/badge/Grade/7ac6b6b664f14ebdb660d8b0242dc3f7)](https://app.codacy.com/gh/brightnucleus/config/dashboard?utm_source=gh&utm_medium=referral&utm_content=&utm_campaign=Badge_grade)
[![Code Climate](https://codeclimate.com/github/brightnucleus/config/badges/gpa.svg)](https://codeclimate.com/github/brightnucleus/config)

[![Latest Stable Version](https://poser.pugx.org/brightnucleus/config/v/stable)](https://packagist.org/packages/brightnucleus/config)
[![Total Downloads](https://poser.pugx.org/brightnucleus/config/downloads)](https://packagist.org/packages/brightnucleus/config)
[![Latest Unstable Version](https://poser.pugx.org/brightnucleus/config/v/unstable)](https://packagist.org/packages/brightnucleus/config)
[![License](https://poser.pugx.org/brightnucleus/config/license)](https://packagist.org/packages/brightnucleus/config)

This is a very lean Config component to help you write reusable code. It only offers basic functionality and is meant to be used in libraries and small projects. If you need a Config component for more complex projects, you should take a look at the [Symfony Config Component](http://symfony.com/doc/current/components/config/index.html).

## Table Of Contents

* [Installation](#installation)
* [Basic Usage](#basic-usage)
	* [Working With Config Data](#working-with-config-data)
		* [Checking The Existence Of A Key](#checking-the-existence-of-a-key)
		* [Getting The Value Of A Key](#getting-the-value-of-a-key)
		* [Nested Keys](#nested-keys)
	* [Example - Configuration File](#example---configuration-file)
	* [Example - Configurable Class](#example---configurable-class)
	* [Example - Getting The Config Into The Class](#example---getting-the-config-into-the-class)
	* [Example - Class That Loads Default Config Unless Config Was Injected](#example---class-that-loads-default-config-unless-config-was-injected)
	* [Example - Merging Several Configs Into One](#example---merging-several-configs-into-one)
* [Config Formats](#config-formats)
* [Advanced Usage](#advanced-usage)
	* [Configuration Schema](#configuration-schema)
	* [Configuration Validation](#configuration-validation)
	* [Custom Implementations](#custom-implementations)
* [Contributing](#contributing)

## Installation

The best way to use this component is through Composer:

```BASH
composer require brightnucleus/config
```

Config requires PHP 8.0 or later. PHP and JSON loading work without mbstring.
Gettext is optional. If no application or gettext translator is available,
exceptions use the English messages.

## Basic Usage

A class that wants to be configurable should accept a `ConfigInterface` in its constructor, so that the Config can be injected. The surrounding code then should inject an instance of an object (for example the generic `Config` that is provided with this component). This way, the class that accepts the Config can be written in a 100% reusable way, while all project-specific stuff will be injected through the Config.

### Working With Config Data

#### Checking The Existence Of A Key

To check whether the configuration has a certain key, you can use the `ConfigInterface::hasKey($key)` method, or, if you are using the `ConfigTrait` in your class, you can use the convenience method `$this->hasConfigKey($key)`.

#### Getting The Value Of A Key

To get the configuration value of a certain key, you can use the `ConfigInterface::getKey($key)` method, or, if you are using the `ConfigTrait` in your class, you can use the convenience method `$this->getConfigKey($key)`.

If you use closures in your Config file, you can also use the convenience function `$this->getConfigCallable( $key, array $args )` provided by the `ConfigTrait`, which will immediately execute the closure by passing it the provided arguments, and return the resultant value instead.

#### Nested Keys

If your keys are nested, you can provide multiple levels of keys in one request. So, whenever you need to provide a key and want to use a nested one, you can either provide a comma-separated list of keys ( `$this->getConfigKey( 'level1', 'level2', 'level3' );` ) or a string that contains the list of keys separated by a delimiter ( `$this->getConfigKey( 'level1/level2/level3' );` ).

You can freely mix-and-match these two approaches as you like.

The default delimiters are: `/`, `\` and `.`. You can choose different delimiters by passing an array of delimiters as a fourth argument to the `Config`s constructor.

Use array access such as `$config['app.name']` for a literal top-level key.
For a nested map, `$config->getKey('countries')['Virgin Islands, U.S.']`
keeps the periods in the country name. You can also pass `'/'` as the fourth
constructor argument to split only on slashes.

### Example - Configuration File

The snippet below shows the basic structure of a config file.

```PHP
<?php namespace BrightNucleus\Example;

/*
 * Example class main settings.
 */
$example = [
	'test_key' => 'test_value',
];

return [
	'BrightNucleus' => [
		'Example' => $example,
	],
];
```

### Example - Configurable Class

Here is an example setup of how you could feed this configuration into a plugin.

```PHP
<?php namespace BrightNucleus\Example;

use BrightNucleus\Config\ConfigInterface;
use BrightNucleus\Config\ConfigTrait;
use BrightNucleus\Exception\RuntimeException;

class Example {

	use ConfigTrait;

	/**
	 * Instantiate an Example object.
	 *
	 * @param ConfigInterface $config Config to parametrize the object.
	 * @throws RuntimeException       If the Config could not be parsed correctly.
	 */
	public function __construct( ConfigInterface $config ) {
		$this->processConfig( $config );
	}

	/**
	 * Do something.
	 */
	public function run() {
		$key = 'test_key';

		return sprintf(
			'The value of the config key "%1$s" is "%2$s".',
			$key,
			$this->getConfigKey( $key )
		);
	}
}
```

### Example - Getting The Config Into The Class

You can combine all of your configurations into 1 single file and only pass "Sub-Configurations" to the individual components using the `getSubConfig()` method. This way, you can avoid an additional file access and an additional validation pass for each component.

To create a new instance of a `ConfigInterface`, you should use the `ConfigFactory`. The basic method `ConfigFactory::create()` can take either an array of values, or one or more file names (with absolute paths) as strings.

For fallback, `ConfigFactory::createFromFile($first, $second)` tries the first
path first. Both `createFromFile([$first, $second])` and
`ConfigFactory::create($first, $second)` try the last path first. A single
array passed to `create()` is configuration data. Missing files are skipped.
When no file loads, the factory returns an empty config.

There's a convenience function `ConfigFactory::createSubConfig()` to immediately fetch a sub-config from a loaded config file. This allows you to quickly bypass the vendor/package prefixes and only pass in the relevant data into the new object.

Here's how you can pass the configuration file into the class:

```PHP
<?php namespace BrightNucleus\Example;

use BrightNucleus\Config\ConfigFactory;

function init() {
	$configFile = __DIR__ . '/config/example_settings.php';
	$config     = ConfigFactory::createSubConfig($configFile, 'BrightNucleus\Example');
	$example    = new Example( $config );

	// Outputs:
	// The value of the config key "test_key" is "test_value".
	echo $example->run();
}
```

### Example - Class That Loads Default Config Unless Config Was Injected

The `ConfigTrait` provides some convenience functionality that lets you write classes that can receive an injected Config, but fall back to a default configuration file if non was injected.

Here's you can code such a class:

```PHP
<?php namespace BrightNucleus\Example;

use BrightNucleus\Config\ConfigInterface;
use BrightNucleus\Config\ConfigTrait;
use BrightNucleus\Exception\RuntimeException;

class Example {

	use ConfigTrait;

	/**
	 * Instantiate an Example object.
	 *
	 * For this constructor, the `$config` argument is optional, and the class will
	 * load a default configuration if none was injected.
	 *
	 * @param ConfigInterface|null $config Optional. Config to parametrize the object.
	 * @throws RuntimeException If the Config could not be parsed correctly.
	 */
	public function __construct( ?ConfigInterface $config = null ) {

	    // We either process the $config that was injected or fetch a default one.
		$this->processConfig( $config ?: $this->fetchDefaultConfig() );
	}

	/**
	 * Get the default configuration file name.
	 *
	 * This is used to override the default location.
	 *
	 * @return string Path & filename to the default configuration file.
	 */
	protected function getDefaultConfigFile() {
	    return __DIR__ . '/../config/my_default_config.php';
	}
}
```

### Example - Merging Several Configs Into One

You can provide a comma-separated list of file names to the `ConfigFactory::merge()` method. They are loaded consecutively and merged into one coherent Config. For each duplicate Config key, the value in the later files will override the value in the earlier files.

For our example, we'll define a new Config file called `override_settings.php`, that overrides a key that was already set in the default Config file.

```PHP
<?php namespace BrightNucleus\Example;

/*
 * Example class main settings.
 */
$example = [
	'test_key' => 'override_value',
];

return [
	'BrightNucleus' => [
		'Example' => $example,
	],
];
```

```PHP
<?php namespace BrightNucleus\Example;

use BrightNucleus\Config\ConfigFactory;

function init() {
	$configFile   = __DIR__ . '/config/example_settings.php';
	$overrideFile = __DIR__ . '/config/override_settings.php';
	$config       = ConfigFactory::merge($configFile, $overrideFile);
	$example      = new Example( $config->getSubConfig( __NAMESPACE__ ) );

	// Outputs:
	// Both files will be loaded, but values from the second override the first.
	// The value of the config key "test_key" is "override_value".
	echo $example->run();
}
```

## Config Formats

PHP files should return an array. JSON files are decoded as associative arrays.
The built-in loaders recognize both extensions regardless of case. The factory
caches loaded data by path. `new Config($path)` reads the file again and throws
`FailedToLoadConfigException` for an unreadable or unsupported file.

Malformed JSON still yields an empty array, which counts as a loaded file
during fallback. For strict JSON parsing, read the file explicitly and use
`json_decode($json, true, 512, JSON_THROW_ON_ERROR)` before passing the array
to `ConfigFactory::createFromArray()`. PHP syntax errors propagate as `ParseError`.

Additional loaders registered through `LoaderFactory::registerLoader()` are
instantiated only when needed.

## Advanced Usage

### Configuration Schema

```PHP
use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigSchema;

$schema = new ConfigSchema([
    'name' => ['required' => true],
    'db' => ['default' => ['host' => 'localhost']],
    'label' => [],
]);
$config = new Config(['name' => 'demo'], $schema);
echo $config->getKey('db.host'); // localhost
```

A nonempty schema defines the allowed top-level keys. A supplied array replaces
the entire default for that key. Nested fields, types and validation callbacks
are outside the schema rules.

The Composer constraint allows Symfony OptionsResolver 2.8 and later for existing
PHP 8.0 installations. On PHP 8.1 and later, use a current compatible release.
Versions 2.8 and 3.4 can emit `ArrayAccess` deprecations, which error handlers
may turn into exceptions.

### Configuration Validation

Pass a `ConfigValidatorInterface` as the third constructor argument to check
the resolved configuration. Returning `false` from `isValid()` causes
`InvalidConfigException`.

### Custom Implementations

Config uses the native `ArrayObject` serialization format. Existing stored
objects need no conversion. If you implement `ConfigInterface` or override
serialization in a subclass, use the signatures introduced in v0.5.1.

```php
public function __serialize(): array;
public function __unserialize(array $data): void;
```

On PHP 8.0, add these return types to untyped overrides before upgrading
from v0.5.0. PHP 8.1 and later retain the inherited methods, so existing
subclasses using `#[\ReturnTypeWillChange]` continue to work.

## Contributing

All feedback / bug reports / pull requests are welcome.

## License

This code is released under the MIT license.

For the full copyright and license information, please view the [`LICENSE`](LICENSE) file distributed with this source code.
