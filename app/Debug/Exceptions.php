<?php
declare(strict_types=1);

namespace App\Debug;

use CodeIgniter\Debug\Exceptions as BaseExceptions;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Throwable;

class Exceptions extends BaseExceptions
{
    /**
     * Render exception with a reference id, JSON for AJAX, and an X-Error-Ref header.
     */
    public function render(Throwable $exception, ?int $statusCode = null): ResponseInterface
    {
        $request  = Services::request();
        $response = Services::response();

        $statusCode = $this->determineStatusCodeSafe($exception, $statusCode);
        $ref = $this->generateRef();

        // Log everything we need to diagnose quickly
        $uri  = (string) $request->getUri();
        $ip   = $request->getIPAddress() ?? '-';
        $ua   = (string) $request->getUserAgent();

        log_message(
            'error',
            "[{$ref}] {$exception::class}: {$exception->getMessage()} @ {$exception->getFile()}:{$exception->getLine()} | {$statusCode} | URI={$uri} | IP={$ip} | UA={$ua}"
        );

        // Trace in a separate line for readability
        log_message('error', "[{$ref}] TRACE:\n" . $exception->getTraceAsString());

        // JSON / AJAX responses
        if ($request->isAJAX() || $request->wantsJSON()) {
            return $response
                ->setStatusCode($statusCode)
                ->setHeader('X-Error-Ref', $ref)
                ->setJSON([
                    'ok'    => false,
                    'error' => 'Server error',
                    'ref'   => $ref,
                ]);
        }

        // HTML response
        $body = view('errors/html/production', [
            'title'      => 'Whoops!',
            'message'    => 'We seem to have hit a snag. Please try again later.',
            'statusCode' => $statusCode,
            'ref'        => $ref,
        ]);

        return $response
            ->setStatusCode($statusCode)
            ->setHeader('Content-Type', 'text/html; charset=UTF-8')
            ->setHeader('X-Error-Ref', $ref)
            ->setBody($body);
    }

    /**
     * Generate a short, unique reference ID.
     */
    private function generateRef(): string
    {
        try {
            return strtoupper(bin2hex(random_bytes(4))) . '-' . substr((string) time(), -6);
        } catch (Throwable) {
            return 'ERR-' . substr(sha1(uniqid('', true)), 0, 12);
        }
    }

    /**
     * Don’t rely on parent internals; keep it safe for prod.
     */
    private function determineStatusCodeSafe(Throwable $e, ?int $fallback): int
    {
        $code = (int) ($e->getCode() ?: 0);
        if ($fallback) return $fallback;
        if ($code >= 400 && $code <= 599) return $code;

        // Known CI HTTP exceptions carry a statusCode()
        if (method_exists($e, 'getStatusCode')) {
            try { return (int) $e->getStatusCode(); } catch (Throwable) {}
        }
        return 500;
    }
}
