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

use App\Enums\MemberRole;
use App\Services\CustomRolePermissionResolver;
use App\Services\PermissionRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Carry saved restrictions on the menu screens over to the new permission keys.
 *
 * config/admin/roles.php used to declare only `menus.index` and `menus.create`.
 * A site that kept the menu screens to a higher role meant all of them, so the
 * keys added since start with the same restriction.
 *
 * Only restrictions are carried. Where the list was opened to a lower role, that
 * role could not save or delete a menu until now, and an update must not start
 * allowing it. A new key that already has a row keeps it.
 */
return new class extends Migration
{
    private const PLUGIN = 'DixlaseMenus';

    /** Old key => the new keys that take over its restriction. */
    private const KEYS = [
        'menus.index' => [
            'menus.edit',
            'menus.update',
            'menus.destroy',
            'menus.restore',
            'menus.items',
            'menus.link-sources',
        ],
        'menus.create' => ['menus.store'],
    ];

    public function up(): void
    {
        $this->carryRoleOverrides();
        $this->carryCustomRoleDenies();
    }

    /**
     * Nothing to undo: a carried row cannot be told apart from one an operator
     * saved, and without the new keys the rows are not read.
     */
    public function down(): void
    {
        //
    }

    private function carryRoleOverrides(): void
    {
        if (! Schema::hasTable('role_permission_overrides')) {
            return;
        }

        $default = MemberRole::ADMIN->value;

        foreach (self::KEYS as $from => $targets) {
            $rows = DB::table('role_permission_overrides')
                ->where('source_type', 'plugin')
                ->where('source_id', self::PLUGIN)
                ->where('menu_key', $from)
                ->get();

            foreach ($rows as $row) {
                $access = max($default, (int) ($row->access_roles ?? $default));
                $view = max($default, (int) ($row->view_roles ?? $default));

                if ($access === $default && $view === $default) {
                    continue;
                }

                foreach ($targets as $target) {
                    DB::table('role_permission_overrides')->insertOrIgnore([
                        'site_id' => $row->site_id,
                        'source_type' => 'plugin',
                        'source_id' => self::PLUGIN,
                        'menu_key' => $target,
                        'access_roles' => $access,
                        'view_roles' => $view,
                        'updated_by' => $row->updated_by,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            foreach ($targets as $target) {
                PermissionRegistry::clearMenuCache($target, self::PLUGIN);
            }
        }
    }

    private function carryCustomRoleDenies(): void
    {
        if (! Schema::hasTable('custom_role_permission_overrides')) {
            return;
        }

        $prefix = 'plugin:'.self::PLUGIN.':';

        foreach (self::KEYS as $from => $targets) {
            $rows = DB::table('custom_role_permission_overrides')
                ->where('permission', $prefix.$from)
                ->where('grant_type', 'deny')
                ->get();

            foreach ($rows as $row) {
                foreach ($targets as $target) {
                    DB::table('custom_role_permission_overrides')->insertOrIgnore([
                        'site_id' => $row->site_id,
                        'custom_role_id' => $row->custom_role_id,
                        'permission' => $prefix.$target,
                        'grant_type' => 'deny',
                        'updated_by' => $row->updated_by,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if (class_exists(CustomRolePermissionResolver::class)) {
                    CustomRolePermissionResolver::forget((int) $row->custom_role_id, (int) $row->site_id);
                }
            }
        }
    }
};
