# Theme Knowledge

<!-- prettier-ignore-start -->

Down the left of every guide runs a page tree with folders that open and close. Inside each article an On this page list marks where the reader has got to. The home page opens on your popular pages, with a search box above them when Search is installed and public search is on. A software team can publish its guides, API reference and release notes here.

Knowledge is the light look and Late Edition the dark one. Knowledge has a near-white page, near-black text and deep green accents, with Source Serif 4 headings above Inter text. The dark look has a near-black page, cream text and bright green, with Newsreader headings above Source Sans 3 text. Callout boxes such as Note and Warning sit inside articles. Each entry in the changelog is flagged Breaking, Minor or Patch.

This theme doesn't create articles. The separate Knowledge Base package holds them and runs the help centre. You type the tree, the contents list and every block yourself. The feedback section shows Yes and No buttons when the Knowledge Base package is installed and you give the section a collection and an article. Without those it says feedback is not available. In the tree, the page you name as the current one is highlighted for readers.

- **Price and availability:** Check current availability and price on the [Capell Marketplace listing](https://capell.app/marketplace/extensions/theme-knowledge).
- **Licence:** Published under MIT in `composer.json`.
- **Requires:** `PHP ^8.4`, `capell-app/core ^1.0.87`, `capell-app/theme-foundation ^1.0`, `capell-app/frontend ^1.0`, `capell-app/layout-builder ^1.0.65`.
- **Install:** `composer require capell-app/theme-knowledge`.

## Quick Start

1. Install the package: `composer require capell-app/theme-knowledge`.
2. See it working on a disposable site: run `php artisan capell:theme-knowledge-demo --sites="Theme demo"`. Choose a new site name so the demo never touches a customer site.
3. Run `php artisan list` and verify the package command signatures are registered.

## For Developers

The provider registers layout areas and documentation widget keys through the shared rendering pipeline, with a typed boundary for optional knowledge-base integration.

## Configure

- **Commands:** `php artisan capell:theme-knowledge-demo`.

## Limits And Pitfalls

- Install the required Capell packages at the versions in `composer.json`: `capell-app/core ^1.0.87`, `capell-app/theme-foundation ^1.0`, `capell-app/frontend ^1.0`, `capell-app/layout-builder ^1.0.65`.
- Keep public Blade and cached HTML free of authoring markers, model IDs, permissions, signed editor URLs, and lazy database queries.
- Custom write integrations must preserve invalidation for `theme-knowledge` cache tags.

## Screens And Workflow

![Knowledge Homepage](docs/screenshots/knowledge-homepage.webp)

![Knowledge Directory](docs/screenshots/knowledge-directory.webp)

- Knowledge Homepage (frontend).
- Knowledge Directory (frontend).
- Knowledge Detail (frontend).
- Knowledge Contact form (frontend).
- Knowledge Empty state (frontend).
- Knowledge 404 (frontend).
- Knowledge Get started (frontend).

## Install Impact

- Required packages: `capell-app/core`, `capell-app/theme-foundation`, `capell-app/frontend`, `capell-app/layout-builder`.
- Admin navigation: declares `admin-page: ThemeManagementPageContribution`; each Filament page or resource controls its own navigation visibility.
- Admin/editor extensions: none declared.
- Permissions: no package permission declarations or Shield gates detected; host access rules still apply.
- Public routes: none declared.
- Database changes: no package migrations declared.
- Config: no package config files.
- Settings: no package settings declared.
- Queues or schedules: none declared.
- Cache tags: `theme-knowledge`.
- Commands: `capell:theme-knowledge-demo`.

## Troubleshooting

| Symptom | Likely cause | Check | Fix |
| --- | --- | --- | --- |
| Package surface is missing after install | Provider or manifest is not loaded | Confirm `capell.json`, package `composer.json`, and provider registration | Reinstall the package, refresh Composer autoload, and clear host caches |
| Public output leaks unexpected state | Render data, cache variation, or authoring boundary has regressed | Check public Blade, cache tags, and public-output safety tests | Move data loading out of Blade and rerun the package public-output tests |

## Upgrading

No manual steps between minor versions.

Read [CHANGELOG.md](CHANGELOG.md) before upgrading.

## Next Steps

- [Package docs](docs/README.md)
- [Overview](docs/overview.md)
- [Troubleshooting](#troubleshooting)
- [Developer reference](docs/reference.md)
- [Marketplace assets](docs/assets/marketplace/)
- [Capell content language plan](../../docs/CONTENT_LANGUAGE_PLAN.md)
- [Capell documentation design system](../../docs/DESIGN_SYSTEM.md)
- [Capell and package ERD notes](../../docs/erd/capell-and-package-erds.md)
- Related packages: [Foundation Theme](../theme-foundation/README.md), [Layout Builder](../layout-builder/README.md), [Form Builder](../form-builder/README.md), [Knowledge Base](../knowledge-base/README.md).

<!-- prettier-ignore-end -->
