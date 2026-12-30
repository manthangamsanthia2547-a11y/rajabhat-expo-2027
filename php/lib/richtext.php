<?php
declare(strict_types=1);

/**
 * เนื้อหา HTML จากตัวแก้ไขข้อความ (rich text)
 * - sanitize_html(): กรองด้วย allow-list (ใช้ทั้งตอนบันทึกในแอดมิน และตอนแสดงผลหน้าเว็บ)
 * - render_rich_body(): แสดงผลเนื้อหาข่าว — ถ้าเป็นข้อความธรรมดา (ข้อมูลเดิมจาก JSON) จะ escape + ขึ้นบรรทัดใหม่เหมือนเดิม
 * ไม่อนุญาต style/script/iframe/event handler และ URL ที่ไม่ใช่ http(s)/mailto/tel/relative
 */

const RICH_ALLOWED_TAGS = [
    'p', 'br', 'div', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'sub', 'sup',
    'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr',
    'a', 'img', 'font', 'table', 'thead', 'tbody', 'tr', 'td', 'th',
];
const RICH_DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'link', 'meta', 'base', 'noscript', 'template', 'video', 'audio'];

function rich_looks_like_html(string $s): bool
{
    return (bool) preg_match('/<(p|br|div|ul|ol|li|strong|b|em|i|u|s|h[1-4]|a|img|table|blockquote|font|hr|pre|code)\b/i', $s);
}

function rich_url_ok(string $url, bool $isImage): bool
{
    $url = preg_replace('/[\x00-\x20\x7f]+/u', '', $url) ?? '';
    if ($url === '') {
        return false;
    }
    if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m)) {
        $scheme = strtolower($m[1]);
        return $isImage ? in_array($scheme, ['http', 'https'], true) : in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }
    return !str_starts_with($url, '//');
}

function rich_clean_node(DOMNode $node, DOMDocument $doc): void
{
    for ($child = $node->firstChild; $child !== null; $child = $next) {
        $next = $child->nextSibling;
        if ($child instanceof DOMComment) {
            $node->removeChild($child);
            continue;
        }
        if (!($child instanceof DOMElement)) {
            continue;   // ข้อความ: คงไว้ (serialize จะ escape ให้เอง)
        }
        $tag = strtolower($child->tagName);

        if (in_array($tag, RICH_DROP_WITH_CONTENT, true)) {
            $node->removeChild($child);
            continue;
        }

        rich_clean_node($child, $doc);

        if (!in_array($tag, RICH_ALLOWED_TAGS, true)) {
            // แท็กที่ไม่รู้จัก (เช่น span, section): เก็บเนื้อหาข้างใน ทิ้งตัวแท็ก
            while ($child->firstChild !== null) {
                $node->insertBefore($child->firstChild, $child);
            }
            $node->removeChild($child);
            continue;
        }

        // ล้าง attribute ทั้งหมด แล้วใส่กลับเฉพาะที่อนุญาต
        $keep = [];
        foreach (iterator_to_array($child->attributes) as $attr) {
            $name = strtolower($attr->name);
            $val = trim($attr->value);
            switch ($tag . ':' . $name) {
                case 'a:href':
                    if (rich_url_ok($val, false)) {
                        $keep['href'] = $val;
                    }
                    break;
                case 'img:src':
                    if (rich_url_ok($val, true)) {
                        $keep['src'] = $val;
                    }
                    break;
                case 'img:alt':
                    $keep['alt'] = mb_substr($val, 0, 200);
                    break;
                case 'td:colspan':
                case 'td:rowspan':
                case 'th:colspan':
                case 'th:rowspan':
                    if (preg_match('/^\d{1,2}$/', $val)) {
                        $keep[$name] = $val;
                    }
                    break;
                case 'font:color':
                    if (preg_match('/^(#[0-9a-f]{3,8}|[a-z]{3,20})$/i', $val)) {
                        $keep['color'] = $val;
                    }
                    break;
                default:
                    if ($name === 'align' && in_array($tag, ['p', 'div', 'h2', 'h3', 'h4', 'li', 'blockquote', 'td', 'th'], true)
                        && in_array(strtolower($val), ['left', 'center', 'right', 'justify'], true)) {
                        $keep['align'] = strtolower($val);
                    }
            }
        }
        foreach (iterator_to_array($child->attributes) as $attr) {
            $child->removeAttribute($attr->name);
        }
        foreach ($keep as $k => $v) {
            $child->setAttribute($k, $v);
        }
        if ($tag === 'a' && $child->hasAttribute('href')) {
            $child->setAttribute('rel', 'noopener noreferrer');
            $child->setAttribute('target', '_blank');
        }
        if ($tag === 'img' && !$child->hasAttribute('src')) {
            $node->removeChild($child);
            continue;
        }
        if ($tag === 'img') {
            $child->setAttribute('loading', 'lazy');
        }
    }
}

