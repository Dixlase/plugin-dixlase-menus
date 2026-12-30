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
 * The menu items live in menuEditor, outside #menu-form. A hidden field in
 * the form mirrors them so core's unsaved-changes guard notices an item
 * change (#90).
 */
class MenuEditUnsavedItemsTest extends TestCase
{
    public function test_the_menu_form_mirrors_the_items_for_the_unsaved_changes_guard(): void
    {
        $root = dirname(__DIR__, 2);
        $edit = (string) file_get_contents($root.'/resources/views/admin/menus/edit.blade.php');
        $editor = (string) file_get_contents($root.'/resources/src/admin/js/menu-editor.js');

        $form = strstr($edit, '<form id="menu-form"');
        $this->assertNotFalse($form);
        $form = strstr($form, '</form>', true);

        $this->assertStringContainsString('<input type="hidden" name="items_snapshot" :value="itemsSnapshot()">', $form);
        $this->assertStringContainsString('itemsSnapshot() {', $editor);
    }
}
