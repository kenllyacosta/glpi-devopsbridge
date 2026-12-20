<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Configuration;

use InvalidArgumentException;

final class HttpSettings
{
    public const DEFAULTS = [
        'connect_timeout' => 10,
        'request_timeout' => 30,
        'response_limit_kib' => 1024,
    ];

    /**
     * @param array<array-key, mixed> $input
     * @return array{connect_timeout: int, request_timeout: int, response_limit_kib: int}
     */
    public static function validate(array $input): array
    {
        $result = [];
        foreach (['connect_timeout' => [1, 30], 'request_timeout' => [5, 120], 'response_limit_kib' => [64, 4096]] as $key => $range) {
            $value = $input[$key] ?? self::DEFAULTS[$key];
            if ((!is_int($value) && (!is_string($value) || !ctype_digit($value))) || strlen((string) $value) > 6) {
                throw new InvalidArgumentException('Invalid HTTP settings.');
            }
            $value = (int) $value;
            if ($value < $range[0] || $value > $range[1]) {
                throw new InvalidArgumentException('Invalid HTTP settings.');
            }
            $result[$key] = $value;
        }
        if ($result['request_timeout'] < $result['connect_timeout']) {
            throw new InvalidArgumentException('Request timeout must be at least the connection timeout.');
        }
        return $result;
    }
}
