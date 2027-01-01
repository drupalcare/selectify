<?php

declare(strict_types=1);

namespace Drupal\Tests\selectify\FunctionalJavascript;

use Behat\Mink\Element\NodeElement;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\FunctionalJavascriptTests\WebDriverTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WebDriver\Key;

/**
 * Tests the five widgets on a content form with a mouse and a keyboard.
 *
 * Each field accepts at most three values.
 *
 * @group selectify
 */
#[Group('selectify')]
#[RunTestsInSeparateProcesses]
class SelectifyWidgetsTest extends WebDriverTestBase {

  /**
   * The widgets under test, keyed by field name.
   */
  protected const WIDGETS = [
    'field_dropdown' => 'selectify_dropdown',
    'field_search' => 'selectify_dropdown_searchable',
    'field_tags' => 'selectify_dropdown_tags',
    'field_checkbox' => 'selectify_dropdown_checkbox',
    'field_dual' => 'selectify_dual',
  ];

  /**
   * The options of every field.
   */
  protected const OPTIONS = [
    'apple' => 'Apple',
    'banana' => 'Banana',
    'cherry' => 'Cherry',
    'mango' => 'Mango',
    'new_york' => 'New York',
    'orange' => 'Orange',
  ];

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['node', 'options', 'selectify', 'selectify_event_test'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->drupalCreateContentType(['type' => 'page', 'name' => 'Page']);
    $display = EntityFormDisplay::load('node.page.default');
    foreach (self::WIDGETS as $field_name => $widget) {
      FieldStorageConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'node',
        'type' => 'list_string',
        'cardinality' => 3,
        'settings' => ['allowed_values' => self::OPTIONS],
      ])->save();
      FieldConfig::create([
        'field_name' => $field_name,
        'entity_type' => 'node',
        'bundle' => 'page',
        'label' => 'Label ' . $field_name,
      ])->save();
      $display->setComponent($field_name, ['type' => $widget]);
    }
    $display->save();
    $this->drupalLogin($this->drupalCreateUser([
      'create page content',
      'edit own page content',
    ]));
  }

  /**
   * Tests choosing, saving, the limit and Clear All with a mouse.
   */
  public function testMouse(): void {
    $this->visitForm('node/add/page');
    foreach (array_keys(self::WIDGETS) as $field) {
      $this->openWithMouse($field);
      $this->option($field, 'banana')->click();
      $this->assertChosen($field, ['banana']);
      $this->option($field, 'mango')->click();
      $this->option($field, 'orange')->click();
      $this->assertChosen($field, ['banana', 'mango', 'orange']);
      $this->assertLimitMessage($field, FALSE);

      // A fourth choice is refused, with a message.
      $this->option($field, 'cherry')->click();
      $this->assertLimitMessage($field, TRUE);
      $this->assertChosen($field, ['banana', 'mango', 'orange']);

      $this->widget($field)->find('css', '.selectify-clear-all')->click();
      $this->assertChosen($field, []);
      $this->openWithMouse($field);
      $this->option($field, 'apple')->click();
      $this->assertChosen($field, ['apple']);
      $this->closeWithMouse($field);
      // Neither a closed list nor an option that moved away is active.
      $this->assertFalse($this->widget($field)->hasAttribute('aria-activedescendant'), $field);
    }

    $this->getSession()->getPage()->fillField('Title', 'Saved values');
    $this->getSession()->getPage()->pressButton('Save');
    $this->assertSession()->pageTextContains('Page Saved values has been created.');
    $node = $this->drupalGetNodeByTitle('Saved values');
    $this->visitForm('node/' . $node->id() . '/edit');
    foreach (array_keys(self::WIDGETS) as $field) {
      $this->assertSame('apple', $node->get($field)->getString(), $field);
      $this->assertChosen($field, ['apple']);
    }
  }

  /**
   * Tests that a click on the label focuses the widget and opens nothing.
   */
  public function testLabel(): void {
    $this->visitForm('node/add/page');
    foreach (array_keys(self::WIDGETS) as $field) {
      $this->getSession()->getPage()
        ->find('xpath', '//label[normalize-space() = "Label ' . $field . '"]')
        ->click();
      $this->assertFocus($field, $field === 'field_dual' ? 'search' : 'widget');
      $this->assertFalse($this->isOpen($field), $field);
      // The label also names the widget for screen readers.
      $name_id = $this->widget($field)->getAttribute('aria-labelledby');
      $this->assertSame('Label ' . $field, $this->assertSession()->elementExists('css', '#' . $name_id)->getText());
    }
  }

  /**
   * Tests the arrow, Enter, Space and Escape keys in the four dropdowns.
   */
  public function testDropdownKeyboard(): void {
    $this->visitForm('node/add/page');
    // Counts the Escape presses that reach the page. Drupal's admin sidebar
    // and dialogs would close on them.
    $this->getSession()->executeScript("window.selectifyEscapes = 0; document.addEventListener('keydown', (event) => { if (event.key === 'Escape') { window.selectifyEscapes += 1; } });");

    foreach (array_diff_key(self::WIDGETS, ['field_dual' => '']) as $field => $widget) {
      $this->focusWidget($field);
      $this->press(Key::ENTER);
      $this->waitUntilOpen($field);
      if ($field === 'field_search') {
        $this->assertFocus($field, 'search');
      }

      // Moving through the list chooses nothing.
      $this->pressDownTo($field, 'cherry');
      $this->assertChosen($field, []);

      $this->press(Key::SPACE);
      $this->assertChosen($field, ['cherry']);
      $this->pressDownTo($field, 'mango');
      $this->press(Key::ENTER);
      $this->assertChosen($field, ['cherry', 'mango']);

      $this->press(Key::ESCAPE);
      $this->waitUntilClosed($field);
      $this->assertFocus($field, 'widget');
      $this->assertSame(0, $this->getSession()->evaluateScript('window.selectifyEscapes'), $field);
      $this->assertChosen($field, ['cherry', 'mango']);
    }

    // With no list open, Escape is left to the page.
    $this->press(Key::ESCAPE);
    $this->assertSame(1, $this->getSession()->evaluateScript('window.selectifyEscapes'));
  }

  /**
   * Tests that the search accepts a space, and the arrow keys its results.
   */
  public function testSearchKeyboard(): void {
    $this->visitForm('node/add/page');

    foreach (['field_search', 'field_dual'] as $field) {
      if ($field === 'field_search') {
        $this->openWithMouse($field);
      }
      else {
        $this->widget($field)->find('css', '.search-input input')->click();
      }
      $this->assertFocus($field, 'search');
      $this->press('new y');
      $this->assertSame('new y', $this->widget($field)->find('css', '.search-input input')->getValue());
      $this->assertVisibleOptions($field, ['new_york']);

      // Enter in the search field must not submit the form.
      $this->press(Key::ENTER);
      $this->assertSession()->addressEquals('node/add/page');

      $this->press(str_repeat(Key::BACKSPACE, 5) . 'an');
      $this->assertVisibleOptions($field, ['banana', 'mango', 'orange']);
      $this->pressDownTo($field, 'mango', 2);
      $this->press(Key::ENTER);
      $this->assertChosen($field, ['mango']);
      // The chosen option leaves the list, and focus moves to the next one.
      $this->assertFocus($field, 'orange');
      // An open list covers the next field.
      if ($field === 'field_search') {
        $this->press(Key::ESCAPE);
        $this->waitUntilClosed($field);
      }
    }
  }

  /**
   * Tests that both sides of the dual list work with a keyboard.
   */
  public function testDualKeyboard(): void {
    $this->visitForm('node/add/page');
    $field = 'field_dual';
    $this->widget($field)->find('css', '.dual-search-filter')->click();
    $this->pressDownTo($field, 'banana');
    $this->press(Key::ENTER);
    $this->press(Key::ENTER);
    $this->assertChosen($field, ['banana', 'cherry']);

    // Tab moves to the chosen options, where Enter removes one.
    $this->press(Key::TAB);
    $this->assertFocus($field, 'banana');
    $this->press(Key::DOWN_ARROW);
    $this->assertFocus($field, 'cherry');
    $this->press(Key::ENTER);
    $this->assertChosen($field, ['banana']);
    $this->assertFocus($field, 'banana');
  }

  /**
   * Tests that removing a tag with the keyboard keeps focus in the widget.
   */
  public function testRemoveTagKeyboard(): void {
    $this->visitForm('node/add/page');
    $field = 'field_tags';
    $this->openWithMouse($field);
    $this->option($field, 'banana')->click();
    $this->closeWithMouse($field);
    $this->focusWidget($field);
    $this->press(Key::TAB);
    $this->press(Key::ENTER);
    $this->assertChosen($field, []);
    $this->assertFocus($field, 'widget');
    $this->assertFalse($this->isOpen($field));
  }

  /**
   * Tests that the Clear All bar does not cover the option that has focus.
   */
  public function testFocusIsNotCovered(): void {
    $this->visitForm('node/add/page');
    $field = 'field_dropdown';
    $this->focusWidget($field);
    $this->press(Key::ENTER);
    $this->waitUntilOpen($field);
    $this->pressDownTo($field, 'orange');
    // The bar appears with the first choice.
    $this->press(Key::ENTER);
    $this->assertChosen($field, ['orange']);
    $this->assertJsCondition("(() => { const box = document.activeElement.getBoundingClientRect(); return document.elementFromPoint(box.left + box.width / 2, box.bottom - 4) === document.activeElement || document.activeElement.contains(document.elementFromPoint(box.left + box.width / 2, box.bottom - 4)); })()", 5000, 'The focused option is visible.');
  }

  /**
   * Tests that opening a form announces no change, and a choice only one.
   *
   * A Views filter that submits itself, an Ajax select and a #states
   * dependency all react to these events.
   */
  public function testLoadSendsNoChange(): void {
    $this->visitForm('node/add/page');
    $this->assertSame([], (array) $this->getSession()->evaluateScript('window.selectifyEvents'), 'Events while the page opens.');

    // A choice is announced once.
    foreach (array_keys(self::WIDGETS) as $field) {
      $this->openWithMouse($field);
      $this->option($field, 'banana')->click();
      $this->assertChosen($field, ['banana']);
      foreach (['change', 'input'] as $type) {
        $this->assertSame(1, $this->getSession()->evaluateScript("window.selectifyEvents['{$field}[] {$type}'] || 0"), "$field $type");
      }
      $this->closeWithMouse($field);
    }
  }

  /**
   * Tests the events of a refused choice, Clear All and a removed tag.
   */
  public function testEventsOfTheOtherActions(): void {
    $this->visitForm('node/add/page');
    foreach (array_keys(self::WIDGETS) as $field) {
      $this->openWithMouse($field);
      foreach (['banana', 'mango', 'orange'] as $value) {
        $this->option($field, $value)->click();
      }
      $this->assertChosen($field, ['banana', 'mango', 'orange']);

      // A fourth choice is refused, so nothing changed.
      $this->resetEvents();
      $this->option($field, 'cherry')->click();
      $this->assertLimitMessage($field, TRUE);
      $this->assertEvents($field, 0);

      $this->widget($field)->find('css', '.selectify-clear-all')->click();
      $this->assertChosen($field, []);
      $this->assertEvents($field, 1);
      $this->openWithMouse($field);
      $this->closeWithMouse($field);
    }

    $field = 'field_tags';
    $this->openWithMouse($field);
    $this->option($field, 'banana')->click();
    $this->closeWithMouse($field);
    $this->resetEvents();
    $this->widget($field)->find('css', '.remove-tag')->click();
    $this->assertChosen($field, []);
    $this->assertEvents($field, 1);
    // "- None -" is no choice, so it has no remove button.
    $this->assertNull($this->widget($field)->find('css', '.remove-tag'));
  }

  /**
   * Starts counting the events again.
   */
  protected function resetEvents(): void {
    // An event of the action before it could still be on its way.
    $this->getSession()->wait(500, 'false');
    $this->getSession()->executeScript('window.selectifyEvents = {};');
  }

  /**
   * Asserts how many change and input events were sent since the last reset.
   *
   * @param string $field
   *   The only field that may have sent events.
   * @param int $count
   *   The number of events of each type.
   */
  protected function assertEvents(string $field, int $count): void {
    $this->getSession()->wait(500, 'false');
    $events = (array) $this->getSession()->evaluateScript('window.selectifyEvents');
    ksort($events);
    $this->assertSame($count ? ["{$field}[] change" => $count, "{$field}[] input" => $count] : [], $events, "Events of $field");
  }

  /**
   * Opens a form and waits until every widget is ready.
   *
   * @param string $path
   *   The path of the form.
   */
  protected function visitForm(string $path): void {
    $this->drupalGet($path);
    // Each widget starts after a short delay, in the order of the page.
    $this->getSession()->wait(1000, 'false');
    foreach (array_keys(self::WIDGETS) as $field) {
      $this->widget($field);
    }
  }

  /**
   * Finds the widget of a field.
   *
   * @param string $field
   *   The field name.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The widget.
   */
  protected function widget(string $field): NodeElement {
    $id = str_replace('_', '-', $field);
    return $this->assertSession()->elementExists('css', ".selectify-select[data-field-name='$id']");
  }

  /**
   * Finds an option in the list of a widget.
   *
   * @param string $field
   *   The field name.
   * @param string $value
   *   The value of the option.
   *
   * @return \Behat\Mink\Element\NodeElement
   *   The option.
   */
  protected function option(string $field, string $value): NodeElement {
    $id = str_replace('_', '-', $field);
    $selector = ".selectify-available-one-option[data-value='$value']";
    // WebDriver does not see that a bar can cover a row, so scroll as a
    // visitor would.
    $widget = "document.querySelector(\".selectify-select[data-field-name='$id']\")";
    $this->getSession()->executeScript("$widget.querySelector(\"$selector\").scrollIntoView({ block: 'nearest' });");
    // The rows of the dual list slide to their new place. A click before they
    // stop lands on another row.
    $this->assertJsCondition("$widget.getAnimations({ subtree: true }).every((animation) => animation.playState !== 'running')", 10000, "The options of $field stop moving.");
    return $this->assertSession()->elementExists('css', $selector, $this->widget($field));
  }

  /**
   * Opens the list of a dropdown with a click. The dual list is always open.
   *
   * @param string $field
   *   The field name.
   */
  protected function openWithMouse(string $field): void {
    if ($field !== 'field_dual' && !$this->isOpen($field)) {
      $this->widget($field)->find('css', '.selectify-dorpdown-arrow')->click();
      $this->waitUntilOpen($field);
    }
  }

  /**
   * Closes the list of a dropdown with a click.
   *
   * @param string $field
   *   The field name.
   */
  protected function closeWithMouse(string $field): void {
    if ($field !== 'field_dual') {
      $this->widget($field)->find('css', '.selectify-dorpdown-arrow')->click();
      $this->waitUntilClosed($field);
    }
  }

  /**
   * Checks whether the list of a dropdown is open.
   *
   * @param string $field
   *   The field name.
   *
   * @return bool
   *   TRUE when it is open.
   */
  protected function isOpen(string $field): bool {
    return $this->widget($field)->has('css', '.selectify-available-display.toggled');
  }

  /**
   * Waits until a list is open and has stopped moving.
   *
   * @param string $field
   *   The field name.
   */
  protected function waitUntilOpen(string $field): void {
    $list = $this->listScript($field);
    $this->assertJsCondition("$list.classList.contains('toggled') && $list.style.transitionDuration === ''", 10000, "The list of $field opens.");
  }

  /**
   * Waits until a list is closed.
   *
   * @param string $field
   *   The field name.
   */
  protected function waitUntilClosed(string $field): void {
    $this->assertJsCondition($this->listScript($field) . ".style.display === 'none'", 10000, "The list of $field closes.");
  }

  /**
   * Gets the JavaScript expression for the list of a dropdown.
   *
   * @param string $field
   *   The field name.
   *
   * @return string
   *   The expression.
   */
  protected function listScript(string $field): string {
    $id = str_replace('_', '-', $field);
    return "document.querySelector(\".selectify-select[data-field-name='$id'] .selectify-available-display\")";
  }

  /**
   * Moves focus to a widget, as Tab does.
   *
   * @param string $field
   *   The field name.
   */
  protected function focusWidget(string $field): void {
    $id = str_replace('_', '-', $field);
    $this->getSession()->executeScript("document.querySelector(\".selectify-select[data-field-name='$id']\").focus();");
  }

  /**
   * Presses real keys on the element that has focus.
   *
   * @param string $keys
   *   The characters, or constants of \WebDriver\Key.
   */
  protected function press(string $keys): void {
    /** @var \Behat\Mink\Driver\Selenium2Driver $driver */
    $driver = $this->getSession()->getDriver();
    // Drupal 10 is tested with the older protocol, which takes a list.
    $driver->getWebDriverSession()
      ->execute(['script' => 'return document.activeElement;', 'args' => []])
      ->postValue($driver->isW3C() ? ['text' => $keys] : ['value' => [$keys]]);
  }

  /**
   * Presses the Down arrow until an option has focus.
   *
   * @param string $field
   *   The field name.
   * @param string $value
   *   The value of the option.
   * @param int $most
   *   (optional) How many presses may be needed.
   */
  protected function pressDownTo(string $field, string $value, int $most = 7): void {
    for ($i = 0; $i < $most && $this->focused($field) !== $value; $i++) {
      $this->press(Key::DOWN_ARROW);
    }
    $this->assertFocus($field, $value);
  }

  /**
   * Describes what has focus.
   *
   * @param string $field
   *   The field name.
   *
   * @return string
   *   'widget', 'search', the value of an option, or 'elsewhere'.
   */
  protected function focused(string $field): string {
    $id = str_replace('_', '-', $field);
    return $this->getSession()->evaluateScript(<<<JS
      (() => {
        const widget = document.querySelector(".selectify-select[data-field-name='$id']");
        const active = document.activeElement;
        if (active === widget) return 'widget';
        if (!widget.contains(active)) return 'elsewhere';
        if (active.matches('.search-input input')) return 'search';
        return active.dataset.value || active.className;
      })()
      JS);
  }

  /**
   * Asserts what has focus.
   *
   * @param string $field
   *   The field name.
   * @param string $expected
   *   A result of ::focused().
   */
  protected function assertFocus(string $field, string $expected): void {
    $this->getSession()->getPage()->waitFor(5, fn() => $this->focused($field) === $expected);
    $this->assertSame($expected, $this->focused($field), "Focus in $field");
  }

  /**
   * Asserts the chosen values, in the hidden select and for screen readers.
   *
   * @param string $field
   *   The field name.
   * @param string[] $expected
   *   The values, in the order of the options.
   */
  protected function assertChosen(string $field, array $expected): void {
    $read = fn(): array => $this->getSession()->evaluateScript(<<<JS
      (() => {
        const select = document.querySelector("select[name='{$field}[]']");
        const widget = select.parentElement.querySelector('.selectify-select');
        const real = (value) => value !== '_none';
        return [
          [...select.selectedOptions].map((option) => option.value).filter(real),
          [...widget.querySelectorAll('.selectify-available-one-option[aria-selected="true"]')].map((option) => option.dataset.value).filter(real),
        ];
      })()
      JS);
    $this->getSession()->getPage()->waitFor(5, fn() => $read() === [$expected, $expected]);
    $this->assertSame([$expected, $expected], $read(), "Chosen and announced values of $field");
  }

  /**
   * Asserts the options that a search leaves visible.
   *
   * @param string $field
   *   The field name.
   * @param string[] $expected
   *   The values, in the order of the options.
   */
  protected function assertVisibleOptions(string $field, array $expected): void {
    $read = function () use ($field): array {
      $values = [];
      foreach ($this->widget($field)->findAll('css', '.selectify-available-one-option') as $option) {
        if ($option->isVisible()) {
          $values[] = $option->getAttribute('data-value');
        }
      }
      return $values;
    };
    $this->getSession()->getPage()->waitFor(5, fn() => $read() === $expected);
    $this->assertSame($expected, $read(), "Visible options of $field");
  }

  /**
   * Asserts whether the message about the limit shows.
   *
   * @param string $field
   *   The field name.
   * @param bool $shown
   *   Whether it is expected.
   */
  protected function assertLimitMessage(string $field, bool $shown): void {
    $message = $this->widget($field)->find('css', '.selectify-max-selection-message.show');
    $this->assertSame($shown, $message !== NULL, "Limit message of $field");
    if ($message) {
      // The message fades in, and it has no readable text before that.
      $message->waitFor(5, fn() => $message->isVisible());
      $this->assertStringContainsString('You can only select up to 3 options.', $message->getText());
    }
  }

}
