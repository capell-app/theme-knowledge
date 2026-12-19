<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Health;

use Capell\Core\Contracts\Extensions\ChecksExtensionHealth;
use Capell\Core\Data\Diagnostics\DoctorCheckResultData;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Illuminate\Support\Collection;

final class ThemeKnowledgeHealthCheck implements ChecksExtensionHealth
{
    /** @var list<string> */
    private const array REQUIRED_VIEW_FILES = [
        'resources/views/header/index.blade.php',
        'resources/views/footer.blade.php',
        'resources/views/widget/api-reference-parameter-table.blade.php',
        'resources/views/widget/callout-admonition-system.blade.php',
        'resources/views/widget/doc-tree-sidebar.blade.php',
        'resources/views/widget/feedback-footer.blade.php',
        'resources/views/widget/in-article-toc-scroll-spy.blade.php',
        'resources/views/widget/search-spotlight-hero.blade.php',
        'resources/views/widget/version-changelog-surfaces.blade.php',
    ];

    public static function compatibleCapellApiVersion(): string
    {
        return '^1.0';
    }

    /** @return Collection<int, DoctorCheckResultData> */
    public static function runDiagnostics(): Collection
    {
        $check = new self;

        return collect([$check->themeStudioDefinitionCheck(), $check->requiredViewsCheck(), $check->screenshotContractCheck()]);
    }

    public static function passed(): bool
    {
        return self::runDiagnostics()->every(static fn (DoctorCheckResultData $result): bool => $result->passed);
    }

    public function themeStudioDefinitionCheck(): DoctorCheckResultData
    {
        $registered = app()->bound(ThemeRegistry::class) && resolve(ThemeRegistry::class)->has(KnowledgeThemeServiceProvider::THEME_KEY);

        return new DoctorCheckResultData(
            label: 'Theme Knowledge: theme registered',
            passed: $registered,
            message: $registered ? 'The theme definition is registered and available for rendering.' : 'The theme definition is not registered.',
            remediation: $registered ? null : 'Ensure KnowledgeThemeServiceProvider boots and registers the theme with ThemeRegistry.',
            id: 'legacy.theme.knowledge.studio.definition',
        );
    }

    public function requiredViewsCheck(): DoctorCheckResultData
    {
        $missingViewFiles = $this->missingRequiredViewFiles();

        return new DoctorCheckResultData(
            label: 'Theme Knowledge: page templates available',
            passed: $missingViewFiles === [],
            message: $missingViewFiles === [] ? 'All required theme Blade views are present.' : 'Missing theme Blade views: ' . implode(', ', $missingViewFiles) . '.',
            remediation: $missingViewFiles === [] ? null : 'Restore the missing package Blade files before enabling the theme.',
            id: 'legacy.theme.knowledge.blade.views',
        );
    }

    public function screenshotContractCheck(): DoctorCheckResultData
    {
        $missingScreenshotFiles = $this->missingScreenshotFiles();

        return new DoctorCheckResultData(
            label: 'Theme Knowledge: screenshots present',
            passed: $missingScreenshotFiles === [],
            message: $missingScreenshotFiles === [] ? 'Every required screenshot path points at a committed package file.' : 'Missing required screenshots: ' . implode(', ', $missingScreenshotFiles) . '.',
            remediation: $missingScreenshotFiles === [] ? null : 'Update docs/screenshots.json to reference committed screenshots or add the missing media files.',
            id: 'legacy.theme.knowledge.screenshots',
        );
    }

    /** @return list<string> */
    public function missingRequiredViewFiles(): array
    {
        return array_values(collect(self::REQUIRED_VIEW_FILES)
            ->reject(fn (string $relativePath): bool => is_file($this->packagePath($relativePath)))
            ->values()
            ->all());
    }

    /** @return list<string> */
    public function missingScreenshotFiles(): array
    {
        $paths = $this->requiredScreenshotPaths();

        if ($paths === []) {
            return ['docs/screenshots.json'];
        }

        return array_values(collect($paths)
            ->reject(fn (string $relativePath): bool => (($path = $this->shippedScreenshotPath($relativePath)) !== null && is_file($path)))
            ->values()
            ->all());
    }

    /** @return list<string> */
    private function requiredScreenshotPaths(): array
    {
        $contractPath = $this->packagePath('docs/screenshots.json');
        $contract = is_file($contractPath) ? json_decode((string) file_get_contents($contractPath), associative: true) : [];
        $entries = is_array($contract) ? ($contract['entries'] ?? []) : [];

        return array_values(collect(is_array($entries) ? $entries : [])
            ->filter(static fn (mixed $entry): bool => is_array($entry) && ($entry['required'] ?? false) === true)
            ->map(static fn (array $entry): string => (string) ($entry['screenshotPath'] ?? ''))
            ->filter(static fn (string $path): bool => $path !== '')
            ->all());
    }

    private function packagePath(string $relativePath): string
    {
        return dirname(__DIR__, 2) . '/' . ltrim($relativePath, '/');
    }

    /**
     * Screenshot contracts name outputs from the monorepo root
     * (packages/<package>/docs/...). Resolve them against this package's own
     * directory so the check reads the shipped files in the monorepo, the
     * capture mirror and an installed application alike.
     */
    private function shippedScreenshotPath(string $contractPath): ?string
    {
        $prefix = 'packages/' . basename(dirname(__DIR__, 2)) . '/';

        return str_starts_with($contractPath, $prefix)
            ? $this->packagePath(substr($contractPath, strlen($prefix)))
            : null;
    }
}
