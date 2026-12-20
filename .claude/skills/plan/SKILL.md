---
name: plan
description: Step 1 of the workflow (plan -> analyze-tasks -> implement -> debug). Use when the user wants to plan a feature or change for this Laravel invoice project. Explores the code, asks about unclear decisions, and writes an implementation plan without changing any code.
---

# /plan

Produce an implementation plan. **Do not edit code, run migrations or install packages.**

## Steps
1. Read `CLAUDE.md`, `routes/web.php`, and the existing code closest to the request (e.g. `ItemController`, `Item`, `layouts/*`). Reuse existing patterns.
2. List open decisions that change the design. Ask about them with AskUserQuestion (max 4 at a time). Do not ask about things that have a conventional default.
3. Write the plan to `docs/plans/<kebab-name>.md` (create the folder if missing) with these sections:
   - **Context**: why, and the intended outcome
   - **Decisions**: what was confirmed with the user
   - **Conventions**: from CLAUDE.md (Mix not Vite, `ItemController` style, standard Laravel migrations)
   - **Data model / routes / classes**: tables, columns, relations, controllers, services, views
   - **Critical files**: new and modified, plus existing code to reuse (with paths)
   - **Verification**: test commands and a manual walkthrough
4. Show a short summary and tell the user the next step is `/analyze-tasks`.

## Rules
- Recommend one approach. Do not list every alternative.
- Keep it scannable. Describe a repeated pattern once, and name a few representative files.
