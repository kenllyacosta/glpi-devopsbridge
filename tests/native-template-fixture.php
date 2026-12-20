<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require __DIR__ . '/native-qa-bootstrap.php';

Session::checkRight('ticket', CREATE);
$user = new User();
if (!$user->getFromDBByCrit(['name' => 'devopsbridge-qa-create-20261220']) || (int) $user->fields['is_active'] !== 1) {
    throw new RuntimeException('Dedicated active QA creator required');
}
$ticket = new Ticket();
$name = '[DevOps Bridge QA] Task template flow 20261220';
if (!$ticket->getFromDBByCrit(['name' => $name, 'entities_id' => 0])) {
    $id = $ticket->add(['name' => $name, 'content' => 'SYNTHETIC TICKET BODY MUST NOT BE COPIED', 'entities_id' => 0,
        'type' => Ticket::DEMAND_TYPE, '_users_id_assign' => (int) $user->fields['id']]);
} else {
    $id = (int) $ticket->fields['id'];
}
if (!$id) {
    throw new RuntimeException('Unable to create synthetic template ticket');
}
echo "PASS: assigned synthetic template ticket=$id user=" . (int) $user->fields['id'] . "\n";
