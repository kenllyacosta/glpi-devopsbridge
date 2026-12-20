<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use InvalidArgumentException;

/** Scope, native rights, field eligibility and transfer approval remain caller obligations. */
final readonly class FieldPolicy
{
    public string $fingerprint;
    public int $version;

    public function __construct(
        public string $field,
        public FieldAuthority $authority,
        public ScalarMap $toAzure,
        public ScalarMap $toGlpi,
        string $metadataFingerprint,
        mixed $version,
    ) {
        if (
            !in_array($field, ['state', 'priority', 'assignee'], true)
            || !preg_match('/\A[0-9a-f]{64}\z/D', $metadataFingerprint) || !is_int($version) || $version < 1
        ) {
            throw new InvalidArgumentException('A supported field and reviewed policy/process version are required.');
        }
        $this->version = $version;
        $this->fingerprint = hash('sha256', json_encode([
            'field' => $field, 'authority' => $authority->value, 'to_azure' => $toAzure->data(),
            'to_glpi' => $toGlpi->data(), 'metadata' => $metadataFingerprint, 'version' => $version,
        ], JSON_THROW_ON_ERROR));
    }

    /** @return array<string, string|int> */
    public function __debugInfo(): array
    {
        return ['field' => $this->field, 'authority' => $this->authority->value, 'version' => $this->version];
    }
}
