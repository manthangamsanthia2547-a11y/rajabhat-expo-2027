<?php
declare(strict_types=1);

/**
 * เติม ?v=<เวลาแก้ไขไฟล์> ต่อท้าย path ของ css/js/รูป เพื่อ bust cache
 * (Vhost ตั้ง expires max ไว้ ถ้าไม่ใส่เลขเวอร์ชัน ผู้ใช้จะเห็นไฟล์เก่า)
 * $path เป็น path แบบ relative จากโฟลเดอร์ php/ เช่น 'assets/css/theme.css'
 */
function asset_url(string $path): string
{
    static $cache = [];
    if (isset($cache[$path])) {
        return $cache[$path];
    }
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $v = is_file($file) ? (int) filemtime($file) : 0;
    return $cache[$path] = $v > 0 ? $path . '?v=' . $v : $path;
}
