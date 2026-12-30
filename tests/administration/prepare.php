<?php

/**
 * @copyright Copyright (C) 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

/*
 * prepare.php PROJECT PACKAGE   lets a project use this checkout, the frontend configuration of its branch, and SQLite
 */

if ($argc !== 3) {
    exit("Use: prepare.php PROJECT PACKAGE\n");
}

[, $project, $package] = $argv;

$change = static function (string $file, callable $change): void {
    $data = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($data));
    file_put_contents($file, json_encode($change($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
};

$change($project . '/composer.json', static function (array $data) use ($package): array {
    $data['repositories'] = [[
        'type' => 'path',
        'url' => $package,
        'options' => ['symlink' => false, 'versions' => ['se7enxweb/design-system-twig' => '6.0.x-dev']],
    ]];

    return $data;
});

$change($project . '/package.json', static function (array $data): array {
    assert(is_array($data['devDependencies']));
    $data['devDependencies']['@ibexa/frontend-config'] = 'https://github.com/se7enxweb/frontend-config#6.x';

    return $data;
});

file_put_contents($project . '/.env.local', implode("\n", [
    'APP_ENV=prod',
    'APP_DEBUG=0',
    'APP_SECRET=' . bin2hex(random_bytes(16)),
    'DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_%kernel.environment%.db"',
    'MESSENGER_TRANSPORT_DSN=sync://',
    'MAILER_DSN=null://null',
    'SEARCH_ENGINE=legacy',
    '',
]));
