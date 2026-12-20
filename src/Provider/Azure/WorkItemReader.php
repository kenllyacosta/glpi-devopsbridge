<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface;
use GlpiPlugin\Devopsbridge\Contract\WorkItemReaderInterface;
use GlpiPlugin\Devopsbridge\Contract\WorkItemTransportInterface;
use GlpiPlugin\Devopsbridge\Work\RemoteWorkItem;

/** Read-only capability: a LINK-only caller receives no validate/create methods. */
final class WorkItemReader implements WorkItemReaderInterface
{
    private readonly WorkItemGateway $gateway;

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
        return $this->gateway->get($id);
    }
}
