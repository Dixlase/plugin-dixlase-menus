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
 * <x-form-button> takes its Alpine :disabled condition as the xDisabled
 * prop. xBind:disabled is not a prop, so the condition was dropped and the
 * add buttons in the add item modal were never disabled (#91).
 */
class AddItemButtonsDisabledTest extends TestCase
{
    public function test_the_add_buttons_pass_their_condition_as_x_disabled(): void
    {
        $edit = (string) file_get_contents(dirname(__DIR__, 2).'/resources/views/admin/menus/edit.blade.php');

        $this->assertStringNotContainsString('xBind:disabled', $edit);
        $this->assertStringContainsString('xDisabled="!customUrl.label || !customUrl.url"', $edit);
        $this->assertStringContainsString('xDisabled="!menuGroupLabel"', $edit);
        $this->assertStringContainsString('xDisabled="!selectedItems[source.type] || selectedItems[source.type].size === 0"', $edit);
    }
}
