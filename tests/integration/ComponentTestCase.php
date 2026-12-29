<?php

/**
 * @copyright Copyright (C) 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig;

use Ibexa\Tests\Integration\DesignSystemTwig\Kernel\TestKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;
use Twig\Error\RuntimeError;

abstract class ComponentTestCase extends TestCase
{
    private static ?TestKernel $kernel = null;

    public static function tearDownAfterClass(): void
    {
        self::$kernel?->shutdown();
        self::$kernel = null;
    }

    protected static function createKernel(): TestKernel
    {
        return new TestKernel();
    }

    /**
     * @param array<string, mixed> $context
     */
    final protected static function renderHtml(string $template, array $context = []): string
    {
        if (self::$kernel === null) {
            self::$kernel = static::createKernel();
            self::$kernel->boot();
        }

        $twig = self::$kernel->getContainer()->get('test.service_container')->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return trim($twig->createTemplate($template)->render($context));
    }

    /**
     * Gives the elements that stand on the top level of the output.
     *
     * @param array<string, mixed> $context
     */
    final protected static function render(string $template, array $context = []): Crawler
    {
        return (new Crawler('<!DOCTYPE html><html><body>' . self::renderHtml($template, $context) . '</body></html>'))
            ->filter('body')
            ->children(':not(script)');
    }

    /**
     * @param class-string<\Throwable> $exceptionClass
     */
    final protected static function assertRenderingFails(string $exceptionClass, string $template): void
    {
        try {
            self::renderHtml($template);
        } catch (\Throwable $exception) {
            $cause = $exception instanceof RuntimeError ? $exception->getPrevious() ?? $exception : $exception;
            self::assertInstanceOf($exceptionClass, $cause);

            return;
        }

        self::fail('No exception was thrown.');
    }

    final protected static function assertClasses(string $expected, Crawler $element): void
    {
        self::assertSame($expected, preg_replace('/\s+/', ' ', trim((string)$element->attr('class'))));
    }
}
