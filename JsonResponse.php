<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpFoundation;

final class JsonResponse extends Response
{
    /** @param array<string,mixed>|list<mixed> $Data */
    public function __construct(array $Data, int $StatusCode = 200)
    {
        parent::__construct(json_encode($Data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $StatusCode, ['content-type' => 'application/json; charset=UTF-8']);
    }
}
