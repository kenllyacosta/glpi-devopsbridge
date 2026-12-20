<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface PipelineServiceInterface
{
    /** @return array<string, mixed> */
    public function getRun(int $pipelineId, int $runId): array;
}
