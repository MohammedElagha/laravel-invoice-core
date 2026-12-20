---
name: analyze-tasks
description: Step 2 of the workflow (plan -> analyze-tasks -> implement -> debug). Use to turn an approved plan from docs/plans/ into an ordered, checkable task list. Analysis only, no implementation.
---

# /analyze-tasks

Turn a plan into tasks. **Do not implement anything.**

## Steps
1. Find the plan: use the path given in the arguments, otherwise the newest file in `docs/plans/`. If there is none, tell the user to run `/plan` first.
2. Check the plan against the code (read-only): do the files, tables and routes it assumes exist? Flag conflicts, missing dependencies and risks.
3. Split the work into tasks. Each task must be:
   - small enough to finish and verify in one go (one migration, one controller + views, one service)
   - ordered by dependency (migrations -> models -> services -> controllers/routes/views -> export/report -> seeders)
   - stated with its **files**, **done when** criteria, and **verify** command
4. Write them to `docs/plans/<plan-name>.tasks.md` as a checklist:
   ```
   - [ ] T1. <title>
     - files: ...
     - depends on: -
     - done when: ...
     - verify: php artisan migrate:fresh
   ```
   Group by phase. Add a final task for test, Pint and manual walkthrough.
5. Report the task count, the risks found, and that the next step is `/implement`.

## Rules
- Do not invent scope beyond the plan. If something is missing, add it to a "Gaps" list and ask.
- Use TaskCreate too when it is available, mirroring the file.
