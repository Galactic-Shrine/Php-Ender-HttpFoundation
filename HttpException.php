<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\HttpFoundation;

use GalacticShrine\Translation\Contracts\ExceptionMessages;

/** Intentional HTTP failure. The diagnostic message is never exposed by the default error response. */
class HttpException extends \RuntimeException implements \GalacticShrine\Translation\Contracts\TranslatableExceptionInterface
{
    public function __construct(public readonly int $StatusCode, string $Message = '', ?\Throwable $Previous = null, public readonly array $Headers = [])
    {
        if ($StatusCode < 400 || $StatusCode > 599) {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('HTTP exceptions require an error status.'),
                'ender.http.exception_status_invalid',
            );
        }
        new Response('', $StatusCode, $Headers);
        parent::__construct($Message, 0, $Previous);
    }

    public function GetTranslatableMessage(): \GalacticShrine\Translation\Contracts\TranslatableMessage
    {
        [$key, $fallback] = match ($this->StatusCode) {
            403 => ['ender.http.access_denied', 'Access Denied'],
            404 => ['ender.http.not_found', 'Not Found'],
            default => $this->StatusCode >= 500 ? ['ender.http.internal_server_error', 'Internal Server Error']
                : ['ender.http.request_failed', 'Request Failed'],
        };
        return new \GalacticShrine\Translation\Contracts\TranslatableMessage($key, [], $fallback, 'http');
    }
}
