/**
 * @file
 * Accessibility: keyboard navigation, option state, aria-labelledby.
 * Loaded after selectify-helper.js (uses openDropdown, closeDropdown).
 *
 * Filename: selectify-accessibility.js
 * Website: https://www.flashwebcenter.com
 * Developer: Alaa Haddad https://www.alaahaddad.com
 *
 * @param {Object} Drupal
 *   The Drupal global object.
 * @param {Function} once
 *   Core's once() helper, so each element is set up one time.
 */
((Drupal, once) => {
  Drupal.selectify = Drupal.selectify || {};

  const optionSelector =
    '.selectify-available-one-option, .selectify-selected-one-option';

  /**
   * Gets the options a visitor can see, without filtered and chosen ones.
   *
   * @param {HTMLElement} list - The list that holds the options.
   * @return {HTMLElement[]} - The visible options, in order.
   */
  const getVisibleOptions = (list) =>
    Array.from(list.querySelectorAll(optionSelector)).filter(
      (option) => option.offsetWidth > 0,
    );

  /**
   * Handles keyboard navigation for multi-select components.
   *
   * @param {HTMLElement} selectifySelect - The main Selectify wrapper element.
   * @param {HTMLElement} dropdownMenu - The dropdown menu element.
   * @param {HTMLElement} selectedDisplay - The display area for selected options.
   * @param {string} type - The type of selectify component.
   */
  Drupal.selectify.handleKeyboardNavigation = (
    selectifySelect,
    dropdownMenu,
    selectedDisplay,
    type,
  ) => {
    const isDual = type === 'dual';
    const searchInput = selectifySelect.querySelector(
      '.multi-search-input, .dual-search-filter',
    );

    /**
     * Moves keyboard focus to an option, and selects nothing.
     *
     * @param {HTMLElement} option - The option to focus.
     */
    const focusOption = (option) => {
      option
        .closest('[role="listbox"]')
        .querySelectorAll(optionSelector)
        .forEach((item) => item.setAttribute('tabindex', '-1'));
      option.setAttribute('tabindex', '0');
      option.focus();
      if (option.id) {
        selectifySelect.setAttribute('aria-activedescendant', option.id);
      } else {
        selectifySelect.removeAttribute('aria-activedescendant');
      }
    };

    /**
     * Opens the list and moves focus into it.
     */
    const openWithKeyboard = () => {
      Drupal.selectify.adjustDropdownHeight(selectifySelect, dropdownMenu);
      Drupal.selectify.openDropdown(dropdownMenu, selectedDisplay);
      setTimeout(() => {
        if (!dropdownMenu.classList.contains('toggled')) {
          return;
        }
        if (searchInput) {
          searchInput.focus();
          return;
        }
        const options = getVisibleOptions(dropdownMenu);
        const start =
          options.find((option) => option.classList.contains('s-selected')) ||
          options[0];
        if (start) {
          focusOption(start);
        }
      }, 50);
    };

    /**
     * Clicks the focused option and keeps focus in the list.
     *
     * Some widgets hide or rebuild an option once it is chosen, which would
     * drop focus to the page body.
     *
     * @param {HTMLElement} option - The focused option.
     */
    const activateOption = (option) => {
      const list = option.closest('[role="listbox"]');
      const index = getVisibleOptions(list).indexOf(option);
      option.click();
      if (option.offsetWidth > 0) {
        // The first choice adds the Clear All bar, which can cover this row.
        option.scrollIntoView({ block: 'nearest' });
        return;
      }
      const remaining = getVisibleOptions(list);
      if (remaining.length > 0) {
        focusOption(remaining[Math.min(index, remaining.length - 1)]);
      } else {
        (searchInput || selectifySelect).focus();
      }
    };

    /**
     * Moves focus to the next or previous visible option, and wraps around.
     *
     * @param {HTMLElement} target - The element that has focus.
     * @param {number} step - 1 for the next option, -1 for the previous one.
     */
    const moveFocus = (target, step) => {
      const list =
        isDual && selectedDisplay.contains(target)
          ? selectedDisplay
          : dropdownMenu;
      const options = getVisibleOptions(list);
      if (options.length === 0) {
        return;
      }
      const current = options.indexOf(target.closest(optionSelector));
      const next = current === -1 && step === -1 ? -1 : current + step;
      focusOption(options[(next + options.length) % options.length]);
    };

    /**
     * Keeps Tab inside an open list.
     *
     * @param {boolean} backwards - Whether Shift is held.
     */
    const cycleFocus = (backwards) => {
      const elements = Array.from(
        dropdownMenu.querySelectorAll(
          'input:not([aria-hidden="true"]), button:not([aria-hidden="true"]), .selectify-available-one-option[tabindex="0"]',
        ),
      ).filter((element) => element.offsetWidth > 0);
      if (elements.length === 0) {
        return;
      }
      const current = elements.indexOf(document.activeElement);
      let next = current + (backwards ? -1 : 1);
      if (next < 0) {
        next = elements.length - 1;
      }
      elements[next % elements.length].focus();
    };

    once('selectifyMultiSelectKeyboard', selectifySelect).forEach(() => {
      selectifySelect.addEventListener('keydown', (event) => {
        const { key, target } = event;
        const isOpen = isDual || dropdownMenu.classList.contains('toggled');

        if (key === 'Enter' || key === ' ') {
          // Buttons and links act on their own.
          if (target.closest('button, a')) {
            return;
          }
          if (target === searchInput) {
            // Space is part of the search. Enter must not submit the form.
            if (key === 'Enter') {
              event.preventDefault();
            }
            return;
          }
          event.preventDefault();
          const option = target.closest(optionSelector);
          if (!isOpen) {
            openWithKeyboard();
          } else if (option) {
            activateOption(option);
          } else {
            moveFocus(target, 1);
          }
        } else if (key === 'ArrowDown' || key === 'ArrowUp') {
          event.preventDefault();
          if (isOpen) {
            moveFocus(target, key === 'ArrowDown' ? 1 : -1);
          } else {
            openWithKeyboard();
          }
        } else if (key === 'Escape' && isOpen && !isDual) {
          // Only the list closes, not a dialog or menu around the widget.
          event.preventDefault();
          event.stopPropagation();
          Drupal.selectify.closeDropdown(dropdownMenu);
        } else if (key === 'Tab' && isOpen && !isDual) {
          event.preventDefault();
          cycleFocus(event.shiftKey);
        }
      });
      // A browser that ticks a checkbox when Space is released would undo the
      // choice that the key press made.
      selectifySelect.addEventListener('keyup', (event) => {
        if (event.key === ' ' && event.target.closest(optionSelector)) {
          event.preventDefault();
        }
      });
    });
  };

  /**
   * Updates selected state and applies "hidden" (for types like tags that remove selected items).
   *
   * @param {HTMLElement} optionElement - The option element to update.
   * @param {boolean} isSelected - Whether the option is selected.
   * @param {string} type - The type of selectify component.
   */
  Drupal.selectify.updateOptionState = (optionElement, isSelected, type) => {
    if (!optionElement || !type) {
      return;
    }

    const { value } = optionElement.dataset;
    if (!value) return;

    const isNoneOrAll = value === '_none' || value === 'All';
    const isExposedFilter =
      optionElement.closest('.views-exposed-form') !== null;

    if (
      document.activeElement === optionElement ||
      optionElement.contains(document.activeElement)
    ) {
      const selectWidget = optionElement.closest('.selectify-select');
      if (selectWidget && optionElement.id) {
        selectWidget.setAttribute('aria-activedescendant', optionElement.id);
      }
    }

    if (type === 'checkbox') {
      const checkbox = optionElement.querySelector('input[type="checkbox"]');
      if (checkbox) {
        if (isExposedFilter) {
          isSelected = checkbox.checked;
        }
        checkbox.setAttribute('aria-checked', isSelected ? 'true' : 'false');
        checkbox.checked = isSelected;
      }
      optionElement.classList.toggle('s-selected', isSelected);
    } else {
      if (!(isExposedFilter && isNoneOrAll)) {
        if (isSelected) {
          optionElement.setAttribute('aria-selected', 'true');
        } else {
          optionElement.removeAttribute('aria-selected');
        }
        optionElement.classList.toggle('s-selected', isSelected);
      }
      if (type === 'searchable' || type === 'tags' || type === 'dual') {
        optionElement.classList.toggle('s-hidden', isSelected);
        // A hidden option cannot be the active one.
        const widget = optionElement.closest('.selectify-select');
        if (
          isSelected &&
          optionElement.id &&
          widget?.getAttribute('aria-activedescendant') === optionElement.id
        ) {
          widget.removeAttribute('aria-activedescendant');
        }
      }
    }
  };

  /**
   * Ensures aria-labelledby is added when a <label> exists before .wrapper-selectify.
   */
  Drupal.selectify.injectAriaLabelledBy = function addAriaLabelledBy() {
    document.querySelectorAll('.selectify-select').forEach((widget) => {
      const wrapper = widget.closest('.wrapper-selectify');
      if (!wrapper) return;

      const label = wrapper.previousElementSibling;
      if (!label || label.tagName.toLowerCase() !== 'label') return;

      let labelId = label.getAttribute('id');
      if (!labelId) {
        const forAttr = label.getAttribute('for');
        if (forAttr) {
          labelId = `${forAttr}-label`;
        } else {
          labelId = `selectify-label-${Math.random().toString(36).substring(2, 10)}`;
        }
        label.setAttribute('id', labelId);
      }

      // The dual list template can name an id that the form did not print.
      const currentId = widget.getAttribute('aria-labelledby');
      if (!currentId || !document.getElementById(currentId)) {
        widget.setAttribute('aria-labelledby', labelId);
      }
    });
  };
})(Drupal, once);
