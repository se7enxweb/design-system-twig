/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { build } from 'esbuild';

/** Builds the scripts that the pages load. */
export default async (): Promise<void> => {
    await build({
        entryPoints: {
            init: 'src/bundle/Resources/public/ts/init_components.ts',
            accordion: 'src/bundle/Resources/public/ts/entries/accordion.ts',
            expander: 'src/bundle/Resources/public/ts/entries/expander.ts',
            api: 'tests/browser/api.ts',
        },
        bundle: true,
        define: { 'process.env.NODE_ENV': '"production"' },
        format: 'iife',
        outdir: 'var/browser',
        target: 'es2020',
    });
};
