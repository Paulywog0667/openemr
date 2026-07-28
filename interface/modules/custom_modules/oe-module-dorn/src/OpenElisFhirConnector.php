<?php

namespace OpenEMR\Modules\Dorn;

use OpenEMR\Modules\Dorn\models\ApiResponseViewModel;

class OpenElisFhirConnector
{
    private static function formatUuid($uuid)
    {
        $hex = bin2hex($uuid);

        return strtolower(
            substr($hex, 0, 8) . "-" .
            substr($hex, 8, 4) . "-" .
            substr($hex, 12, 4) . "-" .
            substr($hex, 16, 4) . "-" .
            substr($hex, 20)
        );
    }
    public static function sendOrder($orderId): ApiResponseViewModel
    {
        $response = new ApiResponseViewModel();

        $porow = ProcedureSqlStatements::getProcedureOrder($orderId);
error_log(
    "FHIR POROW KEYS: " .
    implode(',', array_keys($porow))
);
        $orderDxs = ProcedureSqlStatements::getProcedureCode($orderId);

$firstTest = null;

foreach ($orderDxs as $dx) {
    $firstTest = $dx;
    break;
}

error_log("FHIR ORDER ID: " . $orderId);

error_log(
    "FHIR POROW RAW: " .
    print_r($porow, true)
);

error_log(
    "FHIR ORDERDXS RAW: " .
    print_r($orderDxs, true)
);
$testData = $orderDxs->fields;

error_log(
    "FHIR TESTDATA RAW: " .
    print_r($testData, true)
);

error_log(
    "FHIR PID: " . $porow['pid']
);

error_log(
    "FHIR PROVIDER USER ID: " . $porow['user_id']
);
error_log(
    "FHIR PROVIDER UUID RAW: " .
    print_r($porow['user_uuid'] ?? null, true)
);

error_log(
    "FHIR PROVIDER UUID HEX: " .
    bin2hex($porow['user_uuid'])
);
error_log(
    "FHIR LOCATION ID: " .
    ($porow['location_id'] ?? 'NONE')
);

error_log(
    "FHIR FACILITY NAME: " .
    ($porow['facility_name'] ?? 'NONE')
);

error_log(
    "FHIR FACILITY UUID: " .
    (
        isset($porow['facility_uuid'])
        ? self::formatUuid($porow['facility_uuid'])
        : 'NONE'
    )
);

error_log(
    "FHIR FACILITY UUID RAW: " .
    print_r($porow['facility_uuid'] ?? null, true)
);


error_log(
    "FHIR LOCATION ID: " .
    ($porow['location_id'] ?? 'NONE')
);
error_log(
    "FHIR PATIENT UUID RAW: " .
    print_r($porow['uuid'] ?? null, true)
);

error_log(
    "FHIR PROVIDER NAME RAW: " .
    trim(($porow['docfname'] ?? '') . ' ' . ($porow['doclname'] ?? ''))
);
error_log(
    "FHIR DOCNPI: " .
    ($porow['docnpi'] ?? 'NONE')
);

error_log(
    "FHIR ORDER UUID: " .
    ($porow['uuid'] ?? 'NONE')
);
error_log(
    "FHIR UUID HEX: " .
    bin2hex($porow['uuid'])
);

$patientPayload = [
    "resourceType" => "Patient",
    "id" => self::formatUuid($porow['uuid']),

    "identifier" => [[
        "value" => (string)$porow['pid']
    ]],

    "name" => [[
        "family" => $porow['lname'],
        "given" => [
            $porow['fname']
        ]
    ]],

    "birthDate" => $porow['DOB'],

    "gender" => (
        strtolower($porow['sex']) === 'male'
            ? 'male'
            : (
                strtolower($porow['sex']) === 'female'
                    ? 'female'
                    : 'unknown'
            )
    )
];


$patientCh = curl_init(
    "https://external-fhir-api:8443/fhir/Patient/" .
    self::formatUuid($porow['uuid'])
);

error_log(
    "FHIR PATIENT PAYLOAD: " .
    json_encode($patientPayload, JSON_PRETTY_PRINT)
);
curl_setopt_array($patientCh, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "PUT",
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/fhir+json"
    ],
    CURLOPT_POSTFIELDS => json_encode($patientPayload),
    CURLOPT_SSLCERT => "/tmp/openelis-client.crt",
    CURLOPT_SSLKEY => "/tmp/openelis-client.key",
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
]);

