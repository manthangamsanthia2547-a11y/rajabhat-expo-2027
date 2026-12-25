<?php
declare(strict_types=1);

/** คำขอนี้ควรนับเป็นผู้เข้าชมจริงไหม (GET, มี DB, ไม่ใช่บอทหรือ prefetch) */
function track_is_human_view(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || db() === null) {
        return false;
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|curl|wget|monitor|headless/i', $ua)) {
        return false;
    }
    $purpose = strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? ''));
    return !str_contains($purpose, 'prefetch');
}

/**
 * ยอดเข้าชมข่าว: +1 เมื่อมีคนเปิดอ่านข่าวที่เผยแพร่อยู่ · เบราว์เซอร์เดิมกดรีเฟรชซ้ำภายใน 6 ชั่วโมงไม่นับเพิ่ม
 * (จำ id ที่อ่านแล้วไว้ในคุกกี้ ไม่เก็บ IP) — ต้องเรียกก่อนส่ง HTML เพราะตั้งคุกกี้
 * คุกกี้นี้ใช้เมื่อผู้ชมยินยอมเท่านั้น (lib/consent.php) · ถ้าไม่ยินยอม ยังนับยอดรวม แต่ข้ามการกดรีเฟรชจาก header ของเบราว์เซอร์แทน
 */
function track_news_view(int $id): void
{
    if ($id <= 0 || !track_is_human_view()) {
        return;
    }
    $remember = consent_analytics();
    if (!$remember && preg_match('/max-age=0|no-cache/i', (string) ($_SERVER['HTTP_CACHE_CONTROL'] ?? ''))) {
        return;   // รีเฟรชหน้าเดิม
    }
    $seen = !$remember ? [] : array_values(array_filter(
        explode('.', (string) ($_COOKIE['expo_nv'] ?? '')),
        fn ($v) => ctype_digit($v)
    ));
    if (in_array((string) $id, $seen, true)) {
        return;
    }
    try {
        $st = db_query('UPDATE news SET views = views + 1, updated_at = updated_at WHERE id = ? AND published = 1', [$id]);
        if ($st->rowCount() < 1) {
            return;   // ไม่มีข่าวนี้ หรือซ่อนอยู่
        }
    } catch (Throwable $e) {
        error_log('[expo] track_news_view: ' . $e->getMessage());
        return;
    }
    if (!$remember) {
        return;
    }
    $seen[] = (string) $id;
    setcookie('expo_nv', implode('.', array_slice($seen, -40)), [
        'expires'  => time() + 6 * 3600,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * ตัวนับผู้เข้าชม: เพิ่มยอดต่อวัน ต่อหน้า (ไม่เก็บ IP) — ล้มเหลวเงียบๆ ไม่กระทบหน้าเว็บ
 */
function track_page_view(string $page): void
{
    if (!track_is_human_view()) {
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
