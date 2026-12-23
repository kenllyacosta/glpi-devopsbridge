<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Reuse strict isolated DB and exact installed-source guards; no authenticated session is fabricated.
require __DIR__ . '/native-linked-delivery.php';
$html = Glpi\Application\View\TemplateRenderer::getInstance()->render('@devopsbridge/delivery.html.twig', [
    'target' => '/plugins/devopsbridge/front/delivery.php', 'ticket_id' => 14, 'connection_id' => 0,
    'connections' => [0 => 'Synthetic connection'], 'can_refresh' => false, 'message' => '', 'ticket_url' => '/',
    'report' => ['work_item_id' => 2355, 'revision' => 12, 'pull_requests' => [[
        'id' => 9, 'title' => '<script>devopsbridge-synthetic-xss</script>', 'status' => 'active', 'is_draft' => false,
        'description' => 'synthetic-private-not-for-display', '_links' => ['web' => ['href' => 'https://attacker.invalid/private']],
    ]]],
]);
if (str_contains($html, '<script>devopsbridge-synthetic-xss</script>')
    || !str_contains($html, '&lt;script&gt;devopsbridge-synthetic-xss&lt;/script&gt;')) {
    throw new RuntimeException('Native delivery title escaping failed.');
}
if (str_contains($html, 'synthetic-private-not-for-display') || str_contains($html, 'attacker.invalid')) {
    throw new RuntimeException('Native delivery template exposed non-allowlisted data.');
}
if (!str_contains($html, 'data-delivery-pr="9"')) throw new RuntimeException('Synthetic populated PR row missing.');
echo "PASS: three native populated delivery rendering/escaping/minimization checks; synthetic data only.\n";
$html = Glpi\Application\View\TemplateRenderer::getInstance()->render('@devopsbridge/delivery.html.twig', [
    'target' => '/plugins/devopsbridge/front/delivery.php', 'ticket_id' => 14, 'connection_id' => 16,
    'connections' => [16 => 'Synthetic connection'], 'can_refresh' => true, 'message' => '', 'ticket_url' => '/',
    'report' => ['work_item_id' => 2338, 'revision' => 12, 'run' => [
        'pipeline_id' => 7, 'id' => 23, 'name' => '<script>synthetic-run</script>', 'state' => 'completed',
        'result' => 'succeeded', 'created_at' => '2026-12-21T10:00:00Z', 'finished_at' => '2026-12-21T10:01:00Z',
        'web_url' => 'https://dev.azure.com/sandbox/' . DELIVERY_PROJECT . '/_build/results?buildId=23',
        'variables' => ['SECRET' => 'synthetic-private-not-for-display'],
    ]],
]);
if (!str_contains($html, 'data-devopsbridge-pipeline-report') || !str_contains($html, 'data-devopsbridge-pipeline-form')
    || !str_contains($html, '&lt;script&gt;synthetic-run&lt;/script&gt;') || str_contains($html, '<script>synthetic-run</script>')
    || str_contains($html, 'synthetic-private-not-for-display') || !str_contains($html, 'rel="noopener noreferrer"')) {
    throw new RuntimeException('Native pipeline rendering, controls, escaping or minimization failed.');
}
echo "PASS: native populated pipeline report, native number fields, escaping and data minimization.\n";
