<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Peppermint\Changelog\Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
