/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { Alert } from '../../src/bundle/Resources/public/ts/components/alert';
import Badge from '../../src/bundle/Resources/public/ts/components/badge';
import Chip from '../../src/bundle/Resources/public/ts/components/chip';
import { DropdownMultiInput, DropdownSingleInput } from '../../src/bundle/Resources/public/ts/components/dropdown';
import { InputTextInput } from '../../src/bundle/Resources/public/ts/components/input_text';
import { ToggleButtonInput } from '../../src/bundle/Resources/public/ts/components/toggle_button';
import { clearInstance, getInstance, hasInstance, setInstance } from '../../src/bundle/Resources/public/ts/helpers/object.instances';

/** What the scripts of a project use, for the code that runs inside the pages. */
const api = {
    Alert,
    Badge,
    Chip,
    DropdownMultiInput,
    DropdownSingleInput,
    InputTextInput,
    ToggleButtonInput,
    clearInstance,
    getInstance,
    hasInstance,
    setInstance,
};

export type Api = typeof api;

Object.assign(window, { api });
