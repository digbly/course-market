<?php

namespace App\Support;

use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Menus\Menu;

/**
 * Resolve the editable navigation locations into nested, presentable trees.
 */
class NavigationData
{
    /**
     * Resolve the menu assigned to a location into a nested tree.
     *
     * @return array<int, array<string, mixed>>
     */
    public function menu(string $location = 'primary'): array
    {
        try {
            $locations = (array) Setting::get('nav_location', []);
            $menuId = $locations[$location] ?? null;

            if (! is_string($menuId) || $menuId === '') {
                return [];
            }

            $menu = Menu::withDataItems()->find($menuId);

            if ($menu === null) {
                return [];
            }

            return MenuPresenter::items($menu->items);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function footerMenus(): array
    {
        return [
            'footer_company' => $this->menu('footer_company'),
            'footer_student' => $this->menu('footer_student'),
            'footer_instructor' => $this->menu('footer_instructor'),
            'footer_policy' => $this->menu('footer_policy'),
        ];
    }
}
