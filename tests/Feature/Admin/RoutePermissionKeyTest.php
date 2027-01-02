<?php

/**
 * This file is part of Dixlase Menus.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase Menus is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Plugins\DixlaseMenus\Tests\Feature\Admin;

use App\Enums\MemberRole;
use App\Http\Middleware\EnsurePluginAdminAccess;
use App\Models\Member;
use App\Models\RolePermissionOverride;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Plugins\DixlaseMenus\App\Http\Controllers\Admin\AdminMenuController;
use Plugins\DixlaseMenus\App\Http\Controllers\Admin\AdminMenuItemController;
use Plugins\DixlaseMenus\App\Http\Controllers\Admin\AdminMenuLinkSourceController;
use Plugins\DixlaseMenus\App\Models\Menu;
use Plugins\DixlaseMenus\App\Models\MenuItem;
use Plugins\DixlaseMenus\App\Providers\DixlaseMenusServiceProvider;
use Tests\TestCase;

/**
 * The role settings reach every menu admin route.
 *
 * config/admin/roles.php used to declare only the list and create screens; the
 * other routes fell back to ADMIN whatever the role settings said.
 */
class RoutePermissionKeyTest extends TestCase
{
    use RefreshDatabase;

    private const PLUGIN = 'DixlaseMenus';

    private const ROUTE_PREFIX = 'dixlase-menus::admin.';

    private const MIGRATION = '/database/migrations/0001_01_01_000004_carry_role_overrides_to_new_menu_keys.php';

    private Member $admin;

    private Menu $menu;

    private MenuItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $_ENV['INSTALLED'] = 'true';
        $_SERVER['INSTALLED'] = 'true';

        // This test flushes the cache; never let that reach a shared store.
        config(['cache.default' => 'array']);

        $rawKey = random_bytes(32);
        config(['app.key' => 'base64:'.base64_encode($rawKey), 'app.cipher' => 'AES-256-CBC']);
        $this->app->instance('encrypter', new \Illuminate\Encryption\Encrypter($rawKey, 'AES-256-CBC'));

        Artisan::call('migrate', [
            '--path' => 'plugins/DixlaseMenus/database/migrations',
            '--realpath' => false,
        ]);
        $this->app->register(DixlaseMenusServiceProvider::class);

        $this->admin = Member::factory()->create(['role' => MemberRole::ADMIN]);
        $this->menu = Menu::create([
            'name' => 'Main',
            'slug' => 'main',
            'lang' => 'en',
            'location' => 'header',
            'placement_type' => 'manual',
        ]);
        $this->item = MenuItem::create([
            'menu_id' => $this->menu->id,
            'title' => 'Home',
            'url' => '/',
            'source_type' => 'custom_url',
        ]);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        $_ENV['INSTALLED'] = 'false';
        $_SERVER['INSTALLED'] = 'false';
        Cache::flush();

