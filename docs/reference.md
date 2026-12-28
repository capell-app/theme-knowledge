# Theme Knowledge reference

<!-- prettier-ignore-start -->

Developer reference for `capell-app/theme-knowledge`. Start with the [README](../README.md) for what the extension does and how to install it.

## Package Details

Theme Knowledge is an **Available** Capell theme in the **Capell Themes** product group. It ships as `capell-app/theme-knowledge` and extends these surfaces: frontend.

- Status: Available
- Tier: free
- Bundle: themes
- Composer package: `capell-app/theme-knowledge`
- Namespace: `Capell\ThemeKnowledge`
- Theme key: `knowledge`

## Technical Shape

### Service providers

- `Capell\ThemeKnowledge\KnowledgeThemeServiceProvider`
- `Capell\ThemeKnowledge\Providers\ConsoleServiceProvider`

### Filament classes

- `KnowledgeWidgetContentExtender`
- `StoredContent`

### Actions

- `InstallKnowledgeThemeDemoAction`
- `ResolveKnowledgeBaseIntegrationAction`
- `SeedKnowledgeDemoSectionsAction`

### Data objects

- `KnowledgeBaseIntegrationData`

### Command signatures

- `capell:theme-knowledge-demo`

### Console command classes

- `KnowledgeDemoCommand`

### Manifest contributions

- `admin-page: Capell\ThemeKnowledge\Manifest\ThemeManagementPageContribution`

### Health checks

- `Capell\ThemeKnowledge\Health\ThemeKnowledgeHealthCheck`

### Blade views

- `packages/theme-knowledge/resources/views/footer.blade.php`
- `packages/theme-knowledge/resources/views/header/index.blade.php`
- `packages/theme-knowledge/resources/views/partials/doc-tree-nodes.blade.php`
- `packages/theme-knowledge/resources/views/partials/doc-tree.blade.php`
- `packages/theme-knowledge/resources/views/widget/api-reference-parameter-table.blade.php`
- `packages/theme-knowledge/resources/views/widget/callout-admonition-system.blade.php`
- `packages/theme-knowledge/resources/views/widget/doc-tree-sidebar.blade.php`
- `packages/theme-knowledge/resources/views/widget/feedback-footer.blade.php`
- `packages/theme-knowledge/resources/views/widget/in-article-toc-scroll-spy.blade.php`
- `packages/theme-knowledge/resources/views/widget/picture-links.blade.php`
- `packages/theme-knowledge/resources/views/widget/search-spotlight-hero.blade.php`
- `packages/theme-knowledge/resources/views/widget/version-changelog-surfaces.blade.php`

### Cache tags

- `theme-knowledge`


## Data Model

This theme has no schema impact. It relies on core Capell site, page, locale, and theme records instead of declaring package-owned tables.

<!-- prettier-ignore-end -->
