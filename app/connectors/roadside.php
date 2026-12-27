<?php
declare(strict_types=1);
// API CONNECTION POINT: roadside
// Operations sent here: assistance_request, assistance_status
// $conn = connection row, $job = queued job (request_key stops double sending), $data = the request fields.
// Server settings: integration_env($conn,'BASE_URL'), integration_env($conn,'TOKEN').
return function(array $conn,array $job,array $data): ?array {
    // >>> PUT THE PROVIDER'S API CALL HERE <<<
    // Return ['http'=>200,'result'=>'accepted'|'completed'|'rejected','reference'=>'provider-id'].
    // Return null to use the standard HTTPS bridge instead.
    return null;
};
