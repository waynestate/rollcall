<?php

declare(strict_types=1);

namespace Waynestate\Rollcall\Tests;

use PHPUnit\Framework\TestCase;
use Waynestate\Playbook\Playbook;
use Waynestate\Rollcall\Config;
use Waynestate\Rollcall\Factory;
use Waynestate\Rollcall\RollcallException;
use Waynestate\Rollcall\Support\Setting;

require_once __DIR__ . '/fixtures/playbook-stub.php';

/**
 * ROLLCALL_GITLAB_URL is a WSU value: the environment wins, then PLAYBOOK
 * (the stub above stands in for the private package), then null. The GitLab
 * token sits in ENVIRONMENT_ONLY, so it never comes from Playbook.
 */
final class SettingTest extends TestCase
{
    private const KEY = 'ROLLCALL_GITLAB_URL';

    protected function setUp(): void
    {
        putenv(self::KEY);
        unset($_ENV[self::KEY], $_SERVER[self::KEY]);
        Playbook::setValues([]);
    }

    protected function tearDown(): void
    {
        putenv(self::KEY);
        unset($_ENV[self::KEY], $_SERVER[self::KEY]);
        Playbook::setValues([]);
    }

    public function test_the_environment_beats_playbook(): void
    {
        putenv(self::KEY . '=https://env.example.test');
        Playbook::setValues([self::KEY => 'https://playbook.example.test']);

        $this->assertSame('https://env.example.test', Setting::get(self::KEY));
        $this->assertSame('https://env.example.test', Config::fromEnv([])->gitlabUrl);
    }

    public function test_playbook_is_used_when_the_environment_has_none(): void
    {
        Playbook::setValues([self::KEY => 'https://cas.example.test']);

        $this->assertSame('https://cas.example.test', Setting::get(self::KEY));
        $this->assertSame('https://cas.example.test', Config::fromEnv([])->gitlabUrl);
    }

    public function test_an_environment_only_key_never_falls_back_to_playbook(): void
    {
        $key = 'ROLLCALL_GITLAB_TOKEN';
        $this->assertContains($key, Setting::ENVIRONMENT_ONLY);
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
        Playbook::setValues([$key => 'glpat-never-from-playbook']);

        $this->assertNull(Setting::get($key));
    }

    public function test_env_never_asks_playbook(): void
    {
        Playbook::setValues([self::KEY => 'https://playbook.example.test']);

        $this->assertNull(Setting::env(self::KEY));

        putenv(self::KEY . '=https://env.example.test');
        $this->assertSame('https://env.example.test', Setting::env(self::KEY));
    }

    public function test_a_missing_value_keeps_the_fatal_error_with_the_new_hint(): void
    {
        $this->assertNull(Setting::get(self::KEY));

        $factory = new Factory(Config::fromEnv(['ROLLCALL_SOURCE' => 'gitlab']));

        try {
            $factory->repositories();
            $this->fail('A gitlab source without its settings must refuse to start.');
        } catch (RollcallException $e) {
            $this->assertStringContainsString('ROLLCALL_GITLAB_URL', $e->getMessage());
            $this->assertStringContainsString('Set it in the environment, or install waynestate/playbook (see the README).', $e->getMessage());
        }
    }

    public function test_from_env_reads_the_project_allowlist_and_trims_it(): void
    {
        $config = Config::fromEnv(['ROLLCALL_GITLAB_PROJECTS' => ' a/b , c/d ,, e/f ']);

        $this->assertSame(['a/b', 'c/d', 'e/f'], $config->gitlabProjects);
        $this->assertSame([], Config::fromEnv([])->gitlabProjects);
    }

    public function test_the_factory_accepts_projects_without_groups(): void
    {
        $factory = new Factory(Config::fromEnv([
            'ROLLCALL_SOURCE' => 'gitlab',
            'ROLLCALL_GITLAB_URL' => 'https://gitlab.example.test',
            'ROLLCALL_GITLAB_TOKEN' => 'glpat-not-a-real-token',
            'ROLLCALL_GITLAB_PROJECTS' => 'enterprise-apps/creed',
        ]));

        $this->assertInstanceOf(\Waynestate\Rollcall\Source\GitLab\GitLabRepositorySource::class, $factory->repositories());
    }

    public function test_the_factory_still_refuses_when_there_is_neither_groups_nor_projects(): void
    {
        $factory = new Factory(Config::fromEnv(['ROLLCALL_SOURCE' => 'gitlab']));

        try {
            $factory->repositories();
            $this->fail('A gitlab source without groups or projects must refuse to start.');
        } catch (RollcallException $e) {
            $this->assertSame('Set ROLLCALL_GITLAB_URL and ROLLCALL_GITLAB_GROUPS (or ROLLCALL_GITLAB_PROJECTS) to scan GitLab. Set it in the environment, or install waynestate/playbook (see the README).', $e->getMessage());
        }
    }
}
