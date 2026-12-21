<?php
declare(strict_types=1);

/**
 * Modern Thai Contemporary × Digital Innovation Pattern Suite
 * (ลายกนกประยุกต์ · ลายประจำยาม · ลายดอกบัว · เส้นโค้งดิจิทัล)
 * Pure decorative SVG ornaments — pointer-events: none, zero layout impact.
 */

function render_kanok_corner_svg(string $posClass, string $tone = 'gold'): string
{
    $primary   = $tone === 'purple' ? '#54236b' : '#d6ad68';
    $secondary = $tone === 'purple' ? '#d6ad68' : '#f0dca9';
    $sage      = '#c7dccb';
    $accent    = '#9870a8';

    return '<svg aria-hidden="true" class="thai-corner ' . e($posClass) . '" viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg">'
        // Flowing digital silk ribbon arc (Lavender + soft Sage whisper)
        . '<path d="M0 0H126C86 14 54 34 32 62C16 82 6 104 0 128V0Z" fill="' . $accent . '" fill-opacity="0.13"/>'
        . '<path d="M4 134C10 92 26 58 54 34C80 12 112 4 150 4" stroke="' . $primary . '" stroke-width="1.45" stroke-linecap="round"/>'
        . '<path d="M12 118C18 82 33 54 58 34C82 15 108 9 138 9" stroke="' . $sage . '" stroke-width="0.95" stroke-opacity="0.82" stroke-linecap="round"/>'
        // Stylized modern Kanok (ลายกนกประยุกต์) flame scrolls
        . '<path d="M28 50C38 30 56 22 76 22C64 30 54 36 46 48C58 40 72 36 90 36C74 46 60 54 44 62" stroke="' . $primary . '" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="M50 28C30 38 22 56 22 76C30 64 36 54 48 46C40 58 36 72 36 90C46 74 54 60 62 44" stroke="' . $primary . '" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>'
        // 4-Petal Lotus Prajamyam (ลายประจำยามดอกบัว) corner jewel (Gold + Mint-Sage core)
        . '<path d="M30 16L35 26L45 30L35 34L30 44L25 34L15 30L25 26Z" stroke="' . $primary . '" stroke-width="1.15" fill="' . $sage . '" fill-opacity="0.34"/>'
        . '<circle cx="30" cy="30" r="3" fill="' . $primary . '"/>'
        // Floating micro Prajamyam diamond accents
        . '<path d="M74 52L78 58L84 62L78 66L74 72L70 66L64 62L70 58Z" stroke="' . $primary . '" stroke-width="0.95" fill="' . $sage . '" fill-opacity="0.32"/>'
        . '<path d="M104 22L107 26L111 29L107 32L104 36L101 32L97 29L101 26Z" stroke="' . $primary . '" stroke-width="0.9" fill="' . $secondary . '" fill-opacity="0.22"/>'
        . '<circle cx="90" cy="46" r="1.9" fill="' . $sage . '"/>'
        . '</svg>';
}

function render_kanok_diagonal(string $tone = 'gold'): string
{
    return render_kanok_corner_svg('thai-corner-tl', $tone)
         . render_kanok_corner_svg('thai-corner-br', $tone);
}

function render_kanok_bottom(string $tone = 'gold'): string
{
    return render_kanok_corner_svg('thai-corner-bl', $tone)
         . render_kanok_corner_svg('thai-corner-br', $tone);
}

function render_kanok_corners(string $tone = 'gold', bool $allFour = true): string
{
    $html = render_kanok_corner_svg('thai-corner-tl', $tone)
          . render_kanok_corner_svg('thai-corner-tr', $tone);
    if ($allFour) {
        $html .= render_kanok_corner_svg('thai-corner-bl', $tone)
               . render_kanok_corner_svg('thai-corner-br', $tone);
    }
    return $html;
}

function render_header_ornaments(): string
{
    $svg = '<svg aria-hidden="true" viewBox="0 0 48 36" fill="none" xmlns="http://www.w3.org/2000/svg">'
        // Minimal edge bracket anchoring the Thai Lotus Bud cleanly to the Header edge
        . '<path d="M0 18H10" stroke="#d6ad68" stroke-width="1.1" stroke-linecap="round"/>'
        // Unmistakable Thai Lotus Bud (ดอกบัวตูมไทย 3 กลีบยอดแหลม) — flat thin Champagne Gold lines
        . '<path d="M24 4C21 10 19.5 14.5 19.5 19.5C19.5 23.5 21.5 26.5 24 28C26.5 26.5 28.5 23.5 28.5 19.5C28.5 14.5 27 10 24 4Z" stroke="#d6ad68" stroke-width="1.15" stroke-linejoin="round"/>'
        . '<path d="M24 28C19 27 14.5 23.5 13 17.5C16.5 18 19 20 20.5 23" stroke="#d6ad68" stroke-width="1.05" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="M24 28C29 27 33.5 23.5 35 17.5C31.5 18 29 20 27.5 23" stroke="#d6ad68" stroke-width="1.05" stroke-linecap="round" stroke-linejoin="round"/>'
        // Lotus calyx base (ฐานบัว)
        . '<path d="M18 30.5C20 29.2 22 28.8 24 28.8C26 28.8 28 29.2 30 30.5" stroke="#d6ad68" stroke-width="1.05" stroke-linecap="round"/>'
        . '<circle cx="24" cy="18" r="1.4" fill="#d6ad68"/>'
        . '</svg>';

    return '<div class="header-thai-left" aria-hidden="true">' . $svg . '</div>'
         . '<div class="header-thai-right" aria-hidden="true">' . $svg . '</div>';
}

