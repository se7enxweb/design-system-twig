<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\DesignSystemTwig\Dropdown;

use Ibexa\DesignSystemTwig\Dropdown\ItemTree;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class ItemTreeTest extends TestCase
{
    public function testTree(): void
    {
        $tree = new ItemTree([
            ['id' => 1, 'label' => 'One'],
            ['label' => 'Empty', 'items' => []],
            ['id' => 'group', 'label' => 'Outer', 'items' => [
                ['label' => 'Inner', 'items' => [['id' => '2', 'label' => 'Two']]],
                ['id' => '3', 'label' => 'Three'],
            ]],
        ]);
        $two = ['id' => '2', 'label' => 'Two'];
        $three = ['id' => '3', 'label' => 'Three'];

        self::assertSame([['id' => '1', 'label' => 'One'], $two, $three], $tree->getFlatItems());
        self::assertSame([
            ['id' => '1', 'label' => 'One'],
            ['label' => 'Outer', 'items' => [$two, $three]],
        ], $tree->getSourceEntries());
        self::assertSame(['id' => 'group', 'label' => 'Outer'], array_diff_key($tree->getEntries()[1], ['items' => true]));
    }

    /**
     * @param array<mixed> $entries
     */
    #[DataProvider('provideInvalidEntries')]
    public function testInvalidEntries(array $entries, string $message): void
    {
        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage($message);

        new ItemTree($entries);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function provideInvalidEntries(): iterable
    {
        yield 'no array' => [[['id' => 1, 'label' => 'One'], 'two'], '"items[1]"'];
        yield 'no label' => [[['id' => 1]], '"items[0]" needs a "label"'];
        yield 'no id' => [[['label' => 'Group', 'items' => [['label' => 'One']]]], '"items[0].items[0]" needs a "id"'];
        yield 'same item ids' => [
            [['id' => 1, 'label' => 'One'], ['label' => 'Group', 'items' => [['id' => '1', 'label' => 'One']]]],
            'The id "1" of the dropdown entry "items[1].items[0]" is used twice.',
        ];
        yield 'same group ids' => [
            [['id' => 'a', 'label' => 'A', 'items' => []], ['id' => 'a', 'label' => 'B', 'items' => []]],
            'The id "a"',
        ];
    }
}
