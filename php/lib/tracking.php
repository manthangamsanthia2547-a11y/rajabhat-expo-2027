<?php
declare(strict_types=1);

/**
 * ตัวนับผู้เข้าชม: เพิ่มยอดต่อวัน ต่อหน้า (ไม่เก็บ IP) — ล้มเหลวเงียบๆ ไม่กระทบหน้าเว็บ
 */
function track_page_view(string $page): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || db() === null) {
        return;
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|curl|wget|monitor|headless/i', $ua)) {
        return;
    }
    $purpose = strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? ''));
    if (str_contains($purpose, 'prefetch')) {
        return;
    }
    try {
        db_query(
            'INSERT INTO page_views (view_date, page, views) VALUES (CURDATE(), ?, 1) ON DUPLICATE KEY UPDATE views = views + 1',
            [$page === '' ? 'home' : substr($page, 0, 40)]
        );
    } catch (Throwable $e) {
        error_log('[expo] track_page_view: ' . $e->getMessage());
    }
}
