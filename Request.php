<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpFoundation;

use GalacticShrine\Translation\Contracts\ExceptionMessages;
use JsonException;

/** Small immutable HTTP request. This is not yet a complete PSR-7 implementation. */
final readonly class Request
{
    /** @param array<string,string> $Headers @param array<string,mixed> $Query */
    public function __construct(
        public string $Method,
        public string $Path,
        public array $Headers = [],
        public string $Body = '',
        public array $Query = [],
        public array $Attributes = [],
    ) {
        if ($Method === '' || $Path === '' || $Path[0] !== '/') {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Invalid HTTP request method or path.'),
                'ender.http.request_target_invalid',
            );
        }
    }

    /** @param array<string, mixed>|null $Server */
    public static function FromGlobals(?array $Server = null): self
    {
        $Server ??= $_SERVER;
        $Method = strtoupper((string) ($Server['REQUEST_METHOD'] ?? 'GET'));
        $Uri = (string) ($Server['REQUEST_URI'] ?? '/');
        $Path = parse_url($Uri, PHP_URL_PATH);
        $QueryString = parse_url($Uri, PHP_URL_QUERY);
        $Query = [];
        if (is_string($QueryString)) { parse_str($QueryString, $Query); }
        $Headers = [];
        foreach ($Server as $Key => $Value) {
            if (is_string($Key) && is_string($Value) && str_starts_with($Key, 'HTTP_')) {
                $Headers[strtolower(str_replace('_', '-', substr($Key, 5)))] = $Value;
            }
        }
        foreach (['CONTENT_TYPE' => 'content-type', 'CONTENT_LENGTH' => 'content-length'] as $ServerKey => $Header) {
            if (isset($Server[$ServerKey]) && is_scalar($Server[$ServerKey])) {
                $Headers[$Header] = (string) $Server[$ServerKey];
            }
        }
        $Body = file_get_contents('php://input');
        return new self($Method, is_string($Path) && $Path !== '' ? $Path : '/', $Headers,
            $Body === false ? '' : $Body, $Query, ['client_ip' => (string)($Server['REMOTE_ADDR'] ?? '')]);
    }

    public function Header(string $Name, ?string $Default = null): ?string
    {
        foreach ($this->Headers as $Key => $Value) {
            if (strcasecmp($Key, $Name) === 0) { return $Value; }
        }
        return $Default;
    }

    public function QueryParameter(string $Name, mixed $Default = null): mixed
    {
        return $this->Query[$Name] ?? $Default;
    }

    /** Request attributes are server-side only, never derived from client headers. */
    public function WithAttribute(string $Name, mixed $Value): self
    {
        if ($Name === '') {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Attribute name cannot be empty.'),
                'ender.http.request_attribute_required',
            );
        }
        $Attributes = $this->Attributes;
        $Attributes[$Name] = $Value;
        return new self($this->Method, $this->Path, $this->Headers, $this->Body, $this->Query, $Attributes);
    }

    public function Attribute(string $Name, mixed $Default = null): mixed
    {
        return $this->Attributes[$Name] ?? $Default;
    }

    public function Cookie(string $Name): ?string
    {
        $Header = $this->Header('cookie');
        if ($Header === null) { return null; }
        foreach (explode(';', $Header) as $Part) {
            $Pair = explode('=', trim($Part), 2);
            if (count($Pair) === 2 && trim($Pair[0]) === $Name) {
                return rawurldecode(trim($Pair[1]));
            }
        }
        return null;
    }

    public function FormParameter(string $Name, mixed $Default = null): mixed
    {
        $Type = strtolower(trim(explode(';', $this->Header('content-type', ''), 2)[0]));
        if ($Type !== 'application/x-www-form-urlencoded') { return $Default; }
        $Values = [];
        parse_str($this->Body, $Values);
        return $Values[$Name] ?? $Default;
    }

    /** @return array<string,mixed>|list<mixed> */
    public function Json(): array
    {
        try { $Value = json_decode($this->Body, true, 512, JSON_THROW_ON_ERROR); }
        catch (JsonException $Error) {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Invalid request JSON.', previous: $Error),
                'ender.http.request_json_invalid',
            );
        }
        if (!is_array($Value)) {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('Expected a JSON array or object.'),
                'ender.http.request_json_structure',
            );
        }
        return $Value;
    }
}
