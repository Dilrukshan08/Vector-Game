<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$apiUrl = 'https://marcconrad.com/uob/heart/api.php?out=json';

$response = @file_get_contents($apiUrl);

if ($response === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch puzzle from Heart API']);
    exit;
}

echo $response;
?>
