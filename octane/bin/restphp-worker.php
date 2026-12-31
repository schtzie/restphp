<?php

use Laravel\Octane\ApplicationFactory;
use Laravel\Octane\Events\WorkerErrorOccurred;
use Laravel\Octane\RequestContext;
use Laravel\Octane\Worker;
use RestPhp\Octane\RestPhpClient;

if (PHP_SAPI !== 'restphp' || !function_exists('restphp_handle_request')) {
    throw new RuntimeException('Launch this script with restphp serve --persistent-worker.');
}

$basePath = getenv('APP_BASE_PATH') ?: getcwd();
require $basePath.'/vendor/autoload.php';
require_once __DIR__.'/../src/RestPhpClient.php';

$_ENV['OCTANE_SERVER'] = $_SERVER['OCTANE_SERVER'] = 'restphp';
ignore_user_abort(true);

$worker = new Worker(new ApplicationFactory($basePath), new RestPhpClient());
$worker->boot();

// Octane's Worker::handleWorkerError() skips $client->error() once $responded is true
// (e.g. exceptions in RequestTerminated / teardown / tenancy revert()), dispatching
// WorkerErrorOccurred instead. Fail closed so a dirty worker never serves another request.
$worker->application()->make('events')->listen(WorkerErrorOccurred::class, static function (): void {
    restphp_stop_worker();
});

try {
    $handler = static function () use ($worker): void {
        try {
            $client = $worker->application()->make(\Laravel\Octane\Contracts\Client::class);
            [$request, $context] = $client->marshalRequest(new RequestContext());
            $worker->handle($request, $context);
        } catch (Throwable $e) {
            restphp_stop_worker();
            throw $e;
        } finally {
            if (method_exists($worker, 'operationReleased')) {
                $worker->operationReleased();
            }
        }
    };

    while (restphp_handle_request($handler)) {
        // Admission, request limits, and shutdown are owned by the native worker.
    }
} finally {
    $worker->terminate();
}
