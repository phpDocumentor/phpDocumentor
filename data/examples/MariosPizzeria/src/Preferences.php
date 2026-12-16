<?php

declare(strict_types=1);

namespace Marios;

class Preferences
{
    /**
     * @param string $locale Locale to use when creating the preferences.
     */
    public function __construct(
        /** @var string Locale stored on the object. */
        public string $locale,
    ) {
    }
}
