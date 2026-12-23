<?php
declare(strict_types=1);

/**
 * Query logic (หลังบ้าน): ดึง/กรอง/แบ่งหน้าข้อมูลจาก expo_data
 * หน้า pages/*.php เรียกใช้ฟังก์ชันเหล่านี้ ไม่ต้องมี logic เอง
 * หมายเหตุ: ใช้ matches_query() จาก includes/components.php
 */

// ---------- events / schedule / conference / exhibition ----------

function events_for_page(string $page): array
{
    $data = expo_data();
    $all = $data[$page] ?? [];
    if ($page === 'conference') {
        foreach ($data['schedule'] ?? [] as $s) {
            if (str_contains($s['title'] ?? '', '(หัวข้อ 11)')) {
                $all[] = $s;
                break;
            }
        }
        usort($all, function ($a, $b) {
            preg_match('/\d+/', $a['title'] ?? '', $ma);
            preg_match('/\d+/', $b['title'] ?? '', $mb);
            return ((int) ($ma[0] ?? 999)) <=> ((int) ($mb[0] ?? 999));
        });
    }
    return $all;
}

function event_day_options(string $page): array
{
    // days come from the data itself (e.g. 19 = exhibitor set-up day)
    $days = array_unique(array_map(fn ($x) => (int) ($x['day'] ?? 0), events_for_page($page)));
    $dated = array_values(array_filter($days, fn ($d) => $d > 0));
    sort($dated);
    $opts = array_merge([-1], $dated);
    if (in_array(0, $days, true)) {
        $opts[] = 0;
    }
    return $opts;
}

function filter_events(array $all, int $activeDay, string $cat, string $q): array
{
    return array_values(array_filter($all, function (array $item) use ($activeDay, $cat, $q): bool {
        $itemDay = (int) ($item['day'] ?? 0);
        if ($activeDay !== -1 && $itemDay !== $activeDay && !($activeDay > 0 && $itemDay === 0)) {
            return false;
        }
        if ($cat !== '' && ($item['cat'] ?? '') !== $cat) {
            return false;
        }
        return matches_query($q, $item['title'] ?? '', $item['desc'] ?? '', $item['venue'] ?? '', $item['host'] ?? '');
    }));
}

// ---------- documents ----------

function documents_all(): array
{
    $data = expo_data();
    $docs = [];
    foreach ($data['news'] ?? [] as $n) {
        if (in_array((string) ($n['id'] ?? ''), ['31', '32', '33'], true)) {
            preg_match('/https?:\/\/[^\s<>]+/', (string) ($n['body'] ?? ''), $m);
            $docs[] = [
                'title'    => $n['title'] ?? '',
                'desc'     => $n['desc'] ?? '',
                'cat'      => 'ข้อมูลการจัดงาน',
                'meta'     => $n['date'] ?? '',
                'url'      => $m[0] ?? ($n['url'] ?? '#'),
                'download' => false,
            ];
        }
    }
    foreach ($data['docs'] ?? [] as $d) {
        $d['download'] = true;
        $docs[] = $d;
    }
    return $docs;
}

function filter_documents(array $docs, string $cat, string $q): array
{
    return array_values(array_filter($docs, function (array $doc) use ($cat, $q): bool {
        if ($cat !== '' && ($doc['cat'] ?? '') !== $cat) {
            return false;
        }
        return matches_query($q, $doc['title'] ?? '', $doc['desc'] ?? '', $doc['meta'] ?? '');
    }));
}

// ---------- news ----------

function news_all(): array
{
    return expo_data()['news'] ?? [];
}

function news_find(string $id): ?array
{
    foreach (news_all() as $item) {
        if ((string) ($item['id'] ?? '') === $id) {
            // หน้าอ่านข่าวแสดงเนื้อหาเต็มอยู่แล้ว ข้อความย่อ (ตัดจากเนื้อหา) จะซ้ำกัน
            $item['desc'] = '';
            return $item;
        }
    }
    return null;
}

function filter_news(array $list, string $cat, string $q): array
{
    return array_values(array_filter($list, function (array $item) use ($cat, $q): bool {
        if ($cat !== '' && ($item['cat'] ?? '') !== $cat) {
            return false;
        }
        return matches_query($q, $item['title'] ?? '', $item['desc'] ?? '', $item['body'] ?? '');
    }));
}

/** @return array{items: array, page: int, totalPages: int} */
function paginate(array $items, int $page, int $perPage): array
{
    $totalPages = max(1, (int) ceil(count($items) / $perPage));
    $page = min(max(1, $page), $totalPages);
    return [
        'items'      => array_slice($items, ($page - 1) * $perPage, $perPage),
        'page'       => $page,
        'totalPages' => $totalPages,
    ];
}

// ---------- speakers ----------

function speakers_all(): array
{
    return expo_data()['speakers'] ?? [];
}

function filter_speakers(array $speakers, string $q): array
{
    $out = [];
    foreach ($speakers as $idx => $sp) {
        if (matches_query($q, $sp['name'] ?? '', $sp['org'] ?? '', $sp['pos'] ?? '', $sp['topic'] ?? '', $sp['bio'] ?? '')) {
            $out[$idx] = $sp;
        }
    }
    return $out;
}
