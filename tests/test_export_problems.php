<?php
/**
 * Regression: validation errors that are not date problems must tell the user
 * what to fix, in Portuguese, instead of one generic message.
 */
require __DIR__ . '/../Exporter/ExportProblemDescriber.php';
require __DIR__ . '/../Exporter/ProjectXmlExporter.php';

use Kanboard\Plugin\ScheduleExchange\Exporter\ExportProblemDescriber;
use Kanboard\Plugin\ScheduleExchange\Exporter\ProjectXmlExporter;

function ensureProblem($ok, $message)
{
    if (!$ok) throw new RuntimeException($message);
}

$translations = require __DIR__ . '/../Locale/pt_BR/translations.php';
$translate = function ($label) use ($translations) {
    ensureProblem(isset($translations[$label]), 'Missing pt_BR translation: ' . $label);
    $args = array_slice(func_get_args(), 1);
    return $args ? vsprintf($translations[$label], $args) : $translations[$label];
};
$generic = $translations['The project has invalid planning data. Review cards, subtasks and dependencies before trying again.'];

// Every message the describer knows resolves to a specific, translated text.
$known = array(
    'Summary card dependency requires an explicit planned start date' => 'data de início',
    'Cycle in planning dependencies' => 'ciclo',
    'Cycle in XML dependencies' => 'ciclo',
    'Cycle in Kanboard card hierarchy' => 'pai e filho',
    'Subtask links require detailed XML export' => 'exportação detalhada',
    'Duplicate planning dependency' => 'mais de uma vez',
    'Self dependency' => 'predecessora de si mesma',
    'Self-dependent XML UID' => 'predecessora de si mesma',
    'Incomplete hierarchy' => 'não puderam ser ordenados',
    'Card period UID exhausted' => 'grande demais',
    'Subtask UID exhausted' => 'grande demais',
    'No more UIDs for card period rows' => 'grande demais',
    'No more UIDs for native subtasks' => 'grande demais',
    'No more UIDs for deadline markers' => 'grande demais',
    'Ambiguous multiple parents for Kanboard card 12' => 'cartão #12 tem mais de um cartão pai',
    'Due date precedes start date for Kanboard card 7' => 'cartão #7 termina antes de começar',
    'Invalid SE_SUBTASK_PERIOD declaration on card 3' => 'cartão #3',
    'Unknown or duplicate subtask period on card 4' => 'cartão #4',
    'Subtask period end must follow start on card 5' => 'cartão #5',
);
foreach ($known as $message => $expected) {
    $out = ExportProblemDescriber::describe($message, $translate);
    ensureProblem($out['message'] !== $generic, 'Still generic for: ' . $message);
    ensureProblem(stripos($out['message'], $expected) !== false, 'Unexpected text for "' . $message . '": ' . $out['message']);
    ensureProblem($out['detail'] === $message, 'Technical detail lost for: ' . $message);
}
// Unknown messages keep the generic text and still expose the technical detail.
$unknown = ExportProblemDescriber::describe('Something new', $translate);
ensureProblem($unknown['message'] === $generic && $unknown['detail'] === 'Something new', 'Fallback changed');

// End to end through the real exporter: a dependency on a summary card without a start date.
$exporter = new ProjectXmlExporter('UTC');
$card = function ($id, $start, $due) {
    return array('id' => $id, 'project_id' => 9, 'title' => 'Card ' . $id, 'position' => $id,
        'date_started' => $start, 'date_due' => $due, 'description' => '', 'time_estimated' => 0, 'date_completed' => 0);
};
$tasks = array($card(1, 0, 0), $card(2, 1000000, 1086400), $card(3, 1000000, 1086400));
$links = array(2 => array(array('task_id' => 1, 'label' => 'is a child of')));
$dependency = array(array('project_id' => 9, 'from_entity_type' => 'task', 'from_task_id' => 3, 'from_subtask_id' => null,
    'to_entity_type' => 'task', 'to_task_id' => 1, 'to_subtask_id' => null, 'relation_type' => 'FS', 'lag_days' => 0));
$caught = null;
try {
    $exporter->generate(array('id' => 9, 'name' => 'P'), $tasks, $links, '2026-11-01', array(), true, array(), array(), $dependency);
} catch (\InvalidArgumentException $e) {
    $caught = $e;
}
ensureProblem($caught !== null, 'A dependency on a summary card without a start must be rejected');
$out = ExportProblemDescriber::describe($caught->getMessage(), $translate);
ensureProblem(stripos($out['message'], 'data de início') !== false, 'Summary-card problem not explained: ' . $out['message']);

// A card number at the MSPDI UID limit raises a RuntimeException from the exporter.
$caught = null;
try {
    $exporter->generate(array('id' => 9, 'name' => 'P'), array($card(2147483647, 1000000, 1086400)), array(), '2026-11-01',
        array(2147483647 => array(array('id' => 1, 'task_id' => 2147483647, 'title' => 'S', 'status' => 0))), true);
} catch (\RuntimeException $e) {
    $caught = $e;
}
ensureProblem($caught !== null && !($caught instanceof \InvalidArgumentException), 'UID exhaustion must be a RuntimeException');
$out = ExportProblemDescriber::describe($caught->getMessage(), $translate);
ensureProblem(stripos($out['message'], 'grande demais') !== false, 'UID limit not explained: ' . $out['message']);

echo "PASS: export problems are described with an actionable pt-BR message\n";
