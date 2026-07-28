<?php

$reportId = '7200835c-2d11-4144-a78f-c270c7882e38';

$url =
'https://fhir.openelis.org:8443/fhir/DiagnosticReport/' .
$reportId;

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSLCERT => '/tmp/client.crt',
    CURLOPT_SSLKEY  => '/tmp/client.key',
    CURLOPT_CAINFO  => '/tmp/openelis-ca.pem'
]);

$response = curl_exec($ch);

echo "HTTP CODE: " .
curl_getinfo($ch, CURLINFO_HTTP_CODE) .
PHP_EOL;

if ($response === false) {
    die("CURL ERROR: " . curl_error($ch) . PHP_EOL);
}

echo "BODY LENGTH: " .
strlen($response) .
PHP_EOL;

$report = json_decode($response, true);

echo PHP_EOL;
echo "REPORT ID: " .
$report['id'] .
PHP_EOL;

echo "STATUS: " .
$report['status'] .
PHP_EOL;

echo "PATIENT: " .
$report['subject']['reference'] .
PHP_EOL;
$patientId =
basename($report['subject']['reference']);

echo "PATIENT ID: " .
$patientId .
PHP_EOL;

$patientUrl =
'https://fhir.openelis.org:8443/fhir/Patient/' .
$patientId;

$patientCurl = curl_init($patientUrl);

curl_setopt_array($patientCurl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSLCERT => '/tmp/client.crt',
    CURLOPT_SSLKEY  => '/tmp/client.key',
    CURLOPT_CAINFO  => '/tmp/openelis-ca.pem'
]);

$patientResponse = curl_exec($patientCurl);

$patient = json_decode($patientResponse, true);

echo PHP_EOL;
echo "PATIENT NAME: " .
$patient['name'][0]['family'] .
", " .
$patient['name'][0]['given'][0] .
PHP_EOL;

echo "DOB: " .
$patient['birthDate'] .
PHP_EOL;
echo "OBSERVATION: " .
$report['result'][0]['reference'] .
PHP_EOL;

$observationId =
basename($report['result'][0]['reference']);

echo "OBSERVATION ID: " .
$observationId .
PHP_EOL;

$obsUrl =
'https://fhir.openelis.org:8443/fhir/Observation/' .
$observationId;

$obsCurl = curl_init($obsUrl);

curl_setopt_array($obsCurl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSLCERT => '/tmp/client.crt',
    CURLOPT_SSLKEY  => '/tmp/client.key',
    CURLOPT_CAINFO  => '/tmp/openelis-ca.pem'
]);

$obsResponse = curl_exec($obsCurl);

echo PHP_EOL;
echo "OBS HTTP CODE: " .
curl_getinfo($obsCurl, CURLINFO_HTTP_CODE) .
PHP_EOL;

$observation = json_decode($obsResponse, true);

echo PHP_EOL;
echo "OBS STATUS: " .
$observation['status'] .
PHP_EOL;

echo "LOINC: " .
$observation['code']['coding'][0]['code'] .
PHP_EOL;

echo "TEST: " .
$observation['code']['coding'][0]['display'] .
PHP_EOL;

echo "RESULT: " .
$observation['valueCodeableConcept']['coding'][0]['display'] .
PHP_EOL;
