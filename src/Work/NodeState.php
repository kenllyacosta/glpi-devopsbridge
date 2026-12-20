<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

enum NodeState: string
{
    case READY = 'ready';
    case VALIDATING = 'validating';
    case SENDING = 'sending';
    case VERIFYING = 'verifying';
    case COMPLETED = 'completed';
    case BLOCKED = 'blocked';
    case UNCERTAIN = 'uncertain';
    case RECONCILING = 'reconciling';
}
