/**
 * Folds left-hand admin bar items that don't fit into a "More" dropdown.
 *
 * Without this, the right-hand group wraps onto a second row. Items are
 * measured and moved rather than hidden by breakpoint so whatever plugins
 * add to the bar is handled automatically.
 *
 * @param bar The `#wpadminbar` element.
 */

// Leading items (WP logo, site name) always stay in the bar.
const MIN_VISIBLE = 2;

// Core swaps to its own mobile bar below this width.
const DESKTOP_QUERY = '(min-width: 783px)';

export default function adminBarOverflow(bar: HTMLElement): () => void {
  const primary = bar.querySelector<HTMLElement>('#wp-admin-bar-root-default');
  const secondary = bar.querySelector<HTMLElement>('#wp-admin-bar-top-secondary');

  if (!primary || !secondary) {
    return () => {};
  }

  const items = Array.from(primary.children) as HTMLElement[];

  const more = document.createElement('li');
  more.id = 'wp-admin-bar-tools-more';
  more.className = 'menupop wp-admin-bar-tools-more';
  more.hidden = true;
  more.innerHTML = `
    <a class="ab-item" href="#" role="button" aria-haspopup="true" aria-expanded="false" aria-controls="wp-admin-bar-tools-more-menu">
      <span aria-hidden="true">&hellip;</span>
      <span class="screen-reader-text">More admin bar items</span>
    </a>
    <div class="ab-sub-wrapper"><ul id="wp-admin-bar-tools-more-menu" class="ab-submenu"></ul></div>
  `;
  primary.append(more);

  const toggle = more.querySelector<HTMLAnchorElement>(':scope > .ab-item') as HTMLAnchorElement;
  const submenu = more.querySelector<HTMLElement>('.ab-submenu') as HTMLElement;

  const setOpen = (open: boolean) => {
    more.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
  };

  const restore = () => {
    items.forEach((item) => primary.insertBefore(item, more));
    more.hidden = true;
    setOpen(false);
  };

  const layout = () => {
    restore();

    if (!window.matchMedia(DESKTOP_QUERY).matches) {
      return;
    }

    // Items core hides (width 0) stay put so they can't be moved into view.
    const measured = items
      .map((item) => ({ item, width: item.offsetWidth }))
      .filter(({ width }) => width > 0);
    const limit = bar.clientWidth - secondary.offsetWidth;
    let used = measured.reduce((sum, { width }) => sum + width, 0);

    if (used <= limit) {
      return;
    }

    more.hidden = false;
    const moreWidth = more.offsetWidth;
    const overflow: HTMLElement[] = [];

    while (measured.length > MIN_VISIBLE && used + moreWidth > limit) {
      const last = measured.pop() as { item: HTMLElement; width: number };
      used -= last.width;
      overflow.unshift(last.item);
    }

    overflow.forEach((item) => submenu.append(item));
  };

  // Moving a node drops focus from it, so put focus back on whatever had it.
  // An item moved into the closed dropdown is hidden, so "More" takes focus instead.
  const update = () => {
    const focused = document.activeElement instanceof HTMLElement ? document.activeElement : null;

    layout();

    if (focused && focused !== document.activeElement) {
      (submenu.contains(focused) ? toggle : focused).focus();
    }
  };

  const onToggleClick = (event: MouseEvent) => {
    event.preventDefault();
    setOpen(!more.classList.contains('is-open'));
  };

  const onDocumentClick = (event: MouseEvent) => {
    if (!more.contains(event.target as Node)) {
      setOpen(false);
    }
  };

  // Links only activate on Enter; a button role promises Space too.
  const onToggleKeydown = (event: KeyboardEvent) => {
    if (event.key === ' ') {
      event.preventDefault();
      setOpen(!more.classList.contains('is-open'));
    }
  };

  const onKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && more.classList.contains('is-open')) {
      setOpen(false);
      toggle.focus();
    }
  };

  // Tabbing out of the open dropdown closes it.
  const onFocusout = (event: FocusEvent) => {
    if (event.relatedTarget instanceof Node && !more.contains(event.relatedTarget)) {
      setOpen(false);
    }
  };

  more.addEventListener('focusout', onFocusout);
  toggle.addEventListener('click', onToggleClick);
  toggle.addEventListener('keydown', onToggleKeydown);
  document.addEventListener('click', onDocumentClick);
  document.addEventListener('keydown', onKeydown);

  // Width-only guard: moving items doesn't change the bar's width, but this
  // keeps a layout tweak from ever causing a measure/move loop.
  let lastWidth = -1;
  const observer = new ResizeObserver(() => {
    if (bar.clientWidth !== lastWidth) {
      lastWidth = bar.clientWidth;
      update();
    }
  });
  observer.observe(bar);

  // Label widths shift once web fonts load.
  document.fonts?.ready.then(update);

  update();

  return () => {
    observer.disconnect();
    more.removeEventListener('focusout', onFocusout);
    toggle.removeEventListener('click', onToggleClick);
    toggle.removeEventListener('keydown', onToggleKeydown);
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
    restore();
    more.remove();
  };
}
