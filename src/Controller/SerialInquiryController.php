<?php

namespace Drupal\inv_serial_tracker\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\Request;
use Drupal\inv_serial_tracker\Service\OnBaseService;
use Drupal\inv_serial_tracker\Service\EbsService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactory;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\inv_serial_tracker\Service\EncryptionService;

/**
 * An SerialInquiryController controller.
 */
class SerialInquiryController extends ControllerBase {

    /**
     * The form builder.
     *
     * @var \Drupal\Core\Form\FormBuilderInterface
     */
    protected $formbuilder;

    /**
     * The inv_serial_tracker.onbase.
     *
     * @var Drupal\inv_serial_tracker\Service\OnBaseService
     */
    protected $onbase;

    /**
     * The inv_serial_tracker.ebs.
     *
     * @var Drupal\inv_serial_tracker\Service\EbsService
     */
    protected $ebs;
	
    /**
     * The encyptionservice.
     *
     * @var Drupal\inv_serial_tracker\Service\EncryptionService
     */
	protected $encyptionservice;
    protected $guid;
    protected $configfactory;
    protected $logmsg;

    /**
     * {@inheritdoc}
     */
    public function __construct(FormBuilderInterface $form_builder, OnBaseService $onbase, EbsService $ebs, ConfigFactoryInterface $config_factory, LoggerChannelFactory $log_msg, EncryptionService $encyptionservice) {
        $this->formbuilder = $form_builder;
		$this->encyptionservice = $encyptionservice;
        $this->onbase = $onbase;
        $this->ebs = $ebs;
        $this->guid = $this->onbase->GUID();
        $this->configfactory = $config_factory->get('inv_serial_tracker.SerialEnquiryConfig');
        $this->logmsg = $log_msg->get('serial_tracker');
    }

    /**
     * {@inheritdoc}
     */
    public static function create(ContainerInterface $container) {
        return new static(
			$container->get('form_builder'),
			$container->get('inv_serial_tracker.onbase'),
			$container->get('inv_serial_tracker.ebs'),
			$container->get('config.factory'),
			$container->get('logger.factory'),
			$container->get('inv_serial_tracker.encryption')
        );
    }

