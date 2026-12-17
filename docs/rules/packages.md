# Package rules

## Dependencies

- Runtime dependencies go in `require`; tooling goes in `require-dev`.
- Add a runtime dependency only when Craft or its dependencies don't already cover the need. It can conflict with other packages on the site.
- Don't commit `composer.lock`. The site that installs the plugin decides the versions.

## Shared lint rules

`tools/lint-rules` is a git submodule. See [decision 0002](../decision/0002-shared-mago-lint-rules.md).

```sh
git submodule update --init
composer install
```

Don't edit rules in place. Change them in `aodihis/lint-rules`, then bump the submodule.

## What gets shipped

`.gitattributes` keeps development files out of the package ([decision 0003](../decision/0003-exclude-dev-files-from-packages.md)). When you add a top-level file or folder that sites don't need, add an `export-ignore` line for it.

To list what the last commit would ship:

```sh
git archive HEAD | tar -t
```
