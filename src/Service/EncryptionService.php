<?php

namespace Drupal\inv_serial_tracker\Service;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Class EncryptionService.
 *
 * @package Drupal\inv_serial_tracker\Service
 */
class EncryptionService {

  protected $configfactory;
  protected $ciphering;
  protected $encryption_iv;
  protected $encryption_key;

	/**
	 * {@inheritdoc}
	 */
	public function __construct(ConfigFactoryInterface $config_factory) {
		$this->configfactory = $config_factory->get('inv_serial_tracker.SerialEnquiryConfig');
		$this->ciphering = 'AES-128-CTR';
		$this->encryption_iv = '1234567891011121';
		$this->encryption_key = 'GeeksforGeeks';
	}
	
	/**
	 * {@inheritdoc}
	 */
	public function encryptData($string) { 
		// Use openssl_encrypt() function to encrypt the data
		$encryption = openssl_encrypt($string, $this->ciphering, $this->encryption_key, 0, $this->encryption_iv);
		return $encryption;
    }
    
	/**
	 * {@inheritdoc}
	 */
    public function decryptData($string) {
		// Use openssl_encrypt() function to encrypt the data
		$iv_length = openssl_cipher_iv_length($ciphering);
		$decryption = openssl_decrypt($string, $this->ciphering, $this->encryption_key, 0, $this->encryption_iv);
		return $decryption;
    }
	
}
