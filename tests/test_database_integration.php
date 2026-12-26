<?php
/**
 * Full plugin flow on a real Kanboard database (SQLite, PostgreSQL, MySQL or MariaDB).
 * Usage: php test_database_integration.php /path/to/kanboard
 * The database is chosen by the Kanboard configuration (DB_DRIVER, DB_HOSTNAME, ...).
 *
 * Regression: PostgreSQL rejected "? IS NULL" with an untyped parameter, so planning
 * dependencies could not be created there. The SQLite-only tests cannot see that class
 * of problem, so this test migrates the real schema and exercises every query path.
 */
define('KANBOARD_ROOT', rtrim($argv[1] ?? '/var/www/app', '/'));
require KANBOARD_ROOT . '/app/common.php';

use Kanboard\Plugin\ScheduleExchange\Exporter\ProjectXmlExporter;
use Kanboard\Plugin\ScheduleExchange\Model\PlanningDependencyModel;
use Kanboard\Plugin\ScheduleExchange\Model\SubtaskCompletionModel;
use Kanboard\Plugin\ScheduleExchange\Model\SubtaskPlanModel;

function ensureDb($ok, $message)
{
    if (!$ok) throw new RuntimeException($message);
}

date_default_timezone_set('UTC');
$c = $container;
$pdo = $c['db']->getConnection();
$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

foreach (array('schedule_export_subtask_plans', 'schedule_export_subtask_completions',
    'schedule_export_completion_history', 'schedule_exchange_dependencies') as $table) {
    $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
}

$project = $c['projectModel']->create(array('name' => 'Database integration'));
$makeTask = function ($title, $start, $due) use ($c, $project) {
    return $c['taskCreationModel']->create(array('title' => $title, 'project_id' => $project, 'date_started' => $start, 'date_due' => $due));
};
$A = $makeTask('A', '2026-12-01 08:00', '2026-12-10 18:00');
$B = $makeTask('B', '2026-12-02 08:00', '2026-12-03 18:00');
$X = $makeTask('X', '2026-12-04 08:00', '2026-12-05 18:00');
$child = $c['linkModel']->getByLabel('is a child of');
$blocks = $c['linkModel']->getByLabel('blocks');
$c['taskLinkModel']->create($B, $A, $child['id']);
$c['taskLinkModel']->create($B, $X, $blocks['id']);
$s1 = $c['subtaskModel']->create(array('task_id' => $X, 'title' => 'S1'));
$s2 = $c['subtaskModel']->create(array('task_id' => $X, 'title' => 'S2'));
(new SubtaskPlanModel($pdo))->save($project, $X, $s1, '2026-12-04T09:00', '2026-12-04T17:00', 480, array(1, 2, 3, 4, 5), 1);

// Planning dependencies: every task/subtask NULL combination, duplicates and cycles.
$deps = new PlanningDependencyModel($pdo);
$deps->create($project, 'task', $B, null, 'subtask', $X, $s1, 'SS', 2, 1);        // task -> subtask
$deps->create($project, 'subtask', $X, $s1, 'task', $A, null, 'FF', -1, 1);       // subtask -> task
$deps->create($project, 'task', $A, null, 'task', $X, null, 'FS', 0, 1);          // task -> task
$deps->create($project, 'subtask', $X, $s1, 'subtask', $X, $s2, 'SF', 0, 1);      // subtask -> subtask
ensureDb(count($deps->getByProject($project)) === 4, 'Four dependency variants must be stored');
foreach (array(
    array('task', $B, null, 'subtask', $X, $s1),
    array('subtask', $X, $s1, 'task', $A, null),
    array('task', $A, null, 'task', $X, null),
    array('subtask', $X, $s1, 'subtask', $X, $s2),
) as $dup) {
    $rejected = false;
    try {
        $deps->create($project, $dup[0], $dup[1], $dup[2], $dup[3], $dup[4], $dup[5], 'FS', 0, 1);
    } catch (InvalidArgumentException $e) {
        $rejected = $e->getMessage() === 'Dependency already exists';
    }
    ensureDb($rejected, 'Duplicate dependency must be rejected on ' . $driver);
}
$cycle = false;
try {
    $deps->create($project, 'task', $X, null, 'task', $A, null, 'FS', 0, 1);
} catch (InvalidArgumentException $e) {
    $cycle = $e->getMessage() === 'Circular planning dependency';
}
ensureDb($cycle, 'Circular dependency must be rejected on ' . $driver);

// Completion lifecycle (row locks, savepoints and history).
$completion = new SubtaskCompletionModel($pdo);
$c['subtaskModel']->update(array('id' => $s2, 'status' => 2));
ensureDb((int) $completion->get($s2)['revision'] === 1 && $completion->get($s2)['completed_at'] > 0, 'Completion must be recorded');
$c['subtaskModel']->update(array('id' => $s2, 'status' => 0));
ensureDb((int) $completion->get($s2)['revision'] === 2 && count($completion->history($s2)) === 2, 'Reopen must be recorded');
$c['subtaskModel']->update(array('id' => $s2, 'status' => 2));

// Export through the real exporter.
$tasks = array_merge($c['taskFinderModel']->getAll($project, 1), $c['taskFinderModel']->getAll($project, 0));
$ids = array_map(function ($t) { return (int) $t['id']; }, $tasks);
$links = array();
foreach ($ids as $id) $links[$id] = $c['taskLinkModel']->getAll($id);
$subtasks = array();
foreach ($c['subtaskModel']->getAllByTaskIds($ids) as $row) $subtasks[(int) $row['task_id']][] = $row;
$xml = (new ProjectXmlExporter('UTC'))->generate(
    $c['projectModel']->getById($project), $tasks, $links, null, $subtasks, true,
    (new SubtaskPlanModel($pdo))->getByTaskIds($ids), $completion->getByTaskIds($ids), $deps->getByProject($project)
);
ensureDb(substr_count($xml, '<PredecessorLink>') >= 4, 'Export must contain the planning dependencies');
ensureDb(substr_count($xml, '<ActualFinish>') === 1, 'Export must contain the actual completion');

// Conversion keeps the dependencies (re-linked to the new card).
$before = (int) $pdo->query('SELECT COUNT(*) FROM schedule_exchange_dependencies')->fetchColumn();
$new = $c['subtaskTaskConversionModel']->convertToTask($project, $s1);
ensureDb($new && (int) $pdo->query('SELECT COUNT(*) FROM schedule_exchange_dependencies')->fetchColumn() === $before, 'Conversion must keep every dependency');
ensureDb((int) $pdo->query('SELECT COUNT(*) FROM schedule_exchange_dependencies WHERE from_subtask_id IS NOT NULL OR to_subtask_id = ' . (int) $s1)->fetchColumn() <= 1,
    'Dependencies of the converted subtask must point to the new card');

// Foreign keys: removing the project removes the plugin rows.
$c['projectModel']->remove($project);
ensureDb((int) $pdo->query('SELECT COUNT(*) FROM schedule_exchange_dependencies')->fetchColumn() === 0, 'Dependencies must be removed with the project');
ensureDb((int) $pdo->query('SELECT COUNT(*) FROM schedule_export_subtask_plans')->fetchColumn() === 0, 'Plans must be removed with the project');

echo "PASS: $driver full plugin flow (migration, dependencies, completion, export, conversion, cascade)\n";
