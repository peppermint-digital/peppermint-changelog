<?php

use Peppermint\Changelog\Models\ChangelogRead;
use Peppermint\Changelog\Services\ChangelogService;
use Peppermint\Changelog\Tests\TestUser;
use Peppermint\Changelog\Tests\ZaehlenderChangelogService;

/**
 * Liste, Filter und Sortierung arbeiten nur auf dem Frontmatter; gerendert
 * wird erst der Eintrag, der ausgegeben wird (Bug #1723).
 */
function zaehlenderService(): ZaehlenderChangelogService
{
    $service = new ZaehlenderChangelogService;
    app()->instance(ChangelogService::class, $service);

    return $service;
}

function testNutzer(string $erstellt = '2020-01-01'): TestUser
{
    return TestUser::create([
        'name' => 'Test',
        'email' => uniqid().'@example.test',
        'password' => 'geheim',
        'created_at' => $erstellt,
    ]);
}

beforeEach(function () {
    $this->changelogDatei('v1-0-0', ['version' => '1.0.0', 'title' => 'Eins', 'published_at' => '2026-01-01', 'show_modal' => true], '# Eins');
    $this->changelogDatei('v1-1-0', ['version' => '1.1.0', 'title' => 'Zwei', 'published_at' => '2026-02-01', 'show_modal' => true], '# Zwei');
    $this->changelogDatei('v1-2-0', ['version' => '1.2.0', 'title' => 'Drei', 'published_at' => '2026-03-01', 'show_modal' => true], '# Drei');
    $this->changelogDatei('v1-3-0', ['version' => '1.3.0', 'title' => 'Vier', 'published_at' => '2026-04-01', 'show_modal' => false], '# Vier');
    $this->changelogDatei('v1-4-0', ['version' => '1.4.0', 'title' => 'Inaktiv', 'published_at' => '2026-05-01', 'show_modal' => true, 'is_active' => false], '# Inaktiv');
    $this->changelogDatei('v9-0-0', ['version' => '9.0.0', 'title' => 'Zukunft', 'published_at' => '2099-01-01', 'show_modal' => true], '# Zukunft');
});

it('liefert Listen ohne html_content und rendert dafuer nichts', function () {
    $service = zaehlenderService();

    $alle = $service->all();
    $veroeffentlicht = $service->published();
    $fuerNutzer = $service->publishedFor(testNutzer('2026-02-01'));

    expect($alle->pluck('version')->all())->toBe(['9.0.0', '1.4.0', '1.3.0', '1.2.0', '1.1.0', '1.0.0'])
        ->and($veroeffentlicht->pluck('version')->all())->toBe(['1.3.0', '1.2.0', '1.1.0', '1.0.0'])
        ->and($fuerNutzer->pluck('version')->all())->toBe(['1.3.0', '1.2.0', '1.1.0'])
        ->and($alle->first())->not->toHaveKey('html_content')
        ->and($alle->first()['content'])->toBe('# Zukunft')
        ->and($service->gerendert)->toBe([]);
});

it('rendert beim Modal-Pfad genau den einen Eintrag, der angezeigt wird', function () {
    $service = zaehlenderService();
    $nutzer = testNutzer();

    ChangelogRead::create(['changelog_slug' => 'v1-2-0', 'user_id' => $nutzer->id, 'modal_dismissed' => true, 'read_at' => now()]);

    $modal = $service->getPendingModalChangelog($nutzer);

    expect($modal['slug'])->toBe('v1-1-0')
        ->and($modal['html_content'])->toContain('<h1>Zwei</h1>')
        ->and($service->gerendert)->toBe(['# Zwei']);
});

it('rendert nichts, wenn kein Modal ansteht', function () {
    $service = zaehlenderService();
    $nutzer = testNutzer();

    foreach (['v1-0-0', 'v1-1-0', 'v1-2-0'] as $slug) {
        ChangelogRead::create(['changelog_slug' => $slug, 'user_id' => $nutzer->id, 'modal_dismissed' => true, 'read_at' => now()]);
    }

    expect($service->getPendingModalChangelog($nutzer))->toBeNull()
        ->and($service->gerendert)->toBe([]);
});

it('liefert bei find() weiter das gerenderte html_content', function () {
    $service = zaehlenderService();

    expect($service->find('v1-1-0')['html_content'])->toContain('<h1>Zwei</h1>')
        ->and($service->gerendert)->toBe(['# Zwei']);
});

it('ergaenzt einen Listeneintrag mit withHtml() um sein html_content', function () {
    $service = zaehlenderService();

    $eintrag = $service->withHtml($service->published()->first());

    expect($eintrag['slug'])->toBe('v1-3-0')
        ->and($eintrag['html_content'])->toContain('<h1>Vier</h1>');
});

it('zeigt auf der Index-Seite weiter je Eintrag die Vorschau', function () {
    $service = zaehlenderService();

    $antwort = $this->actingAs(testNutzer('2026-02-01'))
        ->get('/changelogs', ['X-Inertia' => 'true'])
        ->assertOk();

    $eintraege = $antwort->json('props.changelogs');

    expect(collect($eintraege)->pluck('slug')->all())->toBe(['v1-3-0', 'v1-2-0', 'v1-1-0'])
        ->and(collect($eintraege)->pluck('html_content')->all())->toBe([
            "<h1>Vier</h1>\n",
            "<h1>Drei</h1>\n",
            "<h1>Zwei</h1>\n",
        ])
        ->and($service->gerendert)->toBe(['# Vier', '# Drei', '# Zwei']);
});

it('zeigt auf der Detailseite das gerenderte html_content', function () {
    zaehlenderService();

    $this->actingAs(testNutzer())
        ->get('/changelogs/v1-1-0', ['X-Inertia' => 'true'])
        ->assertOk()
        ->assertJsonPath('props.changelog.html_content', "<h1>Zwei</h1>\n");
});
