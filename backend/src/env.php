<?php
declare(strict_types=1);

/** Reads KEY=value lines from a .env file. */
function loadEnv(string $path): array
{
    if (!is_readable($path)) {
        throw new RuntimeException("Cannot read $path");
    }
    $env = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2); // DSNs contain "=", so split once
        $env[trim($key)] = trim($value);
    }
    return $env;
}
