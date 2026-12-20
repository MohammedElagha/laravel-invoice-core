---
name: implement
description: Step 3 of the workflow (plan -> analyze-tasks -> implement -> debug). Use to implement tasks from docs/plans/*.tasks.md one at a time, following project conventions, verifying each, and ticking them off.
---

# /implement

Implement the task list. Arguments: a task id (`T3`), a range (`T1-T8`), or a phase; with none, take the next unchecked task.

## Steps
1. Read `CLAUDE.md` and the tasks file (newest in `docs/plans/*.tasks.md`). Confirm the task's dependencies are checked off.
2. For each task, in order:
   - Read the existing code you will touch or copy from. Use the `ItemController` style: plain Eloquent controllers, `$request->validate()`, `redirect(route(...))`, SoftDeletes, `$fillable`.
   - Write only what the task needs. No extra features or abstractions.
   - Migrations: standard Laravel style (anonymous class, `Schema::create`), dated after the latest one.
   - Views: extend `layouts.app`, use Blade with `@csrf`/`@method`, and add the menu link in `layouts/menu.blade.php`.
   - Assets build with `npx mix`, not Vite.
   - Run the task's **verify** command. Fix failures before moving on. If you cannot fix it in a few attempts, stop and use `/debug`.
   - Tick the box in the tasks file and note anything that deviated from the plan.
3. After a phase, run `php artisan test` and `./vendor/bin/pint`.
4. Report what was done, what was verified, and what failed or was skipped.

## Rules
- Do not commit or push unless asked.
- Do not touch unrelated files. The existing Item routes and the `items/*` views stay as they are, unless a task says otherwise.
- Never run destructive DB commands (`migrate:fresh`, `db:wipe`) against anything but the local SQLite dev database.
