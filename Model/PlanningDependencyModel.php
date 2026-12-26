<?php
namespace Kanboard\Plugin\ScheduleExchange\Model;

use InvalidArgumentException;
use PDO;

/**
 * Persistent planning dependencies between Kanboard tasks and native subtasks.
 *
 * Supported endpoint combinations:
 * - task -> task
 * - task -> subtask
 * - subtask -> task
 * - subtask -> subtask
 *
 * IDs are always native Kanboard IDs. Titles are never used as identity keys.
 */
class PlanningDependencyModel
{
    const ENTITY_TASK = 'task';
    const ENTITY_SUBTASK = 'subtask';

    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getByProject($projectId)
    {
        $q = $this->pdo->prepare(
            'SELECT * FROM schedule_exchange_dependencies WHERE project_id = ? ORDER BY id'
        );
        $q->execute(array((int) $projectId));
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(
        $projectId,
        $fromEntityType,
        $fromTaskId,
        $fromSubtaskId,
        $toEntityType,
        $toTaskId,
        $toSubtaskId,
        $relationType,
        $lagDays,
        $userId
    ) {
        $projectId = (int) $projectId;
        $userId = (int) $userId;
        if ($projectId < 1 || $userId < 1) {
            throw new InvalidArgumentException('Invalid project or user');
        }

        $from = $this->normalizeEndpoint($projectId, $fromEntityType, $fromTaskId, $fromSubtaskId);
        $to = $this->normalizeEndpoint($projectId, $toEntityType, $toTaskId, $toSubtaskId);

        if ($from === $to) {
            throw new InvalidArgumentException('An activity cannot depend on itself');
        }

        $relationType = strtoupper(trim((string) $relationType));
        if (!in_array($relationType, array('FS', 'SS', 'FF', 'SF'), true)) {
            throw new InvalidArgumentException('Invalid dependency relation type');
        }

        $lagDays = (int) $lagDays;
        if ($lagDays < -3650 || $lagDays > 3650) {
            throw new InvalidArgumentException('Dependency lag out of range');
        }
        // Reject circular links at registration time, before writing to the database.
        // The XML exporter additionally checks the combined graph with legacy blockers.
        $nodeKey = function ($endpoint) {
            return $endpoint['type'] === self::ENTITY_TASK
                ? 'task:'.$endpoint['task_id']
                : 'subtask:'.$endpoint['subtask_id'];
        };
        $graph = array();
        foreach ($this->getByProject($projectId) as $existing) {
            $fromKey = $existing['from_entity_type'] === self::ENTITY_TASK
                ? 'task:'.(int)$existing['from_task_id']
                : 'subtask:'.(int)$existing['from_subtask_id'];
            $toKey = $existing['to_entity_type'] === self::ENTITY_TASK
                ? 'task:'.(int)$existing['to_task_id']
                : 'subtask:'.(int)$existing['to_subtask_id'];
            $graph[$toKey][$fromKey] = true;
        }
        $graph[$nodeKey($to)][$nodeKey($from)] = true;
        $state = array();
        $cycle = function ($key) use (&$cycle, &$state, $graph) {
            if (($state[$key] ?? 0) === 1) return true;
            if (($state[$key] ?? 0) === 2) return false;
            $state[$key] = 1;
            foreach (array_keys($graph[$key] ?? array()) as $previous) {
                if ($cycle($previous)) return true;
            }
            $state[$key] = 2;
            return false;
        };
        foreach (array_keys($graph) as $key) {
            if ($cycle($key)) throw new InvalidArgumentException('Circular planning dependency');
        }

        $now = time();

        // One dependency per endpoint pair. Relation type and lag are properties
        // of that dependency, not a way to create duplicate parallel links.
        // Build the NULL comparisons in SQL instead of binding "? IS NULL": PostgreSQL
        // cannot infer the type of an untyped NULL parameter ("indeterminate datatype").
        $where = array('project_id = ?');
        $args = array($projectId);
        foreach (array('from' => $from, 'to' => $to) as $side => $endpoint) {
            $where[] = $side . '_entity_type = ?';
            $args[] = $endpoint['type'];
            $where[] = $side . '_task_id = ?';
            $args[] = $endpoint['task_id'];
            if ($endpoint['subtask_id'] === null) {
                $where[] = $side . '_subtask_id IS NULL';
            } else {
                $where[] = $side . '_subtask_id = ?';
                $args[] = $endpoint['subtask_id'];
            }
        }
        $duplicate = $this->pdo->prepare(
            'SELECT id FROM schedule_exchange_dependencies WHERE ' . implode(' AND ', $where)
        );
        $duplicate->execute($args);
        if ($duplicate->fetchColumn()) {
            throw new InvalidArgumentException('Dependency already exists');
        }

        $q = $this->pdo->prepare(
            'INSERT INTO schedule_exchange_dependencies
             (project_id, from_entity_type, from_task_id, from_subtask_id,
              to_entity_type, to_task_id, to_subtask_id,
              relation_type, lag_days, created_at, created_by, updated_at, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $q->execute(array(
            $projectId,
            $from['type'], $from['task_id'], $from['subtask_id'],
            $to['type'], $to['task_id'], $to['subtask_id'],
            $relationType, $lagDays,
            $now, $userId, $now, $userId
        ));

        return (int) $this->pdo->lastInsertId();
    }

    public function delete($projectId, $dependencyId)
    {
        $q = $this->pdo->prepare(
            'DELETE FROM schedule_exchange_dependencies WHERE id = ? AND project_id = ?'
        );
        return $q->execute(array((int) $dependencyId, (int) $projectId));
    }

    private function normalizeEndpoint($projectId, $type, $taskId, $subtaskId)
    {
        $type = strtolower(trim((string) $type));
        $taskId = (int) $taskId;
        $subtaskId = $subtaskId === null || $subtaskId === '' ? null : (int) $subtaskId;

        if (!in_array($type, array(self::ENTITY_TASK, self::ENTITY_SUBTASK), true) || $taskId < 1) {
            throw new InvalidArgumentException('Invalid dependency endpoint');
        }

        $task = $this->pdo->prepare('SELECT id FROM tasks WHERE id = ? AND project_id = ?');
        $task->execute(array($taskId, (int) $projectId));
        if (!$task->fetchColumn()) {
            throw new InvalidArgumentException('Task does not belong to project');
        }

        if ($type === self::ENTITY_TASK) {
            if ($subtaskId !== null) {
                throw new InvalidArgumentException('Task endpoint cannot contain subtask ID');
            }
            return array('type' => $type, 'task_id' => $taskId, 'subtask_id' => null);
        }

        if ($subtaskId === null || $subtaskId < 1) {
            throw new InvalidArgumentException('Subtask endpoint requires subtask ID');
        }

        $subtask = $this->pdo->prepare('SELECT id FROM subtasks WHERE id = ? AND task_id = ?');
        $subtask->execute(array($subtaskId, $taskId));
        if (!$subtask->fetchColumn()) {
            throw new InvalidArgumentException('Subtask does not belong to task');
        }

        return array('type' => $type, 'task_id' => $taskId, 'subtask_id' => $subtaskId);
    }
}
