# Keep the About page and guides in sync with new functionality

Whenever you implement or materially change a feature, check whether
`lang/en/about.php` and the About page need updating, and whether existing
"guides" (contextual help buttons, `<x-about.help topic="..." />`) should be
added to the new/changed screens.

Two files must be updated together — adding lang content alone is not
enough for it to actually show up:
- `lang/en/about.php`: `for_users.<topic>` (user-facing explanation) and,
  for administrators, `for_developers.<topic>` (technical/database detail).
- `resources/views/pages/⚡about.blade.php`: the topic key must also be added
  to `$forUsersTopics` / `$forDevelopersTopics`, or the lang content is
  written but never rendered. (This happened for the Planning feature:
  `for_users.plannings` was fully written but left out of
  `$forUsersTopics`, so the About page never showed it.)

Where relevant, also add `<x-about.help topic="<topic>" />` to the new
page(s), following the pattern in `resources/views/pages/plannings/⚡add.blade.php`.
