<?php

declare(strict_types=1);

namespace Drupal\Tests\selectify\Kernel;

use Drupal\Core\Asset\AttachedAssets;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests stylesheet order and the Default Admin theme integration.
 *
 * @group selectify
 */
#[Group('selectify')]
#[RunTestsInSeparateProcesses]
class SelectifyLibraryOrderTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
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
  }

  /**
   * The base stylesheet resets the widget, so it must load before the others.
   */
  public function testBaseStylesheetLoadsFirst(): void {
    $widgets = $this->container->get('selectify.helper')->getWidgetLibraries();
    $this->assertNotEmpty($widgets);
    foreach ($widgets as $widget => $libraries) {
      $assets = AttachedAssets::createFromRenderArray(['#attached' => ['library' => $libraries]]);
      $files = array_map('basename', array_keys($this->container->get('asset.resolver')->getCssAssets($assets, FALSE)));
      $selectify = array_values(array_filter($files, static fn (string $file): bool => str_starts_with($file, 'selectify-')));
      $this->assertSame('selectify-base.css', $selectify[0] ?? NULL, "The base stylesheet loads first for $widget.");
    }
  }

  /**
   * The Default Admin files load on that theme, and only there.
   */
  public function testDefaultAdminLibraries(): void {
    if (!$this->container->get('extension.list.theme')->exists('default_admin')) {
      $this->markTestSkipped('Drupal core has the Default Admin theme from 11.5.');
    }
    $this->container->get('theme_installer')->install(['default_admin', 'stark']);

    $this->assertNotContains('selectify/selectify-default-admin', $this->attachedLibraries('stark'));

    $libraries = $this->attachedLibraries('default_admin');
    $this->assertContains('selectify/selectify-default-admin', $libraries);
    $this->assertContains('selectify/selectify-default-admin-colors', $libraries);
    $this->assertNotContains('selectify/selectify-claro', $libraries);

    // A chosen accent keeps its own colors.
    $this->config('selectify.settings')->set('admin_accent_color', 'blue')->save();
    $libraries = $this->attachedLibraries('default_admin');
    $this->assertContains('selectify/selectify-default-admin', $libraries);
    $this->assertNotContains('selectify/selectify-default-admin-colors', $libraries);
  }

  /**
   * Returns the page libraries Selectify attaches while a theme is active.
   *
   * @param string $theme
   *   The theme machine name.
   *
   * @return string[]
   *   The attached library names.
   */
  protected function attachedLibraries(string $theme): array {
    // The helper keeps its configuration for the request, so start clean.
    $this->container->get('kernel')->rebuildContainer();
    $this->container = $this->container->get('kernel')->getContainer();
    $active = $this->container->get('theme.initialization')->getActiveThemeByName($theme);
    $this->container->get('theme.manager')->setActiveTheme($active);
    $attachments = [];
    selectify_page_attachments_alter($attachments);
    return $attachments['#attached']['library'] ?? [];
  }

}
