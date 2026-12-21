<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Configuration\HttpSettings;
use GlpiPlugin\Devopsbridge\Contract\WorkItemTransportInterface;
use RuntimeException;

/** Fixed Microsoft origins; public DNS addresses are pinned for the TLS request. */
final class SecureTransport implements WorkItemTransportInterface
{
    public static function publicAddress(string $ip): bool
    {
        // Resolve IPv4 only, rejecting IPv4-mapped IPv6 and special/reserved ranges.
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            && ip2long($ip) < ip2long('224.0.0.0')
            && !(ip2long($ip) >= ip2long('100.64.0.0') && ip2long($ip) <= ip2long('100.127.255.255'))
            && !(ip2long($ip) >= ip2long('198.18.0.0') && ip2long($ip) <= ip2long('198.19.255.255'))
            && !str_starts_with($ip, '192.0.2.')
            && !str_starts_with($ip, '198.51.100.')
            && !str_starts_with($ip, '203.0.113.')
            && !str_starts_with($ip, '192.0.0.')
            && !str_starts_with($ip, '192.88.99.');
    }

    /** @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    public function json(
        string $url,
        #[\SensitiveParameter] string $authorization = '',
        #[\SensitiveParameter] ?string $form = null,
        array $limits = [],
    ): array {
        $host = parse_url($url, PHP_URL_HOST);
        if (
            $form !== null && (strlen($form) > 16384 || $authorization !== ''
            || !preg_match('~\Ahttps://login\.microsoftonline\.com/[0-9a-fA-F-]{36}/oauth2/v2\.0/token\z~', $url))
        ) {
            throw new RuntimeException('Token endpoint or credential form rejected.');
        }
        if ($form === null && $host !== 'dev.azure.com') {
            throw new RuntimeException('Read endpoint rejected.');
        }
        return $this->request($url, $host, $authorization, $form, $limits);
    }

    /** @param array<array-key, mixed> $document
     * @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    public function postJsonPatch(string $url, array $document, #[\SensitiveParameter] string $authorization, array $limits = []): array
    {
        $path = parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        if (
            !is_string($path) || !preg_match('~/_apis/wit/workitems/\$[^/]+\z~', $path)
            || $authorization === '' || !array_is_list($document)
            || ($query['api-version'] ?? '') !== '7.1' || !in_array($query['validateOnly'] ?? '', ['true', 'false'], true)
            || ($query['bypassRules'] ?? 'false') !== 'false'
        ) {
            throw new RuntimeException('Work item create endpoint rejected.');
        }
        return $this->documentRequest($url, $document, $authorization, $limits, 'application/json-patch+json');
    }

    /** @param array<string, mixed> $document
     * @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    public function postQuery(string $url, array $document, #[\SensitiveParameter] string $authorization, array $limits = []): array
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || !str_ends_with($path, '/_apis/wit/wiql') || $authorization === '') {
            throw new RuntimeException('Read-only work item query endpoint rejected.');
        }
        return $this->documentRequest($url, $document, $authorization, $limits, 'application/json');
    }

    /** @param array<array-key, mixed> $document
     * @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    private function documentRequest(
        string $url,
        array $document,
        #[\SensitiveParameter] string $authorization,
        array $limits,
        string $contentType,
    ): array {
        if (parse_url($url, PHP_URL_HOST) !== 'dev.azure.com') {
            throw new RuntimeException('Work item document origin rejected.');
        }
        $body = json_encode($document, JSON_THROW_ON_ERROR);
        if (strlen($body) > 262144) {
            throw new RuntimeException('Work item document exceeds the transfer budget.');
        }
        return $this->request($url, 'dev.azure.com', $authorization, $body, $limits, $contentType);
    }

    /** @param mixed $host
     * @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    private function request(
        string $url,
        mixed $host,
        #[\SensitiveParameter] string $authorization,
        #[\SensitiveParameter] ?string $form,
        array $limits,
        string $contentType = 'application/x-www-form-urlencoded',
    ): array {
        // Validate independently before DNS, including when an authorization header is present.
        if (
            !is_string($host) || !in_array($host, ['dev.azure.com', 'login.microsoftonline.com'], true)
            || !str_starts_with($url, 'https://' . $host . '/')
            || parse_url($url, PHP_URL_FRAGMENT) !== null
            || preg_match('/[\x00-\x20\x7f]/', $url)
            || ($authorization !== '' && !preg_match('/\A(?:Bearer|Basic) [A-Za-z0-9._~+\/=\-]+\z/', $authorization))
        ) {
            throw new RuntimeException('HTTP destination or authorization rejected.');
        }
        $addresses = gethostbynamel($host);
        if (!$addresses || count($addresses) > 64) {
            throw new RuntimeException('Microsoft endpoint DNS resolution failed.');
        }
        foreach ($addresses as $address) {
            if (!self::publicAddress($address)) {
                throw new RuntimeException('Non-public Microsoft endpoint rejected.');
            }
        }
        $settings = HttpSettings::validate($limits);
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Unable to initialize HTTP transport.');
        }
        $body = '';
        $headers = ['Accept: application/json'];
        if ($authorization !== '') {
            $headers[] = 'Authorization: ' . $authorization;
        }
        if ($form !== null) {
            $headers[] = 'Content-Type: ' . $contentType;
        }
        $headerBytes = 0;
        $retryAfter = 0;
        $protocolOption = defined('CURLOPT_PROTOCOLS_STR') ? CURLOPT_PROTOCOLS_STR : CURLOPT_PROTOCOLS;
        $protocolValue = defined('CURLOPT_PROTOCOLS_STR') ? 'HTTPS' : CURLPROTO_HTTPS;
        curl_setopt_array($handle, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
            $protocolOption => $protocolValue,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => [$host . ':443:' . $addresses[0]],
            CURLOPT_CONNECTTIMEOUT => $settings['connect_timeout'],
            CURLOPT_TIMEOUT => $settings['request_timeout'],
            CURLOPT_HEADERFUNCTION => static function (\CurlHandle $curl, string $header) use (&$headerBytes, &$retryAfter): int {
                $headerBytes += strlen($header);
                if ($headerBytes > 65536) {
                    return 0;
                }
                if (preg_match('/\Aretry-after:\s*([0-9]{1,5})\s*\r?\n\z/i', $header, $match)) {
                    $retryAfter = min(3600, (int) $match[1]);
                }
                return strlen($header);
            },
            CURLOPT_WRITEFUNCTION => static function (\CurlHandle $curl, string $chunk) use (&$body, $settings): int {
                if (strlen($body) + strlen($chunk) > $settings['response_limit_kib'] * 1024) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($form !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $form);
        }
        $ok = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlCode = curl_errno($handle);
        unset($handle); // CurlHandle destruction releases resources; curl_close is deprecated in PHP 8.5.
        if ($ok === false || $status !== 200) {
            // Never include the response, URL, credentials or cURL diagnostics.
            throw new RemoteRequestException(
                $status,
                $curlCode,
                $retryAfter,
                $host === 'login.microsoftonline.com' ? 'entra_token' : 'azure'
            );
        }
        try {
            $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('Invalid Microsoft JSON response.');
        }
        if (!is_array($data) || array_is_list($data)) {
            throw new RuntimeException('Unexpected Microsoft response.');
        }
        return $data;
    }
}
