<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Operator-only QA capability, bound to a real native session and the explicitly approved sandbox.
if (getenv('DEVOPSBRIDGE_ASSIGNED_PIPELINE_QA') !== 'YES') exit(2);
require __DIR__ . '/native-qa-bootstrap.php';
Session::checkRight('config', UPDATE);
Session::checkRight(GlpiPlugin\Devopsbridge\Rights::CONFIGURE, READ);
$record = new GlpiPlugin\Devopsbridge\ConnectionRecord();
if (!$record->getFromDB(16) || !str_starts_with($record->fields['name'], 'QA Entra writes ')
    || $record->fields['organization'] !== 'kacosta' || $record->fields['project'] !== 'Aslan-Backlog-Central'
    || $record->fields['auth_type'] !== 'entra' || (int) $record->fields['entities_id'] !== 0
    || $record->fields['client_id'] !== 'f30f523f-dddd-4dce-ba1b-51cb1187a5ec'
    || $record->fields['tenant_id'] !== '4f5c5665-c239-4ed1-81fc-7190afb76cf3') exit(2);
$key = new GLPIKey();
$secret = $key->decrypt($record->fields['credential']);
if (!is_string($secret) || $secret === '' || $secret === $record->fields['credential']) exit(2);
$transport = new GlpiPlugin\Devopsbridge\Provider\Azure\SecureTransport();
$authentication = new GlpiPlugin\Devopsbridge\Authentication\ServicePrincipal($record->fields['tenant_id'],
    $record->fields['client_id'], $secret, $transport);
unset($secret);
return ['record' => $record, 'authentication' => $authentication, 'transport' => $transport,
    'project' => 'f38077f7-8b38-456c-b3f2-1c2fded79c65'];
