<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\ObservationReaderInterface;
use GlpiPlugin\Devopsbridge\Contract\WorkItemTransportInterface;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

/** Even expanded provider responses are minimized before leaving this read-only capability. */
final class ObservationReader implements ObservationReaderInterface
{
    private readonly WorkItemGateway $gateway;
    private const FIELDS = ['System.TeamProject', 'System.WorkItemType', 'System.Title', 'System.State',
        'Microsoft.VSTS.Scheduling.RemainingWork', 'Microsoft.VSTS.Scheduling.CompletedWork'];

    /** @param array<string, mixed> $limits */
    public function __construct(
        Connection $connection,
        string $projectName,
        AuthenticationProviderInterface $authentication,
        WorkItemTransportInterface $transport = new SecureTransport(),
        array $limits = [],
    ) {
        $this->gateway = new WorkItemGateway($connection, $projectName, $authentication, $transport, $limits);
    }

    public function get(int $id): RemoteWorkItem
    {
        return $this->minimize($this->gateway->getObserved($id));
    }

    public function getMany(array $ids): array
    {
        return array_map($this->minimize(...), $this->gateway->getMany($ids));
    }

    private function minimize(RemoteWorkItem $item): RemoteWorkItem
    {
        return new RemoteWorkItem(
            $item->id,
            $item->revision,
            $item->type,
            array_intersect_key($item->fields, array_flip(self::FIELDS)),
            $item->parents,
            [],
            $item->state,
            $item->children
        );
    }
}
