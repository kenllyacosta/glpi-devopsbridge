<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require __DIR__ . '/native-qa-bootstrap.php';

use GlpiPlugin\Devopsbridge\Rights;

Session::checkRight('profile', UPDATE);
Session::checkRight('user', CREATE);
$name = 'DevOps Bridge QA creator 20261220';
$profile = new Profile();
if (!$profile->getFromDBByCrit(['name' => $name])) {
    $id = $profile->add(['name' => $name, 'interface' => 'central', 'is_default' => 0]);
    if (!$id || !$profile->getFromDB($id)) {
        throw new RuntimeException('Unable to create dedicated QA profile');
    }
}
$profileId = (int) $profile->fields['id'];
$rights = ProfileRight::getProfileRights(6);
foreach (array_keys(Rights::labels()) as $right) {
    $rights[$right] = 0;
}
$rights[Rights::VIEW] = READ;
$rights[Rights::CREATE] = READ;
$rights['config'] = 0;
$rights['profile'] = 0;
$rights['user'] = 0;
ProfileRight::updateProfileRights($profileId, $rights);
$actual = ProfileRight::getProfileRights($profileId);
foreach (['config' => 0, Rights::CONFIGURE => 0, Rights::CATALOG => 0, Rights::VIEW => READ, Rights::CREATE => READ] as $right => $value) {
    if ((int) ($actual[$right] ?? -1) !== $value) {
        throw new RuntimeException('Dedicated QA profile rights were not applied');
    }
}
$passwordFile = '/var/tmp/devopsbridge-qa-creator-password';
$password = is_file($passwordFile) ? file_get_contents($passwordFile) : '';
if (!preg_match('/\ADBQA-Aa1![0-9a-f]{48}\z/D', $password)) {
    throw new RuntimeException('A protected, generated QA password is required');
}
$username = 'devopsbridge-qa-create-20261220';
$user = new User();
$input = ['name' => $username, 'password' => $password, 'password2' => $password,
    'profiles_id' => $profileId, 'entities_id' => 0, 'is_active' => 1];
if ($user->getFromDBByCrit(['name' => $username])) {
    $id = (int) $user->fields['id'];
    if (!$user->update($input + ['id' => $id])) {
        throw new RuntimeException('Unable to update own QA user');
    }
} else {
    $id = $user->add($input);
}
unset($password, $input);
if (!$id) {
    throw new RuntimeException('Unable to create own QA user');
}
$assignment = new Profile_User();
foreach ($assignment->find(['users_id' => $id]) as $row) {
    if ((int) $row['profiles_id'] !== $profileId || (int) $row['entities_id'] !== 0) {
        $assignment->delete(['id' => $row['id']]);
    }
}
if (!$assignment->getFromDBByCrit(['users_id' => $id, 'profiles_id' => $profileId, 'entities_id' => 0])) {
    if (!$assignment->add(['users_id' => $id, 'profiles_id' => $profileId, 'entities_id' => 0, 'is_recursive' => 0])) {
        throw new RuntimeException('Unable to assign own QA profile');
    }
}
$ticket = new Ticket();
$title = '[DevOps Bridge QA] Minimum privilege creator 20261220';
if (!$ticket->getFromDBByCrit(['name' => $title, 'entities_id' => 0])) {
    $ticketId = $ticket->add(['name' => $title, 'content' => 'Synthetic minimum-privilege qualification.',
        'entities_id' => 0, 'type' => Ticket::DEMAND_TYPE, '_users_id_assign' => $id]);
} else {
    $ticketId = (int) $ticket->fields['id'];
    $ticket->update(['id' => $ticketId, '_users_id_assign' => $id]);
}
if (!$ticketId) {
    throw new RuntimeException('Unable to create assigned synthetic ticket');
}
echo "PASS: dedicated minimum-privilege fixture profile=$profileId user=$id ticket=$ticketId; configuration/catalog rights=0\n";
