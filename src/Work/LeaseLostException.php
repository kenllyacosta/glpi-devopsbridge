<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

use RuntimeException;

final class LeaseLostException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The operation lease changed.');
    }
}
