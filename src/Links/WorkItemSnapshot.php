<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Links;

use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;
use InvalidArgumentException;

/** Minimized incoming display data. No descriptions, comments, attachments, avatars or arbitrary URLs. */
final readonly class WorkItemSnapshot
{
    public function __construct(
        public int $revision,
        public string $title,
        public string $state,
    ) {
        if (
            $revision < 1 || mb_strlen($title) > 255 || mb_strlen($state) > 255
            || preg_match('/[\x00-\x1f\x7f]/', $title . $state)
        ) {
            throw new InvalidArgumentException('Invalid minimized work item snapshot.');
        }
    }

    public static function fromRemote(RemoteWorkItem $item): self
    {
        $title = $item->fields['System.Title'] ?? null;
        if (!is_string($title) || trim($title) === '') {
            throw new InvalidArgumentException('Provider title is unavailable.');
        }
        return new self($item->revision, $title, $item->state);
    }

    /** @return array{revision:int, title:string, state:string} */
    public function data(): array
    {
        return ['revision' => $this->revision, 'title' => $this->title, 'state' => $this->state];
    }

    /** @return array<string, int|string> */
    public function __debugInfo(): array
    {
        return ['revision' => $this->revision, 'content' => '[REDACTED]'];
    }
}
