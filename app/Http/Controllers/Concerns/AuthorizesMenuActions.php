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

namespace Plugins\DixlaseMenus\App\Http\Controllers\Concerns;

use App\Helpers\AdminHelper;
use Closure;
use Illuminate\Http\Request;

/**
 * Checks the role settings before every action of a menu admin controller.
 *
 * Core's route check finds the permission key from the route name. This one
 * names the key for each action, so the role settings still apply when a route
 * is renamed, and on core releases before 0.3.14, which do not find an override
 * saved under a shorter key than the route name (`menus.items`).
 *
 * It runs as controller middleware so that it answers before a form request
 * validates the input.
 */
trait AuthorizesMenuActions
{
    /**
     * @param  array<string, string>  $keys  Controller method => key in
     *                                       config/admin/roles.php. A method
     *                                       that is not listed is refused.
     */
    protected function authorizeMenuActions(array $keys): void
    {
        $this->middleware(function (Request $request, Closure $next) use ($keys) {
            $key = $keys[$request->route()->getActionMethod()] ?? null;

            // The plugin's directory name, which is what PermissionRegistry
            // takes, not the slug from plugin.json. Reads and writes are told
            // apart the same way as in core's EnsurePluginAdminAccess.
            $permitted = $key !== null && ($request->isMethodSafe()
                ? AdminHelper::canAccessPluginMenu('DixlaseMenus', $key)
                : AdminHelper::canEditPluginMenu('DixlaseMenus', $key));

            abort_unless($permitted, 403, __('http/middleware/ensure_plugin_admin_access.no_access_permission'));

            return $next($request);
        });
    }
}