        parent::tearDown();
    }

    public function test_every_admin_route_has_a_declared_key(): void
    {
        $declared = array_keys(PermissionRegistry::getAllPluginPermissionsFlat(self::PLUGIN));

        foreach ($this->menuRoutes() as $path => $route) {
            $covering = array_filter(
                $declared,
                fn (string $key) => $path === $key || str_starts_with($path, $key.'.'),
            );

            $this->assertNotEmpty($covering, "config/admin/roles.php declares no key for the route {$path}.");
        }
    }

    public function test_each_controller_action_checks_the_key_declared_for_its_route(): void
    {
        foreach ($this->menuRoutes(['web', 'auth:member']) as $path => $route) {
            $key = $this->declaredKeyFor($path);

            // Everything but this route's own key is closed to ADMIN, so the
            // route only passes when the controller asks about that key.
            $this->restrict(array_diff($this->declaredKeys(), [$key]));
            $this->assertNotSame(403, $this->send($route), "{$path} is not judged by {$key}.");

            $this->restrict([$key]);
            $this->assertSame(403, $this->send($route), "The controller let an ADMIN through on {$path}.");
        }
    }

    public function test_the_route_check_applies_a_restriction_to_every_route(): void
    {
        if (! method_exists(PermissionRegistry::class, 'resolvePluginDefinitionKey')) {
            $this->markTestSkipped('Core before 0.3.14 does not find an override saved under a shorter key.');
        }

        $routes = $this->menuRoutes(['web', 'auth:member', EnsurePluginAdminAccess::class.':'.self::PLUGIN], false);
        $this->restrict($this->declaredKeys());

        foreach ($routes as $path => $route) {
            $this->assertSame(403, $this->send($route), "Core's route check let an ADMIN through on {$path}.");
        }
    }

    public function test_an_admin_can_use_every_route_with_the_default_settings(): void
    {
        $routes = $this->menuRoutes(['web', 'auth:member', EnsurePluginAdminAccess::class.':'.self::PLUGIN]);

        foreach ($routes as $path => $route) {
            $status = $this->send($route);

            $this->assertNotSame(403, $status, "An ADMIN was refused on {$path} with the default settings.");
            $this->assertLessThan(500, $status, "{$path} failed with {$status}.");
        }
    }

    public function test_an_editor_is_refused_everywhere_with_the_default_settings(): void
    {
        $editor = Member::factory()->create(['role' => MemberRole::EDITOR]);

        foreach ($this->menuRoutes(['web', 'auth:member']) as $path => $route) {
            $this->assertSame(403, $this->send($route, $editor), "An EDITOR was let through on {$path}.");
        }
    }

    public function test_the_role_settings_screen_has_a_label_for_every_key_outside_the_navigation(): void
    {
        $navigation = require dirname(__DIR__, 3).'/config/admin/navigation.php';

        foreach ($this->declaredKeys() as $key) {
            $name = substr($key, strlen('menus.'));
            if (isset($navigation['menus']['children'][$name])) {
                continue;
            }

            foreach (['en', 'ja'] as $locale) {
                $this->assertTrue(
                    app('translator')->hasForLocale('menus-plugin::permissions.'.$name, $locale),
                    "No {$locale} label for {$key}.",
                );
            }
        }
    }

    public function test_the_migration_carries_a_restriction_to_the_new_keys(): void
    {
        $super = MemberRole::SUPER_ADMIN->value;
        $this->override('menus.index', $super, $super);
        // A row the operator already saved under a new key stays as it is.
        $this->override('menus.destroy', MemberRole::ADMIN->value, MemberRole::ADMIN->value);

        $this->runMigration();

        $rows = $this->overrides();
        foreach (['menus.edit', 'menus.update', 'menus.restore', 'menus.items', 'menus.link-sources'] as $key) {
            $this->assertSame([$super, $super], $rows[$key] ?? null, $key);
        }
        $this->assertSame([MemberRole::ADMIN->value, MemberRole::ADMIN->value], $rows['menus.destroy']);
        $this->assertArrayNotHasKey('menus.store', $rows, 'menus.store follows menus.create, which has no row.');
    }

    public function test_the_migration_carries_the_create_restriction_to_saving_a_new_menu(): void
    {
        $super = MemberRole::SUPER_ADMIN->value;
        $this->override('menus.create', $super, MemberRole::ADMIN->value);

        $this->runMigration();

        $this->assertSame([
            'menus.create' => [$super, MemberRole::ADMIN->value],
            'menus.store' => [$super, MemberRole::ADMIN->value],
        ], $this->overrides());
    }

    public function test_the_migration_does_not_widen_access(): void
    {
        $editor = MemberRole::EDITOR->value;
        $this->override('menus.index', $editor, $editor);

        $this->runMigration();

        $this->assertSame(['menus.index' => [$editor, $editor]], $this->overrides());
    }

    public function test_the_migration_carries_custom_role_denies_but_not_grants(): void
    {
        $denied = $this->customRole('denied');
        $granted = $this->customRole('granted');
        $this->customOverride($denied, 'menus.index', 'deny');
        $this->customOverride($granted, 'menus.index', 'grant');

        $this->runMigration();

        $rows = fn (int $role, string $type) => DB::table('custom_role_permission_overrides')
            ->where('custom_role_id', $role)
            ->where('grant_type', $type)
            ->count();
        // The list itself and the six keys that follow it.
        $this->assertSame(7, $rows($denied, 'deny'));
        $this->assertSame(1, $rows($granted, 'grant'));
        $this->assertSame(0, $rows($granted, 'deny'));
    }

    /**
     * Register routes/admin.php behind the given middleware.
     *
     * @param  list<string>  $middleware
     * @param  bool  $controllerCheck  false leaves only the given middleware
     * @return array<string, Route> Route name after `admin.` => route
     */
    private function menuRoutes(array $middleware = ['web', 'auth:member'], bool $controllerCheck = true): array
    {
        $router = app('router');
        $router->group(
            ['prefix' => (string) config('admin.admin_url', 'admin'), 'middleware' => $middleware],
            fn () => include dirname(__DIR__, 3).'/routes/admin.php',
        );
        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();

        $controllers = [
            AdminMenuController::class,
            AdminMenuItemController::class,
            AdminMenuLinkSourceController::class,
        ];
        $routes = [];
        foreach ($router->getRoutes() as $route) {
            if (! in_array($route->getControllerClass(), $controllers, true)) {
                continue;
            }
            $this->assertStringStartsWith(self::ROUTE_PREFIX, (string) $route->getName(), $route->uri());

            if (! $controllerCheck) {
                $route->uses(fn () => response('passed'));
            }
            $routes[substr((string) $route->getName(), strlen(self::ROUTE_PREFIX))] = $route;
        }
        $this->assertGreaterThanOrEqual(19, count($routes));

        return $routes;
    }

    private function send(Route $route, ?Member $member = null): int
    {
        // Each request starts from the same rows, whatever the last one did.
        DB::beginTransaction();

        try {
            $isItem = str_contains((string) $route->getName(), '.menus.items.');
            $uri = strtr($route->uri(), [
                '{menuId}' => (string) $this->menu->id,
                '{parentId}' => (string) $this->item->id,
                '{id}' => (string) ($isItem ? $this->item->id : $this->menu->id),
                '{sourceType}' => 'custom_url',
            ]);

            return $this->actingAs($member ?? $this->admin, 'member')
                ->call($route->methods()[0], '/'.ltrim($uri, '/'))
                ->status();
        } finally {
            DB::rollBack();
        }
    }

    /**
     * @return list<string>
     */
    private function declaredKeys(): array
    {
        return array_keys(PermissionRegistry::getAllPluginPermissionsFlat(self::PLUGIN));
    }

    private function declaredKeyFor(string $path): string
    {
        foreach ($this->declaredKeys() as $key) {
            if ($path === $key || str_starts_with($path, $key.'.')) {
                return $key;
            }
        }

        $this->fail("No declared key for {$path}.");
    }

    /**
     * Close exactly these keys to everyone below SUPER_ADMIN.
     *
     * @param  array<string>  $keys
     */
    private function restrict(array $keys): void
    {
        DB::table('role_permission_overrides')->delete();
        foreach ($keys as $key) {
            $this->override($key, MemberRole::SUPER_ADMIN->value, MemberRole::SUPER_ADMIN->value);
        }
        Cache::flush();
    }

    private function override(string $key, int $access, int $view): void
    {
        RolePermissionOverride::create([
            'source_type' => RolePermissionOverride::SOURCE_PLUGIN,
            'source_id' => self::PLUGIN,
            'menu_key' => $key,
            'access_roles' => $access,
            'view_roles' => $view,
        ]);
    }

    /**
     * @return array<string, array{0: int, 1: int}>
     */
    private function overrides(): array
    {
        return DB::table('role_permission_overrides')
            ->where('source_id', self::PLUGIN)
            ->orderBy('menu_key')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->menu_key => [(int) $row->access_roles, (int) $row->view_roles]])
            ->all();
    }

    private function customRole(string $slug): int
    {
        return \App\Models\CustomRole::create([
            'name' => ['en' => $slug],
            'slug' => $slug,
            'base_role' => MemberRole::ADMIN,
            'is_active' => true,
        ])->id;
    }

    private function customOverride(int $role, string $key, string $type): void
    {
        \App\Models\CustomRolePermissionOverride::create([
            'custom_role_id' => $role,
            'permission' => 'plugin:'.self::PLUGIN.':'.$key,
            'grant_type' => $type,
        ]);
    }

    private function runMigration(): void
    {
        (require dirname(__DIR__, 3).self::MIGRATION)->up();
    }
}
