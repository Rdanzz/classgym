<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use App\Core\Container;
use App\Core\Http\JsonResponse;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\Router;
use App\Core\Routing\UrlGenerator;
use App\Core\Session\Session;
use App\Core\Support\Config;
use App\Core\Support\Logger;
use App\Core\Support\Translator;
use App\Core\View\ViewRenderer;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use Throwable;

final class ExceptionHandler
{
    private const SENSITIVE_INPUT_KEYS = [
        '_token',
        'password',
        'password_confirmation',
        'current_password',
        'email_password',
        'new_password',
        'new_password_confirmation',
    ];

    private const SECURITY_RELEVANT_STATUSES = [401, 403, 419, 429];

    private const VIEW_BY_STATUS = [
        401 => '401',
        403 => '403',
        404 => '404',
        405 => '404',
        419 => '419',
        422 => '422',
        429 => '429',
        500 => '500',
    ];

    public function __construct(
        private readonly Container $container,
        private readonly Logger $logger,
        private readonly Config $config,
        private readonly Translator $translator,
    ) {
    }

    public function render(Request $request, Throwable $exception): Response
    {
        $this->report($exception);

        try {
            return match (true) {
                $exception instanceof ValidationException => $this->renderValidation($request, $exception),
                $exception instanceof BusinessRuleException => $this->renderBusinessRule($request, $exception),
                $exception instanceof UnauthorizedHttpException => $this->renderUnauthorized($request, $exception),
                $exception instanceof RecordNotFoundException => $this->renderHttp($request, 404, $exception),
                $exception instanceof HttpException => $this->renderHttp($request, $exception->statusCode(), $exception),
                default => $this->renderHttp($request, 500, $exception),
            };
        } catch (Throwable $renderingFailure) {
            $this->logger->critical('Failed to render the error response.', ['exception' => $renderingFailure]);

            return $this->renderFallback(500);
        }
    }

    public function report(Throwable $exception): void
    {
        if ($exception instanceof ValidationException || $exception instanceof BusinessRuleException || $exception instanceof RecordNotFoundException) {
            return;
        }

        if ($exception instanceof HttpException) {
            if (in_array($exception->statusCode(), self::SECURITY_RELEVANT_STATUSES, true)) {
                $this->logger->warning('HTTP ' . $exception->statusCode(), ['exception_class' => $exception::class]);
            }

            if ($exception->statusCode() < 500) {
                return;
            }
        }

        $this->logger->error($exception->getMessage() !== '' ? $exception->getMessage() : $exception::class, [
            'exception' => $exception,
        ]);
    }

    public function renderFallback(int $status, ?string $reference = null): Response
    {
        $title = $this->translator->get('errors.' . $status . '.title');
        $message = $this->translator->get('errors.' . $status . '.message');
        $referenceLine = $reference !== null
            ? '<p>' . htmlspecialchars($this->translator->get('errors.reference', ['reference' => $reference]), ENT_QUOTES, 'UTF-8') . '</p>'
            : '';

        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title></head><body>'
            . '<h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>'
            . '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
            . $referenceLine
            . '</body></html>';

        return Response::html($html, $status);
    }

    private function renderValidation(Request $request, ValidationException $exception): Response
    {
        if ($request->expectsJson()) {
            return new JsonResponse([
                'message' => $this->translator->get('errors.422.message'),
                'errors' => $exception->errors(),
            ], 422);
        }

        $session = $this->startedSession();

        if ($session === null) {
            return $this->renderHttp($request, 422, $exception);
        }

        $session->flash('_errors', $exception->errors());
        $session->flash('_old_input', $this->safeOldInput($request));

        return new RedirectResponse($this->previousUrl($request, $session));
    }

    private function renderBusinessRule(Request $request, BusinessRuleException $exception): Response
    {
        $message = $this->translator->get($exception->messageKey(), $exception->messageParameters());

        if ($request->expectsJson()) {
            return new JsonResponse(['message' => $message, 'rule' => $exception->ruleCode()], 422);
        }

        $session = $this->startedSession();

        if ($session === null) {
            return $this->renderHttp($request, 422, $exception);
        }

        $session->flash('error', $message);
        $session->flash('_old_input', $this->safeOldInput($request));

        return new RedirectResponse($this->previousUrl($request, $session));
    }

    private function renderUnauthorized(Request $request, UnauthorizedHttpException $exception): Response
    {
        $session = $this->startedSession();

        if ($request->expectsJson() || $session === null || !$this->loginRouteExists()) {
            return $this->renderHttp($request, 401, $exception);
        }

        if ($request->isMethod('GET')) {
            $session->put('_intended_url', $request->uri());
        }

        return new RedirectResponse($this->container->make(UrlGenerator::class)->route('login'));
    }

    private function renderHttp(Request $request, int $status, Throwable $exception): Response
    {
        $reference = $status >= 500 ? (string) $request->attribute('request_id', $this->logger->requestId()) : null;
        $headers = $exception instanceof HttpException ? $exception->headers() : [];

        if ($request->expectsJson()) {
            $payload = ['message' => $this->translator->get('errors.' . $status . '.message')];

            if ($reference !== null) {
                $payload['reference'] = $reference;
            }

            return new JsonResponse($payload, $status, $headers);
        }

        $response = $this->renderErrorView($status, $reference, $exception);

        foreach ($headers as $name => $value) {
            $response->setHeader($name, $value);
        }

        return $response;
    }

    private function renderErrorView(int $status, ?string $reference, Throwable $exception): Response
    {
        $view = 'errors/' . (self::VIEW_BY_STATUS[$status] ?? ($status >= 500 ? '500' : '404'));
        $renderer = $this->container->make(ViewRenderer::class);

        if (!$renderer->exists($view)) {
            return $this->renderFallback($status, $reference);
        }

        $html = $renderer->render($view, [
            'status' => $status,
            'reference' => $reference,
            'retryAfterSeconds' => $exception instanceof TooManyRequestsHttpException ? $exception->retryAfterSeconds() : null,
            'debug' => $status >= 500 && $this->shouldExposeDetails() ? $this->describe($exception) : null,
        ]);

        return Response::html($html, $status);
    }

    private function shouldExposeDetails(): bool
    {
        return $this->config->get('app.env') === 'local' && $this->config->get('app.debug') === true;
    }

    private function describe(Throwable $exception): array
    {
        return [
            'class' => $exception::class,
            'message' => $exception->getMessage(),
            'location' => $exception->getFile() . ':' . $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ];
    }

    private function startedSession(): ?Session
    {
        $session = $this->container->make(Session::class);

        return $session->isStarted() ? $session : null;
    }

    private function previousUrl(Request $request, Session $session): string
    {
        return $session->previousUrl() ?? ($request->basePath() . '/');
    }

    private function loginRouteExists(): bool
    {
        return $this->container->make(Router::class)->hasNamedRoute('login');
    }

    private function safeOldInput(Request $request): array
    {
        return array_diff_key($request->postData(), array_flip(self::SENSITIVE_INPUT_KEYS));
    }
}
