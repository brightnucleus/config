<?php

namespace BrightNucleus\Config;

function _(string $message): string
{
    return $message === 'The configuration key %1$s does not exist.' ? 'Clé inconnue : %1$s' : $message;
}

namespace BrightNucleus\Config\Loader;

function _(string $message): string
{
    return $message === 'Could not find a suitable loader for URI "%1$s".' ? 'Format inconnu : %1$s' : $message;
}
