<?php

/**
 * @copyright Copyright (C) 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

/*
 * Renders the pages for the browser tests into var/browser.
 */

use Ibexa\Tests\Integration\DesignSystemTwig\Kernel\TestKernel;
use Twig\Environment;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$target = dirname(__DIR__, 2) . '/var/browser';
if (!is_dir($target)) {
    mkdir($target, recursive: true);
}

$kernel = new TestKernel();
$kernel->boot();
$twig = $kernel->getContainer()->get('test.service_container')->get('twig');
assert($twig instanceof Environment);

foreach (glob(__DIR__ . '/pages/*.html.twig') as $file) {
    // The Encore scripts of the test build do not exist; the tests load their own
    $html = preg_replace('#<script src="/build/.*?</script>#', '', $twig->createTemplate(file_get_contents($file))->render());
    $page = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Test</title><style>'
        . file_get_contents(__DIR__ . '/page.css') . '</style></head><body>' . $html . '</body></html>';

    file_put_contents($target . '/' . basename($file, '.twig'), $page);
}
