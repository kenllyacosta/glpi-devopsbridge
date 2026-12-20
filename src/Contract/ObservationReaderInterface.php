<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

/** GET-only observation; no validation, creation, patching or arbitrary query capability. */
interface ObservationReaderInterface extends WorkItemReaderInterface
{
    /** @param list<int> $ids
     * @return list<RemoteWorkItem>
     */
    public function getMany(array $ids): array;
}
