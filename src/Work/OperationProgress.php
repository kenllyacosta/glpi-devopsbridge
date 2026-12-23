<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

final class OperationProgress
{
    /** @param list<array<string, mixed>> $nodes
     * @return array{total:int,completed:int,percent:int,finished:bool,uncertain:bool,blocked:bool}
     */
    public static function summarize(array $nodes, bool $append = false): array
    {
        $total = $completed = 0;
        $uncertain = $blocked = false;
        foreach ($nodes as $node) {
            if ($append && (int) $node['sequence'] === 0) {
                continue;
            }
            ++$total;
            $completed += $node['state'] === 'completed' ? 1 : 0;
            $uncertain = $uncertain || $node['state'] === 'uncertain';
            $blocked = $blocked || in_array($node['state'], ['blocked', 'rejected'], true);
        }
        return ['total' => $total, 'completed' => $completed, 'percent' => $total > 0 ? (int) floor(100 * $completed / $total) : 0,
            'finished' => $total > 0 && $total === $completed, 'uncertain' => $uncertain, 'blocked' => $blocked];
    }
}
