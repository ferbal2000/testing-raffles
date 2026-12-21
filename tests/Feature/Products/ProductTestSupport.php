<?php

function productAdminHost(): string
{
    return (string) parse_url((string) config('app.admin_url'), PHP_URL_HOST);
}

function productAdminUrl(string $path = '/'): string
{
    return rtrim((string) config('app.admin_url'), '/').$path;
}

function productPublicHost(): string
{
    return (string) parse_url((string) config('app.public_url'), PHP_URL_HOST);
}

function productPublicUrl(string $path = '/'): string
{
    return rtrim((string) config('app.public_url'), '/').$path;
}
