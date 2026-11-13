/**
 * Entry for the admin bar overflow menu.
 */
import './index.scss';

import adminBarOverflow from './adminBarOverflow';

const adminBar = document.getElementById('wpadminbar');

if (adminBar) {
  adminBarOverflow(adminBar);
}
