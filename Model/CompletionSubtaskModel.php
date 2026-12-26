<?php
namespace Kanboard\Plugin\ScheduleExchange\Model;

/** Preserve native model behavior, including events and effort aggregation. */
class CompletionSubtaskModel extends \Kanboard\Model\SubtaskModel
{
    /**
     * Kanboard 1.2.58 added the optional $updateTaskTimeTracking argument. Declaring it keeps
     * the signature compatible with 1.2.50 to 1.2.60 and later (older cores ignore the extra argument).
     */
    public function create(array $values, $updateTaskTimeTracking = true)
    {
        $completion = new SubtaskCompletionModel($this->db->getConnection());
        return $completion->atomic(function () use ($values, $updateTaskTimeTracking, $completion) {
            $id = parent::create($values, $updateTaskTimeTracking);
            if ($id !== false) {
                $row = $this->getById($id);
                $completion->transition($id, self::STATUS_TODO, $row['status'], (int)$this->userSession->getId());
            }
            return $id;
        });
    }

    public function update(array $values, $fireEvent = true)
    {
        $completion = new SubtaskCompletionModel($this->db->getConnection());
        return $completion->atomic(function () use ($values, $fireEvent, $completion) {
            $before = $completion->lockSubtasks('id', $values['id']);
            if (!$before) return false;
            $result = parent::update($values, $fireEvent);
            if ($result) {
                $after = $this->getById($values['id']);
                $completion->transition($values['id'], $before[0]['status'], $after['status'], (int)$this->userSession->getId());
            }
            return $result;
        });
    }
}
