<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\HttpFoundation;

/** Intentional HTTP failure. The diagnostic message is never exposed by the default error response. */
class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $StatusCode, string $Message = '', ?\Throwable $Previous = null, public readonly array $Headers = [])
    {
        if ($StatusCode < 400 || $StatusCode > 599) { throw new \InvalidArgumentException('HTTP exceptions require an error status.'); }
        new Response('', $StatusCode, $Headers);
        parent::__construct($Message, 0, $Previous);
    }
}
