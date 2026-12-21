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
