<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

final readonly class WorkStepResult
{
    public function __construct(public string $status, public int $nodeId = 0, public int $remoteId = 0, public string $code = '')
    {
    }
}
