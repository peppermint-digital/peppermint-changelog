<?php

namespace Peppermint\Changelog\Tests;

use Illuminate\Support\Facades\File;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Peppermint\Changelog\ChangelogServiceProvider;

abstract class TestCase extends Orchestra
{
    protected string $changelogPfad;

    protected function setUp(): void
    {
        $this->changelogPfad = sys_get_temp_dir().'/peppermint-changelog-tests-'.getmypid();

        parent::setUp();

        File::deleteDirectory($this->changelogPfad);
        File::makeDirectory($this->changelogPfad, 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->changelogPfad);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            InertiaServiceProvider::class,
            ChangelogServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('changelog.path', $this->changelogPfad);
        $app['config']->set('changelog.routes.public.middleware', ['web', 'auth']);
        $app['config']->set('changelog.routes.admin.middleware', ['web', 'auth']);
        $app['config']->set('auth.providers.users.model', TestUser::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }

    /**
     * Eine Changelog-Datei mit Frontmatter anlegen.
     *
     * @param  array<string, mixed>  $frontmatter
     */
    protected function changelogDatei(string $slug, array $frontmatter, string $inhalt = "## Neue Features\n\n- Eintrag"): void
    {
        $zeilen = collect($frontmatter)
            ->map(fn ($wert, $schluessel) => $schluessel.': '.(is_bool($wert) ? ($wert ? 'true' : 'false') : '"'.$wert.'"'))
            ->implode("\n");

        File::put($this->changelogPfad.'/'.$slug.'.md', "---\n{$zeilen}\n---\n\n{$inhalt}\n");
    }
}
