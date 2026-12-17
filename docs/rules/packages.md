# Package rules

## Dependencies

- Runtime dependencies go in `require`; tooling goes in `require-dev`.
- Add a runtime dependency only when Craft or its dependencies don't already cover the need. It can conflict with other packages on the site.
- Don't commit `composer.lock`. The site that installs the plugin decides the versions.

## Lint rules

`tools/mago-rules` is a copy of the PHP rules from `aodihis/lint-rules`. See [decision 0005](../decision/0005-copy-mago-lint-rules.md).

## What gets shipped

`.gitattributes` keeps development files out of the package ([decision 0003](../decision/0003-exclude-dev-files-from-packages.md)). When you add a top-level file or folder that sites don't need, add an `export-ignore` line for it.

To list what the last commit would ship:

```sh
git archive HEAD | tar -t
```
