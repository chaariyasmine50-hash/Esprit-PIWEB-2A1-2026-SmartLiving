<?php
declare(strict_types=1);

namespace Core;

final class Url
{
    public static function route(string $route, string $fragment = ''): string
    {
        $route = trim(str_replace('\\', '/', $route), "/ \t\n\r\0\x0B");
        $segments = $route === '' ? ['forum', 'index'] : explode('/', $route);
        $encoded = implode('/', array_map(
            static fn (string $segment): string => rawurlencode(trim($segment)),
            $segments
        ));

        $url = APP_URL . '/index.php?route=' . $encoded;
        if ($fragment !== '') {
            $url .= '#' . rawurlencode(ltrim($fragment, '#'));
        }
        return $url;
    }

    public static function asset(string $path): string
    {
        return APP_URL . '/' . ltrim(str_replace('\\', '/', $path), '/');
    }
}
