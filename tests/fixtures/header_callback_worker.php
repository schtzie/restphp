<?php

declare(strict_types=1);

// Persistent-worker regression fixture for header_register_callback() cleanup
// (guards PHP 8.6 SG(send_header_fcc) and PHP 8.2-8.5 SG(callback_func) reset
// in restphp_reset_http_state()).

$requestNum = 0;
$callbackCalls = 0;
$caughtThrows = 0;

while (restphp_handle_request(function () use (&$requestNum, &$callbackCalls, &$caughtThrows): void {
    $requestNum++;
    $mode = $_GET['mode'] ?? 'plain';

    if ($mode === 'register') {
        $currentReq = $requestNum;
        header_register_callback(function () use (&$callbackCalls, $currentReq): void {
            $callbackCalls++;
            header('X-Callback-Req: ' . $currentReq);
        });
    } elseif ($mode === 'caught_throw') {
        header_register_callback(function () use (&$caughtThrows): void {
            try {
                throw new RuntimeException('caught header callback error');
            } catch (RuntimeException) {
                $caughtThrows++;
                header('X-Callback-Caught: yes');
            }
        });
    } elseif ($mode === 'throw') {
        header_register_callback(function (): void {
            throw new RuntimeException('private header callback failure');
        });
        echo 'partial-header-callback-output';
        return;
    }

    header('Content-Type: application/json');
    echo json_encode([
        'request' => $requestNum,
        'mode' => $mode,
        'callback_calls_before_send' => $callbackCalls,
        'caught_throws_before_send' => $caughtThrows,
    ], JSON_THROW_ON_ERROR);
})) {
}
