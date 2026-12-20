<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use InvalidArgumentException;

final readonly class Connection
{
    public function __construct(public string $organization, public string $project)
    {
        if (
            !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9-]{0,49}\z/', $organization)
            || $project === '' || strlen($project) > 128 || preg_match('/[\x00-\x1f\x7f\/\\\\]/', $project)
            || in_array($project, ['.', '..'], true)
        ) {
            throw new InvalidArgumentException('Invalid organization or project.');
        }
    }

    public function projectUrl(): string
    {
        return 'https://dev.azure.com/' . rawurlencode($this->organization) . '/' . rawurlencode($this->project);
    }

    public function workItemUrl(int $id): string
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Invalid work item ID.');
        }
        return 'https://dev.azure.com/' . rawurlencode($this->organization) . '/_apis/wit/workItems/' . $id;
    }

    /** Human navigation is separate from REST and hierarchy-relation URLs. */
    public function workItemWebUrl(int $id): string
    {
        if ($id < 1 || $id > 2147483647) {
            throw new InvalidArgumentException('Invalid work item ID.');
        }
        return $this->projectUrl() . '/_workitems/edit/' . $id;
    }
}
