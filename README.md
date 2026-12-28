# Theme Knowledge

<!-- prettier-ignore-start -->

Three tall photographs on the home page ask where the reader is, and each one leads to the answers wanted most. You choose the pictures, the headings and up to three links for each. A search box stands in the band above them when Search is installed and public search is on.

Knowledge is the light look, with evening blue bands, lamp yellow buttons and soft Fraunces headings above Manrope text. Late Edition is the dark one, with Newsreader headings above Source Sans 3 text. A band with a phone number serves people who cannot wait. Customer words, numbered steps and common questions get their own look here, with or without a photograph.

This theme doesn't create articles. The separate Knowledge Base package holds them and runs the help centre. You type the page tree, the contents list and every block yourself. The feedback section shows Yes and No buttons when that package is installed and you give the section a collection and an article.

Long guides have a page tree with folders that open and close, an On this page list, code samples, a parameter table and callout boxes such as Note and Warning. Links to the page before and after follow the order of the tree, so a manual can be read from front to back.

- **Price and availability:** Check current availability and price on the [Capell Marketplace listing](https://capell.app/marketplace/extensions/theme-knowledge).
- **Licence:** Published under MIT in `composer.json`.
- **Requires:** `PHP ^8.4`, `capell-app/core ^1.0.100`, `capell-app/theme-foundation ^1.0.66`, `capell-app/frontend ^1.0`, `capell-app/layout-builder ^1.0.67`.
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

- Install the required Capell packages at the versions in `composer.json`: `capell-app/core ^1.0.100`, `capell-app/theme-foundation ^1.0.66`, `capell-app/frontend ^1.0`, `capell-app/layout-builder ^1.0.67`.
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

Read [CHANGELOG.md](CHANGELOG.md) before upgrading.

### Unreleased: Upgrade note: your header and footer now come from your site

- The header and footer show your site's own logo, menus and contact details. If you added your own menu or contact block to the header or footer in Layout Builder, both now appear. Remove your block to show them once.
- On your own pages these class names are gone: `.rr-navbar` and `.rr-footer`, and every name that begins with them, such as `.rr-navbar-links` and `.rr-footer-grid`. If your own styles use them, use `.rr-site-header` and `.rr-site-footer` instead. Pages of the theme's demo keep the old names.
- If your project has its own copy of the theme's header or footer view, it keeps working and keeps its old look. Compare it with the new view to get your own logo and menus there.
- Update with `composer update capell-app/theme-knowledge --with-all-dependencies`, so the matching Foundation comes with it. Then run `php artisan capell:upgrade`, which also clears the stored copies of your pages.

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
