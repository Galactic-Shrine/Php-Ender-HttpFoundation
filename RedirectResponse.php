<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\HttpFoundation;

final class RedirectResponse extends Response
{
    /** Destination must be an application path or an explicit HTTP(S) URL selected by the application. */
    public function __construct(string $Url, int $StatusCode = 302, array $Headers = [])
    {
        if (!in_array($StatusCode, [301, 302, 303, 307, 308], true)) { throw new \InvalidArgumentException('Invalid redirect status.'); }
        if ($Url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $Url)
            || !(str_starts_with($Url, '/') && !str_starts_with($Url, '//')
                || preg_match('~\Ahttps?://~i', $Url) && is_string(parse_url($Url, PHP_URL_HOST)))) {
            throw new \InvalidArgumentException('Redirect requires a root-relative path or an HTTP(S) URL without control characters.');
        }
        parent::__construct('', $StatusCode, $Headers);
        $this->Headers = $this->WithHeader('location', $Url)->Headers;
        if ($this->Header('cache-control') === null) { $this->Headers['cache-control'] = 'private, no-store'; }
    }
}
