<?php

namespace Drupal\inv_serial_tracker\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\Yaml\Yaml;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;

/**
 *
 */
class SerialEnquiryConfigForm extends ConfigFormBase {

    /**
     * {@var string Config settings}
     */
    const SETTINGS = 'inv_serial_tracker.SerialEnquiryConfig';
    
    /**
     * @var Drupal\Core\Extension\ModuleHandlerInterface
     */
    protected $modulehandler;

    /**
     * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
     */
    public function __construct(ModuleHandlerInterface $module_handler) {
      $this->modulehandler = $module_handler;
    }

    /**
     * {@inheritdoc}
     */
    public static function create(ContainerInterface $container) {
      // Instantiates this form class.
      return new static(
        $container->get('module_handler')
      );
    }
    /**
     * {@inheritdoc}
     */
    public function getFormId() {
        return 'inv_serial_tracker_config_form';
    }

    /**
     * {@inheritdoc}
     */
    protected function getEditableConfigNames() {
        return [
            static::SETTINGS,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function buildForm(array $form, FormStateInterface $form_state) {

        $config = $this->config(static::SETTINGS);

        $form['url'] = [
            '#type' => 'textfield',
            '#title' => $this->t('URL'),
            '#default_value' => $config->get('url'),
        ];

        $form['onbase_username'] = [
            '#type' => 'textfield',
            '#title' => $this->t('OnBase Username'),
            '#default_value' => $config->get('onbase_username'),
            '#size' => 60,
        ];

        $form['onbase_password'] = [
            '#type' => 'textfield',
            '#title' => $this->t('OnBase Password'),
            '#description' => $this->t('OnBase password. If you have already entered your password before, you should leave this field blank, unless you want to change the stored password.'),
            '#size' => 60,
        ];
        $form['onbase_password_reset'] = [
            '#type' => 'checkbox',
            '#title' => $this->t('Reset OnBase password to default'),
            '#default_value' => 0,
        ];
        
        $form['onbase_data_source'] = [
            '#type' => 'textfield',
            '#title' => $this->t('OnBase Data Source'),
            '#default_value' => $config->get('onbase_data_source'),
            '#size' => 60,
        ];

        $form['ebs_db_string'] = [
            '#type' => 'textarea',
            '#title' => $this->t('EBS DB String'),
            '#default_value' => $config->get('ebs_db_string'),
        ];

        $form['ebs_username'] = [
            '#type' => 'textfield',
            '#title' => $this->t('EBS Username'),
            '#default_value' => $config->get('ebs_username'),
            '#size' => 60,
        ];
        
         $form['ebs_password'] = [
            '#type' => 'textfield',
            '#title' => $this->t('EBS Username'),
            '#description' => $this->t('EBS password. If you have already entered your password before, you should leave this field blank, unless you want to change the stored password.'),
            '#size' => 60,
        ];
        
        $form['ebs_password_reset'] = [
            '#type' => 'checkbox',
            '#title' => $this->t('Reset EBS password to default'),
            '#default_value' => 0,
        ];

        $form['details_page_headiing_text'] = [
            '#type' => 'textfield',
            '#title' => $this->t('Details page heading block id'),
            '#default_value' => $config->get('details_page_headiing_text'),
            '#size' => 60,
        ];

        $form['no_result_before_blockid'] = [
            '#type' => 'textfield',
            '#title' => $this->t('Before - No Result Block ID'),
            '#default_value' => $config->get('no_result_before_blockid'),
            '#size' => 60,
        ];
        $form['no_result_after_blockid'] = [
            '#type' => 'textfield',
            '#title' => $this->t('After - No Result Block ID'),
            '#default_value' => $config->get('no_result_after_blockid'),
            '#size' => 60,
        ];
        $form['genric_error_msg'] = [
            '#type' => 'textfield',
            '#title' => $this->t('Add Generic Error Message'),
            '#default_value' => $config->get('genric_error_msg'),
            '#size' => 60,
        ];
        $form['submit'] = [
            '#type' => 'submit',
            '#value' => $this->t('Save'),
        ];
        return $form;
    }

    /**
     * {@inheritdoc}
     */
    public function validateForm(array &$form, FormStateInterface $form_state) {
        parent::validateForm($form, $form_state);
    }

    /**
     * {@inheritdoc}
     */
    public function submitForm(array &$form, FormStateInterface $form_state) {
        // Retrieve the configuration.
        $config = $this->configFactory->getEditable(static::SETTINGS);
        
        // Set the submitted configuration setting
       $config->set('url', $form_state->getValue('url'))
        ->set('onbase_username', $form_state->getValue('onbase_username'))
        ->set('onbase_data_source', $form_state->getValue('onbase_data_source'))
        ->set('ebs_db_string', $form_state->getValue('ebs_db_string'))
        ->set('ebs_username', $form_state->getValue('ebs_username'))   
        ->set('details_page_headiing_text', $form_state->getValue('details_page_headiing_text'))
        ->set('no_result_before_blockid', $form_state->getValue('no_result_before_blockid'))
        ->set('no_result_after_blockid', $form_state->getValue('no_result_after_blockid'))
        ->set('genric_error_msg', $form_state->getValue('genric_error_msg'));
       //Change the password if updated the password fields.
        if($form_state->getValue('onbase_password') != '') {
            $config->set('onbase_password', $form_state->getValue('onbase_password'));
        }
        if($form_state->getValue('ebs_password') != '') {
            $config->set('ebs_password', $form_state->getValue('ebs_password'));
        }
        
        //Reset and get the default values from the module config/install folder.
        if($form_state->getValue('onbase_password_reset') == 1) {
            $yaml = new Yaml();

            $module_path = $this->modulehandler->getModule(get_current_module_name())->getPath() . "/config/install/";
            $file = $module_path . static::SETTINGS . ".yml";
            $data = $yaml->parse(file_get_contents($file));
            $config->set('onbase_password', $data['onbase_password']);
        }
        
        if($form_state->getValue('ebs_password_reset') == 1) {
            $module_path = $this->modulehandler->getModule(get_current_module_name())->getPath() . "/config/install/";
            $file = $module_path . static::SETTINGS . ".yml";
            $data = $yaml->parse(file_get_contents($file));
            $config->set('ebs_password', $data['ebs_password']);
        }
        
        $config->save();
        parent::submitForm($form, $form_state);
    }

}
