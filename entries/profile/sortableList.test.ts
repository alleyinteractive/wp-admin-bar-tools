/**
 * @jest-environment jsdom
 */

import {
  beforeEach, describe, expect, it,
} from '@jest/globals';

import sortableList from './sortableList';

function setup(): HTMLElement {
  document.body.innerHTML = `
    <ol id="list">
      <li data-label="One"><input type="hidden" name="o[]" value="one" /></li>
      <li data-label="Two"><input type="hidden" name="o[]" value="two" /></li>
      <li data-label="Three"><input type="hidden" name="o[]" value="three" /></li>
    </ol>
  `;

  const list = document.getElementById('list') as HTMLElement;
  sortableList(list);

  return list;
}

const values = (list: HTMLElement) => Array.from(
  list.querySelectorAll<HTMLInputElement>('input[type="hidden"]'),
).map((input) => input.value);

const button = (list: HTMLElement, index: number, which: 0 | 1) => (
  list.children[index].querySelectorAll('button')[which] as HTMLButtonElement
);

describe('sortableList', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
  });

  it('adds labelled move buttons to every row', () => {
    const list = setup();

    expect(list.querySelectorAll('button')).toHaveLength(6);
    expect(button(list, 1, 0).getAttribute('aria-label')).toBe('Move up: Two');
    expect(button(list, 1, 0).title).toBe('Move up');
    expect(button(list, 1, 1).querySelector('.dashicons-arrow-down-alt2')).not.toBeNull();
  });

  it('disables the edge buttons', () => {
    const list = setup();

    expect(button(list, 0, 0).disabled).toBe(true);
    expect(button(list, 2, 1).disabled).toBe(true);
    expect(button(list, 1, 0).disabled).toBe(false);
  });

  it('moves a row up and down, changing the submitted order', () => {
    const list = setup();

    button(list, 1, 0).click();
    expect(values(list)).toEqual(['two', 'one', 'three']);

    button(list, 1, 1).click();
    expect(values(list)).toEqual(['two', 'three', 'one']);
  });

  it('announces the new position', () => {
    const list = setup();

    button(list, 2, 0).click();

    expect(document.querySelector('[aria-live]')?.textContent).toBe('Three, position 2 of 3');
  });
});
