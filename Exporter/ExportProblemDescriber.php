<?php

namespace Kanboard\Plugin\ScheduleExchange\Exporter;

/**
 * Turns the exporter's validation errors into actionable text for the user.
 * Messages carry only card IDs and fixed wording, never user data.
 */
class ExportProblemDescriber
{
    /**
     * @param string   $message   InvalidArgumentException message from the exporter
     * @param callable $translate t()-compatible: function ($label, ...$args)
     * @return array{message: string, detail: string}
     */
    public static function describe($message, callable $translate)
    {
        $message = (string) $message;
        $fixed = array(
            'Summary card dependency requires an explicit planned start date' =>
                'A card that groups other cards needs a planned start date before it can have dependencies.',
            'Cycle in planning dependencies' => 'The planning dependencies form a circular chain.',
            'Cycle in XML dependencies' => 'The planning dependencies form a circular chain.',
            'Cycle in Kanboard card hierarchy' => 'The parent/child links between cards form a circular chain.',
            'Subtask links require detailed XML export' =>
                'Dependencies on subtasks require the detailed export, which includes subtasks.',
            'Duplicate planning dependency' => 'The same planning dependency is registered more than once.',
            'Self dependency' => 'An activity cannot be its own predecessor.',
            'Self-dependent XML UID' => 'An activity cannot be its own predecessor.',
            'Incomplete hierarchy' => 'The parent/child links between cards could not be ordered. Review the "is a child of" links.',
            'Card period UID exhausted' => 'A card number is too large to be exported.',
            'Subtask UID exhausted' => 'A card number is too large to be exported.',
            'No more UIDs for card period rows' => 'A card number is too large to be exported.',
            'No more UIDs for native subtasks' => 'A card number is too large to be exported.',
            'No more UIDs for deadline markers' => 'A card number is too large to be exported.',
        );
        if (isset($fixed[$message])) {
            return array('message' => call_user_func($translate, $fixed[$message]), 'detail' => $message);
        }

        $withCard = array(
            '/^Ambiguous multiple parents for Kanboard card ([0-9]+)$/' => 'Card #%d has more than one parent card. Keep only one "is a child of" link.',
            '/^Due date precedes start date for Kanboard card ([0-9]+)$/' => 'Card #%d ends before it starts.',
            '/^Invalid SE_SUBTASK_PERIOD declaration on card ([0-9]+)$/' => 'Card #%d has an invalid subtask period in its description.',
            '/^Unknown or duplicate subtask period on card ([0-9]+)$/' => 'Card #%d has a subtask period that is duplicated or points to a missing subtask.',
            '/^Subtask period end must follow start on card ([0-9]+)$/' => 'Card #%d has a subtask period whose end is not after its start.',
        );
        foreach ($withCard as $pattern => $label) {
            if (preg_match($pattern, $message, $match)) {
                return array('message' => call_user_func($translate, $label, (int) $match[1]), 'detail' => $message);
            }
        }

        return array(
            'message' => call_user_func($translate, 'The project has invalid planning data. Review cards, subtasks and dependencies before trying again.'),
            'detail' => $message,
        );
    }
}
