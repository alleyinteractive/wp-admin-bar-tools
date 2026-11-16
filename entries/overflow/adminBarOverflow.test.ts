/**
 * @jest-environment jsdom
 */

import {
  afterEach, beforeEach, describe, expect, it, jest,
} from '@jest/globals';

import adminBarOverflow from './adminBarOverflow';

const ITEM_WIDTH = 100;

// jsdom has no layout, so widths are faked: every item is 100px, the "More"
// button is 40px, and the bar's available width comes from the test.
function setup(barWidth: number, secondaryWidth: number): HTMLElement {
  document.body.innerHTML = `
    <div id="wpadminbar">
      <ul id="wp-admin-bar-root-default">
        <li id="a"></li><li id="b"></li><li id="c"></li><li id="d"></li><li id="e"></li>
      </ul>
      <ul id="wp-admin-bar-top-secondary"></ul>
    </div>
  `;

  const bar = document.getElementById('wpadminbar') as HTMLElement;
  const secondary = document.getElementById('wp-admin-bar-top-secondary') as HTMLElement;

  Object.defineProperty(bar, 'clientWidth', { value: barWidth, configurable: true });
  Object.defineProperty(secondary, 'offsetWidth', { value: secondaryWidth, configurable: true });
  Object.defineProperty(HTMLElement.prototype, 'offsetWidth', {
    configurable: true,
    get() {
      return (this as HTMLElement).classList.contains('wp-admin-bar-tools-more') ? 40 : ITEM_WIDTH;
    },
  });

  return bar;
}

function mockDesktop(matches: boolean): void {
  window.matchMedia = jest.fn().mockReturnValue({ matches }) as unknown as typeof window.matchMedia;
}

describe('adminBarOverflow', () => {
  beforeEach(() => {
    mockDesktop(true);
    window.ResizeObserver = jest.fn(() => ({
      observe: jest.fn(),
      disconnect: jest.fn(),
      unobserve: jest.fn(),
    })) as unknown as typeof ResizeObserver;
  });

  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('leaves everything in place when the items fit', () => {
    const bar = setup(1000, 300);

    adminBarOverflow(bar);

    expect(bar.querySelector('.wp-admin-bar-tools-more')).toHaveProperty('hidden', true);
    expect(bar.querySelectorAll('.ab-submenu > li')).toHaveLength(0);
  });

  it('moves trailing items into the dropdown, in order, when they overflow', () => {
    const bar = setup(650, 300);

    adminBarOverflow(bar);

    // 350px free: three items (300) + More (40) fit; four do not.
    const moved = Array.from(bar.querySelectorAll('.ab-submenu > li')).map((li) => li.id);

    expect(moved).toEqual(['d', 'e']);
    expect(bar.querySelector('.wp-admin-bar-tools-more')).toHaveProperty('hidden', false);
  });

  it('never moves the first two items', () => {
    const bar = setup(250, 200);

    adminBarOverflow(bar);

    const moved = Array.from(bar.querySelectorAll('.ab-submenu > li')).map((li) => li.id);

    expect(moved).toEqual(['c', 'd', 'e']);
  });

  it('does nothing below the desktop breakpoint', () => {
    mockDesktop(false);
    const bar = setup(250, 200);

    adminBarOverflow(bar);

    expect(bar.querySelectorAll('.ab-submenu > li')).toHaveLength(0);
  });

  it('toggles aria-expanded and closes on Escape', () => {
    const bar = setup(650, 300);

    adminBarOverflow(bar);

    const toggle = bar.querySelector('.wp-admin-bar-tools-more > .ab-item') as HTMLElement;

    expect(bar.querySelector(`#${toggle.getAttribute('aria-controls')}`)?.classList.contains('ab-submenu'))
      .toBe(true);

    toggle.click();
    expect(toggle.getAttribute('aria-expanded')).toBe('true');

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    expect(toggle.getAttribute('aria-expanded')).toBe('false');
  });

  it('closes the dropdown when focus moves to something outside it', () => {
    const bar = setup(650, 300);

    adminBarOverflow(bar);

    const more = bar.querySelector('.wp-admin-bar-tools-more') as HTMLElement;
    const toggle = more.querySelector(':scope > .ab-item') as HTMLElement;

    toggle.click();
    expect(toggle.getAttribute('aria-expanded')).toBe('true');

    more.dispatchEvent(new FocusEvent('focusout', { relatedTarget: document.body }));
    expect(toggle.getAttribute('aria-expanded')).toBe('false');
  });

  it('restores items and removes the button on cleanup', () => {
    const bar = setup(650, 300);

    const cleanup = adminBarOverflow(bar);
    cleanup();

    expect(bar.querySelector('.wp-admin-bar-tools-more')).toBeNull();
    expect(Array.from(bar.querySelectorAll('#wp-admin-bar-root-default > li')).map((li) => li.id))
      .toEqual(['a', 'b', 'c', 'd', 'e']);
  });
});
