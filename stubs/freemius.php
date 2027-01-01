<?php

/**
 * Symbols for PHPStan. The real SDK loads from vendor/freemius when Composer is installed.
 */
if (! class_exists('Freemius')) {
    class Freemius
    {
        public function can_use_premium_code(): bool
        {
            return false;
        }

        public function get_upgrade_url(): string
        {
            return '';
        }
    }
}

if (! function_exists('fs_dynamic_init')) {
    /**
     * @param  array<string, mixed>  $config
     */
    function fs_dynamic_init(array $config): Freemius
    {
        unset($config);

        return new Freemius;
    }
}
