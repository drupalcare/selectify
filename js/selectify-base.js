/**
 * @file
 * Contains utility functions for Selectify module.
 *
 * Filename: selectify-base.js
 * Website: https://www.flashwebcenter.com
 * Developer: Alaa Haddad https://www.alaahaddad.com.
 *
 * @param {Object} Drupal
 *   The Drupal global object.
 */
((Drupal) => {
  /**
   * selectify helper functions.
   *
   * @namespace
   */
  Drupal.selectify = Drupal.selectify || {};
  const cssStyles = {
    overflow: 'hidden',
    height: '0',
    paddingTop: '0',
    paddingBottom: '0',
    marginTop: '0',
    marginBottom: '0',
  };
  /**
   * Removes animation-related inline styles from an element.
   *
   * @param {HTMLElement} target - The element to clean up.
   */
  const removeStyles = (target) => {
    const stylesToRemove = [
      'height',
      'paddingTop',
      'paddingBottom',
      'marginTop',
      'marginBottom',
      'overflow',
      'transitionDuration',
      'transitionProperty',
      'transitionTimingFunction',
      'boxSizing',
    ];
    stylesToRemove.forEach((st) => {
      target.style[st] = '';
    });
  };
  Drupal.selectify.removeStyles = removeStyles;
  const timers = new WeakMap();
  /**
   * Stops a slide that is still running, so its end cannot undo the next one.
   *
   * @param {HTMLElement} target - The dropdown element.
   */
  const stopSlide = (target) => {
    if (timers.has(target)) {
      clearTimeout(timers.get(target));
      timers.delete(target);
      removeStyles(target);
    }
  };
  /**
   * Slides up (closes) a dropdown element with animation.
   *
   * @param {HTMLElement} target - The dropdown element to close.
   * @param {number} [duration] - Animation duration in milliseconds.
   */
  const slideUp = (target, duration) => {
    const constants = Drupal.selectify?.constants || {};
    const animDuration = duration || constants.ANIMATION_DURATION || 300;
    stopSlide(target);
    target.style.transitionProperty = 'height, margin, padding';
    target.style.transitionDuration = `${animDuration}ms`;
    target.style.transitionTimingFunction = 'ease-in-out';
    target.style.boxSizing = 'border-box';
    target.style.height = `${target.offsetHeight}px`;
    target.getBoundingClientRect(); // Trigger reflow
    target.classList.remove('toggled');
    target.setAttribute('aria-hidden', 'true');
    const combobox = target.closest('[role="combobox"]');
    if (combobox) {
      combobox.setAttribute('aria-expanded', 'false');
    }
    Object.keys(cssStyles).forEach((style) => {
      target.style[style] = cssStyles[style];
    });
    timers.set(
      target,
      setTimeout(() => {
        timers.delete(target);
        target.style.display = 'none';
        removeStyles(target);
      }, animDuration),
    );
  };
  Drupal.selectify.slideUp = slideUp;
  /**
   * Slides down (opens) a dropdown element with animation.
   *
   * @param {HTMLElement} target - The dropdown element to open.
   * @param {string} [menuDisplay='block'] - CSS display value for the menu.
   * @param {number} [duration] - Animation duration in milliseconds.
   */
  const slideDown = (target, menuDisplay, duration) => {
    const constants = Drupal.selectify?.constants || {};
    const animDuration = duration || constants.ANIMATION_DURATION || 300;
    stopSlide(target);
    target.style.removeProperty('display');
    const currentDisplay = window.getComputedStyle(target).display;
    if (currentDisplay === 'none') {
      target.style.display = menuDisplay === undefined ? 'block' : menuDisplay;
    }
    let height = target.offsetHeight;
    height = Math.round(height);
    Object.keys(cssStyles).forEach((style) => {
      target.style[style] = cssStyles[style];
    });
    target.getBoundingClientRect(); // Trigger reflow
    target.style.boxSizing = 'border-box';
    target.style.transitionProperty = 'height, margin, padding';
    target.style.transitionDuration = `${animDuration}ms`;
    target.style.transitionTimingFunction = 'ease-in-out';
    target.style.height = `${height}px`;
    target.classList.add('toggled');
    target.setAttribute('aria-hidden', 'false');
    const combobox = target.closest('[role="combobox"]');
    if (combobox) {
      combobox.setAttribute('aria-expanded', 'true');
    }
    ['paddingTop', 'paddingBottom', 'marginTop', 'marginBottom'].forEach(
      (property) => {
        target.style[property] = '';
      },
    );
    timers.set(
      target,
      setTimeout(() => {
        timers.delete(target);
        [
          'height',
          'overflow',
          'transitionDuration',
          'transitionProperty',
          'transitionTimingFunction',
          'boxSizing',
        ].forEach((property) => {
          target.style[property] = '';
        });
      }, animDuration),
    );
  };
  Drupal.selectify.slideDown = slideDown;
})(Drupal, drupalSettings, once);