    /**
     * Returns a render-able array for a test page.
     */
    public function LoadSerialInquiry(Request $request) {

        $onbase_nm = trim($this->configfactory->get('onbase_username'));
        $onbase_pass = trim($this->configfactory->get('onbase_password'));
        $onbase_datasoure = trim($this->configfactory->get('onbase_data_source'));
        $serial_inquiry_form = $this->formbuilder->getForm('Drupal\inv_serial_tracker\Form\SerialInquiryForm');
        $serialNumber = (null !== $request->query->get('serialNumber')) ? $this->encyptionservice->decryptData($request->query->get('serialNumber')) : "";
        $is_old_serial = $request->query->get('oldSerialTracking') == "old" ? TRUE : FALSE;
        if (NULL != $serialNumber) {
            if ($is_old_serial) {
                $address_details = [];
                $flag_details_page = (NULL !== $request->query->get("s_no")) ? TRUE : FALSE;
                $s_no = (NULL !== $request->query->get("s_no")) ? $request->query->get("s_no") : "";
                $connection = $this->ebs->connectEBS();
                $error = oci_error();
                if ($error) {
                    $conn_err = $error['code'] . " " . $error['message'];
                    $this->logmsg->error('<pre><code>' . print_r($conn_err, TRUE) . '</code></pre>');
                    return [
                        '#theme' => 'serial_tracker_view',
                        '#serial_inquiry_form' => $serial_inquiry_form,
                        '#db_connection' => $conn_err,
                        '#cache' => [
                            'max-age' => 0,
                        ],
                    ];
                }
                if ($connection) {
                    if ($flag_details_page) {
                        $sLineNumber = $this->encyptionservice->decryptData($request->query->get('sLineNumber'));
                        $sdetails = $this->ebs->getAllSerialNumberDetails($connection, $serialNumber, $sLineNumber);
                    } else {
                        $sdetails = $this->ebs->getFirstSerialNumberDetails($connection, $serialNumber);
                    }
                    $serial_inquiry_result = [];

                    while (($serial_details = oci_fetch_array($sdetails, OCI_BOTH)) != FALSE) {
                        if ($flag_details_page && empty($serial_inquiry_result)) {
                            $oid = $serial_details['OID'];

                            $s_adress_serial_details = $this->ebs->getAddressTypeOne($connection, $oid);

                            $s_adress_PNI_serial_details = $this->ebs->getAddressTypeTwo($connection, $oid);

                            $address_details = [
                                'CUSTOMER_NAME' => $s_adress_serial_details['INV_ORDER_PNT_CUSTOMER_NAME'] ?? $s_adress_PNI_serial_details['INV_BILL_TO_CUSTOMER_NAME'],
                                'ADDRESS_1' => $s_adress_serial_details['INV_ORDER_PNT_ADDRESS_1'] ?? $s_adress_PNI_serial_details['INV_BILL_TO_ADDRESS_1'],
                                'ADDRESS_2' => $s_adress_serial_details['INV_ORDER_PNT_ADDRESS_2'] ?? $s_adress_PNI_serial_details['INV_BILL_TO_ADDRESS_2'],
                                'ADDRESS_3' => $s_adress_serial_details['INV_ORDER_PNT_ADDRESS_3'] ?? $s_adress_PNI_serial_details['INV_BILL_TO_ADDRESS_3'],
                                'ADDRESS_4' => $s_adress_serial_details['INV_ORDER_PNT_ADDRESS_4'] ?? $s_adress_PNI_serial_details['INV_BILL_TO_ADDRESS_4'],
                                'ADDRESS_5' => $s_adress_serial_details['INV_ORDER_PNT_ADDRESS_5'] ?? $s_adress_PNI_serial_details['INV_BILL_TO_ADDRESS_5'],
                                'INV_DATE_SHIPPED' => $s_adress_serial_details['INV_DATE_SHIPPED'],
                            ];
                            oci_free_statement($s_adress_serial_details);
                            oci_free_statement($s_adress_PNI_serial_details);
                        }
                        $serial_inquiry_result[] = [
                            'INV_ORIG_MODEL_SERIAL_NBR' => $serial_details['INV_ORIG_MODEL_SERIAL_NBR'],
                            'INV_MODEL_NBR' => $serial_details['INV_MODEL_NBR'] ?? "",
                            'INV_LINE_NBR' => $serial_details['INV_LINE_NBR'] ?? "",
                            'INV_MODEL_DESC' => $serial_details['INV_MODEL_DESC'] ?? "",
                        ];
                    }
                    oci_free_statement($sdetails);
                    oci_close($connection);
                    return [
                        '#theme' => 'serial_tracker_view',
                        '#serial_inquiry_form' => $serial_inquiry_form,
                        '#serial_inquiry_result' => $serial_inquiry_result,
                        '#flag_details_page' => $flag_details_page,
                        '#serial_number' => $serialNumber,
                        '#DocID' => $s_no,
                        '#is_old_serial' => $is_old_serial,
                        '#order_detials' => $address_details,
                        '#db_connection' => $conn_err,
                        '#cache' => [
                            'contexts' => [
                                'url.path',
                                'url.query_args:serialNumber',
                                'url.query_args:oldSerialTracking',
                                'url.query_args:sLineNumber',
                                'url.query_args:s_no',
                                'url.query_args:action',
                                'url.query_args:err',
                            ],
                        ],
                    ];
                } else {
                    $error_msg = "Check EBS connection";
                }
            }
			else {
                $flag_details_page = (NULL !== $request->query->get("DocID")) ? TRUE : FALSE;
                $session_xml = "strXML=<requestList LCID='en-US'><request guid='$this->guid'><action>Connect</action><serviceProvider>OnBase</serviceProvider><parameters><parameter><name>datasource</name><value>$onbase_datasoure</value></parameter><parameter><name>password</name><value>$onbase_pass</value></parameter><parameter><name>username</name><value>$onbase_nm</value></parameter></parameters></request></requestList>";
                $onBase_session = $this->onbase->requestOnBase($session_xml);
                $onbase_err = '';
                if ($onBase_session != 'exp-connection') {

                    $sessionID = $this->onbase->getSessionIDFromXMLPayload($onBase_session);
                    $serial_number_xml = "strXML=<requestList LCID='en-US'><request guid='$this->guid'><authenticationToken><parameters><parameter><name>sessionID</name><value>$sessionID</value></parameter></parameters></authenticationToken><action>QueryDocuments</action><serviceProvider>OnBase</serviceProvider><parameters><parameter><name>queryToken</name><value><![CDATA[<QueryToken><QueryItem NAME='Document'/><QueryCategories><QueryCategory NAME='DocumentType'><QueryObject NAME='INV - Invoice XML'/></QueryCategory></QueryCategories><QueryKeywords><QueryKeyword NAME='Serial Number' OPERATOR='=' CONNECTOR='AND'>$serialNumber</QueryKeyword></QueryKeywords><QueryConstraints/></QueryToken>]]></value></parameter><parameter><name>count</name><value>10</value></parameter></parameters></request></requestList>";
                    $doc_by_serial_number = $this->onbase->requestOnBase($serial_number_xml);
                    $document_ID = $this->onbase->getDocumentIDFromXMLPayload($doc_by_serial_number);

                    $get_document_xml = "strXML=<requestList LCID='en-US'><request guid='$this->guid'><authenticationToken><parameters><parameter><name>sessionID</name><value>$sessionID</value></parameter></parameters></authenticationToken><action>GetDocumentData</action><serviceProvider>OnBase</serviceProvider><parameters><parameter><name>docID</name><value>$document_ID</value></parameter><parameter><name>render-keywords</name><value>false</value></parameter><parameter><name>contentType</name><value>Native Format</value></parameter></parameters></request></requestList>";

                    $document_data = $this->onbase->requestOnBase($get_document_xml);
                    $full_dom_object = $this->onbase->getDocumentFromXMLPayload($document_data);

                    $destroy_session_xml = "strXML=<requestList LCID='en-US'><request guid='$this->guid'><action>Disconnect</action><serviceProvider>OnBase</serviceProvider><parameters><parameter><name>sessionID</name><value>$sessionID</value></parameter></parameters></request></requestList>";
                    $this->onbase->requestOnBase($destroy_session_xml);
                } else {
                    $onbase_err = 'Onbase Could not resolve host';
                }
            }
        }

        return [
            '#theme' => 'serial_tracker_view',
            '#serial_inquiry_form' => $serial_inquiry_form,
            '#serial_inquiry_result' => $full_dom_object,
            '#flag_details_page' => $flag_details_page,
            '#serial_number' => $serialNumber,
            '#DocID' => $this->encyptionservice->decryptData($document_ID),
            '#is_old_serial' => $is_old_serial,
            '#onbase_err' => $onbase_err,
            '#cache' => [
                'contexts' => [
                    'url.path',
                    'url.query_args:serialNumber',
                    'url.query_args:oldSerialTracking',
                    'url.query_args:action',
                    'url.query_args:DocID',
                //'url.query_args:err',
                ],
            ],
        ];
    }
}
