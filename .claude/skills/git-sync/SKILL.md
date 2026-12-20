---
name: git-sync
description: Git-only version control flow for this Laravel project. Use when the user wants to commit and push their changes (e.g. "commit and push", "sync with git", "/git-sync"). Quick syntax check of changed files, git add, commit with a meaningful message, pull and resolve conflicts, then push.
---

# /git-sync

Run these steps in order. Stop and report if a step fails; never skip a step to get past a failure.

## Safety rules
- Never use `--force`, `--no-verify`, `reset --hard`, or `checkout .`/`clean` to get past a problem.
- Never stage secrets: `.env`, `*.sqlite`, `credentials*`, `.claude/settings.local.json`, `vendor/`, `node_modules/`. Warn the user if any show up in `git status`.
- Do not amend or rewrite commits that are already pushed.

## 1. Quick syntax check of the new changes
```bash
git status --short
git diff --name-only HEAD; git ls-files --others --exclude-standard
```
For each changed/new file that still exists:
- `*.php` (including `*.blade.php`): `php -l <file>` (for Blade, just lint; ignore if it only fails on Blade directives, then try `php artisan view:cache` once if worried).
- `*.js`: `node --check <file>` if node is available.
- `*.json`: `php -r 'json_decode(file_get_contents($argv[1]), false, 512, JSON_THROW_ON_ERROR);' <file>`.

Also skim `git diff` for leftovers: `dd(`, `dump(`, `var_dump(`, `console.log(` debugging, and conflict markers (`<<<<<<<`). This is a quick check, not a full review (no tests unless the user asks). If an error is found, fix it only if trivial and clearly intended; otherwise stop and tell the user.

## 2. Stage
Stage by explicit paths (or `git add -A` only after confirming `git status` shows nothing unwanted). Then verify with `git status --short`.

## 3. Commit
Read `git diff --cached` and `git log -5 --oneline` to match the repo's message style. Write a message that explains **what changed and why**:
- Subject line, imperative, ≤ 72 chars (e.g. `Add invoice PDF export to items list`).
- Optional body (wrapped ~72) for the why or notable details when the change is not trivial.
- No vague messages like "update" or "fix stuff". Split into several commits if the changes are clearly unrelated.

Use a heredoc for the message. End the message with the attribution line required by the current session's instructions, if any.

## 4. Pull, update, resolve conflicts
```bash
git fetch origin
git status -sb          # check branch and upstream, ahead/behind
git pull --no-rebase origin <current-branch>
```
(Use `--rebase` only if the user or repo convention prefers it.) If there is no upstream or remote branch yet, skip the pull and use `git push -u origin <branch>` in step 5.

If conflicts occur:
1. `git diff --name-only --diff-filter=U` to list conflicted files.
2. Open each file, understand **both** sides (`git log`/`git diff` of each side if unclear), and merge so that both sides' intent is kept. Do not blindly choose `--ours`/`--theirs`.
3. Remove all conflict markers; re-run the syntax checks from step 1 on those files. For `package-lock.json`/`composer.lock`, prefer taking the remote version and regenerating (`npm install` / `composer update --lock`) rather than hand-merging.
4. `git add <files>` then `git commit` (merge commit; keep the default message) or `git rebase --continue`.
5. If the conflict is ambiguous (business logic differs and you can't tell which is right), stop and ask the user.

After merging, re-lint the files the pull brought in that overlap with the user's changes.

## 5. Push
```bash
git push origin <current-branch>    # or: git push -u origin <branch> if no upstream
```
If rejected (non-fast-forward), go back to step 4; do not force-push.

## Report
Finish with a short summary: files committed, commit hash and message, whether the pull merged anything or had conflicts (and how they were resolved), and the push result.
