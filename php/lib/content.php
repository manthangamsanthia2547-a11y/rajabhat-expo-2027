<?php
declare(strict_types=1);

/**
 * แปลงข้อมูลจากฐานข้อมูลให้อยู่ในรูปแบบเดียวกับ expo_data.json
 * หน้า pages/*.php และ lib/queries.php จึงไม่ต้องรู้ว่าข้อมูลมาจาก DB หรือ JSON
 */

function content_decode_list(?string $json): array
{
    if ($json === null || trim($json) === '') {
        return [];
    }
    $d = json_decode($json, true);
    return is_array($d) ? $d : [];
}

/** ภาษาของเนื้อหาที่ผู้เข้าชมเลือก: th | en | zh */
function content_lang(): string
{
    $l = $_GET['lang'] ?? '';
    return is_string($l) && in_array($l, ['en', 'zh'], true) ? $l : 'th';
}

/** ค่าในภาษาที่เลือก ถ้าเว้นว่างใช้ภาษาไทย */
function content_pick(array $r, string $col, string $lang): string
{
    if ($lang !== 'th') {
        $v = (string) ($r[$col . '_' . $lang] ?? '');
        if (trim($v) !== '') {
            return $v;
        }
    }
    return (string) ($r[$col] ?? '');
}

/** @return array<string, array> คีย์ที่ DB เป็นเจ้าของ: news, speakers, docs, schedule, exhibition, conference */
function db_content_arrays(): array
{
    $out = [];
    $lg = content_lang();

    $news = [];
    foreach (db_all('SELECT * FROM news WHERE published = 1 ORDER BY sort_order ASC, id DESC') as $r) {
        $news[] = [
            'id'     => (string) $r['id'],
            'url'    => $r['url'],
            'title'  => content_pick($r, 'title', $lg),
            'desc'   => content_pick($r, 'description', $lg),
            'cat'    => $r['category'],
            'date'   => $r['date_label'],
            'views'  => (string) $r['views'],
            'img'    => $r['image'],
            'body'   => content_pick($r, 'body', $lg),
            'links'  => content_decode_list($r['links']),
            'images' => content_decode_list($r['images']),
        ];
    }
    $out['news'] = $news;

    $speakers = [];
    foreach (db_all('SELECT * FROM speakers WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
        $speakers[(int) $r['id']] = [
            'name'  => content_pick($r, 'name', $lg),
            'pos'   => content_pick($r, 'position', $lg),
            'org'   => content_pick($r, 'organization', $lg),
            'topic' => content_pick($r, 'topic', $lg),
            'bio'   => content_pick($r, 'bio', $lg),
            'img'   => $r['image'],
        ];
    }
    $out['speakers'] = $speakers;

    $docs = [];
    foreach (db_all('SELECT * FROM documents WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
        $docs[] = [
            'title' => content_pick($r, 'title', $lg),
            'desc'  => content_pick($r, 'description', $lg),
            'meta'  => $r['meta'],
            'url'   => $r['url'],
            'cat'   => $r['category'],
        ];
    }
    $out['docs'] = $docs;

    foreach (['schedule', 'exhibition', 'conference'] as $type) {
        $out[$type] = [];
    }
    foreach (db_all('SELECT * FROM events WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
        $out[$r['type']][] = [
            'day'   => (int) $r['day'],
            'time'  => $r['time_text'],
            'title' => content_pick($r, 'title', $lg),
            'cat'   => $r['category'],
            'venue' => content_pick($r, 'venue', $lg),
            'host'  => content_pick($r, 'host', $lg),
            'desc'  => content_pick($r, 'description', $lg),
        ];
    }
    return $out;
}
