<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Contract;

use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

interface WorkItemReaderInterface
{
    public function get(int $id): RemoteWorkItem;
}
