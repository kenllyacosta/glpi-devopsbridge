<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

enum FieldAuthority: string
{
    case GLPI = 'glpi';
    case AZURE = 'azure';
    case MANUAL = 'manual';
}
