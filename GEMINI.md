---
description: Aturan otomatis commit dan push ke GitHub setelah setiap prompt selesai
---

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
