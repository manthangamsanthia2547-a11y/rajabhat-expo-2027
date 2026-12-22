<?php
declare(strict_types=1);

function render_page_start(string $page, string $description = ''): string
{
    $item = find_nav_item($page);
    $title = $item ? t($item[1], $item[2]) : 'Design System';
    $kicker = $item ? $item[2] : 'Expo Design System';
    $descHtml = $description !== ''
        ? '<p class="text-pearl-soft mt-3 max-w-xl text-base leading-relaxed">' . e($description) . '</p>'
        : '';

    return '<section class="page-header-banner page-header-' . e($page !== '' ? $page : 'home') . ' bg-royal-band thai-lattice-royal relative overflow-hidden text-white">'
        . render_kanok_corners('gold', true)
        . render_weave('right-0 bottom-0 w-[340px] text-gold-champagne opacity-20')
        . '<div class="' . WRAP_CLASS . ' page-header-content pt-8 pb-10 sm:pt-10 sm:pb-12">'
        . '<nav aria-label="' . e(t('เส้นทางหน้า', 'Breadcrumb')) . '" class="flex flex-wrap items-center gap-2 text-sm">'
        . '<a href="' . e(page_url('')) . '" class="footer-link inline-flex min-h-11 items-center">' . e(t('หน้าแรก', 'Home')) . '</a>'
        . '<span class="text-gold-soft">' . render_icon('right', 13) . '</span>'
        . '<span class="text-white font-medium">' . e($title) . '</span>'
        . '</nav>'
        . '<p class="text-gold-soft mb-2 flex items-center gap-2 text-sm font-bold tracking-widest uppercase">' . render_diamond(15) . e($kicker) . '</p>'
        . '<h1 class="text-[clamp(2rem,5vw,3.35rem)] leading-tight font-extrabold text-white">' . e($title) . '</h1>'
        . $descHtml
        . '</div></section>'
        . '<div class="inner-page-surface inner-page-' . e($page !== '' ? $page : 'home') . '">'
        . render_silk_wave_bg()
        . render_kanok_corners('gold', true)
        . render_kanok_diagonal('gold')
        . '<div class="' . WRAP_CLASS . ' relative z-10 py-10 lg:py-13">'
        . render_prajamyam_divider();
}

function render_page_end(): string
{
    return '</div></div>';
}

function render_survey_band(): string
{
    return '<section class="border-gold-soft border-t bg-white">'
        . '<div class="' . WRAP_CLASS . ' flex flex-wrap items-center justify-between gap-4 py-7">'
        . '<h2 class="text-royal-ink font-bold">' . e(t('แบบประเมินความพึงพอใจ', 'Event feedback')) . '</h2>'
        . '<div class="flex flex-wrap gap-3">'
        . render_btn('https://forms.gle/x13E26yLbhkfuBie6', t('สำหรับผู้เข้าร่วมงาน', 'Attendee survey'), 'outline', 'external')
        . render_btn('https://forms.gle/iYKw59agJfjeEc7o6', t('สำหรับผู้ร่วมจัดนิทรรศการ', 'Exhibitor survey'), 'outline', 'external')
        . '</div></div></section>';
}
