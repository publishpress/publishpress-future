# Agent notes

## Release

Read `vendor/publishpress/dev-workspace/.agents/skills/release-plugin/SKILL.md` before a release. That file is the canonical procedure.

`composer release` with no arguments starts the browser UI and blocks.

1. `composer release -- --help --json`
2. `composer release -- status --json`
3. Run the string in `next.command`.

Exit `0` means this call finished. Exit `10` means a gate. Exit `1` means a failed step. `next` is `null` when the release is complete.

Stdout is one JSON object. Step logs go to stderr.
