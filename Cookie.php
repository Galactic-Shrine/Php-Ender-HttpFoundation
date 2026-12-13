<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\HttpFoundation;

use GalacticShrine\Translation\Contracts\ExceptionMessages;
use InvalidArgumentException;

/** Secure Set-Cookie serializer. Value is URL-encoded, never interpolated raw. */
final readonly class Cookie
{
    public function __construct(
        public string $Name,
        public string $Value,
        public string $Path = '/',
        public ?int $MaxAge = null,
        public bool $Secure = true,
        public bool $HttpOnly = true,
        public string $SameSite = 'Lax',
    ) {
        if (preg_match('/\A[!#$%&\x27*+.^_`|~0-9A-Za-z-]+\z/D', $Name) !== 1
            || $Path === '' || $Path[0] !== '/' || preg_match('/[\x00-\x1f\x7f;]/', $Path)) {
            throw ExceptionMessages::Attach(
                new InvalidArgumentException('Invalid cookie name or path.'),
                'ender.http.cookie_name_or_path_invalid',
            );
        }
        if (!in_array($SameSite, ['Strict', 'Lax', 'None'], true)) {
            throw ExceptionMessages::Attach(
                new InvalidArgumentException('Invalid SameSite policy.'),
                'ender.http.cookie_policy_invalid',
            );
        }
        if ($SameSite === 'None' && !$Secure) {
            throw ExceptionMessages::Attach(
                new InvalidArgumentException('SameSite=None requires Secure.'),
                'ender.http.cookie_security_invalid',
            );
        }
        if (str_starts_with($Name, '__Host-') && (!$Secure || $Path !== '/')) {
            throw ExceptionMessages::Attach(
                new InvalidArgumentException('__Host- cookies require Secure and Path=/ (no Domain).'),
                'ender.http.cookie_security_invalid',
            );
        }
        if (str_starts_with($Name, '__Secure-') && !$Secure) {
            throw ExceptionMessages::Attach(
                new InvalidArgumentException('__Secure- cookies require Secure.'),
                'ender.http.cookie_security_invalid',
            );
        }
        if ($MaxAge !== null && $MaxAge < 0) {
            throw ExceptionMessages::Attach(
                new InvalidArgumentException('Invalid cookie lifetime.'),
                'ender.http.cookie_lifetime_invalid',
            );
        }
    }

    public function ToHeaderValue(): string
    {
        $Parts = [$this->Name . '=' . rawurlencode($this->Value), 'Path=' . $this->Path, 'SameSite=' . $this->SameSite];
        if ($this->MaxAge !== null) { $Parts[] = 'Max-Age=' . $this->MaxAge; }
        if ($this->Secure) { $Parts[] = 'Secure'; }
        if ($this->HttpOnly) { $Parts[] = 'HttpOnly'; }
        return implode('; ', $Parts);
    }
}
