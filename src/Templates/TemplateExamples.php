<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Templates;

/** Optional examples, installed only after an administrator requests them. */
final class TemplateExamples
{
    /** @return array<string, array{name:string, tasks:list<array<string, string>>}> */
    public static function all(): array
    {
        $definitions = [
            'defects' => ['Bug fix',
                ['Analysis', 'Fix implementation', 'Unit tests', 'QA verification', 'Documentation', 'Deployment preparation']],
            'features' => ['New feature',
                ['Analysis', 'Design review', 'Implementation', 'Unit tests', 'QA verification', 'Documentation']],
            'integrations' => ['Integration',
                ['Interface review', 'Implementation', 'Integration tests', 'Documentation', 'Deployment validation']],
            'maintenance' => ['Maintenance', ['Scope review', 'Preparation', 'Execution', 'Validation', 'Documentation']],
            'infrastructure' => ['Infrastructure change',
                ['Impact assessment', 'Change plan', 'Testing', 'Approval verification', 'Deployment validation']],
            'security' => ['Security improvement',
                ['Risk review', 'Remediation', 'Regression tests', 'Security validation', 'Documentation']],
        ];
        $examples = [];
        foreach ($definitions as $key => [$name, $titles]) {
            $examples[$key] = ['name' => $name,
                'tasks' => array_map(static fn(string $title): array => ['System.Title' => $title], $titles)];
        }
        return $examples;
    }
}
