<?php

declare(strict_types=1);

namespace Drupal\selectify\TwigExtension;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Provides Twig extensions for Selectify.
 */
class SelectifyTwigExtension extends AbstractExtension {

  /**
   * {@inheritdoc}
   */
  public function getFilters(): array {
    return [
      new TwigFilter('selectify_clean_id', $this->cleanId(...)),
      new TwigFilter('selectify_spaceless', $this->spaceless(...), [
        'pre_escape' => 'html',
        'is_safe' => ['html'],
      ]),
    ];
  }

  /**
   * Sanitizes a string to be used as a valid HTML ID.
   *
   * @param string|null $string
   *   The string to clean. Can be null for optional form values.
   *
   * @return string
   *   The cleaned ID, or empty string if null.
   */
  public function cleanId(?string $string): string {
    if ($string === NULL || $string === '') {
      return '';
    }

    $cleaned = preg_replace('/[^a-zA-Z0-9_-]/', '-', $string);

    return $cleaned ?? '';
  }

  /**
   * Removes the whitespace between HTML tags.
   *
   * Replaces Twig's own "spaceless" filter, deprecated since Twig 3.12.
   *
   * @param string|null $content
   *   The rendered HTML.
   *
   * @return string
   *   The HTML without whitespace between tags.
   */
  public function spaceless(?string $content): string {
    return trim(preg_replace('/>\s+</', '><', $content ?? '') ?? '');
  }

}