$patientBody = curl_exec($patientCh);

error_log(
    "FHIR PATIENT RESPONSE: " . $patientBody
);

error_log(
    "FHIR PATIENT HTTP CODE: " .
    curl_getinfo($patientCh, CURLINFO_HTTP_CODE)
);

curl_close($patientCh);

$payload = [
    "resourceType" => "ServiceRequest",
            "status" => "active",
            "intent" => "original-order",
            "priority" => "routine",
        "code" => [
           "coding" => [[
              "system" => "http://loinc.org",
              "code" => $testData['procedure_code'],
              "display" => $testData['procedure_name']
              ]]
        ],
            "subject" => [
    "reference" => "Patient/" .
    self::formatUuid($porow['uuid'])
],
            "requester" => [
    "reference" => "Practitioner/" .
    self::formatUuid($porow['user_uuid'])
]
        ];
error_log(
    "FHIR SERVICEREQUEST JSON: " .
    json_encode($payload, JSON_PRETTY_PRINT)
);
error_log(
    "FHIR PAYLOAD: " .
    json_encode($payload)
);
        $ch = curl_init(
            "https://external-fhir-api:8443/fhir/ServiceRequest"
        );

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/fhir+json"
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_SSLCERT => "/tmp/openelis-client.crt",
            CURLOPT_SSLKEY => "/tmp/openelis-client.key",
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        $body = curl_exec($ch);

error_log("FHIR RESPONSE: " . $body);
error_log("FHIR CURL ERROR: " . curl_error($ch));
error_log("FHIR HTTP CODE: " . curl_getinfo($ch, CURLINFO_HTTP_CODE));

        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false) {
             $response->isSuccess = false;
             $response->responseMessage =
               "cURL Error: " . $curlError;
             return $response;
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            $serviceRequest = json_decode($body, true);

$taskPayload = [
    "resourceType" => "Task",

"identifier" => [[
    "type" => [
        "coding" => [[
            "system" => "http://openelis-global.org/genIdType",
            "code" => "externalId"
        ]]
    ],
    "system" => "https://fhir.openelis.org:8443/fhir/",
    "value" => (string)$serviceRequest['id']
]],
    "status" => "requested",
    "intent" => "original-order",
    "priority" => "routine",

    "for" => [
    "reference" => "Patient/" .
        self::formatUuid($porow['uuid'])
],
    "location" => [
        "reference" => "Location/" .
            self::formatUuid($porow['facility_uuid'])
],


    "owner" => [
    "reference" => "Practitioner/" .
        self::formatUuid($porow['user_uuid'])
],
    "requester" => [
    "reference" => "Practitioner/" .
        self::formatUuid($porow['user_uuid'])
],

"authoredOn" => gmdate("c"),

"basedOn" => [[
    "reference" => "ServiceRequest/" . $serviceRequest['id']
]]
];

$taskCurl = curl_init(
    "https://external-fhir-api:8443/fhir/Task"
);

curl_setopt_array($taskCurl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/fhir+json"
    ],
    CURLOPT_POSTFIELDS => json_encode($taskPayload),
    CURLOPT_SSLCERT => "/tmp/openelis-client.crt",
    CURLOPT_SSLKEY => "/tmp/openelis-client.key",
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
]);

error_log(
    'FHIR TASK JSON: ' .
    json_encode($taskPayload, JSON_PRETTY_PRINT)
);

$taskBody = curl_exec($taskCurl);
$taskHttpCode = curl_getinfo($taskCurl, CURLINFO_HTTP_CODE);

curl_close($taskCurl);

if ($taskHttpCode >= 200 && $taskHttpCode < 300) {
    $response->isSuccess = true;
    $response->responseMessage = $taskBody;
} else {
    $response->isSuccess = false;
    $response->responseMessage =
        "Task HTTP Error: " . $taskHttpCode . " " . $taskBody;
}
        } else {
            $response->isSuccess = false;
            $response->responseMessage =
                "OpenELIS HTTP Error: " . $httpCode . " " . $body;
        }

        return $response;
    }
}
