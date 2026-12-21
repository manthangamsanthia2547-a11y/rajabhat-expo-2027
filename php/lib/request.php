<?php
declare(strict_types=1);

/**
 * อ่านค่าจาก query string อย่างปลอดภัย (หลังบ้าน)
 */
function query_str(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
}

function query_int(string $key, int $default = 0): int
{
    return isset($_GET[$key]) && is_scalar($_GET[$key]) ? (int) $_GET[$key] : $default;
}

function unique_cats(array $items): array
{
    return array_values(array_unique(array_filter(
        array_map(fn ($x) => (string) ($x['cat'] ?? ''), $items)
    )));
}
