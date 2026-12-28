<?php

namespace Modules\Lms\Tests;

use Digbly\Core\Support\SettingsRegistry;
use Digbly\Core\Support\ThemeSettingsRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase as BaseTestCase;

/**
 * Shared base test case for module feature tests. The application test case
 * boots the host application (including the LMS module routes and providers).
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        SettingsRegistry::flush();
        ThemeSettingsRegistry::flush();

        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        SettingsRegistry::flush();
        ThemeSettingsRegistry::flush();
    }
}
