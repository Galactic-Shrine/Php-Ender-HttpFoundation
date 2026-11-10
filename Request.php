<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpFoundation;

final readonly class Request
{
    /** @param array<string,string> $Headers */
    public function __construct(
        public string $Method,
        public string $Path,
        public array $Headers = [],
        public string $Body = '',
    ) {}

    /** @param array<string, mixed>|null $Server */
    public static function FromGlobals(?array $Server = null): self
    {
        $Server ??= $_SERVER;
        $Method = strtoupper((string) ($Server['REQUEST_METHOD'] ?? 'GET'));
        $Uri = (string) ($Server['REQUEST_URI'] ?? '/');
        $Path = parse_url($Uri, PHP_URL_PATH);
        $Headers = [];
        foreach ($Server as $Key => $Value) {
            if (is_string($Key) && is_string($Value) && str_starts_with($Key, 'HTTP_')) {
                $Headers[strtolower(str_replace('_', '-', substr($Key, 5)))] = $Value;
            }
        }
        if (isset($Server['CONTENT_TYPE']) && is_string($Server['CONTENT_TYPE'])) {
            $Headers['content-type'] = $Server['CONTENT_TYPE'];
        }
        return new self($Method, is_string($Path) && $Path !== '' ? $Path : '/', $Headers,
            file_get_contents('php://input') ?: '');
    }

    public function Header(string $Name, ?string $Default = null): ?string
    {
        return $this->Headers[strtolower($Name)] ?? $Default;
    }
}
