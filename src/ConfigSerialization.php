<?php

namespace BrightNucleus\Config;

if (PHP_VERSION_ID < 80100) {
    /** @internal PHP 8.0 lacks the ArrayObject return types required by ConfigInterface. */
    trait ConfigSerialization
    {
        public function __serialize(): array
        {
            return parent::__serialize();
        }

        public function __unserialize(array $data): void
        {
            parent::__unserialize($data);
        }
    }
} else {
    /** @internal Keep ArrayObject's tentative types so subclasses can omit return types. */
    // phpcs:ignore PSR1.Classes.ClassDeclaration.MultipleClasses -- Both branches define the same PSR-4 trait.
    trait ConfigSerialization
    {
    }
}