/** $imgAlt = ข้อความสำหรับรูปที่ยังไม่มีคำอธิบาย (ใช้ตอนแสดงผลเท่านั้น ไม่ใส่ตอนบันทึก) */
function sanitize_html(string $html, int $maxLen = 60000, string $imgAlt = ''): string
{
    $html = trim(str_replace("\0", '', $html));
    if ($html === '') {
        return '';
    }
    $html = mb_substr($html, 0, $maxLen * 2, 'UTF-8');

    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="rich-root">' . $html . '</div></body></html>',
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
    );
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $root = $doc->getElementById('rich-root');
    if ($root === null) {
        return '';
    }
    rich_clean_node($root, $doc);
    if ($imgAlt !== '') {
        foreach ($root->getElementsByTagName('img') as $img) {
            if (trim($img->getAttribute('alt')) === '') {
                $img->setAttribute('alt', $imgAlt);
            }
        }
    }

    $out = '';
    foreach ($root->childNodes as $n) {
        $out .= $doc->saveHTML($n);
    }
    $out = trim(str_replace(["\r", "\n"], ' ', $out));

    // ว่างเปล่า (เช่น <p><br></p>) และไม่มีรูป/ตาราง → ถือว่าไม่มีเนื้อหา
    $textOnly = trim(html_entity_decode(strip_tags($out), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($textOnly === '' && !preg_match('/<(img|table|hr)\b/i', $out)) {
        return '';
    }
    return mb_substr($out, 0, $maxLen, 'UTF-8');
}

/** ค่าเริ่มต้นสำหรับตัวแก้ไข: ข้อความธรรมดาเดิมให้แปลงเป็นย่อหน้า */
function rich_to_editor_html(string $body): string
{
    if ($body === '') {
        return '';
    }
    if (rich_looks_like_html($body)) {
        return sanitize_html($body);
    }
    $paras = preg_split('/\n{2,}/', str_replace("\r\n", "\n", trim($body))) ?: [];
    return implode('', array_map(fn ($p) => '<p>' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8'), false) . '</p>', $paras));
}

/** แสดงเนื้อหาข่าวบนหน้าเว็บ · $imgAlt = คำอธิบายสำหรับรูปที่แอดมินไม่ได้ใส่คำอธิบายไว้ */
function render_rich_body(string $body, string $imgAlt = ''): string
{
    if (!rich_looks_like_html($body)) {
        return nl2br(htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
    static $css = false;
    $style = '';
    if (!$css) {
        $css = true;
        $style = '<style>'
            . '.rich-body{white-space:normal;line-height:1.75}'
            . '.rich-body p,.rich-body ul,.rich-body ol,.rich-body table,.rich-body blockquote,.rich-body pre{margin:0 0 1rem}'
            . '.rich-body h2,.rich-body h3,.rich-body h4{margin:1.4rem 0 .6rem;font-weight:800;line-height:1.3}'
            . '.rich-body h2{font-size:1.5rem}.rich-body h3{font-size:1.25rem}.rich-body h4{font-size:1.1rem}'
            . '.rich-body ul{list-style:disc;padding-left:1.6rem}.rich-body ol{list-style:decimal;padding-left:1.6rem}'
            . '.rich-body a{text-decoration:underline}'
            . '.rich-body img{max-width:100%;height:auto;border-radius:12px;margin:.5rem 0}'
            . '.rich-body [align=center]{text-align:center}.rich-body [align=right]{text-align:right}.rich-body [align=justify]{text-align:justify}'
            . '.rich-body [align=center] img{margin-left:auto;margin-right:auto}.rich-body [align=right] img{margin-left:auto}'
            . '.rich-body table{border-collapse:collapse;width:100%}'
            . '.rich-body td,.rich-body th{border:1px solid rgba(120,100,160,.35);padding:.5rem .7rem;vertical-align:top}'
            . '.rich-body th{background:rgba(120,100,160,.12)}'
            . '.rich-body blockquote{border-left:4px solid #d9a93a;padding:.2rem 1rem;opacity:.9}'
            . '.rich-body pre{overflow:auto;padding:.8rem;background:rgba(0,0,0,.05);border-radius:8px}'
            . '</style>';
    }
    return $style . '<div class="rich-body">' . sanitize_html($body, 60000, $imgAlt) . '</div>';
}
