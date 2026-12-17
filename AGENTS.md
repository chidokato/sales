# Codebase navigation

When `graphify-out/graph.json` is available, use it to locate relevant code and trace relationships for architectural or cross-file questions. On this Windows workspace, run `python -m graphify query "<question>"` from the repository root. Verify results against the current source, especially for Blade templates and configuration files.

Refresh the local code graph after substantial source changes with `python -m graphify update .`. Keep generated output local and honor `.graphifyignore`.
