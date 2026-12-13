<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpFoundation;

use GalacticShrine\Translation\Contracts\ExceptionMessages;

class Response
{
    /** @var list<Cookie> Multiple Set-Cookie headers must be sent separately. */
    public array $Cookies = [];

    /** @param array<string,string> $Headers */
    public function __construct(
        public string $Content = '',
        public int $StatusCode = 200,
        public array $Headers = ['content-type' => 'text/plain; charset=UTF-8'],
    ) {
        if ($StatusCode < 100 || $StatusCode > 599) {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Invalid HTTP status.'),
                'ender.http.response_status_invalid',
            );
        }
        foreach ($Headers as $Name => $Value) { self::AssertHeader($Name, $Value); }
    }

    public function Header(string $Name, ?string $Default = null): ?string
    {
        foreach ($this->Headers as $Header => $Value) {
            if (strcasecmp($Name, $Header) === 0) { return $Value; }
        }
        return $Default;
    }

    /** Returns an independent response with a validated header. */
    public function WithHeader(string $Name, string $Value): static
    {
        self::AssertHeader($Name, $Value);
        $New = clone $this;
        foreach (array_keys($New->Headers) as $ExistingName) {
            if (strcasecmp($ExistingName, $Name) === 0) { unset($New->Headers[$ExistingName]); }
        }
        $New->Headers[strtolower($Name)] = $Value;
        return $New;
    }

    public function WithCookie(Cookie $Cookie): static
    {
        $New = clone $this;
        $New->Cookies = array_values(array_filter($New->Cookies,
            static fn (Cookie $Existing): bool => $Existing->Name !== $Cookie->Name));
        $New->Cookies[] = $Cookie;
        return $New;
    }

    public function Send(): void
    {
        http_response_code($this->StatusCode);
        foreach ($this->Headers as $Name => $Value) { header($Name . ': ' . $Value); }
        foreach ($this->Cookies as $Cookie) { header('Set-Cookie: ' . $Cookie->ToHeaderValue(), false); }
        if ($this->StatusCode !== 204 && $this->StatusCode !== 304) { echo $this->Content; }
    }

    private static function AssertHeader(mixed $Name, mixed $Value): void
    {
        if (!is_string($Name) || $Name === '' || !preg_match("/\\A[!#$%&'*+.^_`|~0-9A-Za-z-]+\\z/D", $Name)
            || !is_string($Value) || str_contains($Value, "\r") || str_contains($Value, "\n")) {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Invalid response header.'),
                'ender.http.response_header_invalid',
            );
        }
    }
}
