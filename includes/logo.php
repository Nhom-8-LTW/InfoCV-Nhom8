<?php
// Logo InfoCV – thiết kế của nhóm (chữ C + dấu tích + ngôi sao, tagline CAREER PLATFORM)
// Nhúng SVG trực tiếp để dùng font Plus Jakarta Sans tải từ Google Fonts.
// $nen = 'sang' : bản GỐC cho nền trắng (chữ đen + cam)
// $nen = 'toi'  : bản đổi màu cho nền xanh đậm của header/footer (chữ trắng + cam sáng), giữ nguyên hình dáng
function logo_svg(string $nen = 'toi', int $cao = 48): string {
    static $n = 0; $n++;                         // id gradient không trùng khi logo xuất hiện nhiều lần
    $toi = $nen === 'toi';
    $c1   = $toi ? '#FFFFFF' : '#18181B';        // đầu nét chữ C
    $c2   = $toi ? '#F97316' : '#EA580C';        // cuối nét chữ C
    $info = $toi ? '#FFFFFF' : '#18181B';
    $cv   = $toi ? '#FB923C' : '#EA580C';
    $dot  = $toi ? '#FB923C' : '#EA580C';
    $tag  = $toi ? '#C9D7E6' : '#71717A';
    $rong = round($cao * 240 / 58);
    $font = "'Plus Jakarta Sans', 'Inter', 'Segoe UI', Arial, sans-serif";
    return <<<SVG
<svg class="logo-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 58" width="$rong" height="$cao" fill="none" role="img" aria-label="InfoCV – Career Platform">
  <defs>
    <linearGradient id="cG$n" x1="6" y1="12" x2="36" y2="48" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="$c1"/><stop offset="100%" stop-color="$c2"/></linearGradient>
    <linearGradient id="vG$n" x1="19" y1="38" x2="49" y2="14" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#F97316"/><stop offset="100%" stop-color="#FBBF24"/></linearGradient>
  </defs>
  <path d="M35.6 16.2 A18 18 0 1 0 35.6 43.8" stroke="url(#cG$n)" stroke-width="6.5" stroke-linecap="round"/>
  <path d="M19 30 L28 38.5 L48 14" stroke="url(#vG$n)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
  <circle cx="25" cy="22.5" r="3.6" fill="$dot"/>
  <path d="M51 5.5 Q51 9.5 55 9.5 Q51 9.5 51 13.5 Q51 9.5 47 9.5 Q51 9.5 51 5.5 Z" fill="#F59E0B"/>
  <text x="66" y="34" font-family="$font" font-size="27" font-weight="800" letter-spacing="-0.8"><tspan fill="$info">Info</tspan><tspan fill="$cv">CV</tspan></text>
  <text x="67" y="48" font-family="$font" font-size="10" font-weight="700" fill="$tag" letter-spacing="1.8">CAREER PLATFORM</text>
</svg>
SVG;
}
