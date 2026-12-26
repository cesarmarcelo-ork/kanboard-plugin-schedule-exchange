# Planning Dependencies — Kanboard Schedule Exchange

## Purpose

The Schedule Exchange dependency model represents planning precedence between native Kanboard activities while preserving Kanboard IDs as the authoritative identity.

Supported endpoint combinations:

- task → task
- task → subtask
- subtask → task
- subtask → subtask

## Identity rules

A dependency never uses a title as an identity key.

Each endpoint stores:

- entity type: `task` or `subtask`
- native Kanboard task ID
- native Kanboard subtask ID when the endpoint is a subtask

For a subtask, both the parent task ID and the native subtask ID are mandatory.

## Relationship rules

The model supports:

- FS — Finish to Start
- SS — Start to Start
- FF — Finish to Finish
- SF — Start to Finish

The user interface defaults to FS with zero lag; all four relationship types are available.

Lag is stored in integer calendar days (between -3650 and 3650). Calendar-aware lag semantics can evolve later without changing endpoint identity.

## Persistence

New Exchange-specific data is stored in `schedule_exchange_dependencies`.

Subtask plans and actual completion use the `schedule_export_*` tables (the names come from the former Schedule Export plugin and are kept so existing data continues to work).

## Validation

The model rejects:

- endpoints outside the selected project
- subtask IDs that do not belong to the stated parent task
- task endpoints containing subtask IDs
- subtask endpoints without subtask IDs
- self-dependencies
- unsupported relationship types
- exact duplicate dependencies
- circular chains

## XML export

Each Kanboard activity is mapped to a unique XML UID; predecessor links reference those UIDs, and native Kanboard IDs are preserved in the task notes. Card summaries use an auxiliary original-period row as the dependency endpoint (see the README).

Not implemented: importing an XML file back into Kanboard, and any automatic rescheduling.
