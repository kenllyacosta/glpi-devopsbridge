<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge;

use CommonGLPI;
use Glpi\Application\View\TemplateRenderer;
use Profile;
use Session;

final class ProfileTab extends CommonGLPI
{
    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        return $item instanceof Profile && Session::haveRight('profile', READ)
            ? self::createTabEntry(__('DevOps Bridge', 'devopsbridge'), icon: 'ti ti-git-branch') : '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if (!$item instanceof Profile || !$item->can($item->getID(), READ)) {
            return false;
        }
        $profile = new Profile();
        if (!$profile->getFromDB($item->getID())) {
            return false;
        }
        $editable = Session::haveRight('profile', UPDATE);
        $rows = [];
        foreach (Rights::labels() as $name => $label) {
            $rows[] = ['field' => $name, 'label' => $label, 'rights' => [READ => __('Allowed', 'devopsbridge')]];
        }
        ob_start();
        $profile->displayRightsChoiceMatrix($rows, ['canedit' => $editable, 'title' => __('DevOps Bridge', 'devopsbridge')]);
        $matrix = ob_get_clean();
        TemplateRenderer::getInstance()->display('@devopsbridge/profile.html.twig', [
            'profile_id' => $item->getID(), 'target' => Profile::getFormURL(), 'matrix' => $matrix, 'canedit' => $editable,
        ]);
        return true;
    }
}
