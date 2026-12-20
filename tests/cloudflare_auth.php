<?php
require __DIR__ . '/../app/lib/CloudflareAuth.php';
use app\lib\CloudflareAuth;
foreach ([
    [null, 'abc123', 0], ['', 'abc123', 0],
    [null, 'token-example', 1], ['', 'token-example', 1],
    [0, 'token-example', 0], ['0', 'token-example', 0],
    [1, 'abc123', 1], ['1', 'abc123', 1],
] as [$auth, $key, $expected]) {
    if (CloudflareAuth::resolve($auth, $key) !== $expected) {
        throw new RuntimeException('Unexpected authentication mode');
    }
}
echo "8 authentication cases passed\n";
