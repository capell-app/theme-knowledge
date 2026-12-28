<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Actions;

use Capell\FoundationTheme\Contracts\InstallsThemeDemo;
use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageInstaller;
use Capell\ThemeKnowledge\Support\Demo\KnowledgeDemoContent;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

final class InstallKnowledgeThemeDemoAction implements InstallsThemeDemo
{
    use AsFake;
    use AsObject;

    public function handle(ThemeDemoInstallData $data): int
    {
        $result = ThemeDemoPageInstaller::run($data, 'knowledge', 'Knowledge', new KnowledgeDemoContent);

        SeedKnowledgeDemoSectionsAction::run($data);

        return $result;
    }
}
