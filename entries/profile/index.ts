/**
 * Entry for the profile screen's admin bar section.
 */
import './index.scss';

import sortableList from './sortableList';

document.querySelectorAll<HTMLElement>('[data-wp-admin-bar-tools-list]').forEach(sortableList);
