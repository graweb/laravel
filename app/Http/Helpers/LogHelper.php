<?php

namespace App\Http\Helpers;

use Illuminate\Http\Request;

class LogHelper
{
    public static function context(?Request $request = null): array
    {
        if (!$request) {
            $request = request();
        }

        return [
            'ip' => $request->ip(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
            'user_id' => optional($request->user())->id,
        ];
    }

    public static function maskEmail(?string $email): ?string
    {
        if (!$email || !str_contains($email, '@')) {
            return $email;
        }

        [$name, $domain] = explode('@', $email);

        return substr($name, 0, 2) . '***@' . $domain;
    }

    public static function safe(array $data, ?Request $request = null): array
    {
        return array_merge(
            $data,
            self::context($request)
        );
    }
}