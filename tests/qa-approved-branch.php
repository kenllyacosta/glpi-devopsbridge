<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Exact owner approval on 2026-12-21: one branch, one YAML, existing repository; never main.
final class QaApprovedBranch
{
    public const REPOSITORY = 'bcd8ef24-9886-44c4-b30b-8275e659b3e2';
    public const BRANCH = 'refs/heads/devopsbridge-qa/20261221-01';
    public const PATH = '/devopsbridge-qa/azure-pipelines.yml';
    public const YAML_SHA256 = '6799f279f38fb0467b72a169c071b56ba91723c0072a55222315129badff8fd5';

    public static function check(string $resource, ?array $body): void
    {
        $prefix = 'git/repositories/' . self::REPOSITORY;
        if ($resource === $prefix . '/refs?api-version=7.1' && is_array($body) && array_is_list($body) && count($body) === 1) {
            $ref = $body[0];
            if (($ref['name'] ?? null) === self::BRANCH && ($ref['oldObjectId'] ?? null) === str_repeat('0', 40)
                && preg_match('/\A[0-9a-f]{40}\z/', $ref['newObjectId'] ?? '') && $ref['newObjectId'] !== str_repeat('0', 40)
                && count($ref) === 3) return;
        }
        if ($resource === $prefix . '/pushes?api-version=7.1' && is_array($body) && count($body) === 2
            && isset($body['refUpdates'], $body['commits']) && count($body['refUpdates']) === 1 && count($body['commits']) === 1) {
            $ref = $body['refUpdates'][0]; $commit = $body['commits'][0];
            $change = $commit['changes'][0] ?? [];
            if (($ref['name'] ?? null) === self::BRANCH && preg_match('/\A[0-9a-f]{40}\z/', $ref['oldObjectId'] ?? '')
                && count($ref) === 2 && count($commit) === 2 && isset($commit['comment'], $commit['changes'])
                && count($commit['changes']) === 1 && count($change) === 3 && ($change['changeType'] ?? null) === 'add'
                && ($change['item'] ?? null) === ['path' => self::PATH]
                && count($change['newContent'] ?? []) === 2 && ($change['newContent']['contentType'] ?? null) === 'rawtext'
                && is_string($change['newContent']['content'] ?? null)
                && hash_equals(self::YAML_SHA256, hash('sha256', $change['newContent']['content']))) return;
        }
        throw new RuntimeException('Mutation differs from the exact approved QA branch and YAML.');
    }
}
