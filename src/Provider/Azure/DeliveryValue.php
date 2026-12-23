<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use DateTimeImmutable;
use DateMalformedStringException;
use RuntimeException;

/** Strict, bounded metadata values; never includes response bodies in exceptions. */
final class DeliveryValue
{
    public static function id(mixed $value): int
    {
        if (!is_int($value) || $value < 1 || $value > 2147483647) {
            throw new RuntimeException('Invalid delivery identifier.');
        }
        return $value;
    }

    public static function guid(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $value)) {
            throw new RuntimeException('Invalid delivery scope.');
        }
        return strtolower($value);
    }

    public static function text(mixed $value): string
    {
        if (
            !is_string($value) || $value === '' || strlen($value) > 512
            || preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $value)
        ) {
            throw new RuntimeException('Invalid delivery metadata.');
        }
        return $value;
    }

    /** @param list<string> $allowed */
    public static function enumeration(mixed $value, array $allowed): string
    {
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw new RuntimeException('Unsupported delivery state.');
        }
        return $value;
    }

    /** Azure timestamps are UTC ISO 8601 with optional fractional seconds. */
    public static function date(mixed $value): string
    {
        if (
            !is_string($value)
            || !preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,7})?Z\z/', $value)
        ) {
            throw new RuntimeException('Invalid delivery date.');
        }
        try {
            $date = new DateTimeImmutable($value);
        } catch (DateMalformedStringException) {
            throw new RuntimeException('Invalid delivery date.');
        }
        $errors = DateTimeImmutable::getLastErrors();
        if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) {
            throw new RuntimeException('Invalid delivery date.');
        }
        return $date->format('Y-m-d\TH:i:s.u\Z');
    }
}
