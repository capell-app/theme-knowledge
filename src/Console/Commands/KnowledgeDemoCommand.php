<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Console\Commands;

use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\InteractsWithThemeDemoProfile;
use Capell\ThemeKnowledge\Actions\InstallKnowledgeThemeDemoAction;
use Illuminate\Console\Command;

final class KnowledgeDemoCommand extends Command
{
    use InteractsWithThemeDemoProfile;

    protected $signature = 'capell:theme-knowledge-demo {--url=} {--languages=} {--sites=} {--force} {--profile=}';

    protected $description = 'Install Knowledge theme demo content.';

    public function handle(): int
    {
        $data = new ThemeDemoInstallData(
            siteNames: $this->parseCsvOption('sites'),
            languageCodes: $this->parseCsvOption('languages'),
            baseUrl: $this->resolveBaseUrl(),
            force: (bool) $this->option('force'),
            profile: $this->profileOption(),
        );
        $result = InstallKnowledgeThemeDemoAction::run($data);

        $this->tellWhatWasKept($data->kept);

        return $result;
    }

    /** @return array<int, string> */
    private function parseCsvOption(string $option): array
    {
        $value = $this->option($option);

        if (is_array($value)) {
            return array_values(array_filter(array_map(static fn (mixed $item): string => is_scalar($item) ? trim((string) $item) : '', $value), static fn (string $item): bool => $item !== ''));
        }

        if (! is_string($value) || $value === '') {
            return [];
        }

        return array_values(array_filter(array_map(trim(...), explode(',', $value)), static fn (string $item): bool => $item !== ''));
    }

    private function resolveBaseUrl(): string
    {
        $url = $this->option('url');

        if (is_string($url) && $url !== '') {
            return $url;
        }

        $configuredUrl = config('app.url');

        return is_string($configuredUrl) ? $configuredUrl : '';
    }
}
