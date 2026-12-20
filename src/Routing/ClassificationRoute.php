<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Routing;

use InvalidArgumentException;

final readonly class ClassificationRoute
{
    public function __construct(public int $classificationId, public RoutingTarget $target)
    {
        if ($classificationId < 1) {
            throw new InvalidArgumentException('Invalid classification identifier.');
        }
    }
}
