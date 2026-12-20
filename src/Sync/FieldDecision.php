<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

use InvalidArgumentException;

final readonly class FieldDecision
{
    private function __construct(public string $action, public string $reason, public int|string|null $target)
    {
    }

    public static function hold(string $reason): self
    {
        if (
            !in_array($reason, ['manual_review', 'initial_review', 'policy_changed', 'out_of_order',
            'revision_conflict', 'unmapped', 'concurrent_changes', 'target_changed', 'baseline_diverged'], true)
        ) {
            throw new InvalidArgumentException('Unknown reconciliation hold reason.');
        }
        return new self('hold', $reason, null);
    }

    public static function unchanged(): self
    {
        return new self('unchanged', 'already_equal', null);
    }

    public static function write(string $direction, #[\SensitiveParameter] mixed $target): self
    {
        if (!in_array($direction, ['to_azure', 'to_glpi'], true)) {
            throw new InvalidArgumentException('Unknown synchronization direction.');
        }
        return new self($direction, 'source_changed', FieldPoint::scalar($target));
    }

    public function writes(): bool
    {
        return in_array($this->action, ['to_azure', 'to_glpi'], true);
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['action' => $this->action, 'reason' => $this->reason];
    }
}
