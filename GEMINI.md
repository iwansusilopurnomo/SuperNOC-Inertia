---
description: Aturan otomatis clean-code skill serta commit dan push ke GitHub setelah setiap prompt selesai
---

# Always-On Clean Code Skill Rule

On **every prompt** that writes, edits, reviews, or refactors code in this repository, automatically follow the principles of the installed `clean-code` skill (`.agents/skills/clean-code/SKILL.md`):

- **Meaningful Names**: Use clear, searchable, intention-revealing names for variables, functions, methods, and classes.
- **Small, Single-Purpose Functions**: Keep functions concise, doing one thing at one level of abstraction, with minimal arguments and no hidden side effects.
- **Self-Documenting Code**: Prefer clear code over redundant comments; preserve necessary rationale, security, and license comments.
- **Clean Structure & Error Handling**: Keep related logic vertically close, follow repository conventions, avoid unnecessary null passing/returning, and eliminate needless complexity or duplication.
- **Scoped Verification**: Refactor only within the requested scope and verify behavior with focused tests (`vendor/bin/pest`, `php -l`, `npx tsc --noEmit`).

# Workspace Auto-Push Rule

Whenever a user request modifies, creates, or deletes files in this repository:

1. **Verify First**: Run relevant syntax checks (`php -l`) and Pest tests (`vendor/bin/pest`) to confirm all changes pass with zero regressions before committing.
2. **Auto-Commit & Push to GitHub**: As soon as verification passes and before giving your final response, automatically:
    - Run `git status` to inspect modified/untracked files.
    - Stage only the files relevant to the task (never commit `.env`, credentials, secret keys, or temporary `scratch/` files).
    - Commit using a clear Conventional Commit message (e.g. `feat(...)`, `fix(...)`, `refactor(...)`).
    - Push to `origin master` (`git push origin master`).
3. **Exceptions** (do NOT auto-push if any apply):
    - The user explicitly asks not to commit or push.
    - Tests or checks are failing.
    - The prompt was purely read-only (Q&A/explanation) with no repository changes.
4. **Final Reply**: Include the commit hash and confirm the push to `origin/master` in your final answer (and remind the user if `php artisan migrate` is needed for new migrations).
