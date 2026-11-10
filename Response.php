<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpFoundation;

class Response
{
    /** @param array<string,string> $Headers */
    public function __construct(
        public string $Content = '',
        public int $StatusCode = 200,
        public array $Headers = ['content-type' => 'text/plain; charset=UTF-8'],
    ) {
        if ($StatusCode < 100 || $StatusCode > 599) { throw new \InvalidArgumentException('Invalid HTTP status.'); }
        foreach ($Headers as $Name => $Value) {
            if (!is_string($Name) || !is_string($Value) || str_contains($Name, "\r") || str_contains($Name, "\n")
                || str_contains($Value, "\r") || str_contains($Value, "\n")) {
                throw new \InvalidArgumentException('Invalid response header.');
            }
        }
    }

    public function Send(): void
    {
        http_response_code($this->StatusCode);
        foreach ($this->Headers as $Name => $Value) { header($Name . ': ' . $Value); }
        echo $this->Content;
    }
}
