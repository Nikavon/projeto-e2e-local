# Keep `.claude/` for agent config only

Never implement application features (Actions, Contracts, migrations, Blade
pages, etc.) inside `.claude/` — including inside `.claude/worktrees/`.
Application code always belongs in the main project tree (`app/`,
`resources/`, `routes/`, ...), even if a worktree was used to isolate the
session; merge/apply the real change back into the main tree before
finishing.

When you add new local-only files or folders under `.claude/` (worktrees,
local settings, plans, job scratch dirs), update `.gitignore` to exclude
them, following the existing `/.claude/settings.local.json` and
`/.claude/worktrees` entries. Shared config meant for the team (like
`.claude/rules/`, `.claude/settings.json`) stays tracked.
