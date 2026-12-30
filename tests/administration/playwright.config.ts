/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { defineConfig } from '@playwright/test';

/** Checks a complete administration interface, which has to run at BASE_URL. */
export default defineConfig({
    testDir: '.',
    outputDir: '../../var/administration/results',
    forbidOnly: true,
    workers: 1,
    timeout: 120000,
    reporter: 'list',
    use: {
        baseURL: process.env['BASE_URL'] ?? 'http://127.0.0.1:8000',
        browserName: 'chromium',
        viewport: { width: 1440, height: 1000 },
        screenshot: 'only-on-failure',
    },
});
