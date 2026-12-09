<?php

namespace Peppermint\Changelog\Tests;

use Peppermint\Changelog\Services\ChangelogService;

/**
 * Zählt, wie oft Markdown zu HTML gerendert wird.
 */
class ZaehlenderChangelogService extends ChangelogService
{
    /** @var list<string> */
    public array $gerendert = [];

    protected function renderMarkdown(string $markdown): string
    {
        $this->gerendert[] = $markdown;

        return parent::renderMarkdown($markdown);
    }
}
