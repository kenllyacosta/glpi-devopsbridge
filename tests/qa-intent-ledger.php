<?php

// SPDX-License-Identifier: GPL-3.0-or-later
final class QaIntentLedger
{
    private $lock;
    private array $data;
    private string $file = '/var/tmp/devopsbridge-approved-pipeline-20261221-01.json';

    public function __construct()
    {
        umask(0077);
        if (is_link($this->file) || is_link($this->file . '.lock')) throw new RuntimeException('Unsafe ledger path.');
        $this->lock = fopen($this->file . '.lock', 'c');
        if (!$this->lock || !flock($this->lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('QA operation already running.');
        $this->data = is_file($this->file) ? json_decode(file_get_contents($this->file), true, 32, JSON_THROW_ON_ERROR)
            : ['version' => 1, 'scope' => 'kacosta/Aslan-Backlog-Central/devopsbridge-qa/20261221-01', 'facts' => [], 'operations' => []];
        if (($this->data['scope'] ?? '') !== 'kacosta/Aslan-Backlog-Central/devopsbridge-qa/20261221-01') exit(2);
    }

    public function fact(string $key, mixed $value = null): mixed
    {
        if ($value !== null) {
            if (isset($this->data['facts'][$key]) && $this->data['facts'][$key] !== $value) throw new RuntimeException('Immutable QA fact changed.');
            $this->data['facts'][$key] = $value; $this->save();
        }
        return $this->data['facts'][$key] ?? null;
    }

    public function result(string $key): ?array
    {
        return ($this->data['operations'][$key]['state'] ?? '') === 'done' ? $this->data['operations'][$key]['result'] : null;
    }

    public function status(string $key): array
    {
        $op = $this->data['operations'][$key] ?? [];
        return ['state' => $op['state'] ?? null, 'http' => $op['http'] ?? null];
    }

    public function post(string $key, string $path, array $body, QaDeliveryHttp $http, callable $extract): array
    {
        $hash = hash('sha256', json_encode($body, JSON_THROW_ON_ERROR));
        if (isset($this->data['operations'][$key])) {
            $op = $this->data['operations'][$key];
            if ($op['state'] !== 'done' || $op['body_sha256'] !== $hash) throw new RuntimeException('POST refused: existing intent requires reconciliation.');
            return $op['result'];
        }
        $this->data['operations'][$key] = ['state' => 'planned', 'path' => $path, 'body_sha256' => $hash, 'at' => gmdate('c')];
        $this->save();
        try {
            $response = $http->call('POST', $path, $body);
            $this->data['operations'][$key]['state'] = 'response_received';
            $this->data['operations'][$key]['reference'] = $response['id'] ?? $response['pushId'] ?? null;
            $this->save();
            $result = $extract($response);
            $this->data['operations'][$key]['result'] = $result;
            $this->data['operations'][$key]['state'] = 'done'; $this->save();
            return $result;
        } catch (Throwable $error) {
            if ($this->data['operations'][$key]['state'] === 'planned') {
                $this->data['operations'][$key]['state'] = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException
                    && $error->definitelyRejected() ? 'rejected' : 'uncertain';
                $this->data['operations'][$key]['http'] = $error instanceof GlpiPlugin\Devopsbridge\Provider\Azure\RemoteRequestException ? $error->httpStatus : 0;
                $this->save();
            }
            throw $error;
        }
    }

    private function save(): void
    {
        if (is_link($this->file)) throw new RuntimeException('Unsafe QA ledger path.');
        $bytes = json_encode($this->data, JSON_THROW_ON_ERROR);
        $file = fopen($this->file, 'c+b');
        if (!$file) throw new RuntimeException('QA intent persistence failed.');
        try {
            if (!flock($file, LOCK_EX) || !ftruncate($file, 0) || fwrite($file, $bytes) !== strlen($bytes)
                || !fflush($file) || !fsync($file)) throw new RuntimeException('QA intent persistence failed.');
        } finally {
            fclose($file);
        }
        chmod($this->file, 0600);
    }
}
