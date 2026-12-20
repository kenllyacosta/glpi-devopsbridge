<?php

// SPDX-License-Identifier: GPL-3.0-or-later
require dirname(__DIR__) . '/tools/bootstrap.php';

use GlpiPlugin\Devopsbridge\Configuration\FormCompleteness;
use GlpiPlugin\Devopsbridge\Configuration\IncompleteFormException;

$checks = 0;
$reject = static function (array $input) use (&$checks): void {
    try {
        FormCompleteness::assertComplete($input);
    } catch (IncompleteFormException $error) {
        if (str_contains($error->getMessage(), 'SYNTHETIC PRIVATE VALUE')) {
            throw new RuntimeException('Input leaked through diagnostics');
        }
        ++$checks;
        return;
    }
    throw new RuntimeException('Expected incomplete submission rejection');
};
foreach ([null, '', 1, true, false, 0, '0', '1 ', '01', ['1'], ['a' => '1'], new stdClass()] as $value) {
    $reject(['draft' => [['System.Title' => 'SYNTHETIC PRIVATE VALUE']], '_devopsbridge_end' => $value]);
}
$reject([]);
$reject(['draft' => [['System.Title' => 'SYNTHETIC PRIVATE VALUE']]]);
foreach ([[], ['action' => 'preview'], ['action' => 'save', 'draft' => [['System.Title' => 'Synthetic']]]] as $input) {
    FormCompleteness::assertComplete($input + ['_devopsbridge_end' => '1']);
    ++$checks;
}
// Simulate PHP dropping a tail after its input budget. Earlier valid-looking fields cannot authorize persistence.
$submission = ['action' => 'save', 'name' => 'Synthetic', 'draft' => [['System.Title' => 'Synthetic']]];
for ($index = 0; $index < 1100; ++$index) {
    $submission['padding_' . $index] = 'x';
}
$submission['_devopsbridge_end'] = '1';
$reject(array_slice($submission, 0, 1000, true));
FormCompleteness::assertComplete($submission);
++$checks;
echo "PASS: $checks form completeness checks (offline; native PHP truncation requires E2E).\n";
