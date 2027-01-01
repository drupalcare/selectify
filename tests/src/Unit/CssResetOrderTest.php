<?php

declare(strict_types=1);

namespace Drupal\Tests\selectify\Unit;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that a rule resets its element before it styles it.
 *
 * The "all" property clears every declaration above it in the same rule. Tools
 * that sort properties do not know this and move it down.
 *
 * @group selectify
 */
#[Group('selectify')]
class CssResetOrderTest extends UnitTestCase {

  /**
   * Tests that "all" is the first declaration of its rule.
   */
  public function testResetComesFirst(): void {
    $resets = 0;
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 3) . '/css', \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
      if ($file->getExtension() !== 'css') {
        continue;
      }
      $css = preg_replace('~/\*.*?\*/~s', '', file_get_contents($file->getPathname()));
      preg_match_all('~([{;])\s*all\s*:~', $css, $matches);
      foreach ($matches[1] as $before) {
        $resets++;
        $this->assertSame('{', $before, $file->getFilename());
      }
    }
    $this->assertGreaterThan(0, $resets);
  }

}
