<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Operator-only, GET-only probe of the existing owner-approved sandbox objects.
set_exception_handler(static function (Throwable $error): void {
    echo "FAIL: associated-run diagnostic; details withheld.\n"; exit(1);
});
$context = require __DIR__ . '/native-delivery-context.php';
final class QaRunCountingTransport implements GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface
{
    public int $requests = 0;
    public function __construct(private GlpiPlugin\Devopsbridge\Contract\JsonTransportInterface $transport) {}
    public function json(string $url, string $authorization = '', ?string $form = null, array $limits = []): array
    {
        if ($form !== null || str_contains($url, '/runs/')) throw new LogicException('Run metadata must not be requested.');
        ++$this->requests;
        return $this->transport->json($url, $authorization, limits: $limits);
    }
}
$record = $context['record'];
foreach (['is_active', 'sync_enabled', 'allow_ticket_transfer'] as $flag) {
    if ((int) $record->fields[$flag] !== 0) throw new RuntimeException('QA connection must remain disabled.');
}
$transport = new QaRunCountingTransport($context['transport']);
$reader = new GlpiPlugin\Devopsbridge\Provider\Azure\LinkedPipelineRun(
    new GlpiPlugin\Devopsbridge\Provider\Azure\Connection('kacosta', $context['project']),
    $context['project'], 'Aslan-Backlog-Central', $context['authentication'],
    static function (): void { Session::checkRight('config', UPDATE); }, $transport
);
try {
    $reader->observe(2355, 'User Story', 112, 3014);
} catch (RuntimeException $error) {
    if ($error->getMessage() === 'Pipeline run is not associated with the authorized story.' && $transport->requests === 3) {
        echo "PASS: real unassociated run rejected after three GETs; no run metadata read or remote writes. QA flags remain disabled.\n";
        exit;
    }
    throw $error;
}
throw new RuntimeException('An unrelated run was accepted.');
