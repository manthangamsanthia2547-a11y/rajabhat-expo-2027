<?php
declare(strict_types=1);

function render_icon(string $name, int $size = 20): string
{
    static $paths = [
        'arrow'    => 'M4 12h15m-6-6 6 6-6 6',
        'external' => 'M13 5h6v6m0-6-9 9m8 0v5H5V6h5',
        'cal'      => 'M4 6h16v15H4zm0 5h16M8 3v6m8-6v6m-8 6h2m4 0h2',
        'pin'      => 'M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0z M14.5 10a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0',
        'mic'      => 'M9 5a3 3 0 0 1 6 0v7a3 3 0 0 1-6 0zM5 11v1a7 7 0 0 0 14 0v-1m-7 8v3m-4 0h8',
        'flask'    => 'M9 3h6m-5 0v7L4 19q-1 2 2 2h12q3 0 2-2l-6-9V3M7 15h10',
        'people'   => 'M15 21v-3a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v3m14-7a4 4 0 0 1 4 4v3M9 10a3 3 0 1 0 0-6 3 3 0 1 0 0 6m7-6a3 3 0 0 1 0 6',
        'user'     => 'M20 21a8 8 0 0 0-16 0m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8',
        'grad'     => 'm2 9 10-5 10 5-10 5zM6 11v6q6 5 12 0v-6m4-2v8',
        'trophy'   => 'M7 3h10v7a5 5 0 0 1-10 0zm0 2H3v3a4 4 0 0 0 4 4m10-7h4v3a4 4 0 0 1-4 4m-5 3v6m-4 0h8',
        'star'     => 'm12 2 3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z',
        'file'     => 'M5 3h9l5 5v13H5zm9 0v6h5M8 13h8m-8 4h8',
        'menu'     => 'M3 6h18M3 12h18M3 18h18',
        'close'    => 'm5 5 14 14M19 5 5 19',
        'search'   => 'M15 15l6 6M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0',
        'left'     => 'm15 5-7 7 7 7',
        'right'    => 'm9 5 7 7-7 7',
        'photo'    => 'M3 4h18v16H3zm0 13 6-6 5 5 3-3 4 4m-5-8h.01',
        'chart'    => 'M4 3v17h17M8 16v-4m5 4V7m5 9V4',
        'down'     => 'M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4',
        'edit'     => 'm4 20 1-5L16 4l4 4L9 19zM13 7l4 4',
        'mail'     => 'M3 5h18v14H3zm0 1 9 7 9-7',
        'phone'    => 'M6 3h3l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v3a3 3 0 0 1-3 3A15 15 0 0 1 3 6a3 3 0 0 1 3-3z',
        'building' => 'M4 21V7l9-4v18M13 9h7v12M2 21h20M8.5 9v.01M8.5 13v.01M8.5 17v.01M16.5 13v.01M16.5 17v.01',
        'login'    => 'M10 4h9v16h-9M3 12h11m-4-4 4 4-4 4',
        'logout'   => 'M14 4H5v16h9M10 12h11m-4-4 4 4-4 4',
        'headset'  => 'M4 14v-2a8 8 0 0 1 16 0v2M4 13h3v6H4zm13 0h3v6h-3zm3 6a3 3 0 0 1-3 3h-4',
        'help'     => 'M8.5 8.5a3.5 3.5 0 1 1 5.2 3.1C12.5 12.3 12 13 12 14.5M12 19v.01',
    ];

    $d = $paths[$name] ?? $paths['star'];
    return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" class="shrink-0"><path d="' . $d . '"/></svg>';
}

function render_diamond(int $size = 21): string
{
    return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 32 32" fill="none" class="shrink-0">'
        . '<path stroke="currentColor" stroke-width="1.5" d="M16 1 31 16 16 31 1 16Zm0 5 10 10-10 10L6 16Z"/>'
        . '<path fill="currentColor" d="m16 11 5 5-5 5-5-5Z"/>'
        . '</svg>';
}

function render_weave(string $className = ''): string
{
    return '<svg aria-hidden="true" class="pointer-events-none absolute ' . e($className) . '" viewBox="0 0 520 420" fill="none">'
        . '<defs><pattern id="silk" width="74" height="74" patternUnits="userSpaceOnUse">'
        . '<path stroke="currentColor" d="M37 1 73 37 37 73 1 37Zm0 8 28 28-28 28L9 37Zm0 8 20 20-20 20-20-20Zm0 9 11 11-11 11-11-11Z"/>'
        . '<path fill="currentColor" d="m37 32 5 5-5 5-5-5Z"/>'
        . '</pattern><linearGradient id="fade"><stop stop-color="white" stop-opacity="0"/><stop offset="1" stop-color="white"/></linearGradient>'
        . '<mask id="patternFade"><rect width="520" height="420" fill="url(#fade)"/></mask></defs>'
        . '<rect width="520" height="420" mask="url(#patternFade)" fill="url(#silk)"/>'
        . '</svg>';
}
