<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\HttpFoundation;

final class JsonResponse extends Response
{
    public function __construct(mixed $Data = null, int $StatusCode = 200, array $Headers = [])
    {
        parent::__construct(json_encode($Data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), $StatusCode, $Headers);
        if ($this->Header('content-type') === null) { $this->Headers['content-type'] = 'application/json; charset=UTF-8'; }
    }
}
