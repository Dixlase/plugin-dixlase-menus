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

namespace Plugins\DixlaseMenus\tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The admin menu screens must keep to what the strict (CSP) Alpine build
 * can evaluate: no arrow functions, no `if`, no several statements in one
 * directive, no DOM property assignment and no bare window helpers (#88).
 */
class AdminStrictAlpineTest extends TestCase
{
    private function view(string $relative): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/resources/views/admin/menus/'.$relative);
    }

    public function test_the_add_item_modal_calls_component_methods(): void
    {
        $edit = $this->view('edit.blade.php');

        $this->assertStringNotContainsString('s => s.hasItems', $edit);
        $this->assertStringNotContainsString('(() => {', $edit);
        $this->assertStringNotContainsString('="if (', $edit);
        $this->assertStringNotContainsString('@click="openModal(', $edit);
        $this->assertStringContainsString('x-for="source in providerSources()"', $edit);
        $this->assertStringContainsString('x-text="addItemParentLabel()"', $edit);
        $this->assertStringContainsString('@click="selectSourceTab(source.type)"', $edit);
        $this->assertStringContainsString('searchSource(source.type, $event)', $edit);
    }

    public function test_the_icon_picker_closes_through_one_call(): void
    {
        $this->assertStringContainsString(
            '@keydown.escape.window="closeIconPicker()"',
            $this->view('partials/icon-picker.blade.php'),
        );
    }

    public function test_the_list_deletes_through_a_registered_component(): void
    {
        $index = $this->view('index.blade.php');

        $this->assertStringContainsString('x-data="menuList"', $index);
        $this->assertStringContainsString('@click="confirmDelete($el)"', $index);
        $this->assertStringNotContainsString('openModal(\'delete-menu-modal\')"', $index);
    }

    public function test_the_create_form_syncs_the_location_select_through_a_method(): void
    {
        $this->assertStringContainsString(
            'x-effect="syncLocationSelect($el)"',
            $this->view('create.blade.php'),
        );
    }
}
