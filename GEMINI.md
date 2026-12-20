---
description: Aturan otomatis clean-code skill serta commit, push ke GitHub, dan pull/deploy ke server setelah setiap prompt selesai
---

# Always-On Clean Code Skill Rule

On **every prompt** that writes, edits, reviews, or refactors code in this repository, automatically follow the principles of the installed `clean-code` skill (`.agents/skills/clean-code/SKILL.md`):

- **Meaningful Names**: Use clear, searchable, intention-revealing names for variables, functions, methods, and classes.
- **Small, Single-Purpose Functions**: Keep functions concise, doing one thing at one level of abstraction, with minimal arguments and no hidden side effects.
- **Self-Documenting Code**: Prefer clear code over redundant comments; preserve necessary rationale, security, and license comments.
- **Clean Structure & Error Handling**: Keep related logic vertically close, follow repository conventions, avoid unnecessary null passing/returning, and eliminate needless complexity or duplication.
- **Scoped Verification**: Refactor only within the requested scope and verify behavior with focused tests (`vendor/bin/pest`, `php -l`, `npx tsc --noEmit`).

# Workspace Auto-Push & Auto-Deploy Rule

Whenever a user request modifies, creates, or deletes files in this repository:

1. **Verify First**: Run relevant syntax checks (`php -l`), TypeScript checks (`npx tsc --noEmit`), and Pest tests (`vendor/bin/pest`) to confirm all changes pass with zero regressions before committing.
2. **Auto-Commit & Push to GitHub**: As soon as verification passes and before giving your final response, automatically:
    - Run `git status` to inspect modified/untracked files.
    - Stage only the files relevant to the task (never commit `.env`, credentials, secret keys, or temporary `scratch/` files).
    - Commit using a clear Conventional Commit message (e.g. `feat(...)`, `fix(...)`, `refactor(...)`).
    - Push to `origin main` (`git push origin main`).
3. **Auto-Pull & Deploy on Server**: Immediately after pushing to `origin main`, automatically connect via SSH (`192.168.69.169:22`, user `noc`, path `/var/www/SuperNOC-Inertia`, using credentials provided in the session or environment — **never commit passwords into this repository**):
    - Run `git -c safe.directory=/var/www/SuperNOC-Inertia pull origin main` (inside a single `sudo -S -p '' bash -c '...'` block).
    - If frontend assets changed, run `npm run build` and `chown -R www-data:www-data public/build`.
    - Run `sudo -u www-data php artisan optimize:clear`.
4. **Exceptions** (do NOT auto-push or auto-pull if any apply):
    - The user explicitly asks not to commit, push, or deploy.
    - Tests or checks are failing.
    - The prompt was purely read-only (Q&A/explanation) with no repository changes.
    - SSH credentials are unavailable in the current session/environment (still push to GitHub and report that server pull needs credentials).
5. **Final Reply**: Include the commit hash, confirm the push to `origin/main`, confirm the server pull/build status on `192.168.69.169` (and remind the user if `php artisan migrate` is needed for new migrations).
