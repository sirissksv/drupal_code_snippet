<?php

namespace Drupal\inv_serial_tracker\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
/**
 * An EncyptionController controller.
 */
class EncyptionController extends ControllerBase {

    /**
     * Returns a render-able array for a test page.
     */
    public function strEnocde(Request $request) {
		$hash = \Drupal::service('inv_serial_tracker.encryption')->encryptData($request->query->get("serialno"));
		return new Response($hash);
    }
}
