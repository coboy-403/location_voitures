<?php

function successResponse($message = "", $data = null)
{
    echo json_encode([
        "success" => true,
        "message" => $message,
        "data" => $data
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

function errorResponse($message = "", $code = 400)
{
    http_response_code($code);

    echo json_encode([
        "success" => false,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}