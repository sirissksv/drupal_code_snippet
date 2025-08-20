<?php

namespace Drupal\inv_serial_tracker\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Http\RequestStack;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Url;

/**
 *
 */
class SerialInquiryForm extends FormBase {

  /**
   * The request_stack.
   *
   * @var \Drupal\Core\Http\RequestStack
   */
  protected $requeststack;

  /**
   * {@inheritdoc}
   */
  public function __construct(RequestStack $request_stack) {
    $this->requeststack = $request_stack->getCurrentRequest();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('request_stack')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'inv_serial_inquiry_form';
  }

  /**
   *
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form_state->setMethod('GET');
    $serialNumber = (NULL !== $this->requeststack->query->get('serialNumber')) ? \Drupal::service('inv_serial_tracker.encryption')->decryptData($this->requeststack->query->get('serialNumber')) : "";
    $old_tracking = (NULL !== $this->requeststack->query->get('oldSerialTracking')) ? $this->requeststack->query->get('oldSerialTracking') : "";

    $form['heading'] = [
      '#markup' => "<div class'top-heading-serial'><span class='xlrg-bold-arial-navy'>Serial Number Tracking</span></div>",
    ];
    if ($old_tracking == "") {
      $url = Url::fromRoute('inv_serial_tracker.serial_inquiry', ['oldSerialTracking' => 'old', 'serialNumber' => '', 'action' => 'search'], ['absolute' => TRUE]);
      $txt = $this->t("View serial numbers for products manufactured <span style='font-weight: bold;'>before</span> October 3, 2005.");
    }
    else {
      $url = Url::fromRoute('inv_serial_tracker.serial_inquiry', ['oldSerialTracking' => '', 'serialNumber' => '', 'action' => 'search'], ['absolute' => TRUE]);
      $txt = $this->t("View serial numbers for products manufactured <span style='font-weight: bold;'>after</span> October 2, 2005.");
    }

    $form['link'] = [
      '#title' => $txt,
      '#type' => 'link',
      '#url' => $url,
      '#attributes' => [
        'class' => ['OldNewSerialLink'],
      ],
    ];
    $form['serialNumber'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Serial Number:'),
      '#value' => $serialNumber,
      // '#required' => TRUE,
      '#attributes' => [
        'class' => ['med-bold-arial'],
        'id' => ['serialNumber'],
        'autocomplete' => ["off"],
      ],
    ];
    $form['oldSerialTracking'] = [
      '#type' => 'hidden',
      '#value' => $old_tracking,
    ];
    $form['action'] = [
      '#type' => 'hidden',
      '#value' => "search",
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Search'),
      '#button_type' => 'primary',
	  '#name' => '',
    ];
    $form['actions']['submit']['#attributes']['class'][] = 'serial-inquery-submit';
	$form['#after_build'][] = [get_class($this), 'afterBuild'];
    return $form;
  }

  /**
   *
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // if(strlen($form_state->getValue('student_rollno')) < 8) {
    //  $form_state->setErrorByName('student_rollno', $this->t('Please enter a valid Enrollment Number'));
    // }.
  }

  /**
   *
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {

  }
  
  public static function afterBuild(array $form, FormStateInterface $form_state) {
    unset($form['form_token']);
    unset($form['form_build_id']);
    unset($form['form_id']);
    return $form;
  }

}
