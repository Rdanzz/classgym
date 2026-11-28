<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use App\Core\Container;
use App\Core\Support\Logger;
use ErrorException;
use Throwable;

final class ErrorHandling
{
    private const FATAL_ERROR_TYPES = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];

    public function __construct(
        private readonly Container $container,
        private readonly bool $displayErrors,
    ) {
    }

    public function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', $this->displayErrors ? '1' : '0');
        ini_set('log_errors', '1');

        set_error_handler($this->handleError(...));
        set_exception_handler($this->handleUncaughtException(...));
        register_shutdown_function($this->handleShutdown(...));
    }

    public function handleError(int $level, string $message, string $file = '', int $line = 0): bool
    {
        if ((error_reporting() & $level) === 0) {
            return false;
        }

        throw new ErrorException($message, 0, $level, $file, $line);
    }

    public function handleUncaughtException(Throwable $exception): void
    {
        $this->reportSafely($exception);

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $exception::class . ': ' . $exception->getMessage() . PHP_EOL);

            return;
        }

        $this->sendFallbackResponse();
    }

    public function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error === null || !in_array($error['type'], self::FATAL_ERROR_TYPES, true)) {
            return;
        }

        $this->handleUncaughtException(
            new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']),
        );
    }

    private function reportSafely(Throwable $exception): void
    {
        try {
            $this->container->make(Logger::class)->critical('Uncaught exception.', ['exception' => $exception]);
        } catch (Throwable) {
            error_log($exception::class . ': ' . $exception->getMessage());
        }
    }

    private function sendFallbackResponse(): void
    {
        try {
            $this->container->make(ExceptionHandler::class)->renderFallback(500)->send();
        } catch (Throwable) {
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/plain; charset=UTF-8');
            }

            echo 'Internal Server Error';
        }
    }
}
