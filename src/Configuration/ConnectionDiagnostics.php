<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Configuration;

use GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException;
use Throwable;

/** Fixed translation keys only. Never use exception messages, URLs, tokens or response bodies. */
final class ConnectionDiagnostics
{
    public static function messageKey(Throwable $error, string $authentication): string
    {
        if ($error instanceof RemoteRequestException) {
            if ($error->curlCode !== 0) {
                return 'The secure connection failed. Check DNS, network access and trusted TLS certificates.';
            }
            if ($error->httpStatus === 429) {
                return 'Microsoft limited this request. Wait before trying again.';
            }
            if ($error->endpoint === 'entra_token') {
                return 'Entra ID could not issue an access token. Check the tenant, client ID and client secret validity.';
            }
            if (in_array($error->httpStatus, [401, 403], true)) {
                if ($authentication === 'entra') {
                    return 'Azure DevOps denied project access. Check the enterprise application membership, '
                        . 'tenant, access level and project permissions.';
                }
                if ($authentication === 'pat') {
                    return 'Azure DevOps denied project access. Check PAT validity, scopes and project permissions.';
                }
            }
            if ($error->httpStatus === 404) {
                return 'Azure DevOps organization or project was not found. Check the organization and project values.';
            }
        }
        return 'Connection failed. Check credentials, project permissions and network access.';
    }
}
