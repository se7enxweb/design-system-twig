<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

/*
 * Started in the root folder of a project: lets it use this checkout, the frontend configuration of its branch, a
 * checkout of ibexa-admin-ui-extra if there is one, and SQLite.
 */

$change = static function (string $file, callable $change): void {
    // Objects, not arrays: an empty object must stay one
    $data = json_decode((string)file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
    $change($data);
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
};

$change('composer.json', static function (stdClass $data): void {
    $data->repositories = [[
        'type' => 'path',
        'url' => dirname(__DIR__, 2),
        'options' => ['symlink' => false, 'versions' => ['se7enxweb/design-system-twig' => '6.0.x-dev']],
    ]];

    if (is_dir('../admin-ui-extra')) {
        $data->repositories[] = [
            'type' => 'path',
            'url' => '../admin-ui-extra',
            'options' => ['symlink' => false, 'versions' => ['se7enxweb/ibexa-admin-ui-extra' => '3.0.1']],
        ];
    }
});

$change('package.json', static function (stdClass $data): void {
    assert($data->devDependencies instanceof stdClass);
    $data->devDependencies->{'@ibexa/frontend-config'} = 'https://github.com/se7enxweb/frontend-config#6.x';
});

file_put_contents('.env.local', implode("\n", [
    'APP_ENV=prod',
    'APP_DEBUG=0',
    'APP_SECRET=' . bin2hex(random_bytes(16)),
    'DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_%kernel.environment%.db"',
    'MESSENGER_TRANSPORT_DSN=sync://',
    'MAILER_DSN=null://null',
    'SEARCH_ENGINE=legacy',
    '',
]));
