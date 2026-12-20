<?php

namespace app\lib;

class CloudflareAuth
{
    public static function resolve($auth, string $key): int
    {
        if (in_array($auth, [0, '0', 1, '1'], true)) {
            return (int)$auth;
        }
        // Legacy configurations may have an empty or missing auth field.
        return preg_match('/^[0-9a-f]+$/i', $key) ? 0 : 1;
    }
}
