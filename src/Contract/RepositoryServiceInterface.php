<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

interface RepositoryServiceInterface
{
    /** @return array<string,mixed> */
    public function getPullRequest(string $repositoryId, int $pullRequestId): array;
}
