/**
 * @file
 * Counts change and input events of select elements, by element name.
 */
(() => {
  window.selectifyEvents = {};
  ['change', 'input'].forEach((type) => {
    document.addEventListener(
      type,
      (event) => {
        if (event.target.matches('select')) {
          const key = `${event.target.name} ${type}`;
          window.selectifyEvents[key] = (window.selectifyEvents[key] || 0) + 1;
        }
      },
      true,
    );
  });
})();
