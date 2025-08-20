<?php

namespace Drupal\inv_serial_tracker\Service;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Class EbsService.
 *
 * @package Drupal\inv_serial_tracker\Service
 */
class EbsService {

  protected $configfactory;

  /**
   * {@inheritdoc}
   */
  public function __construct(ConfigFactoryInterface $config_factory) {

    $this->configfactory = $config_factory;
  }

  /**
   * @return OCI object of ORACLE DB.
   */
  public function connectEBS() {
    $config = $this->configfactory->get('inv_serial_tracker.SerialEnquiryConfig');
    $ebs_str = trim($config->get('ebs_db_string'));
    $ebs_nm = trim($config->get('ebs_username'));
    $ebs_pass = trim($config->get('ebs_password'));
    $connection = oci_connect($ebs_nm, $ebs_pass, $ebs_str);
    return $connection;
  }

  /**
   *
   */
  public function getAllSerialNumberDetails($connection, $serial_number, $sLineNumber) {

    $sdetails = oci_parse($connection, "SELECT iis.OID, iis.INV_SERIAL_SEQ_NBR, iis.INV_LINE_NBR,iis.INV_ORIG_MODEL_SERIAL_NBR, iis.INV_MODEL_SERIAL_NBR,iid.INV_MODEL_NBR, iid.INV_MODEL_DESC FROM INV_INVOICE_SERIAL iis, INV_INVOICE_DETAIL iid WHERE iis.INV_MODEL_SERIAL_NBR = :id_serial AND iis.OID = iid.OID AND iis.INV_LINE_NBR = iid.INV_LINE_NBR AND iis.INV_LINE_NBR = :id_slinenumber");
    oci_bind_by_name($sdetails, ":id_serial", $serial_number, -1);
    oci_bind_by_name($sdetails, ":id_slinenumber", $sLineNumber, -1);

    oci_execute($sdetails);
    return $sdetails;
  }

  /**
   *
   */
  public function getFirstSerialNumberDetails($connection, $serial_number) {
    $sdetails = oci_parse($connection, "SELECT iis.OID, iis.INV_SERIAL_SEQ_NBR, iis.INV_LINE_NBR,iis.INV_ORIG_MODEL_SERIAL_NBR, iis.INV_MODEL_SERIAL_NBR,iid.INV_MODEL_NBR, iid.INV_MODEL_DESC FROM INV_INVOICE_SERIAL iis, INV_INVOICE_DETAIL iid WHERE iis.INV_MODEL_SERIAL_NBR = :id_serial AND iis.OID = iid.OID AND iis.INV_LINE_NBR = iid.INV_LINE_NBR AND iid.INV_LINE_SEQ_NBR = 1");
    oci_bind_by_name($sdetails, ":id_serial", $serial_number, -1);
    oci_execute($sdetails);
    return $sdetails;
  }

  /**
   *
   */
  public function getAddressTypeOne($connection, $oid) {
    $s_adress = oci_parse($connection, "select INV_ORDER_PNT_CUSTOMER_NAME, INV_ORDER_PNT_ADDRESS_1,INV_ORDER_PNT_ADDRESS_2,INV_ORDER_PNT_ADDRESS_3,INV_ORDER_PNT_ADDRESS_4,INV_ORDER_PNT_ADDRESS_5, INV_DATE_SHIPPED from INV_INVOICE where OID = :id_oid");
    oci_bind_by_name($s_adress, ":id_oid", $oid, -1);
    oci_execute($s_adress);
    return oci_fetch_array($s_adress, OCI_BOTH);
  }

  /**
   *
   */
  public function getAddressTypeTwo($connection, $oid) {
    $s_adress_PNI = oci_parse($connection, "select INV_BILL_TO_CUSTOMER_NAME, INV_BILL_TO_ADDRESS_1, INV_BILL_TO_ADDRESS_2,INV_BILL_TO_ADDRESS_3,INV_BILL_TO_ADDRESS_4,INV_BILL_TO_ADDRESS_5, INV_DATE_SHIPPED from INV_INVOICE where OID = :id_oid");
    oci_bind_by_name($s_adress_PNI, ":id_oid", $oid, -1);
    oci_execute($s_adress_PNI);
    return oci_fetch_array($s_adress_PNI, OCI_BOTH);
  }

}
