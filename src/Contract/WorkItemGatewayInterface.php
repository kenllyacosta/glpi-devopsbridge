<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

use GlpiPlugin\Devopsbridge\Work\CreatedWorkItem;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

interface WorkItemGatewayInterface extends WorkItemReaderInterface
{
    /** @param array<string, scalar> $fields */
    public function validate(string $type, array $fields, string $correlation, ?int $parentId = null): void;

    /** Callers must persist sending intent first; this operation is not safely retryable.
     * @param array<string, scalar> $fields
     */
    public function create(string $type, array $fields, string $correlation, ?int $parentId = null): CreatedWorkItem;

    public function get(int $id): RemoteWorkItem;

    /** @return list<int> At most three candidates; never infer a missing item from zero matches. */
    public function findCorrelation(string $correlation): array;
}
