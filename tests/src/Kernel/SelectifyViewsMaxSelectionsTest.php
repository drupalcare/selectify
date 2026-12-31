<?php

declare(strict_types=1);

namespace Drupal\Tests\selectify\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Render\Element;
use Drupal\KernelTests\KernelTestBase;
use Drupal\selectify\Form\SelectifySettingsForm;
use Drupal\selectify\Hook\SelectifyHooks;
use Drupal\views\Entity\View;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the maximum number of choices in Views exposed filters.
 *
 * @group selectify
 */
#[Group('selectify')]
#[RunTestsInSeparateProcesses]
class SelectifyViewsMaxSelectionsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'views',
    'path_alias',
    'selectify',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('path_alias');
    $this->installConfig(['system', 'selectify']);
    $this->config('selectify.settings')->set('disabled_pages', '')->save();
    $this->container->get('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
  }

  /**
   * A per-filter limit reaches that filter only.
   */
  public function testPerFilterLimit(): void {
    $this->config('selectify.settings')
      ->set('apply_site_wide', FALSE)
      ->set('widget_for_filters', [
        'people:page_1' => [
          'widget' => 'selectify_tags',
          'exposed_form_id' => 'views-exposed-form-people-page_1',
          'max_selections' => [['identifier' => 'roles', 'max' => 3]],
        ],
      ])
      ->save();

    $form = $this->preprocess();
    $this->assertSame('3', $form['roles']['#attributes']['data-max-selections']);
    $this->assertArrayNotHasKey('data-max-selections', $form['other']['#attributes']);
    $this->assertArrayNotHasKey('data-max-selections', $form['single']['#attributes']);

    // The limit and its message reach the page.
    $html = (string) $this->container->get('renderer')->renderInIsolation($form['roles']);
    $this->assertStringContainsString('data-max-selections="3"', $html);
    $this->assertStringContainsString('You can only select up to 3 options.', $html);
    $html = (string) $this->container->get('renderer')->renderInIsolation($form['other']);
    $this->assertStringNotContainsString('You can only select up to', $html);
  }

  /**
   * Every widget prints the limit, its message and no space between tags.
   */
  public function testEveryWidgetPrintsLimit(): void {
    foreach (array_keys($this->container->get('selectify.helper')->getWidgetClasses()) as $widget) {
      $this->config('selectify.settings')
        ->set('global_selectify_widget', $widget)
        ->set('global_max_selections', 3)
        ->save();
      $form = $this->preprocess();
      $html = (string) $this->container->get('renderer')->renderInIsolation($form['roles']);
      $this->assertStringContainsString('data-max-selections="3"', $html, $widget);
      $this->assertStringContainsString('You can only select up to 3 options.', $html, $widget);
      $this->assertDoesNotMatchRegularExpression('/<div class="options-inner">\s/', $html, $widget);
    }
  }

  /**
   * The site-wide limit reaches every filter that allows many values.
   */
  public function testSiteWideLimit(): void {
    $form = $this->preprocess();
    $this->assertArrayNotHasKey('data-max-selections', $form['roles']['#attributes']);

    $this->config('selectify.settings')->set('global_max_selections', 4)->save();
    $form = $this->preprocess();
    $this->assertSame('4', $form['roles']['#attributes']['data-max-selections']);
    $this->assertSame('4', $form['other']['#attributes']['data-max-selections']);
    $this->assertArrayNotHasKey('data-max-selections', $form['single']['#attributes']);
  }

  /**
   * The settings form saves a limit, and "None" removes the widget again.
   */
  public function testSettingsForm(): void {
    // A checkbox left out of a programmed submit keeps its saved value.
    $this->config('selectify.settings')->set('apply_site_wide', FALSE)->save();
    View::create([
      'id' => 'people',
      'label' => 'People',
      'base_table' => 'users_field_data',
      'display' => [
        'default' => [
          'id' => 'default',
          'display_title' => 'Default',
          'display_plugin' => 'default',
          'position' => 0,
          'display_options' => [
            'filters' => [
              'roles_target_id' => [
                'id' => 'roles_target_id',
                'table' => 'user__roles',
                'field' => 'roles_target_id',
                'plugin_id' => 'user_roles',
                'exposed' => TRUE,
                'expose' => [
                  'identifier' => 'roles.any',
                  'label' => 'Roles',
                  'multiple' => TRUE,
                ],
              ],
            ],
          ],
        ],
      ],
    ])->save();

    $this->submit(['widget' => 'selectify_tags', 'max_selections' => ['roles.any' => '3']]);
    $this->assertSame(
      [['identifier' => 'roles.any', 'max' => 3]],
      $this->config('selectify.settings')->get('widget_for_filters')['people:default']['max_selections'],
    );

    // An empty number means no limit.
    $this->submit(['widget' => 'selectify_tags', 'max_selections' => ['roles.any' => '']]);
    $this->assertArrayNotHasKey('max_selections', $this->config('selectify.settings')->get('widget_for_filters')['people:default']);

    $this->submit(['widget' => 'none', 'max_selections' => ['roles.any' => '3']]);
    $this->assertSame([], $this->config('selectify.settings')->get('widget_for_filters'));
  }

  /**
   * A limit is offered only for filters that get a Selectify widget.
   */
  public function testLimitNeedsWidget(): void {
    $this->config('selectify.settings')->set('apply_site_wide', FALSE)->save();
    $filter = [
      'id' => 'roles_target_id',
      'table' => 'user__roles',
      'field' => 'roles_target_id',
      'plugin_id' => 'user_roles',
      'exposed' => TRUE,
    ];
    $expose = ['identifier' => 'plain', 'label' => 'Plain', 'multiple' => TRUE];
    $items = array_fill(1, 4, ['title' => 'Group', 'operator' => 'or', 'value' => []]);
    $group = [
      'identifier' => 'short',
      'label' => 'Short',
      'multiple' => TRUE,
      'widget' => 'select',
      'default_group_multiple' => [],
    ];
    View::create([
      'id' => 'people',
      'label' => 'People',
      'base_table' => 'users_field_data',
      'display' => [
        'default' => [
          'id' => 'default',
          'display_title' => 'Default',
          'display_plugin' => 'default',
          'position' => 0,
          'display_options' => [
            'filters' => [
              'plain' => ['id' => 'plain', 'expose' => $expose] + $filter,
              'operator' => [
                'id' => 'operator',
                'expose' => ['identifier' => 'operator', 'use_operator' => TRUE, 'operator_id' => 'op'] + $expose,
              ] + $filter,
              'short' => [
                'id' => 'short',
                'is_grouped' => TRUE,
                'expose' => ['identifier' => 'short_expose'] + $expose,
                'group_info' => $group + ['group_items' => $items],
              ] + $filter,
              'long' => [
                'id' => 'long',
                'is_grouped' => TRUE,
                'expose' => ['identifier' => 'long_expose'] + $expose,
                'group_info' => ['identifier' => 'long', 'group_items' => $items + [5 => $items[1]]] + $group,
              ] + $filter,
            ],
          ],
        ],
      ],
    ])->save();

    $form = $this->container->get('form_builder')->getForm(SelectifySettingsForm::class);
    $offered = [];
    $collect = static function (array $elements) use (&$collect, &$offered): void {
      foreach (Element::children($elements) as $key) {
        $name = $elements[$key]['#name'] ?? '';
        if (is_string($name) && str_contains($name, '[max_selections][')) {
          $offered[] = $name;
        }
        $collect($elements[$key]);
      }
    };
    $collect($form);
    $this->assertSame([
      'selectify_widgets[people][filters_table][people:default][max_selections][plain]',
      'selectify_widgets[people][filters_table][people:default][max_selections][long]',
    ], $offered);
  }

  /**
   * Submits the settings form in per-view mode.
   *
   * @param array $row
   *   The submitted values of the "people" default display.
   *
   * @phpstan-param array<mixed> $row
   */
  protected function submit(array $row): void {
    $form_state = new FormState();
    $form_state->setValues([
      'selectify_widgets' => ['people' => ['filters_table' => ['people:default' => $row]]],
    ]);
    $this->container->get('form_builder')->submitForm(SelectifySettingsForm::class, $form_state);
    $this->assertSame([], $form_state->getErrors());
  }

  /**
   * Runs the exposed form preprocess on a form with three filters.
   *
   * @return array
   *   The form after the preprocess.
   *
   * @phpstan-return array<mixed>
   */
  protected function preprocess(): array {
    // The helper keeps its configuration for the request, so start clean.
    $this->container->get('kernel')->rebuildContainer();
    $this->container = $this->container->get('kernel')->getContainer();
    $select = ['#type' => 'select', '#options' => ['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E']];
    // The form builder adds the attribute on a real form.
    $many = ['#multiple' => TRUE, '#attributes' => ['multiple' => 'multiple']];
    $variables = [
      'form' => [
        '#id' => 'views-exposed-form-people-page-1',
        'roles' => $select + $many + ['#id' => 'edit-roles', '#name' => 'roles[]'],
        'other' => $select + $many + ['#id' => 'edit-other', '#name' => 'other[]'],
        'single' => $select + ['#id' => 'edit-single', '#name' => 'single'],
      ],
    ];
    $this->container->get('class_resolver')
      ->getInstanceFromDefinition(SelectifyHooks::class)
      ->preprocessViewsExposedForm($variables);
    return $variables['form'];
  }

}