function render_footer_wave_border(): string
{
    return '<svg aria-hidden="true" class="footer-thai-wave" viewBox="0 0 1440 36" preserveAspectRatio="none" fill="none">'
        . '<path d="M0 24C220 4 440 32 720 16C1000 0 1220 28 1440 12" stroke="#d6ad68" stroke-opacity="0.62" stroke-width="1.45"/>'
        . '<path d="M0 30C260 12 480 34 720 22C960 10 1200 32 1440 18" stroke="#c7dccb" stroke-opacity="0.46" stroke-width="1.05"/>'
        . '</svg>';
}

function render_prajamyam_divider(): string
{
    return '<div class="thai-divider" aria-hidden="true">'
        . '<span class="thai-divider-line"></span>'
        . '<svg width="42" height="36" viewBox="0 0 42 36" fill="none" class="shrink-0">'
        . '<path d="M21 2L26 13.5L39 18L26 22.5L21 34L16 22.5L3 18L16 13.5Z" stroke="#d6ad68" stroke-width="1.35" fill="#ddf3e8"/>'
        . '<path d="M21 8L24.2 15L32 18L24.2 21L21 28L17.8 21L10 18L17.8 15Z" stroke="#54236b" stroke-opacity="0.48" stroke-width="0.95" fill="#ffffff" fill-opacity="0.72"/>'
        . '<circle cx="21" cy="18" r="2.8" fill="#d6ad68"/>'
        . '</svg>'
        . '<span class="thai-divider-line"></span>'
        . '</div>';
}

function render_title_underline(): string
{
    return '<div class="title-gold-underline" aria-hidden="true">'
        . '<span class="thai-divider-line"></span>'
        . '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" class="shrink-0"><path d="M7 1L13 7L7 13L1 7Z" stroke="#d6ad68" stroke-width="1.15" fill="#ddf3e8"/><circle cx="7" cy="7" r="1.6" fill="#54236b"/></svg>'
        . '<span class="thai-divider-line"></span>'
        . '</div>';
}

function render_silk_wave_bg(): string
{
    return '<svg aria-hidden="true" class="highlights-silk-waves" viewBox="0 0 1440 820" preserveAspectRatio="none" fill="none">'
        . '<defs>'
        . '<linearGradient id="silkCurveGold" x1="0" y1="0" x2="1" y2="0">'
        . '<stop offset="0%" stop-color="#d6ad68" stop-opacity="0"/>'
        . '<stop offset="30%" stop-color="#d6ad68" stop-opacity="0.32"/>'
        . '<stop offset="70%" stop-color="#c7dccb" stop-opacity="0.38"/>'
        . '<stop offset="100%" stop-color="#9870a8" stop-opacity="0"/>'
        . '</linearGradient>'
        . '<linearGradient id="silkRibbonSoft" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0%" stop-color="#ddf3e8" stop-opacity="0.32"/>'
        . '<stop offset="50%" stop-color="#faf7f5" stop-opacity="0"/>'
        . '<stop offset="100%" stop-color="#e9dcf0" stop-opacity="0.34"/>'
        . '</linearGradient>'
        . '</defs>'
        // Flowing organic S-curve silk ribbons (zero hard triangular edges)
        . '<path d="M-40 120C240 20 520 190 860 110C1140 44 1320 95 1480 40V0H-40V120Z" fill="url(#silkRibbonSoft)"/>'
        . '<path d="M-40 165C260 55 560 225 910 132C1160 66 1330 112 1480 62" stroke="url(#silkCurveGold)" stroke-width="1.25"/>'
        . '<path d="M-40 720C280 640 580 790 940 705C1190 645 1340 700 1480 650V820H-40V720Z" fill="url(#silkRibbonSoft)"/>'
        . '<path d="M-40 695C290 615 590 765 950 680C1200 620 1350 675 1480 625" stroke="url(#silkCurveGold)" stroke-width="1.15"/>'
        . '</svg>';
}
