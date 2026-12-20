<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Routing;

final readonly class RoutingDecision
{
    /**
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    public function __construct(public ?RoutingTarget $target, public array $errors = [], public array $warnings = [])
    {
    }
}
