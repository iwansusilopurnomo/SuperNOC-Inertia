# Auto Git Push Rule

After completing any user request that creates, edits, or deletes files in `D:\Laravel\supernoc-react` (and after verifying `npm run build` succeeds for frontend changes):

1. Check `git status --short` to confirm there are tracked/untracked project changes (never commit `.env`, `database/*.sqlite`, `vendor/`, `node_modules/`, `public/build`, or `public/hot`, which are excluded by `.gitignore`).
2. Stage all changes with `git add -A`.
3. Commit with a concise, descriptive commit message summarizing the completed request.
4. Push to GitHub with `git push origin main` (`https://github.com/iwansusilopurnomo/SuperNOC-Inertia.git`).
5. Briefly mention the commit/push result in the final reply.

Skip this step for read-only questions or tasks that made no file modifications.
