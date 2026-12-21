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

/** @return array<string, array> คีย์ที่ DB เป็นเจ้าของ: news, speakers, docs, schedule, exhibition, conference */
function db_content_arrays(): array
{
    $out = [];

    $news = [];
    foreach (db_all('SELECT * FROM news ORDER BY sort_order ASC, id DESC') as $r) {
        $news[] = [
            'id'     => (string) $r['id'],
            'url'    => $r['url'],
            'title'  => $r['title'],
            'desc'   => (string) $r['description'],
            'cat'    => $r['category'],
            'date'   => $r['date_label'],
            'views'  => (string) $r['views'],
            'img'    => $r['image'],
            'body'   => (string) $r['body'],
            'links'  => content_decode_list($r['links']),
            'images' => content_decode_list($r['images']),
        ];
    }
    $out['news'] = $news;

    $speakers = [];
    foreach (db_all('SELECT * FROM speakers ORDER BY sort_order ASC, id ASC') as $r) {
        $speakers[(int) $r['id']] = [
            'name'  => $r['name'],
            'pos'   => $r['position'],
            'org'   => $r['organization'],
            'topic' => (string) $r['topic'],
            'bio'   => (string) $r['bio'],
            'img'   => $r['image'],
        ];
    }
    $out['speakers'] = $speakers;

    $docs = [];
    foreach (db_all('SELECT * FROM documents ORDER BY sort_order ASC, id ASC') as $r) {
        $docs[] = [
            'title' => $r['title'],
            'desc'  => (string) $r['description'],
            'meta'  => $r['meta'],
            'url'   => $r['url'],
            'cat'   => $r['category'],
        ];
    }
    $out['docs'] = $docs;

    foreach (['schedule', 'exhibition', 'conference'] as $type) {
        $out[$type] = [];
    }
    foreach (db_all('SELECT * FROM events ORDER BY sort_order ASC, id ASC') as $r) {
        $out[$r['type']][] = [
            'day'   => (int) $r['day'],
            'time'  => $r['time_text'],
            'title' => $r['title'],
            'cat'   => $r['category'],
            'venue' => (string) $r['venue'],
            'host'  => $r['host'],
            'desc'  => (string) $r['description'],
        ];
    }
    return $out;
}
