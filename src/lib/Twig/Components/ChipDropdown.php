<?php

/**
 * @copyright Copyright (C) 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\DesignSystemTwig\Twig\Components;

use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

/**
 * A small dropdown for toolbars. It never has a search field.
 */
#[AsTwigComponent('ibexa:chip_dropdown')]
final class ChipDropdown extends AbstractSingleDropdown
{
    public string $label;

    public string $icon;

    #[ExposeInTemplate('is_search_visible')]
    public function isSearchVisible(): bool
    {
        return false;
    }

    protected function defineProperties(OptionsResolver $resolver): void
    {
        parent::defineProperties($resolver);

        $resolver->define('label')->default('')->allowedTypes('string');
        $resolver->define('icon')->default('')->allowedTypes('string');
    }
}
