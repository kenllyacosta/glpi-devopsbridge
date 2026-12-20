<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Provider\Azure;

use GlpiPlugin\Devopsbridge\Configuration\HttpSettings;
use GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface;
use RuntimeException;

/** Fixed Microsoft origins; public DNS addresses are pinned for the TLS request. */
final class SecureTransport implements JsonTransportInterface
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
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        $host = parse_url($url, PHP_URL_HOST);
        return $this->request($url, $host, $authorization, $form, $limits);
    }

    /** @param mixed $host
     * @param array<string, mixed> $limits
     * @return array<string, mixed>
     */
    private function request(string $url, mixed $host, string $authorization, ?string $form, array $limits): array
    {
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
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        curl_setopt_array($handle, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => [$host . ':443:' . $addresses[0]],
            CURLOPT_CONNECTTIMEOUT => $settings['connect_timeout'],
            CURLOPT_TIMEOUT => $settings['request_timeout'],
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
        curl_close($handle);
        if ($ok === false || $status !== 200) {
            // Never include the response, URL, credentials or cURL diagnostics.
            throw new RuntimeException('Microsoft request failed (HTTP ' . $status . ').');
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
