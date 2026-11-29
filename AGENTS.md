# HT Docs workspace

This folder is the user's main OpenCode workspace and is synced to MEGA.

- Keep all deliverable project files inside this folder tree. New project = new subfolder here.
- Run shell commands from here (C: drive). All work stays on C:.
- Put generated runtime artifacts — server installs, dev servers, `node_modules`, venvs,
  caches — under `C:\Users\HJ\AppData\Local\opencode-runtime\` (still C:, but outside MEGA)
  so MEGA does not sync gigabytes of dependencies.
- Never delete or rename existing project folders without explicit permission.
- Keep sensitive keys out of this tree; it uploads to the cloud.

## End-of-session push

- After every finished task, run `powershell -ExecutionPolicy Bypass -File 'C:\Users\HJ\Documents\MEGA\HT Docs\auto-push.ps1'`
  to commit and push to GitHub. Report the result (pushed / nothing to commit / blocker).
- `git-ignore-template.txt` is the synced template; the script copies it to `.gitignore` when needed.
