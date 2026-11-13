/**
 * Adds up/down buttons and drag handling to a server-rendered list.
 *
 * The saved order is just the DOM order of each row's hidden input, so moving
 * a row is all it takes. Buttons are the accessible path; dragging is extra.
 *
 * @param list The `ol` whose `li` children are reorderable.
 */
export default function sortableList(list: HTMLElement): void {
  const live = document.createElement('p');
  live.className = 'screen-reader-text';
  live.setAttribute('aria-live', 'polite');
  list.after(live);

  const rows = () => Array.from(list.children) as HTMLElement[];

  const labelOf = (row: HTMLElement) => row.dataset.label ?? '';

  const refresh = () => {
    const all = rows();

    all.forEach((row, index) => {
      const [up, down] = Array.from(row.querySelectorAll<HTMLButtonElement>('button'));

      up.disabled = index === 0;
      down.disabled = index === all.length - 1;
    });
  };

  const announce = (row: HTMLElement) => {
    live.textContent = `${labelOf(row)}, position ${rows().indexOf(row) + 1} of ${rows().length}`;
  };

  const move = (row: HTMLElement, delta: -1 | 1) => {
    const sibling = delta === -1 ? row.previousElementSibling : row.nextElementSibling;

    if (!sibling) {
      return;
    }

    if (delta === -1) {
      sibling.before(row);
    } else {
      sibling.after(row);
    }

    refresh();
    announce(row);

    // Keep focus on the button that was used, which may now be disabled at an edge.
    const buttons = Array.from(row.querySelectorAll<HTMLButtonElement>('button'));
    const target = buttons[delta === -1 ? 0 : 1];
    (target.disabled ? buttons[delta === -1 ? 1 : 0] : target).focus();
  };

  // Arrow icon with the action as a tooltip; the aria-label names the row for screen readers.
  const makeButton = (text: string, row: HTMLElement, delta: -1 | 1) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button-link wp-admin-bar-tools-move';
    button.title = text;
    button.setAttribute('aria-label', `${text}: ${labelOf(row)}`);
    button.innerHTML = `<span class="dashicons dashicons-arrow-${delta === -1 ? 'up' : 'down'}-alt2" aria-hidden="true"></span>`;
    button.addEventListener('click', () => move(row, delta));

    return button;
  };

  let dragged: HTMLElement | null = null;

  rows().forEach((row) => {
    const actions = document.createElement('span');
    actions.className = 'wp-admin-bar-tools-actions';
    actions.append(makeButton('Move up', row, -1), makeButton('Move down', row, 1));
    row.append(actions);

    row.setAttribute('draggable', 'true');
    row.addEventListener('dragstart', () => {
      dragged = row;
      row.classList.add('is-dragging');
    });
    row.addEventListener('dragend', () => {
      row.classList.remove('is-dragging');
      dragged = null;
      refresh();
      announce(row);
    });
  });

  list.addEventListener('dragover', (event) => {
    if (!dragged) {
      return;
    }

    event.preventDefault();

    const over = (event.target as HTMLElement).closest<HTMLElement>('li');

    if (!over || over === dragged || over.parentElement !== list) {
      return;
    }

    const { top, height } = over.getBoundingClientRect();

    if (event.clientY < top + height / 2) {
      over.before(dragged);
    } else {
      over.after(dragged);
    }
  });

  refresh();
}
