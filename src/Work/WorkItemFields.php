<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Work;

final class WorkItemFields
{
    public const SERVER_CONTROLLED = ['System.TeamProject', 'System.WorkItemType', 'System.Id', 'System.Rev', 'System.History',
        'System.CreatedBy', 'System.CreatedDate', 'System.ChangedBy', 'System.ChangedDate',
        'System.AreaId', 'System.IterationId'];
}
