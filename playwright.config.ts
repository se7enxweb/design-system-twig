/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: 'tests/browser',
    outputDir: 'var/browser/results',
    globalSetup: './tests/browser/build.ts',
    forbidOnly: true,
    workers: 1,
    reporter: 'line',
    use: { browserName: 'chromium', viewport: { width: 1000, height: 700 } },
});
