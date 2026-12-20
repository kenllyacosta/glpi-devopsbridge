<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use InvalidArgumentException;

final readonly class CreatedWorkItem
{
    public function __construct(public int $id, public int $revision = 0)
    {
        if ($id < 1 || $id > 2147483647 || $revision < 0) {
            throw new InvalidArgumentException('Invalid remote work item identifier.');
        }
    }
}
