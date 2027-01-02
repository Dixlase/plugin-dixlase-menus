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

/**
 * Plugin default permission settings
 *
 * Defines default permissions for each menu/feature.
 * Only when changed in the admin panel, differences are saved to the
 * role_permission_overrides table.
 *
 * Structure follows the same nested format as config/admin/navigation.php.
 * Menu management is an administrator-level operation (matches the
 * navigation `can => admin` gate).
 *
 * Core judges a request by its route name after `admin.` and uses the longest
 * key declared here that the name starts with; a route with no such key falls
 * back to ADMIN and ignores the role settings. So every route in
 * routes/admin.php needs a key: its own name, or a prefix of it such as
 * `menus.items`. The controllers check the same keys
 * (Concerns\AuthorizesMenuActions), and RoutePermissionKeyTest fails when a
 * route has none.
 */

return [
    'permissions' => [
        // Menu management
        'menus' => [
            'children' => [
                'index' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                'create' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                'store' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                'edit' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                'update' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                'destroy' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                'restore' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                // Every menus.items.* route
                'items' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
                // Every menus.link-sources.* route (the pages offered when adding an item)
                'link-sources' => [
                    'access_roles' => MemberRole::ADMIN->value,
                    'view_roles' => MemberRole::ADMIN->value,
                ],
            ],
        ],
    ],
];
