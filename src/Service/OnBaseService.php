<?php

namespace Drupal\inv_serial_tracker\Service;

use GuzzleHttp\Client;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Drupal\Core\Logger\LoggerChannelFactory;

/**
 * Class OnBaseService.
 *
 * @package Drupal\inv_serial_tracker\Service
 */
class OnBaseService {

  protected $configfactory;
  protected $logmsg;

  /**
   * {@inheritdoc}
   */
  public function __construct(ConfigFactoryInterface $config_factory, LoggerChannelFactory $log_msg) {

    $this->configfactory = $config_factory;
    $this->logmsg = $log_msg->get('serial_tracker');
  }

  /**
   * Return XMl response from OnBase.
   */
  public function requestOnBase($strXML) {

    $config = $this->configfactory->get('inv_serial_tracker.SerialEnquiryConfig');
    $request_uri = $config->get('url');
    $client = new Client(['http_errors' => FALSE]);
    try {
      $response = $client->request('POST', trim($request_uri), [
        'headers' => [
          'Content-Type' => 'application/x-www-form-urlencoded',
        ],
        'body' => $strXML,
      ]);

      $chkauth = $this->checkAuthentication($response);
      if ($chkauth == "exp-connection") {
        $err_type = "exp-connection";
        return $err_type;
      }
      else {
        return $chkauth;
      }
    }
    catch (ConnectException $e) {
      $err_type = "exp-connection";
      $this->logmsg->error('<pre><code>' . print_r($e->getMessage(), TRUE) . '</code></pre>');
      return $onbase_err = $err_type;
    }
    catch (RequestException $e) {
      $err_type = "exp-connection";
      $this->logmsg->error('<pre><code>' . print_r($e->getMessage(), TRUE) . '</code></pre>');
      return $onbase_err = $err_type;
    }
  }

  /**
   *
   */
  public function GUID() {
    if (function_exists('com_create_guid') === TRUE) {
      return trim(com_create_guid(), '{}');
    }
    return sprintf('%04X%04X-%04X-%04X-%04X-%04X%04X%04X', mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(16384, 20479), mt_rand(32768, 49151), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535));
  }

  /**
   *
   */
  public function xmlHtmlEntityDecode($xml) {

    $xml = str_replace("&lt;", "<", $xml);
    $xml = str_replace("&amp;lt;", "<", $xml);
    $xml = str_replace("&gt;", ">", $xml);
    $xml_decoded = str_replace("&amp;gt;", ">", $xml);
    return $xml_decoded;
  }

  /**
   *
   */
  public function getSessionIDFromXMLPayload($xml) {

    $xmlObj = new \SimpleXMLElement($xml);
    $object = simplexml_load_string($xmlObj);
    return reset($object->response->parameters->parameter->value);
  }

  /**
   *
   */
  public function getDocumentIDFromXMLPayload($xml) {

    $xml_decoded = $this->xmlHtmlEntityDecode($xml);
    $xmlObj = new \SimpleXMLElement($xml_decoded);
    return reset($xmlObj->responseList->response->parameters->parameter->value->DocumentCollection->Document->ID);
  }

  /**
   *
   */
  public function getDocumentFromXMLPayload($xml) {

    $xml_decoded = $this->xmlHtmlEntityDecode($xml);
    $xmlObj = new \SimpleXMLElement($xml_decoded);
    $base64_encoded_doc = reset($xmlObj->responseList->response->parameters->parameter->value->Document->DocumentData);
    $base64_decoded_doc = base64_decode($base64_encoded_doc);
    $document_object = json_decode(json_encode(simplexml_load_string($base64_decoded_doc)));
    return $document_object;
  }

  /**
   *
   */
  public function checkAuthentication($response) {
    $response_chk = $response->getBody()->getContents();
    $xml_decoded = $this->xmlHtmlEntityDecode($response_chk);
    $xmlObj = new \SimpleXMLElement($xml_decoded);
    if (isset($xmlObj) && ($xmlObj->responseList->response->error->errorCode == 'SESSION_AUTHENTICATION_FAILED')) {
      $err_type = "exp-connection";
      $this->logmsg->error('<pre><code>' . print_r($xmlObj, TRUE) . '</code></pre>');
      return $err_type;
    }
    else {
      return $response_chk;
    }
  }

}
