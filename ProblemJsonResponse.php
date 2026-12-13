<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpFoundation;

use GalacticShrine\Translation\Contracts\ExceptionMessages;

/** Minimal RFC 9457 problem details response; do not expose internal stack traces. */
final class ProblemJsonResponse extends Response
{
    public function __construct(
        int $StatusCode,
        string $Title,
        string $Type = 'about:blank',
        ?string $Detail = null,
        ?string $Instance = null,
    ) {
        if ($StatusCode < 400 || $StatusCode > 599 || $Title === '') {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Problem response needs an HTTP error code and a title.'),
                'ender.http.problem_response_invalid',
            );
        }
        $Data = ['type' => $Type, 'title' => $Title, 'status' => $StatusCode];
        if ($Detail !== null) { $Data['detail'] = $Detail; }
        if ($Instance !== null) { $Data['instance'] = $Instance; }
        parent::__construct(json_encode($Data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $StatusCode, ['content-type' => 'application/problem+json; charset=UTF-8', 'cache-control' => 'no-store']);
    }
}
