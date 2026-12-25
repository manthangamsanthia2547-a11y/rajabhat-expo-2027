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
    return isset($_GET[$key]) && is_scalar($_GET[$key]) ? (int) thai_digits((string) $_GET[$key]) : $default;
}

function unique_cats(array $items): array
{
    return array_values(array_unique(array_filter(
        array_map(fn ($x) => (string) ($x['cat'] ?? ''), $items)
    )));
}

/**
 * อ่านค่าจากฟอร์มที่ส่งแบบ POST อย่างปลอดภัย
 */
function post_str(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? thai_digits(trim($_POST[$key])) : $default;
}

/**
 * อ่านค่าที่เป็นรายการ (เช่น name="member_name[]") จากฟอร์ม POST
 *
 * @return list<string>
 */
function post_list(string $key): array
{
    $v = $_POST[$key] ?? [];
    if (!is_array($v)) {
        return [];
    }
    return array_values(array_map(
        fn ($x) => is_string($x) ? thai_digits(trim($x)) : '',
        $v
    ));
}
