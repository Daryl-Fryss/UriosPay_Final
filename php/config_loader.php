<?php
declare(strict_types=1);

/**
 * config_loader.php
 * Finds and loads the REAL config.php, which lives outside the web root.
 * Secrets are never stored in this file or anywhere in the project folder.
 */

/** Where the real config file is expected to be. */
function config_path(): string
{
    $fromEnv = getenv('URIOSPAY_CONFIG');
    if (is_string($fromEnv) && $fromEnv !== '') {
        return $fromEnv;
    }
    // Project is  C:\xampp\htdocs\uriospay\php   ->   three levels up is C:\xampp
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'uriospay_private'
        . DIRECTORY_SEPARATOR . 'config.php';
}

/** Loads the config once and checks that the main sections exist. */
function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $path = config_path();
    if (!is_file($path)) {
        // Only a command-line user sees the path; a browser visitor never does.
        throw new RuntimeException(
            PHP_SAPI === 'cli'
                ? 'Config file not found. Expected: ' . $path . ' (see docs/setup-xampp.md)'
                : 'The application is not configured.'
        );
    }

    $loaded = require $path;
    if (!is_array($loaded)) {
        throw new RuntimeException('The config file must return an array.');
    }

    foreach (['db', 'smtp', 'app'] as $section) {
        if (!isset($loaded[$section]) || !is_array($loaded[$section])) {
            throw new RuntimeException('Config section missing: ' . $section);
        }
    }

    $config = $loaded;
    return $config;
}

/** Reads one value with a dotted name, for example config_value('db.host'). */
function config_value(string $dotted): mixed
{
    $value = app_config();
    foreach (explode('.', $dotted) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            throw new RuntimeException('Config value missing: ' . $dotted);
        }
        $value = $value[$part];
    }
    return $value;
}

/** True when a value is still the sample placeholder. */
function config_is_placeholder(mixed $value): bool
{
    return $value === 'CHANGE_ME' || $value === '' || $value === null;
}
