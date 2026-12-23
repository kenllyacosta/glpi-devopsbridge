<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Disposable namespace only; dummy TLS keys; never log requests or headers.
if (getenv('DEVOPSBRIDGE_ISOLATED_TRANSPORT') !== 'YES') {
    exit(2);
}
$context = stream_context_create(['ssl' => ['local_cert' => '/fixture/server.pem',
    'local_pk' => '/fixture/server.key', 'verify_peer' => false]]);
$server = stream_socket_server('tcp://8.8.8.8:443', $errno, $message, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context);
if ($server === false) {
    throw new RuntimeException('Local TLS fixture failed to bind');
}
$deadline = time() + 30;
while (time() < $deadline) {
    $client = @stream_socket_accept($server, 1);
    if ($client === false) {
        continue;
    }
    stream_set_timeout($client, 2);
    if (@stream_socket_enable_crypto($client, true, STREAM_CRYPTO_METHOD_TLS_SERVER) !== true) {
        fclose($client);
        continue;
    }
    $line = fgets($client, 8192);
    $path = is_string($line) ? explode(' ', $line)[1] ?? '' : '';
    $length = 0;
    $total = 0;
    while (($line = fgets($client, 8192)) !== false && trim($line) !== '') {
        $total += strlen($line);
        if ($total > 65536) {
            break;
        }
        if (preg_match('/^Content-Length: ([0-9]+)\r\n$/i', $line, $match)) {
            $length = min(262144, (int) $match[1]);
        }
    }
    while ($length > 0) {
        $chunk = fread($client, min(8192, $length));
        if ($chunk === false || $chunk === '') {
            break;
        }
        $length -= strlen($chunk);
    }
    $route = explode('?', $path)[0];
    if ($route === '/redirect-target') {
        file_put_contents('/scratch/redirect-followed', 'FAIL');
    }
    if ($route === '/timeout') {
        sleep(6);
    }
    $status = $route === '/redirect' ? '302 Found' : ($route === '/rate-limit' ? '429 Too Many Requests' : '200 OK');
    $body = match ($route) {
        '/oversize-body' => str_repeat('x', 65537),
        '/invalid-json' => 'provider-private-invalid-json',
        '/array' => '[]',
        default => '{"fixture":true}',
    };
    $header = "HTTP/1.1 $status\r\nConnection: close\r\nContent-Length: " . strlen($body) . "\r\n";
    if ($route === '/redirect') {
        $header .= "Location: https://dev.azure.com/redirect-target\r\n";
    }
    if ($route === '/rate-limit') {
        $header .= "Retry-After: 99999\r\n";
    }
    if ($route === '/oversize-headers') {
        $header .= str_repeat('X-Fixture: ' . str_repeat('x', 1000) . "\r\n", 70);
    }
    @fwrite($client, $header . "\r\n" . $body);
    fclose($client);
}
fclose($server);
