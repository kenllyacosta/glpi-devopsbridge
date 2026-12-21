<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Test-only Microsoft API transport. Never shipped or registered as a plugin capability.
require_once __DIR__ . '/qa-approved-branch.php';
final class QaDeliveryHttp
{
    public function __construct(private GlpiPlugin\Devopsbridge\Contract\AuthenticationProviderInterface $authentication) {}

    public function call(string $method, string $resource, ?array $body = null, bool $identity = false): array
    {
        if ($identity) {
            if ($method !== 'GET' || $body !== null || !in_array($resource, ['Kenlly Acosta', 'kenllyacosta@hotmail.com'], true)) {
                throw new RuntimeException('QA identity request rejected.');
            }
            $host = 'vssps.dev.azure.com';
            $url = 'https://' . $host . '/kacosta/_apis/identities?searchFilter=General&filterValue='
                . rawurlencode($resource) . '&queryMembership=None&api-version=7.1';
        } else {
            $host = 'dev.azure.com';
            $guid = '[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}';
            $paths = '(?:git/repositories(?:/' . $guid . '(?:/(?:pushes|refs|items|commits/[0-9a-f]{40}/changes))?)?'
                . '|build/definitions(?:/[1-9][0-9]*)?|pipelines/[1-9][0-9]*(?:/runs(?:/[1-9][0-9]*)?)?)';
            if (!in_array($method, ['GET', 'POST'], true)
                || !preg_match('~\A' . $paths . '\?[^\x00-\x20#]*api-version=7\.1\z~', $resource)
                || str_contains($resource, '..') || str_contains($resource, '://')) {
                throw new RuntimeException('QA delivery endpoint rejected.');
            }
            if ($method === 'POST' && !preg_match('~\A(?:build/definitions|pipelines/[1-9][0-9]*/runs)\?~', $resource)) {
                QaApprovedBranch::check($resource, $body);
            }
            $url = 'https://dev.azure.com/kacosta/f38077f7-8b38-456c-b3f2-1c2fded79c65/_apis/' . $resource;
        }
        $addresses = gethostbynamel($host);
        if (!$addresses || count($addresses) > 64) throw new RuntimeException('QA DNS resolution failed.');
        foreach ($addresses as $address) {
            if (!GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport::publicAddress($address)) {
                throw new RuntimeException('QA endpoint address rejected.');
            }
        }
        $authorization = $this->authentication->authorizationHeader();
        $payload = $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR);
        if ($payload !== null && strlen($payload) > 65536) throw new RuntimeException('QA request budget exceeded.');
        $data = '';
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 30, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_RESOLVE => [$host . ':443:' . $addresses[0]], CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $authorization, 'Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$data): int {
                if (strlen($data) + strlen($chunk) > 524288) return 0;
                $data .= $chunk; return strlen($chunk);
            },
        ]);
        if ($payload !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
        $ok = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_errno($curl);
        curl_close($curl);
        if (!$ok || $status < 200 || $status >= 300) {
            throw new GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException($status, $error);
        }
        $json = json_decode($data, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($json)) throw new RuntimeException('Invalid QA response.');
        return $json;
    }
}
