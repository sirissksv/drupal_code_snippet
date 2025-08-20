<?php

namespace Drupal\inv_serial_tracker\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Class TwigExtension.
 *
 * @package Drupal\inv_serial_tracker\Twig
 */
class TwigExtension extends AbstractExtension {

	public function getFilters() {
	  return [
		new TwigFilter('ssl_enocde', [$this, 'twigEncode']),
	  ];
	}

	public function twigEncode($text) {
	  $text = \Drupal::service('inv_serial_tracker.encryption')->encryptData($text);
	  return $text;
	}

}
