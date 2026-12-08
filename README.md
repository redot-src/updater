# Redot Updater

🚨 **Experimental Package** - This package is currently in experimental status. Use with caution in production environments.

A Laravel package that keeps a project built on the Redot dashboard scaffold up to date with the latest scaffold improvements and features.

## About

Redot Updater is a command-line tool designed to help you maintain and update your Redot dashboard scaffold. It fetches the scaffold from its GitHub repository ([redot-src/dashboard](https://github.com/redot-src/dashboard)) with `git`, merges the latest changes into your project, and records which scaffold commit your project is based on.

## Requirements

- PHP ^8.1
- Laravel ^10.0|^11.0|^12.0|^13.0
- `git` on your `PATH`, signed in to a GitHub account that can read the scaffold repository

## Installation

Install the package via Composer:

```bash
composer require redot/updater
```

The package will automatically register its service provider via Laravel's package auto-discovery.

## Usage

The package provides three commands to manage your Redot dashboard.

### Scaffold version

The scaffold commit your project is based on, and the branch it follows, are recorded in `.redot/version.json`:

```json
{
    "branch": "master",
    "commit": "a585dfc86b554f147469b974ac1c48821c657cd3"
}
```

Commit this file with your project: it is the merge base for every update. Keep `.redot/cache` (the local copy of the scaffold repository) and `.redot/tmp` (scratch files) out of git:

```gitignore
/.redot/cache
/.redot/tmp
```

To start tracking a project, record the scaffold commit it was created from:

```bash
php artisan redot:bump --commit=abc1234
```

### Authentication

The scaffold repository is private. The commands fetch `https://github.com/redot-src/dashboard.git` with your own `git` credentials (for example a credential helper, or `gh auth setup-git`), and never prompt for them: when they are missing, the fetch fails with git's error.

To use another repository or branch names, set them from a service provider's `boot` method:

```php
use Redot\Updater\Commands\BaseCommand;

BaseCommand::$repository = 'your-org/dashboard';
BaseCommand::$defaultBranch = 'main';
```

### 1. Preview Changes

Generate a URL to preview the scaffold changes between your recorded commit and the latest commit on your branch:

```bash
php artisan redot:diff
```

This command outputs a GitHub compare URL that you can visit to review the changes before applying them.

### 2. Update Project

Update your project to the latest Redot scaffold:

```bash
php artisan redot:update
```

This command performs a **git-style 3-way merge**. It extracts two scaffold snapshots — your recorded commit (the "base") and the latest commit on your branch (the "incoming") — compares them to find every file that changed, and merges each one against the version in your project using `git merge-file`. Files you have not touched update cleanly; files you have customized are merged with your changes preserved when possible.

To merge a specific scaffold commit instead of the latest version, pass `--commit` with a 7–40 character hexadecimal hash. This also works with `--dry`:

```bash
php artisan redot:update --commit=abc1234
php artisan redot:update --commit=abc1234 --dry
```

The base remains your project's recorded scaffold commit; the incoming snapshot and file diff use the requested commit.

To move the project to another scaffold branch, pass `--branch`. The update merges that branch's latest commit (or the `--commit` you give), and the bump records the new branch:

```bash
php artisan redot:update --branch=next
```

When the merge is done, the command offers to bump `.redot/version.json` to the merged commit.

**Default behavior**

By default the merge is applied to your project. When a file conflicts, the incoming changes are written with conflict markers in place (the same `<<<<<<<` / `=======` / `>>>>>>>` markers `git merge` produces). Open each conflicted file, resolve the markers, and commit. **You do not need to re-run `redot:update` afterwards** — the merge is already applied.

**Dry run**

To preview the merge plan without modifying any files, pass `--dry`:

```bash
php artisan redot:update --dry
```

This prints what would be written, deleted, or conflicted and exits without touching your project. Re-run without `--dry` to apply the merge.

**Resolving conflicts in your editor**

When your project is a git repository, conflicted files are also recorded as **unmerged entries in the git index** (the same stage 1/2/3 state a real `git merge` leaves behind). This makes editors treat them as genuine merge conflicts rather than plain modified files:

- In **VS Code** they appear under **Source Control → Merge Changes**, and opening one launches the built-in 3-way **Merge Editor** with _Accept Current / Accept Incoming / Accept Both_ actions.
- `git status` reports them as unmerged (`UU`, or `DU` when the file was deleted upstream).
- The inline `<<<<<<<` / `=======` / `>>>>>>>` markers are still written to the file, so the CodeLens conflict bar works too — and editors without git integration fall back to those markers.

How it maps the three sides into the index:

| Stage | Side | Source |
| ----- | ---- | ------ |
| 1 | base | the scaffold version at your current commit |
| 2 | ours | your project's file before the merge |
| 3 | theirs | the latest incoming scaffold version (absent when the file was deleted upstream) |

Resolve each file as you normally would, then `git add` it to clear the unmerged state and commit. There is **no need to re-run `redot:update`** — the merge is already applied.

This step is best-effort: if the project is not a git repository (or a git command fails), the conflict markers in the files remain the source of truth and the update still completes.

**Commit Changes**

Even with the 3-way merge in place, it is still good practice to commit (or stash) your local changes before running the update command, so you can review the resulting diff and roll back if needed.

**Ignored files**

Some files are never touched by an update: `.github/*`, `AGENTS.md`, `CHANGELOG.md`, `LICENSE*`, `README.md` and `composer.lock`. `composer.json` is merged as usual; when it changes, run `composer update` to refresh `composer.lock`.

Customize the list from a service provider's `boot` method (wildcards are supported):

```php
use Redot\Updater\Commands\UpdateCommand;

UpdateCommand::$ignore[] = '.env.example';      // add to the defaults
UpdateCommand::$ignore = ['composer.lock'];      // or replace them
```

### 3. Bump Project Version

Update the project's recorded scaffold version in `.redot/version.json` without modifying other files:

```bash
php artisan redot:bump
php artisan redot:bump --commit=abc1234
php artisan redot:bump --branch=next
```

By default, this uses the latest commit on the project's recorded branch (`master` when none is recorded yet). Use `--commit` to select a specific scaffold commit; abbreviated hashes are resolved to the full commit hash. Use `--branch` to record another branch to follow; without `--commit`, the project is bumped to that branch's latest commit. Bumping only records the version: to bring in another branch's changes, run `redot:update --branch` instead.

## Limitations

⚠️ **Requires `git`**: The commands fetch the scaffold and run the 3-way merge with `git`, so the `git` binary must be on your `PATH`. Your project itself does not need to be a git repository — but if it is one, conflicts are additionally surfaced in your editor's Source Control view (see [Resolving conflicts in your editor](#4-update-project)).

⚠️ **Binary files are not merged**: `git merge-file` only handles text. When a binary file changes upstream, the incoming version replaces your copy (logged as `binary`). Back up any binaries you have customized before updating.

## Contributing

This is an experimental package. Contributions are welcome, but please note that the API and functionality may change significantly in future versions.

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.

## Disclaimer

This package is experimental and should be used with caution. Always backup your project before running update commands. The package maintainers are not responsible for any data loss or issues that may occur during the update process.
