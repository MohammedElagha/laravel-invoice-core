---
name: debug
description: Step 4 of the workflow (plan -> analyze-tasks -> implement -> debug). Use when a test, route, migration or page fails in this Laravel project. Reproduces the failure, finds the root cause, applies the smallest fix, and adds a regression test.
---

# /debug

Arguments: the error message, failing test, or URL. If missing, run `php artisan test` to find a failure.

## Steps
1. **Reproduce**: run the failing test (`php artisan test --filter=<Name>`), command or request, and capture the exact error. If it cannot be reproduced, say so and ask for details.
2. **Locate**: read `storage/logs/laravel.log`, the stack trace, `php artisan route:list --name=<x>`, and the relevant migration, model and view. Check the common causes here: missing `auth` middleware or login, a status guard in `InvoiceFlowService` rejecting a transition, `$fillable` or casts mismatch, a decimal/enum value outside the column definition, a missing `@csrf`/`@method`, a stale `mix` build, SQLite vs MySQL differences.
3. **Root cause**: state it in one or two sentences with `file:line`. Do not patch symptoms or wrap errors in try/catch to hide them.
4. **Fix**: make the smallest change that addresses the cause. Keep the project style.
5. **Prove**: add or adjust a test that fails before the fix and passes after. Re-run the failing case, then `php artisan test` and `./vendor/bin/pint`.
6. **Report**: cause, fix, and test result. If it came from a task, note it in the tasks file.

## Rules
- No unrelated refactors.
- Do not reset or wipe the database unless it is the local SQLite dev DB and the migration itself is the problem.
- If the cause is a wrong plan decision, stop and tell the user rather than redesigning.
