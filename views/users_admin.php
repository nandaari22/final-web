<?php
declare(strict_types=1);

$users = $state['users'] ?? [];
$classes = $state['classes'] ?? [];
$students = $state['students'] ?? [];
$loginSettings = $state['loginSettings'] ?? SchoolRepository::defaultLoginSettings();
$defaultLoginSettings = SchoolRepository::defaultLoginSettings((string)($state['stsSettings']['schoolName'] ?? 'SMP NEGERI 4 TULUNGAGUNG'));
$modules = availableModules();
$moduleLabelMap = moduleLabelMap();
$moduleGroups = [];
foreach ($modules as $mod) {
    $grpName = (string)($mod['group'] ?? 'Lainnya');
    if (!isset($moduleGroups[$grpName])) {
        $moduleGroups[$grpName] = [];
    }
    $moduleGroups[$grpName][] = $mod;
}
$allModuleKeys = array_map(static fn (array $m): string => (string)$m['key'], $modules);

$cbt1AllKeys = array_values(array_filter(
    $allModuleKeys,
    static fn (string $k): bool => str_starts_with($k, 'ujian-cbt-') && !str_starts_with($k, 'ujian-cbt-2-')
));
$cbt1SiswaKeys = ['ujian-cbt-peserta', 'ujian-cbt-upl-filesoal'];
$cbt2AllKeys = array_values(array_filter($allModuleKeys, static fn (string $k): bool => str_starts_with($k, 'ujian-cbt-2-')));
$cbt2SiswaDefaultKeys = [
    'ujian-cbt-2-dashboard',
    'ujian-cbt-2-siswa-cbt',
    'ujian-cbt-2-siswa-materi',
    'ujian-cbt-2-siswa-tugas',
    'ujian-cbt-2-siswa-nilai',
    'ujian-cbt-2-siswa-absensi',
    'ujian-cbt-2-siswa-catatan',
];
$portalModuleGroups = $moduleGroups;
$portalSelectableKeys = $allModuleKeys;
$groupSubItems = static function (array $items): array {
    $res = [];
    foreach ($items as $item) {
        $sub = (string)($item['subGroup'] ?? '');
        $count = count($res);
        if ($count > 0 && $res[$count - 1]['title'] === $sub) {
            $res[$count - 1]['items'][] = $item;
        } else {
            $res[] = ['title' => $sub, 'items' => [$item]];
        }
    }
    return $res;
};

$normalizeMenus = static function (?array $menus, string $roleHint = '') use ($allModuleKeys, $cbt1AllKeys, $cbt1SiswaKeys, $cbt2AllKeys, $cbt2SiswaDefaultKeys): array {
    if (!is_array($menus) || count($menus) === 0) {
        return [];
    }
    $set = ['dashboard' => true];
    foreach ($menus as $k) {
        $key = (string)$k;
        if ($key === 'curhat') {
            $set['curhat-tulis'] = true;
            $set['curhat-daftar'] = true;
        } elseif ($key === 'penilaian') {
            $set['penilaian-input'] = true;
            $set['penilaian-rekap'] = true;
        } elseif ($key === 'kedisiplinan-pelanggaran') {
            $set['kedisiplinan-catat'] = true;
            $set['kedisiplinan-harian'] = true;
            $set['kedisiplinan-bulanan'] = true;
            $set['kedisiplinan-tahunan'] = true;
        } elseif ($key === 'ujian-cbt') {
            if ($roleHint === 'siswa') {
                $set['ujian-cbt-peserta'] = true;
                $set['ujian-cbt-upl-filesoal'] = true;
            } else {
                foreach ($cbt1AllKeys as $ck) { $set[$ck] = true; }
            }
        } elseif ($key === 'ujian-cbt-2') {
            if ($roleHint === 'siswa') {
                foreach ($cbt2SiswaDefaultKeys as $ck) { $set[$ck] = true; }
            } elseif ($roleHint === 'sekretaris') {
                $set['ujian-cbt-2-dashboard'] = true;
            } else {
                foreach ($cbt2AllKeys as $ck) { $set[$ck] = true; }
            }
        } elseif (in_array($key, $allModuleKeys, true)) {
            $set[$key] = true;
        }
    }
    return array_values(array_filter($allModuleKeys, static fn (string $k): bool => isset($set[$k])));
};

$staffUsers = array_values(array_filter($users, static fn (array $u): bool => ($u['role'] ?? '') !== 'siswa'));
$studentPortalUsers = array_values(array_filter($users, static fn (array $u): bool => ($u['role'] ?? '') === 'siswa'));

$adminCount = count(array_filter($staffUsers, static fn (array $u): bool => ($u['role'] ?? '') === 'admin'));
$guruCount = count(array_filter($staffUsers, static fn (array $u): bool => ($u['role'] ?? '') === 'guru'));
$sekretarisCount = count(array_filter($staffUsers, static fn (array $u): bool => ($u['role'] ?? '') === 'sekretaris'));

$activeStudents = array_values(array_filter($students, static fn (array $s): bool => ($s['status'] ?? 'Aktif') === 'Aktif'));
usort($activeStudents, static fn (array $a, array $b): int => strcmp((string)$a['name'], (string)$b['name']));

$loginOpacity = max(1, min(100, (int)($loginSettings['backgroundOpacity'] ?? 40)));
$previewImageAlpha = round((100 - $loginOpacity) / 100, 2);
$previewLogo = normalizeMediaUrl((string)($loginSettings['logoUrl'] ?? ''));
$previewWebsiteLogo = normalizeMediaUrl((string)($loginSettings['websiteLogoUrl'] ?? ''));
$previewBg = normalizeMediaUrl((string)($loginSettings['backgroundUrl'] ?? ''));
$appBgOpacity = max(1, min(100, (int)($loginSettings['appBackgroundOpacity'] ?? 80)));
$appPreviewImageAlpha = round((100 - $appBgOpacity) / 100, 2);
$appPreviewAnimAlpha = $appPreviewBg !== '' ? 1 : round(max(0.28, (100 - $appBgOpacity) / 100), 2);
$appBgColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($loginSettings['appBackgroundColor'] ?? ''))
    ? strtolower((string)$loginSettings['appBackgroundColor'])
    : '';
$rawAppWhiteScreenAnim = strtolower(trim((string)($loginSettings['appWhiteScreenAnim'] ?? 'aurora')));
if ($rawAppWhiteScreenAnim === 'carbon') $rawAppWhiteScreenAnim = 'pearl';
if ($rawAppWhiteScreenAnim === 'stars') $rawAppWhiteScreenAnim = 'frost';
$appWhiteScreenAnim = in_array($rawAppWhiteScreenAnim, [
    'aurora', 'pearl', 'wave', 'frost', 'pulse',
    'prism', 'sakura', 'mint', 'grid', 'solid',
], true) ? $rawAppWhiteScreenAnim : 'aurora';
$rawWhiteScreenAnim = strtolower(trim((string)($loginSettings['navWhiteScreenAnim'] ?? ($loginSettings['appWhiteScreenAnim'] ?? 'aurora'))));
if ($rawWhiteScreenAnim === 'carbon') $rawWhiteScreenAnim = 'pearl';
if ($rawWhiteScreenAnim === 'stars') $rawWhiteScreenAnim = 'frost';
$navWhiteScreenAnim = in_array($rawWhiteScreenAnim, [
    'aurora', 'pearl', 'wave', 'frost', 'pulse',
    'prism', 'sakura', 'mint', 'grid', 'solid',
], true) ? $rawWhiteScreenAnim : 'aurora';
$appIconAnim = in_array(strtolower((string)($loginSettings['appIconAnimation'] ?? 'float')), [
    'none', 'float', 'swing', 'pulse', 'orbit', 'rainbow-float', 'prism-bounce', 'aurora-spin', 'neon-wave',
], true)
    ? strtolower((string)($loginSettings['appIconAnimation'] ?? 'float'))
    : 'float';
$appIconAnimClass = $appIconAnim === 'none' ? '' : 'app-icon-anim-' . $appIconAnim;
$navActiveFontColorRaw = strtolower(trim((string)($loginSettings['navActiveFontColor'] ?? '')));
$navActiveFontColor = in_array($navActiveFontColorRaw, [
    'grad-pelangi', 'grad-aurora', 'grad-sunset', 'grad-emerald', 'grad-sakura', 'grad-tropis', 'grad-permata',
], true)
    ? $navActiveFontColorRaw
    : (preg_match('/^#[0-9a-fA-F]{6}$/', $navActiveFontColorRaw) ? $navActiveFontColorRaw : '');
$navActiveFontMode = $navActiveFontColor === ''
    ? ''
    : (str_starts_with($navActiveFontColor, 'grad-') ? $navActiveFontColor : 'solid');
$appIconAnimOptions = [
    ['mode' => 'float', 'label' => 'Melayang', 'desc' => 'Naik-turun halus', 'icon' => 'graduation-cap', 'cls' => 'app-icon-anim-float', 'colorful' => false],
    ['mode' => 'swing', 'label' => 'Berayun', 'desc' => 'Ayunan lembut', 'icon' => 'award', 'cls' => 'app-icon-anim-swing', 'colorful' => false],
    ['mode' => 'pulse', 'label' => 'Berdenyut', 'desc' => 'Membesar lembut', 'icon' => 'sparkles', 'cls' => 'app-icon-anim-pulse', 'colorful' => false],
    ['mode' => 'orbit', 'label' => 'Mengorbit', 'desc' => 'Berputar melingkar', 'icon' => 'settings', 'cls' => 'app-icon-anim-orbit', 'colorful' => false],
    ['mode' => 'rainbow-float', 'label' => 'Pelangi Gerak', 'desc' => 'Melayang dengan warna pelangi cerah berganti', 'icon' => 'palette', 'cls' => 'app-icon-anim-rainbow-float', 'colorful' => true],
    ['mode' => 'prism-bounce', 'label' => 'Prisma Pantul', 'desc' => 'Memantul ceria dengan kilau prisma berwarna', 'icon' => 'sparkles', 'cls' => 'app-icon-anim-prism-bounce', 'colorful' => true],
    ['mode' => 'aurora-spin', 'label' => 'Aurora Putar', 'desc' => 'Berputar halus dengan cahaya aurora cerah', 'icon' => 'refresh-cw', 'cls' => 'app-icon-anim-aurora-spin', 'colorful' => true],
    ['mode' => 'neon-wave', 'label' => 'Neon Gelombang', 'desc' => 'Bergoyang ceria dengan pendar neon berwarna', 'icon' => 'award', 'cls' => 'app-icon-anim-neon-wave', 'colorful' => true],
    ['mode' => 'none', 'label' => 'Diam', 'desc' => 'Tanpa gerak', 'icon' => 'layout-dashboard', 'cls' => 'app-icon-anim-none', 'colorful' => false],
];
$activeFontSolidPresets = [
    ['label' => 'Default', 'value' => ''],
    ['label' => 'Putih Bersih', 'value' => '#ffffff'],
    ['label' => 'Kuning Emas', 'value' => '#fef08a'],
    ['label' => 'Biru Muda', 'value' => '#bae6fd'],
    ['label' => 'Cyan Terang', 'value' => '#67e8f9'],
    ['label' => 'Mint Cerah', 'value' => '#a7f3d0'],
    ['label' => 'Lime Segar', 'value' => '#bef264'],
    ['label' => 'Oranye Cerah', 'value' => '#fdba74'],
    ['label' => 'Mawar Cerah', 'value' => '#fecdd3'],
    ['label' => 'Pink Neon', 'value' => '#f9a8d4'],
    ['label' => 'Lavender', 'value' => '#e9d5ff'],
    ['label' => 'Amber Hangat', 'value' => '#fde68a'],
    ['label' => 'Hitam Elegan', 'value' => '#0f172a'],
];
$activeFontGradientPresets = [
    ['label' => 'Pelangi Gerak', 'value' => 'grad-pelangi', 'cls' => 'nav-font-swatch-pelangi'],
    ['label' => 'Aurora Biru', 'value' => 'grad-aurora', 'cls' => 'nav-font-swatch-aurora'],
    ['label' => 'Senja Emas', 'value' => 'grad-sunset', 'cls' => 'nav-font-swatch-sunset'],
    ['label' => 'Zamrud Segar', 'value' => 'grad-emerald', 'cls' => 'nav-font-swatch-emerald'],
    ['label' => 'Sakura Neon', 'value' => 'grad-sakura', 'cls' => 'nav-font-swatch-sakura'],
    ['label' => 'Cerah Tropis', 'value' => 'grad-tropis', 'cls' => 'nav-font-swatch-tropis'],
    ['label' => 'Permata Cerah', 'value' => 'grad-permata', 'cls' => 'nav-font-swatch-permata'],
];
$navActiveBgColorRaw = strtolower(trim((string)($loginSettings['navActiveBgColor'] ?? '')));
$navActiveBgColor = in_array($navActiveBgColorRaw, [
    'grad-indigo', 'grad-ocean', 'grad-emerald', 'grad-sunset', 'grad-rose', 'grad-pelangi',
    'grad-aurora', 'grad-sakura', 'grad-tropis', 'grad-coral-sun', 'grad-pastel-pelangi',
], true)
    ? $navActiveBgColorRaw
    : (preg_match('/^#[0-9a-fA-F]{6}$/', $navActiveBgColorRaw) ? $navActiveBgColorRaw : '');
$navActiveBgMode = $navActiveBgColor === ''
    ? ''
    : (str_starts_with($navActiveBgColor, 'grad-') ? $navActiveBgColor : 'solid');
$activeBgSolidPresets = [
    ['label' => 'Default', 'value' => ''],
    ['label' => 'Indigo', 'value' => '#4f46e5'],
    ['label' => 'Biru Cerah', 'value' => '#0ea5e9'],
    ['label' => 'Biru Langit', 'value' => '#0284c7'],
    ['label' => 'Cyan', 'value' => '#0891b2'],
    ['label' => 'Toska Cerah', 'value' => '#14b8a6'],
    ['label' => 'Emerald', 'value' => '#059669'],
    ['label' => 'Lime Cerah', 'value' => '#65a30d'],
    ['label' => 'Amber', 'value' => '#d97706'],
    ['label' => 'Oranye Cerah', 'value' => '#f97316'],
    ['label' => 'Mawar', 'value' => '#e11d48'],
    ['label' => 'Pink Cerah', 'value' => '#ec4899'],
    ['label' => 'Ungu', 'value' => '#7c3aed'],
    ['label' => 'Pastel Biru', 'value' => '#dbeafe'],
    ['label' => 'Mint Pastel', 'value' => '#ccfbf1'],
    ['label' => 'Lemon Pastel', 'value' => '#fef08a'],
    ['label' => 'Sakura Pastel', 'value' => '#fce7f3'],
    ['label' => 'Gelap', 'value' => '#0f172a'],
];
$activeBgGradientPresets = [
    ['label' => 'Indigo', 'value' => 'grad-indigo', 'cls' => 'nav-bg-swatch-indigo'],
    ['label' => 'Samudra', 'value' => 'grad-ocean', 'cls' => 'nav-bg-swatch-ocean'],
    ['label' => 'Zamrud', 'value' => 'grad-emerald', 'cls' => 'nav-bg-swatch-emerald'],
    ['label' => 'Senja', 'value' => 'grad-sunset', 'cls' => 'nav-bg-swatch-sunset'],
    ['label' => 'Mawar', 'value' => 'grad-rose', 'cls' => 'nav-bg-swatch-rose'],
    ['label' => 'Pelangi', 'value' => 'grad-pelangi', 'cls' => 'nav-bg-swatch-pelangi'],
    ['label' => 'Aurora Cerah', 'value' => 'grad-aurora', 'cls' => 'nav-bg-swatch-aurora'],
    ['label' => 'Sakura Manis', 'value' => 'grad-sakura', 'cls' => 'nav-bg-swatch-sakura'],
    ['label' => 'Tropis Segar', 'value' => 'grad-tropis', 'cls' => 'nav-bg-swatch-tropis'],
    ['label' => 'Mentari Koral', 'value' => 'grad-coral-sun', 'cls' => 'nav-bg-swatch-coral-sun'],
    ['label' => 'Pastel Pelangi', 'value' => 'grad-pastel-pelangi', 'cls' => 'nav-bg-swatch-pastel-pelangi'],
];
$isHexDarkHelper = static function (string $hex): bool {
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) return false;
    $rLum = hexdec(substr($hex, 1, 2)) / 255;
    $gLum = hexdec(substr($hex, 3, 2)) / 255;
    $bLum = hexdec(substr($hex, 5, 2)) / 255;
    return (0.2126 * $rLum + 0.7152 * $gLum + 0.0722 * $bLum) < 0.45;
};
$navActiveBgDarkAttr = $navActiveBgMode === 'solid' ? ($isHexDarkHelper($navActiveBgColor) ? '1' : '0') : '';
$navBgOpacity = max(1, min(100, (int)($loginSettings['navBackgroundOpacity'] ?? 80)));
$navPreviewImageAlpha = round((100 - $navBgOpacity) / 100, 2);
$navPreviewBg = normalizeMediaUrl((string)($loginSettings['navBackgroundUrl'] ?? ''));
$navBgColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($loginSettings['navBackgroundColor'] ?? ''))
    ? strtolower((string)$loginSettings['navBackgroundColor'])
    : '';
$navIconColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($loginSettings['navIconColor'] ?? ''))
    ? strtolower((string)$loginSettings['navIconColor'])
    : '';
$navHoverColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($loginSettings['navHoverColor'] ?? ''))
    ? strtolower((string)$loginSettings['navHoverColor'])
    : '';
$isNavPreviewDark = $isHexDarkHelper($navBgColor);
$navBrandTextAnimOptions = [
    ['mode' => 'aurora', 'label' => 'Aurora', 'swatch' => 'linear-gradient(110deg, #bae6fd 0%, #6ee7b7 52%, #fde047 100%)'],
    ['mode' => 'rainbow', 'label' => 'Pelangi', 'swatch' => 'linear-gradient(90deg, #ff6b6b 0%, #facc15 25%, #34d399 50%, #38bdf8 75%, #c084fc 100%)'],
    ['mode' => 'sunset', 'label' => 'Senja', 'swatch' => 'linear-gradient(100deg, #fde047 0%, #fb923c 35%, #f43f5e 70%, #e879f9 100%)'],
    ['mode' => 'emerald', 'label' => 'Zamrud', 'swatch' => 'linear-gradient(100deg, #a7f3d0 0%, #10b981 45%, #38bdf8 100%)'],
    ['mode' => 'sakura', 'label' => 'Sakura', 'swatch' => 'linear-gradient(100deg, #fecdd3 0%, #f472b6 45%, #93c5fd 100%)'],
    ['mode' => 'ocean', 'label' => 'Samudra', 'swatch' => 'linear-gradient(100deg, #e0f2fe 0%, #0ea5e9 45%, #6366f1 100%)'],
    ['mode' => 'static', 'label' => 'Solid / Diam', 'swatch' => 'linear-gradient(135deg, #f8fafc 0%, #cbd5e1 100%)'],
];
$navBrandTextColorPresets = [
    ['label' => 'Otomatis', 'hex' => ''],
    ['label' => 'Putih', 'hex' => '#ffffff'],
    ['label' => 'Kuning Emas', 'hex' => '#fef08a'],
    ['label' => 'Cyan Terang', 'hex' => '#7dd3fc'],
    ['label' => 'Mint', 'hex' => '#6ee7b7'],
    ['label' => 'Sakura', 'hex' => '#f9a8d4'],
    ['label' => 'Gelap', 'hex' => '#0f172a'],
    ['label' => 'Indigo', 'hex' => '#3730a3'],
];
$navBrandIconAnimOptions = [
    ['mode' => 'breathe', 'label' => 'Bernapas', 'animClass' => 'nbh-logo-icon'],
    ['mode' => 'float', 'label' => 'Melayang', 'animClass' => 'app-icon-anim-float'],
    ['mode' => 'swing', 'label' => 'Berayun', 'animClass' => 'app-icon-anim-swing'],
    ['mode' => 'pulse', 'label' => 'Berdenyut', 'animClass' => 'app-icon-anim-pulse'],
    ['mode' => 'orbit', 'label' => 'Mengorbit', 'animClass' => 'app-icon-anim-orbit'],
    ['mode' => 'rainbow-float', 'label' => 'Pelangi', 'animClass' => 'app-icon-anim-rainbow-float'],
    ['mode' => 'prism-bounce', 'label' => 'Prisma', 'animClass' => 'app-icon-anim-prism-bounce'],
    ['mode' => 'aurora-spin', 'label' => 'Aurora Putar', 'animClass' => 'app-icon-anim-aurora-spin'],
    ['mode' => 'neon-wave', 'label' => 'Neon Wave', 'animClass' => 'app-icon-anim-neon-wave'],
    ['mode' => 'none', 'label' => 'Diam', 'animClass' => ''],
];
$navBrandScreenColorPresets = [
    ['label' => 'Default', 'hex' => ''],
    ['label' => 'Biru Malam', 'hex' => '#0f172a'],
    ['label' => 'Indigo Royal', 'hex' => '#1e1b4b'],
    ['label' => 'Teal Samudra', 'hex' => '#134e4a'],
    ['label' => 'Zamrud', 'hex' => '#064e3b'],
    ['label' => 'Ungu Kosmik', 'hex' => '#3b0764'],
    ['label' => 'Merah Marun', 'hex' => '#4c0519'],
    ['label' => 'Putih Bersih', 'hex' => '#f8fafc'],
    ['label' => 'Biru Langit', 'hex' => '#e0f2fe'],
    ['label' => 'Mint Cerah', 'hex' => '#d1fae5'],
    ['label' => 'Lavender', 'hex' => '#ede9fe'],
    ['label' => 'Mawar Muda', 'hex' => '#ffe4e6'],
    ['label' => 'Kuning Lembut', 'hex' => '#fef3c7'],
];
$navBrandScreenAnimOptions = [
    ['mode' => 'aurora', 'label' => 'Aurora Velvet', 'desc' => 'Gradasi bergerak, grid, cahaya & kilau'],
    ['mode' => 'sheen', 'label' => 'Kilau Cahaya', 'desc' => 'Layar bersih dengan sapuan kilau'],
    ['mode' => 'pulse', 'label' => 'Denyut Cahaya', 'desc' => 'Layar bercahaya berdenyut lembut'],
    ['mode' => 'wave', 'label' => 'Gelombang Warna', 'desc' => 'Ombak gradasi warna mengalir'],
    ['mode' => 'stars', 'label' => 'Bintik Kosmik', 'desc' => 'Titik cahaya & orb melayang'],
    ['mode' => 'solid', 'label' => 'Statis / Polos', 'desc' => 'Layar tenang tanpa animasi gerak'],
];
$navBrandTextAnim = in_array(strtolower(trim((string)($loginSettings['navBrandTextAnim'] ?? 'aurora'))), array_column($navBrandTextAnimOptions, 'mode'), true)
    ? strtolower(trim((string)($loginSettings['navBrandTextAnim'] ?? 'aurora')))
    : 'aurora';
$navBrandTextColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($loginSettings['navBrandTextColor'] ?? ''))
    ? strtolower((string)$loginSettings['navBrandTextColor'])
    : '';
$navBrandIconAnim = in_array(strtolower(trim((string)($loginSettings['navBrandIconAnim'] ?? 'breathe'))), array_column($navBrandIconAnimOptions, 'mode'), true)
    ? strtolower(trim((string)($loginSettings['navBrandIconAnim'] ?? 'breathe')))
    : 'breathe';
$navBrandScreenColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($loginSettings['navBrandScreenColor'] ?? ''))
    ? strtolower((string)$loginSettings['navBrandScreenColor'])
    : '';
$navBrandScreenAnim = in_array(strtolower(trim((string)($loginSettings['navBrandScreenAnim'] ?? 'aurora'))), array_column($navBrandScreenAnimOptions, 'mode'), true)
    ? strtolower(trim((string)($loginSettings['navBrandScreenAnim'] ?? 'aurora')))
    : 'aurora';
$isNavBrandPreviewLight = $navBrandScreenColor !== '' && !$isHexDarkHelper($navBrandScreenColor);
$nbhPreviewStyleParts = [];
if ($navBrandScreenColor !== '') $nbhPreviewStyleParts[] = '--nbh-screen-color: ' . e($navBrandScreenColor) . ';';
if ($navBrandTextColor !== '') $nbhPreviewStyleParts[] = '--nbh-text-color: ' . e($navBrandTextColor) . ';';
$nbhPreviewStyle = implode(' ', $nbhPreviewStyleParts);
$nbhPreviewAppName = trim((string)($loginSettings['appName'] ?? '')) ?: 'RuangKelas';
$navBrandTextAnimLabel = 'Aurora';
foreach ($navBrandTextAnimOptions as $opt) { if ($opt['mode'] === $navBrandTextAnim) { $navBrandTextAnimLabel = $opt['label']; break; } }
$navBrandIconAnimLabel = 'Bernapas';
foreach ($navBrandIconAnimOptions as $opt) { if ($opt['mode'] === $navBrandIconAnim) { $navBrandIconAnimLabel = $opt['label']; break; } }
$screenColorPresets = [
    ['label' => 'Default', 'hex' => ''],
    ['label' => 'Putih Bersih', 'hex' => '#f8fafc'],
    ['label' => 'Biru Langit', 'hex' => '#e0f2fe'],
    ['label' => 'Aqua Cerah', 'hex' => '#cffafe'],
    ['label' => 'Toska Muda', 'hex' => '#ccfbf1'],
    ['label' => 'Mint Hijau', 'hex' => '#d1fae5'],
    ['label' => 'Lemon Cerah', 'hex' => '#fef9c3'],
    ['label' => 'Kuning Hangat', 'hex' => '#fef3c7'],
    ['label' => 'Peach Sakura', 'hex' => '#ffedd5'],
    ['label' => 'Mawar Muda', 'hex' => '#ffe4e6'],
    ['label' => 'Fuchsia Lembut', 'hex' => '#fae8ff'],
    ['label' => 'Lavender Cerah', 'hex' => '#ede9fe'],
    ['label' => 'Indigo Lembut', 'hex' => '#e0e7ff'],
    ['label' => 'Gelap Elegan', 'hex' => '#0f172a'],
];
$whiteScreenAnimOptions = [
    ['mode' => 'aurora', 'label' => 'Aurora Putih', 'dot' => 'linear-gradient(135deg, #ffffff, #bae6fd)'],
    ['mode' => 'pearl', 'label' => 'Kilau Mutiara', 'dot' => 'linear-gradient(135deg, #f8fafc, #cbd5e1)'],
    ['mode' => 'wave', 'label' => 'Gelombang Salju', 'dot' => 'linear-gradient(135deg, #ecfeff, #f5d0fe)'],
    ['mode' => 'frost', 'label' => 'Kristal Putih', 'dot' => 'linear-gradient(135deg, #ffffff, #c7d2fe)'],
    ['mode' => 'pulse', 'label' => 'Denyut Sutra', 'dot' => 'linear-gradient(135deg, #ffffff, #7dd3fc)'],
    ['mode' => 'prism', 'label' => 'Prisma Pelangi', 'dot' => 'linear-gradient(135deg, #ffffff, #fbcfe8 45%, #bae6fd 75%, #bbf7d0)'],
    ['mode' => 'sakura', 'label' => 'Embun Sakura', 'dot' => 'linear-gradient(135deg, #ffffff, #ffe4e6 55%, #f5d0fe)'],
    ['mode' => 'mint', 'label' => 'Awan Mint', 'dot' => 'linear-gradient(135deg, #ffffff, #d1fae5 55%, #e0f2fe)'],
    ['mode' => 'grid', 'label' => 'Kisi Cahaya', 'dot' => 'linear-gradient(135deg, #ffffff, #e0e7ff 60%, #f8fafc)'],
    ['mode' => 'solid', 'label' => 'Putih Bersih', 'dot' => '#ffffff'],
];
$appWhiteScreenAnimLabel = 'Aurora Putih';
foreach ($whiteScreenAnimOptions as $wOpt) {
    if ($wOpt['mode'] === $appWhiteScreenAnim) { $appWhiteScreenAnimLabel = $wOpt['label']; break; }
}
$navWhiteScreenAnimLabel = 'Aurora Putih';
foreach ($whiteScreenAnimOptions as $wOpt) {
    if ($wOpt['mode'] === $navWhiteScreenAnim) { $navWhiteScreenAnimLabel = $wOpt['label']; break; }
}
$navAccentColorPresets = [
    ['label' => 'Default', 'hex' => ''],
    ['label' => 'Indigo', 'hex' => '#4f46e5'],
    ['label' => 'Biru', 'hex' => '#0284c7'],
    ['label' => 'Biru Cerah', 'hex' => '#0ea5e9'],
    ['label' => 'Cyan Neon', 'hex' => '#06b6d4'],
    ['label' => 'Cyan', 'hex' => '#0891b2'],
    ['label' => 'Toska Segar', 'hex' => '#14b8a6'],
    ['label' => 'Emerald', 'hex' => '#059669'],
    ['label' => 'Hijau Cerah', 'hex' => '#22c55e'],
    ['label' => 'Kuning Emas', 'hex' => '#f59e0b'],
    ['label' => 'Amber', 'hex' => '#d97706'],
    ['label' => 'Oranye', 'hex' => '#f97316'],
    ['label' => 'Rose', 'hex' => '#e11d48'],
    ['label' => 'Pink', 'hex' => '#db2777'],
    ['label' => 'Magenta', 'hex' => '#d946ef'],
    ['label' => 'Ungu', 'hex' => '#9333ea'],
    ['label' => 'Violet Cerah', 'hex' => '#7c3aed'],
];

$sekDefaultMenus = ['dashboard', 'siswa', 'absensi-masuk-semua', 'absensi-data-masuk-semua', 'absensi-ketidakhadiran', 'absensi-daftar-tidak-hadir', 'kedisiplinan-point'];
$currentUserId = (string)($user['id'] ?? '');

$staffClassMap = [];
$staffGradeLevelSet = [];
foreach ($classes as $c) {
    $cid = (string)($c['id'] ?? '');
    if ($cid !== '') {
        $staffClassMap[$cid] = $c;
    }
    $gl = trim((string)($c['gradeLevel'] ?? '')) ?: 'Lainnya';
    $staffGradeLevelSet[$gl] = true;
}
$staffGradeLevels = array_keys($staffGradeLevelSet);
$gradeRankFn = static function (string $lvl): int {
    $upper = strtoupper($lvl);
    if (preg_match('/\b(XII|XI|X|IX|VIII|VII|VI|V|IV|III|II|I)\b/', $upper, $m)) {
        $map = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12];
        return $map[$m[1]] ?? 99;
    }
    if (preg_match('/\d+/', $upper, $m)) {
        return (int)$m[0];
    }
    return 999;
};
usort($staffGradeLevels, static function (string $a, string $b) use ($gradeRankFn): int {
    $diff = $gradeRankFn($a) <=> $gradeRankFn($b);
    return $diff !== 0 ? $diff : strcmp($a, $b);
});

$resolvedWebsiteLogo = $previewWebsiteLogo !== '' ? $previewWebsiteLogo : $previewLogo;
?>
<div class="space-y-3">
  <!-- BAGIAN 1: HEADER RINGKASAN WARNA + AKUN PENGELOLA & PENGAJAR -->
  <div class="bg-white border border-indigo-200/70 rounded-xl overflow-hidden shadow-2xs">
    <div class="h-1 w-full bg-gradient-to-r from-rose-500 via-indigo-500 via-teal-500 to-amber-500"></div>
    <div class="p-3.5 space-y-3">
      <!-- Top Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
        <div class="flex items-center gap-2.5 min-w-0">
          <?php if ($resolvedWebsiteLogo !== ''): ?>
            <img id="sksd-admin-header-logo-img" src="<?= e($resolvedWebsiteLogo) ?>" alt="Logo Website" class="w-9 h-9 rounded-lg object-cover border border-indigo-200 shadow-2xs shrink-0">
          <?php else: ?>
            <div id="sksd-admin-header-logo-fallback" class="w-9 h-9 rounded-lg bg-gradient-to-br from-rose-500 via-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-2xs">
              <i data-lucide="shield" class="w-4 h-4"></i>
            </div>
          <?php endif; ?>
          <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">Administrator Sistem &amp; Hak Akses Menu</h2>
            <p class="text-[11px] text-slate-500 leading-snug mt-0.5">
              Kelola akun pengelola, portal siswa, logo header, dan tampilan latar aplikasi.
            </p>
          </div>
        </div>
        <button
          type="button"
          onclick="openStaffForm()"
          class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-lg shadow-2xs transition-all whitespace-nowrap shrink-0 cursor-pointer"
        >
          <i data-lucide="plus" class="w-3.5 h-3.5"></i>
          Tambah Akun Baru
        </button>
      </div>

      <!-- 4 Kartu Ringkasan Akun Multi-Warna -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        <div class="rounded-lg bg-gradient-to-br from-rose-50 via-white to-pink-50/70 border border-rose-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[10px] font-semibold uppercase tracking-wide text-rose-700">Admin Sistem</div>
            <div class="text-base font-bold text-rose-950 font-mono tabular-nums leading-tight"><?= $adminCount ?></div>
          </div>
          <div class="w-7 h-7 rounded-md bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
            <i data-lucide="shield" class="w-3.5 h-3.5"></i>
          </div>
        </div>

        <div class="rounded-lg bg-gradient-to-br from-sky-50 via-white to-indigo-50/70 border border-sky-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[10px] font-semibold uppercase tracking-wide text-sky-700">Guru &amp; Pengajar</div>
            <div class="text-base font-bold text-sky-950 font-mono tabular-nums leading-tight"><?= $guruCount ?></div>
          </div>
          <div class="w-7 h-7 rounded-md bg-sky-100 text-sky-600 flex items-center justify-center shrink-0">
            <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
          </div>
        </div>

        <div class="rounded-lg bg-gradient-to-br from-amber-50 via-white to-orange-50/70 border border-amber-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[10px] font-semibold uppercase tracking-wide text-amber-700">Sekretaris Kelas</div>
            <div class="text-base font-bold text-amber-950 font-mono tabular-nums leading-tight"><?= $sekretarisCount ?></div>
          </div>
          <div class="w-7 h-7 rounded-md bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
            <i data-lucide="users" class="w-3.5 h-3.5"></i>
          </div>
        </div>

        <div class="rounded-lg bg-gradient-to-br from-emerald-50 via-white to-teal-50/70 border border-emerald-200/80 px-2.5 py-2 flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="text-[10px] font-semibold uppercase tracking-wide text-emerald-700">Portal Siswa</div>
            <div class="text-base font-bold text-emerald-950 font-mono tabular-nums leading-tight"><?= count($studentPortalUsers) ?></div>
          </div>
          <div class="w-7 h-7 rounded-md bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
            <i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i>
          </div>
        </div>
      </div>

      <!-- Feedback Banners Bagian 1 -->
      <div id="staff-notice" class="hidden flex items-center justify-between gap-2 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
        <div class="flex items-center gap-1.5 min-w-0">
          <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
          <span id="staff-notice-text"></span>
        </div>
        <button type="button" onclick="document.getElementById('staff-notice')?.classList.add('hidden')" class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-950 cursor-pointer shrink-0">Tutup</button>
      </div>
      <div id="staff-list-error" class="hidden text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>

      <!-- Form Inline Tambah/Edit Akun Pengelola & Pengajar -->
      <form id="staff-user-form" class="hidden rounded-xl border border-indigo-200 bg-indigo-50/35 p-3 space-y-2.5">
        <div class="flex items-center justify-between border-b border-indigo-200/70 pb-2">
          <h3 id="staff-form-title" class="text-xs sm:text-sm font-bold text-indigo-950">Tambah Akun &amp; Atur Akses Menu</h3>
          <button type="button" onclick="closeStaffForm()" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
            Tutup
          </button>
        </div>

        <div id="staff-form-error" class="hidden text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>
        <input type="hidden" id="sf-id">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Username Login</label>
            <input id="sf-username" type="text" required placeholder="Contoh: guru_matematika" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Sandi / Password</label>
            <input id="sf-password" type="text" placeholder="Sandi login" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nama Lengkap</label>
            <input id="sf-name" type="text" required placeholder="Nama lengkap pengguna" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Peran (Role)</label>
            <select id="sf-role" onchange="handleStaffRoleChange()" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-semibold">
              <option value="admin">Admin (Hak Total Akses)</option>
              <option value="guru">Guru (Pengajaran)</option>
              <option value="sekretaris" id="sf-role-sekretaris">Sekretaris Kelas</option>
            </select>
          </div>
        </div>

        <div id="sf-sekretaris-info" class="hidden rounded-lg border border-teal-200 bg-gradient-to-r from-teal-50/80 via-white to-amber-50/60 p-2.5 space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-[11px] font-bold text-teal-950 uppercase tracking-wider">Pengaturan Khusus Sekretaris Kelas</h4>
            <span class="text-[11px] text-teal-800">Kunci tingkat &amp; kelas saat login bila perlu.</span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            <div>
              <label for="sf-sek-grade" class="block text-[11px] font-semibold text-teal-950 mb-1">1. Tingkat Kelas</label>
              <select id="sf-sek-grade" onchange="handleSekGradeChange()" class="w-full px-2.5 py-1.5 text-xs border border-teal-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500">
                <option value="">-- Pilih Tingkat Kelas --</option>
                <?php foreach ($staffGradeLevels as $gl): ?>
                  <option value="<?= e($gl) ?>"><?= e($gl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="sf-sek-class" class="block text-[11px] font-semibold text-teal-950 mb-1">2. Kelas Akun Sekretaris</label>
              <select id="sf-sek-class" onchange="handleSekClassChange()" class="w-full px-2.5 py-1.5 text-xs border border-teal-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-teal-500">
                <option value="">Semua Kelas (Bebas Pilih)</option>
                <?php foreach ($classes as $c): ?>
                  <option value="<?= e($c['id']) ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <label id="sf-sek-lock-wrap" class="flex items-start gap-2.5 p-2 rounded-lg border transition-colors bg-slate-50/80 border-slate-200 opacity-75 cursor-not-allowed">
            <input id="sf-sek-lock" type="checkbox" disabled onchange="syncSekLockState()" class="mt-0.5 w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 cursor-pointer disabled:cursor-not-allowed">
            <div>
              <div class="text-[11px] font-bold text-slate-900 flex items-center gap-1">
                <i data-lucide="lock" class="w-3 h-3 text-amber-600"></i>
                <span>Kunci pilihan Tingkat &amp; Kelas saat login</span>
              </div>
              <p id="sf-sek-lock-hint" class="text-[10px] text-slate-600 mt-0.5">
                Pilih kelas spesifik di atas terlebih dahulu untuk mengaktifkan penguncian.
              </p>
            </div>
          </label>
        </div>

        <div id="sf-modules-wrap" class="space-y-2 pt-2 border-t border-indigo-200/70">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="text-[11px] font-bold text-indigo-950 uppercase tracking-wider">Modul Yang Diizinkan</span>
              <span id="sf-mod-counter" class="px-1.5 py-0.5 text-[10px] font-bold font-mono tabular-nums rounded bg-white text-indigo-700 border border-indigo-200">0 / <?= count($modules) ?></span>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px]">
              <button type="button" id="sf-preset-btn" onclick="applyStaffDefaultPreset()" class="font-semibold text-teal-700 hover:text-teal-900 cursor-pointer">Default Guru</button>
              <span class="text-slate-300">|</span>
              <button type="button" onclick="toggleStaffModules(true)" class="font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">Pilih Semua</button>
              <span class="text-slate-300">|</span>
              <button type="button" onclick="toggleStaffModules(false)" class="font-semibold text-slate-500 hover:text-slate-700 cursor-pointer">Hapus Semua</button>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
            <?php $grpIndex = 0; foreach ($moduleGroups as $grpTitle => $grpItems):
              $grpSlug = 'sf-grp-' . $grpIndex++;
              $hasSubGroups = false;
              foreach ($grpItems as $m) { if (!empty($m['subGroup'])) { $hasSubGroups = true; break; } }
              $subGroupList = $hasSubGroups ? $groupSubItems($grpItems) : [];
              $subGroupCount = count($subGroupList);
              $subGroupCardSpan = $subGroupCount >= 3
                  ? 'md:col-span-2 xl:col-span-3'
                  : ($subGroupCount === 2 ? 'md:col-span-2' : '');
              $subGroupGridCols = $subGroupCount >= 3
                  ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3'
                  : ($subGroupCount === 2 ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1');
            ?>
              <div class="rounded-lg border border-indigo-200/70 bg-white/95 p-2 flex flex-col gap-1.5 <?= $subGroupCardSpan ?>" data-mod-group="<?= e($grpSlug) ?>">
                <div class="flex items-center justify-between gap-1.5 pb-1 border-b border-slate-100">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="text-[11px] font-bold text-slate-800 truncate"><?= e($grpTitle) ?></span>
                    <span class="sf-grp-count text-[10px] font-mono tabular-nums font-semibold px-1 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 shrink-0">0/<?= count($grpItems) ?></span>
                  </div>
                  <button type="button" onclick="toggleModuleGroup('sf', '<?= e($grpSlug) ?>')" class="sf-grp-toggle text-[10px] font-semibold text-indigo-600 hover:text-indigo-800 shrink-0 cursor-pointer">Pilih Grup</button>
                </div>
                <?php if ($hasSubGroups): ?>
                  <div class="grid <?= $subGroupGridCols ?> gap-2">
                    <?php foreach ($subGroupList as $sg): ?>
                      <div class="space-y-1">
                        <div class="px-1 text-[10px] font-bold uppercase tracking-wider text-indigo-700"><?= e($sg['title']) ?></div>
                        <?php foreach ($sg['items'] as $mod): ?>
                          <label class="sf-mod-label flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors cursor-pointer bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50">
                            <span class="flex items-center gap-2 min-w-0">
                              <input type="checkbox" class="sf-mod-cb w-3.5 h-3.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300 shrink-0 cursor-pointer" data-group="<?= e($grpSlug) ?>" value="<?= e($mod['key']) ?>" onchange="syncCheckboxLabelHighlight(this, 'indigo'); refreshModuleCounters('sf');">
                              <span class="text-[11px] leading-tight truncate"><?= e($mod['label']) ?></span>
                            </span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <div class="space-y-1">
                    <?php foreach ($grpItems as $mod): $isLockedDashboard = ($mod['key'] === 'dashboard'); ?>
                      <label class="sf-mod-label flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors <?= $isLockedDashboard ? 'bg-indigo-100/80 border-indigo-300 text-indigo-950 font-semibold cursor-not-allowed' : 'cursor-pointer bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50' ?>">
                        <span class="flex items-center gap-2 min-w-0">
                          <input type="checkbox" class="sf-mod-cb w-3.5 h-3.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300 shrink-0 cursor-pointer disabled:opacity-80 disabled:cursor-not-allowed" data-group="<?= e($grpSlug) ?>" value="<?= e($mod['key']) ?>" <?= $isLockedDashboard ? 'checked disabled data-locked="1"' : '' ?> onchange="syncCheckboxLabelHighlight(this, 'indigo'); refreshModuleCounters('sf');">
                          <span class="text-[11px] leading-tight truncate"><?= e($mod['label']) ?></span>
                        </span>
                        <?php if ($isLockedDashboard): ?>
                          <span class="inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700 shrink-0">
                            <i data-lucide="lock" class="w-2.5 h-2.5"></i>
                            Kunci
                          </span>
                        <?php endif; ?>
                      </label>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-1">
          <button type="button" onclick="closeStaffForm()" class="px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">
            Batal
          </button>
          <button type="submit" id="sf-submit-btn" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer">
            Simpan Akun
          </button>
        </div>
      </form>

      <!-- Tabel Akun Pengelola & Pengajar -->
      <div class="border border-indigo-100 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="border-b border-indigo-100 bg-gradient-to-r from-indigo-50/90 via-violet-50/60 to-sky-50/60 text-left text-[11px] font-bold text-indigo-950">
                <th class="py-2 px-3 w-10">No</th>
                <th class="py-2 px-3">Username</th>
                <th class="py-2 px-3">Nama Lengkap</th>
                <th class="py-2 px-3">Peran &amp; Akses</th>
                <th class="py-2 px-3 font-mono">Sandi</th>
                <th class="py-2 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($staffUsers as $idx => $u):
                $isSelf = $u['id'] === $currentUserId;
                $assignedSekClass = ($u['role'] === 'sekretaris' && !empty($u['classId']))
                    ? ($staffClassMap[(string)$u['classId']] ?? null)
                    : null;
                switch ($u['role']) {
                    case 'admin':
                        $roleBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                        $roleLabelText = 'Admin (Akses Penuh)';
                        break;
                    case 'guru':
                        $roleBadgeClass = 'bg-sky-50 text-sky-700 border-sky-200';
                        $roleLabelText = 'Guru';
                        break;
                    default:
                        $roleBadgeClass = 'bg-teal-50 text-teal-700 border-teal-200';
                        $roleLabelText = $assignedSekClass
                            ? ('Sekretaris · ' . $assignedSekClass['name'])
                            : 'Sekretaris (Semua Kelas)';
                        break;
                }
              ?>
                <tr class="staff-user-row hover:bg-indigo-50/35 transition-colors" data-staff-row="<?= e($u['id']) ?>">
                  <td class="py-2 px-3 font-mono tabular-nums text-slate-500"><?= $idx + 1 ?></td>
                  <td class="py-2 px-3 font-mono font-semibold text-indigo-900 whitespace-nowrap">
                    <?= e($u['username']) ?>
                    <?php if ($isSelf): ?>
                      <span class="ml-1.5 text-[10px] font-sans font-bold text-indigo-700 bg-indigo-100 px-1.5 py-0.5 rounded">Aktif</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-2 px-3 font-semibold text-slate-900"><?= e($u['name']) ?></td>
                  <td class="py-2 px-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[11px] font-bold <?= $roleBadgeClass ?>">
                        <i data-lucide="shield" class="w-3 h-3"></i>
                        <?= e($roleLabelText) ?>
                      </span>
                      <?php if ($u['role'] === 'sekretaris' && $assignedSekClass): ?>
                        <?php if (!empty($u['lockLoginSelection'])): ?>
                          <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded border text-[10px] font-semibold bg-amber-50 text-amber-800 border-amber-200">
                            <i data-lucide="lock" class="w-2.5 h-2.5"></i>
                            Terkunci
                          </span>
                        <?php else: ?>
                          <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[10px] font-semibold bg-slate-100 text-slate-600 border-slate-200">
                            Fleksibel
                          </span>
                        <?php endif; ?>
                      <?php endif; ?>
                      <?php if ($u['role'] !== 'admin'):
                        $normalizedStaffMenus = $normalizeMenus($u['allowedMenus'] ?? null, (string)($u['role'] ?? ''));
                      ?>
                        <span class="text-[11px] text-slate-500 font-medium tabular-nums">
                          · <?= count($normalizedStaffMenus) === 0 ? 'Semua modul' : count($normalizedStaffMenus) . '/' . count($modules) . ' modul' ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td class="py-2 px-3 font-mono text-xs font-semibold text-slate-700"><?= e($u['password'] ?: 'admin') ?></td>
                  <td class="py-2 px-3 text-right whitespace-nowrap">
                    <div id="staff-actions-<?= e($u['id']) ?>" class="inline-flex items-center justify-end gap-1">
                      <button type="button" onclick='openStaffForm(<?= json_encode($u, JSON_UNESCAPED_UNICODE) ?>)' title="Edit Akun &amp; Akses" class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-md transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-3 h-3"></i>
                        Edit
                      </button>
                      <?php if (!$isSelf): ?>
                        <button type="button" onclick="toggleDeleteUserConfirm('staff', '<?= e($u['id']) ?>', true)" title="Hapus Akun" class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-md transition-colors cursor-pointer">
                          <i data-lucide="trash-2" class="w-3 h-3"></i>
                          Hapus
                        </button>
                      <?php endif; ?>
                    </div>
                    <?php if (!$isSelf): ?>
                      <div id="staff-confirm-<?= e($u['id']) ?>" class="hidden inline-flex items-center justify-end gap-1">
                        <button type="button" onclick="confirmDeleteUser('staff', '<?= e($u['id']) ?>', this)" class="px-2 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-md transition-colors cursor-pointer">Ya, Hapus</button>
                        <button type="button" onclick="toggleDeleteUserConfirm('staff', '<?= e($u['id']) ?>', false)" class="px-2 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md transition-colors cursor-pointer">Batal</button>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($staffUsers) === 0): ?>
                <tr>
                  <td colspan="6" class="py-8 text-center text-xs text-slate-500">
                    Belum ada akun pengelola atau pengajar terdaftar.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- BAGIAN 2: PENGATURAN NAMA HEADER, TAMPILAN LOGIN & LOGO -->
  <form id="login-settings-form" class="bg-white border border-violet-200/80 rounded-xl overflow-hidden shadow-2xs">
    <div class="h-1 w-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-rose-500"></div>
    <div class="p-3.5 space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-600 text-white flex items-center justify-center shrink-0">
            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-slate-900 leading-tight">Pengaturan Nama Header, Tampilan Login &amp; Logo</h3>
            <p class="text-[11px] text-slate-500 leading-snug">Nama di atas menu Dashboard, logo website, logo sekolah, latar login, &amp; transparansi.</p>
          </div>
        </div>
        <button type="button" onclick="resetLoginSettings()" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0">
          <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
          Reset Default
        </button>
      </div>

      <div id="ls-notice" class="hidden flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
        <span id="ls-notice-text"></span>
      </div>
      <div id="ls-error" class="hidden text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
        <div>
          <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nama di Atas Menu Dashboard</label>
          <input id="ls-app-name" type="text" required value="<?= e($loginSettings['appName'] ?? 'RuangKelas') ?>" oninput="syncNavBrandLiveName(this.value)" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 font-bold text-indigo-900">
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-700 mb-1">Nama Sekolah di Halaman Login</label>
          <input id="ls-name" type="text" required value="<?= e($loginSettings['schoolName'] ?? '') ?>" oninput="updateLoginPreview()" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500">
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-700 mb-1">Subjudul / Tagline Login</label>
          <input id="ls-tagline" type="text" value="<?= e($loginSettings['schoolTagline'] ?? '') ?>" oninput="updateLoginPreview()" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500">
        </div>
      </div>

      <!-- Slider Transparansi Background 1-100% -->
      <div class="p-2.5 rounded-lg bg-gradient-to-r from-violet-50/80 via-indigo-50/70 to-fuchsia-50/70 border border-violet-200/70 space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
            <label class="text-[11px] font-bold text-violet-950">Transparansi Background Login (1% – 100%)</label>
            <span class="text-[11px] text-slate-600">
              · Kejelasan gambar:
              <strong id="ls-clarity-val" class="font-mono tabular-nums text-violet-900"><?= 100 - $loginOpacity ?>%</strong>
            </span>
          </div>
          <div class="flex items-center gap-1">
            <input id="ls-opacity-num" type="number" min="1" max="100" value="<?= $loginOpacity ?>" oninput="syncLoginOpacity(this.value)" class="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-violet-300 rounded-md bg-white">
            <span class="text-xs font-bold text-violet-900">%</span>
          </div>
        </div>
        <input id="ls-opacity" type="range" min="1" max="100" value="<?= $loginOpacity ?>" oninput="syncLoginOpacity(this.value)" class="w-full accent-violet-600 cursor-pointer">
      </div>

      <!-- Logo Website, Logo Sekolah, Background & Live Preview -->
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-2.5">
        <div class="p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/60 to-white space-y-2 flex flex-col justify-between">
          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-1">
              <div>
                <span class="text-[11px] font-bold text-indigo-950 block leading-tight">Logo Website</span>
                <span class="text-[10px] text-slate-500">Sidebar &amp; Favicon</span>
              </div>
              <button type="button" id="ls-clear-website-logo" onclick="clearLoginImage('websiteLogo')" class="<?= $previewWebsiteLogo === '' ? 'hidden ' : '' ?>inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                <i data-lucide="trash-2" class="w-3 h-3"></i>
                Hapus
              </button>
            </div>
            <div class="h-20 rounded-lg bg-white border border-indigo-100 flex items-center justify-center p-1.5 overflow-hidden">
              <img id="ls-website-logo-img" src="<?= e($previewWebsiteLogo) ?>" alt="Logo website" class="<?= $previewWebsiteLogo === '' ? 'hidden ' : '' ?>max-h-full max-w-full object-contain">
              <span id="ls-website-logo-empty" class="<?= $previewWebsiteLogo !== '' ? 'hidden ' : '' ?>text-[11px] text-slate-400 text-center">Belum ada logo</span>
            </div>
            <input id="ls-website-logo" type="text" value="<?= e($loginSettings['websiteLogoUrl'] ?? '') ?>" oninput="updateLoginPreview()" placeholder="URL / path logo (opsional)" aria-label="Input URL Logo Website" class="w-full px-2 py-1 text-[11px] border border-slate-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
          </div>
          <input id="ls-website-logo-file" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="uploadImgToInput(event, 'ls-website-logo', 256, 256, true)">
          <div class="grid grid-cols-2 gap-1.5">
            <button type="button" onclick="openMediaModal('websiteLogo')" class="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-indigo-900 bg-white hover:bg-indigo-50 border border-indigo-200 rounded-lg cursor-pointer">
              <i data-lucide="folder-open" class="w-3 h-3 text-indigo-600 shrink-0"></i>
              Drive
            </button>
            <button type="button" onclick="document.getElementById('ls-website-logo-file').click()" class="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg cursor-pointer">
              <i data-lucide="image-plus" class="w-3 h-3 shrink-0"></i>
              Unggah
            </button>
          </div>
        </div>

        <div class="p-2.5 rounded-lg border border-violet-200/80 bg-gradient-to-br from-violet-50/60 to-white space-y-2 flex flex-col justify-between">
          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-1">
              <div>
                <span class="text-[11px] font-bold text-violet-950 block leading-tight">Logo Sekolah</span>
                <span class="text-[10px] text-slate-500">Kartu Halaman Login</span>
              </div>
              <button type="button" id="ls-clear-logo" onclick="clearLoginImage('logo')" class="<?= $previewLogo === '' ? 'hidden ' : '' ?>inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                <i data-lucide="trash-2" class="w-3 h-3"></i>
                Hapus
              </button>
            </div>
            <div class="h-20 rounded-lg bg-white border border-violet-100 flex items-center justify-center p-1.5 overflow-hidden">
              <img id="ls-logo-img" src="<?= e($previewLogo) ?>" alt="Logo sekolah" class="<?= $previewLogo === '' ? 'hidden ' : '' ?>max-h-full max-w-full object-contain">
              <span id="ls-logo-empty" class="<?= $previewLogo !== '' ? 'hidden ' : '' ?>text-[11px] text-slate-400">Ikon default</span>
            </div>
          </div>
          <input id="ls-logo" type="hidden" value="<?= e($loginSettings['logoUrl'] ?? '') ?>">
          <input id="ls-logo-file" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="uploadImgToInput(event, 'ls-logo', 420, 420, true)">
          <div class="grid grid-cols-2 gap-1.5">
            <button type="button" onclick="openMediaModal('logo')" class="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-violet-900 bg-white hover:bg-violet-50 border border-violet-200 rounded-lg cursor-pointer">
              <i data-lucide="folder-open" class="w-3 h-3 text-violet-600 shrink-0"></i>
              Drive
            </button>
            <button type="button" onclick="document.getElementById('ls-logo-file').click()" class="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100 border border-violet-200 rounded-lg cursor-pointer">
              <i data-lucide="image-plus" class="w-3 h-3 shrink-0"></i>
              Unggah
            </button>
          </div>
        </div>

        <div class="p-2.5 rounded-lg border border-teal-200/80 bg-gradient-to-br from-teal-50/60 to-white space-y-2 flex flex-col justify-between">
          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-1">
              <div>
                <span class="text-[11px] font-bold text-teal-950 block leading-tight">Background Login</span>
                <span class="text-[10px] text-slate-500">Gambar Latar Masuk</span>
              </div>
              <button type="button" id="ls-clear-bg" onclick="clearLoginImage('bg')" class="<?= $previewBg === '' ? 'hidden ' : '' ?>inline-flex items-center gap-0.5 text-[10px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                <i data-lucide="trash-2" class="w-3 h-3"></i>
                Hapus
              </button>
            </div>
            <div class="h-20 rounded-lg bg-gradient-to-br from-sky-50 via-teal-50 to-slate-100 border border-teal-100 overflow-hidden flex items-center justify-center">
              <img id="ls-bg-img" src="<?= e($previewBg) ?>" alt="Background login" class="<?= $previewBg === '' ? 'hidden ' : '' ?>w-full h-full object-cover">
              <span id="ls-bg-empty" class="<?= $previewBg !== '' ? 'hidden ' : '' ?>text-[11px] text-slate-500">Tanpa gambar latar</span>
            </div>
          </div>
          <input id="ls-bg" type="hidden" value="<?= e($loginSettings['backgroundUrl'] ?? '') ?>">
          <input id="ls-bg-file" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="uploadImgToInput(event, 'ls-bg', 1600, 1000, false)">
          <div class="grid grid-cols-2 gap-1.5">
            <button type="button" onclick="openMediaModal('background')" class="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-teal-900 bg-white hover:bg-teal-50 border border-teal-200 rounded-lg cursor-pointer">
              <i data-lucide="folder-open" class="w-3 h-3 text-teal-600 shrink-0"></i>
              Drive
            </button>
            <button type="button" onclick="document.getElementById('ls-bg-file').click()" class="inline-flex items-center justify-center gap-1 px-2 py-1.5 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer">
              <i data-lucide="image-plus" class="w-3 h-3 shrink-0"></i>
              Unggah
            </button>
          </div>
        </div>

        <div class="p-2.5 rounded-lg border border-fuchsia-200/80 bg-gradient-to-br from-fuchsia-50/50 via-white to-indigo-50/50 space-y-2 flex flex-col justify-between">
          <div class="space-y-1.5">
            <span class="block text-[11px] font-bold text-slate-800">
              Pratinjau (<span id="ls-preview-pct"><?= $loginOpacity ?></span>% Transparan)
            </span>
            <div class="relative h-20 rounded-lg bg-gradient-to-br from-sky-50 via-indigo-50 to-teal-50 overflow-hidden border border-indigo-200 flex flex-col items-center justify-center p-2 text-center">
              <img id="ls-live-bg" src="<?= e($previewBg) ?>" alt="Pratinjau background" class="<?= $previewBg === '' ? 'hidden ' : '' ?>absolute inset-0 w-full h-full object-cover pointer-events-none" style="opacity: <?= e((string)$previewImageAlpha) ?>;">
              <div class="relative z-10 flex flex-col items-center gap-1">
                <div class="w-7 h-7 rounded-md bg-white/95 p-0.5 shadow-2xs flex items-center justify-center overflow-hidden">
                  <img id="ls-live-logo" src="<?= e($previewLogo) ?>" alt="Pratinjau logo" class="<?= $previewLogo === '' ? 'hidden ' : '' ?>w-full h-full object-contain">
                  <i id="ls-live-logo-fallback" data-lucide="shield" class="<?= $previewLogo !== '' ? 'hidden ' : '' ?>w-3.5 h-3.5 text-indigo-600"></i>
                </div>
                <div id="ls-live-school" class="px-1.5 py-0.5 rounded bg-white/90 border border-indigo-100 text-[9px] font-bold text-slate-900 truncate max-w-[150px]">
                  <?= e($loginSettings['schoolName'] ?? '') ?>
                </div>
              </div>
            </div>
          </div>
          <button type="submit" id="ls-submit-btn" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="save" class="w-3.5 h-3.5"></i>
            <span id="ls-submit-label">Simpan Tampilan Login</span>
          </button>
        </div>
      </div>
    </div>
  </form>

  <!-- BAGIAN 3: AKUN PORTAL PESERTA DIDIK -->
  <div class="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-2xs">
    <div class="h-1 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
    <div class="p-3.5 space-y-2.5">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2 border-b border-slate-100">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0">
            <i data-lucide="graduation-cap" class="w-4 h-4"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-slate-900 leading-tight">Akun Portal Peserta Didik</h3>
            <p class="text-[11px] text-slate-500 leading-snug">
              Akun, kata sandi, kunci pilihan kelas/siswa, &amp; modul khusus Portal Peserta Didik.
            </p>
          </div>
        </div>
        <button type="button" onclick="openPortalForm()" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-lg shadow-2xs transition-all whitespace-nowrap cursor-pointer shrink-0">
          <i data-lucide="plus" class="w-3.5 h-3.5"></i>
          Tambah Akun Portal Siswa
        </button>
      </div>

      <div id="portal-notice" class="hidden flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
        <span id="portal-notice-text"></span>
      </div>
      <div id="portal-list-error" class="hidden text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>

      <!-- Form Inline Tambah/Edit Akun Portal Peserta Didik -->
      <form id="portal-user-form" class="hidden bg-teal-50/40 border border-teal-200 rounded-xl p-3 space-y-2.5">
        <div class="flex items-center justify-between border-b border-teal-200/70 pb-2">
          <h4 id="portal-form-title" class="text-xs sm:text-sm font-bold text-teal-950">Tambah Akun Portal Peserta Didik</h4>
          <button type="button" onclick="closePortalForm()" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">Tutup</button>
        </div>

        <div id="portal-form-error" class="hidden text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>
        <input type="hidden" id="pf-id">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Username / Kode Portal</label>
            <input id="pf-username" type="text" required placeholder="Contoh: siswa atau siswa_xa" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Sandi / Password</label>
            <input id="pf-password" type="text" required placeholder="Sandi login portal siswa" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white font-mono focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Label / Nama Akun Portal</label>
            <input id="pf-name" type="text" required placeholder="Contoh: Portal Peserta Didik" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Cakupan Kelas</label>
            <select id="pf-class" onchange="handlePortalClassChange()" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
              <option value="">Semua Kelas</option>
              <?php foreach ($classes as $cls): ?>
                <option value="<?= e($cls['id']) ?>"><?= e($cls['name']) ?> (<?= e($cls['gradeLevel']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
              Peserta Didik Tertentu <span class="font-normal text-slate-400">(opsional)</span>
            </label>
            <select id="pf-student" onchange="handlePortalStudentChange()" class="w-full px-2.5 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-teal-500">
              <option value="">Semua Siswa (Akun Bersama)</option>
              <?php foreach ($activeStudents as $stu): ?>
                <option value="<?= e($stu['id']) ?>"><?= e($stu['name']) ?> (<?= e($stu['nis']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <label class="flex items-start gap-2.5 p-2.5 rounded-lg border border-amber-200 bg-amber-50/70 text-amber-950 cursor-pointer">
          <input id="pf-lock-login" type="checkbox" checked class="mt-0.5 w-3.5 h-3.5 rounded text-amber-600 focus:ring-amber-500 border-slate-300 shrink-0 cursor-pointer">
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="inline-flex items-center gap-1 text-[11px] font-bold">
                <i data-lucide="lock" class="w-3 h-3 text-amber-600 shrink-0"></i>
                Kunci Pilihan Menu Login (Tingkat, Kelas &amp; Nama Siswa)
              </span>
              <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-amber-100 text-amber-800 border border-amber-300">Kunci Otomatis</span>
            </div>
            <p class="text-[10px] text-slate-600 mt-0.5 leading-snug">
              Mengunci pilihan Tingkat, Kelas, dan Nama Siswa di halaman login agar tidak bisa berpindah ke identitas lain.
            </p>
          </div>
        </label>

        <div class="space-y-2 pt-2 border-t border-teal-200/70">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="text-[11px] font-bold text-teal-950 uppercase tracking-wider">Modul Portal Siswa Yang Diizinkan</span>
              <span id="pf-mod-counter" class="px-1.5 py-0.5 text-[10px] font-bold font-mono tabular-nums rounded bg-white text-teal-800 border border-teal-200">0 / <?= count($portalSelectableKeys) ?></span>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px]">
              <button type="button" onclick="togglePortalModules(true)" class="font-semibold text-teal-700 hover:text-teal-900 cursor-pointer">Pilih Semua</button>
              <span class="text-slate-300">|</span>
              <button type="button" onclick="togglePortalModules(false)" class="font-semibold text-slate-500 hover:text-slate-700 cursor-pointer">Hapus Semua</button>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
            <?php $pGrpIndex = 0; foreach ($portalModuleGroups as $grpTitle => $grpItems):
              $pGrpSlug = 'pf-grp-' . $pGrpIndex++;
              $hasSubGroups = false;
              foreach ($grpItems as $m) { if (!empty($m['subGroup'])) { $hasSubGroups = true; break; } }
              $subGroupList = $hasSubGroups ? $groupSubItems($grpItems) : [];
              $pSubGroupCount = count($subGroupList);
              $pSubGroupCardSpan = $pSubGroupCount >= 3
                  ? 'md:col-span-2 xl:col-span-3'
                  : ($pSubGroupCount === 2 ? 'md:col-span-2' : '');
              $pSubGroupGridCols = $pSubGroupCount >= 3
                  ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3'
                  : ($pSubGroupCount === 2 ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1');
            ?>
              <div class="rounded-lg border border-teal-200/80 bg-white/95 p-2 flex flex-col gap-1.5 <?= $pSubGroupCardSpan ?>" data-mod-group="<?= e($pGrpSlug) ?>">
                <div class="flex items-center justify-between gap-1.5 pb-1 border-b border-teal-100">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="text-[11px] font-bold text-teal-950 truncate"><?= e($grpTitle) ?></span>
                    <span class="pf-grp-count text-[10px] font-mono tabular-nums font-semibold px-1 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-700 shrink-0">0/<?= count($grpItems) ?></span>
                  </div>
                  <button type="button" onclick="toggleModuleGroup('pf', '<?= e($pGrpSlug) ?>')" class="pf-grp-toggle text-[10px] font-semibold text-teal-700 hover:text-teal-900 shrink-0 cursor-pointer">Pilih Grup</button>
                </div>
                <?php if ($hasSubGroups): ?>
                  <div class="grid <?= $pSubGroupGridCols ?> gap-2">
                    <?php foreach ($subGroupList as $sg): ?>
                      <div class="space-y-1">
                        <div class="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700"><?= e($sg['title']) ?></div>
                        <?php foreach ($sg['items'] as $mod): ?>
                          <label class="pf-mod-label flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors cursor-pointer bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50">
                            <span class="flex items-center gap-2 min-w-0">
                              <input type="checkbox" class="pf-mod-cb w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 shrink-0 cursor-pointer" data-group="<?= e($pGrpSlug) ?>" value="<?= e($mod['key']) ?>" onchange="syncCheckboxLabelHighlight(this, 'teal'); refreshModuleCounters('pf');">
                              <span class="text-[11px] leading-tight truncate"><?= e($mod['label']) ?></span>
                            </span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <div class="space-y-1">
                    <?php foreach ($grpItems as $mod): $isLockedDashboard = ($mod['key'] === 'dashboard'); ?>
                      <label class="pf-mod-label flex items-center justify-between gap-1.5 px-2 py-1 rounded-md border transition-colors <?= $isLockedDashboard ? 'bg-teal-100/80 border-teal-300 text-teal-950 font-semibold cursor-not-allowed' : 'cursor-pointer bg-white border-slate-200/80 text-slate-600 hover:bg-slate-50' ?>">
                        <span class="flex items-center gap-2 min-w-0">
                          <input type="checkbox" class="pf-mod-cb w-3.5 h-3.5 rounded text-teal-600 focus:ring-teal-500 border-slate-300 shrink-0 cursor-pointer disabled:opacity-80 disabled:cursor-not-allowed" data-group="<?= e($pGrpSlug) ?>" value="<?= e($mod['key']) ?>" <?= $isLockedDashboard ? 'checked disabled data-locked="1"' : '' ?> onchange="syncCheckboxLabelHighlight(this, 'teal'); refreshModuleCounters('pf');">
                          <span class="text-[11px] leading-tight truncate"><?= e($mod['label']) ?></span>
                        </span>
                        <?php if ($isLockedDashboard): ?>
                          <span class="inline-flex items-center gap-0.5 px-1 py-0.5 rounded bg-white border border-teal-200 text-[9px] font-bold text-teal-700 shrink-0">
                            <i data-lucide="lock" class="w-2.5 h-2.5"></i>
                            Kunci
                          </span>
                        <?php endif; ?>
                      </label>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
          <span class="text-[11px] text-teal-800 font-medium">
            Menu Dashboard terkunci sebagai halaman awal; kata sandi wajib diisi.
          </span>
          <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="closePortalForm()" class="px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer">Batal</button>
            <button type="submit" id="pf-submit-btn" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 disabled:opacity-50 rounded-lg transition-colors cursor-pointer">Simpan Akun Portal</button>
          </div>
        </div>
      </form>

      <!-- Tabel Akun Portal Peserta Didik -->
      <div class="border border-teal-100 rounded-lg overflow-hidden">
        <div class="overflow-x-auto overflow-y-auto overscroll-contain portal-online-scroll max-h-[480px]">
          <table class="w-full text-xs">
            <thead class="sticky top-0 z-10 bg-gradient-to-r from-emerald-50 via-teal-50 to-cyan-50 shadow-[inset_0_-1px_0_0_#99f6e4]">
              <tr class="text-left text-[11px] font-bold text-teal-950">
                <th class="py-2 px-3 w-10">No</th>
                <th class="py-2 px-3">Username Portal</th>
                <th class="py-2 px-3">Label / Nama</th>
                <th class="py-2 px-3">Cakupan Kelas &amp; Siswa</th>
                <th class="py-2 px-3">Modul Diizinkan</th>
                <th class="py-2 px-3 font-mono">Sandi</th>
                <th class="py-2 px-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($studentPortalUsers as $idx => $u):
                $clsName = '';
                foreach ($classes as $c) {
                    if ($c['id'] === ($u['classId'] ?? '')) { $clsName = $c['name']; break; }
                }
                $stuName = '';
                if (!empty($u['studentId'])) {
                    foreach ($students as $st) {
                        if ($st['id'] === $u['studentId']) { $stuName = $st['name']; break; }
                    }
                }
                $scopeText = $stuName !== ''
                    ? "{$stuName} (" . ($clsName !== '' ? $clsName : 'Kelas') . ")"
                    : (!empty($u['classId']) ? "Kelas " . ($clsName !== '' ? $clsName : '—') : 'Semua Kelas');
                $normalizedPortalMenus = $normalizeMenus($u['allowedMenus'] ?? null, 'siswa');
                $allowedList = count($normalizedPortalMenus) > 0
                    ? $normalizedPortalMenus
                    : ['dashboard'];
              ?>
                <tr class="portal-user-row hover:bg-teal-50/35 transition-colors" data-portal-row="<?= e($u['id']) ?>">
                  <td class="py-2 px-3 font-mono tabular-nums text-slate-500"><?= $idx + 1 ?></td>
                  <td class="py-2 px-3 font-mono font-semibold text-teal-900 whitespace-nowrap"><?= e($u['username']) ?></td>
                  <td class="py-2 px-3 font-semibold text-slate-900"><?= e($u['name']) ?></td>
                  <td class="py-2 px-3">
                    <div class="flex flex-wrap items-center gap-1">
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        <i data-lucide="graduation-cap" class="w-3 h-3"></i>
                        <?= e($scopeText) ?>
                      </span>
                      <?php if (!empty($u['lockLoginSelection'])): ?>
                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded border text-[10px] font-semibold bg-amber-50 text-amber-800 border-amber-200">
                          <i data-lucide="lock" class="w-2.5 h-2.5"></i>
                          Terkunci
                        </span>
                      <?php else: ?>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[10px] font-semibold bg-slate-100 text-slate-600 border-slate-200">
                          Fleksibel
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td class="py-2 px-3">
                    <div class="flex flex-wrap items-center gap-1">
                      <span class="text-[11px] font-semibold text-teal-900 tabular-nums mr-1"><?= count($allowedList) ?>/<?= count($portalSelectableKeys) ?>:</span>
                      <?php foreach (array_slice($allowedList, 0, 3) as $mk): ?>
                        <span class="inline-block px-1.5 py-0.5 text-[10px] font-medium bg-slate-100 text-slate-700 rounded"><?= e($moduleLabelMap[$mk] ?? $mk) ?></span>
                      <?php endforeach; ?>
                      <?php if (count($allowedList) > 3): ?>
                        <span class="inline-block px-1.5 py-0.5 text-[10px] font-semibold bg-teal-50 text-teal-700 rounded tabular-nums">+<?= count($allowedList) - 3 ?> lainnya</span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td class="py-2 px-3 font-mono text-xs font-semibold text-slate-700">
                    <?php if (trim((string)($u['password'] ?? '')) !== ''): ?>
                      <?= e((string)$u['password']) ?>
                    <?php else: ?>
                      <span class="text-slate-400 italic font-sans font-normal">Tanpa sandi</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-2 px-3 text-right whitespace-nowrap">
                    <div id="portal-actions-<?= e($u['id']) ?>" class="inline-flex items-center justify-end gap-1">
                      <button type="button" onclick='openPortalForm(<?= json_encode($u, JSON_UNESCAPED_UNICODE) ?>)' title="Edit Akun Portal Siswa" class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 rounded-md transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-3 h-3"></i>
                        Edit
                      </button>
                      <button type="button" onclick="toggleDeleteUserConfirm('portal', '<?= e($u['id']) ?>', true)" title="Hapus Akun Portal Siswa" class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-md transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-3 h-3"></i>
                        Hapus
                      </button>
                    </div>
                    <div id="portal-confirm-<?= e($u['id']) ?>" class="hidden inline-flex items-center justify-end gap-1">
                      <button type="button" onclick="confirmDeleteUser('portal', '<?= e($u['id']) ?>', this)" class="px-2 py-1 text-[11px] font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-md transition-colors cursor-pointer">Ya, Hapus</button>
                      <button type="button" onclick="toggleDeleteUserConfirm('portal', '<?= e($u['id']) ?>', false)" class="px-2 py-1 text-[11px] font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md transition-colors cursor-pointer">Batal</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (count($studentPortalUsers) === 0): ?>
                <tr>
                  <td colspan="7" class="py-6 px-3 text-center text-xs text-slate-500">
                    Belum ada akun Portal Peserta Didik khusus. Klik <strong>Tambah Akun Portal Siswa</strong> untuk membuat akun &amp; mengatur hak akses.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if (count($studentPortalUsers) > 8): ?>
          <div class="px-3 py-1.5 bg-emerald-50/70 border-t border-teal-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-teal-900">
            <span>Menampilkan maksimal 1–8 akun per tampilan tabel</span>
            <span class="font-medium text-teal-700 tabular-nums">Gulir tabel ke bawah untuk melihat total <?= count($studentPortalUsers) ?> akun</span>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- BAGIAN 4: PENGATURAN BACKGROUND & TRANSPARANSI SEMUA TAMPILAN -->
  <form id="app-bg-settings-form" class="bg-white border border-sky-200/80 rounded-xl overflow-hidden shadow-2xs">
    <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-cyan-500 to-indigo-500"></div>
    <div class="p-3.5 space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 text-white flex items-center justify-center shrink-0">
            <i data-lucide="palette" class="w-4 h-4"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-slate-900 leading-tight">Pengaturan Background &amp; Transparansi Semua Tampilan</h3>
            <p class="text-[11px] text-slate-500 leading-snug">Gambar latar &amp; warna layar beserta tingkat transparansi (1%–100%).</p>
          </div>
        </div>
        <button type="button" onclick="resetAppBgSettings()" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0">
          <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
          Reset Default
        </button>
      </div>

      <div id="abg-notice" class="hidden flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
        <span id="abg-notice-text"></span>
      </div>
      <div id="abg-error" class="hidden text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>

      <!-- Slider Transparansi Background Semua Tampilan 1-100% -->
      <div class="p-2.5 rounded-lg bg-gradient-to-r from-sky-50/80 via-cyan-50/70 to-indigo-50/70 border border-sky-200/80 space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
            <label class="text-[11px] font-bold text-sky-950">Transparansi Background Semua Tampilan (1% – 100%)</label>
            <span class="text-[11px] text-slate-600">
              · Kejelasan latar:
              <strong id="abg-clarity-val" class="font-mono tabular-nums text-sky-900"><?= 100 - $appBgOpacity ?>%</strong>
            </span>
          </div>
          <div class="flex items-center gap-1">
            <input id="abg-opacity-num" type="number" min="1" max="100" value="<?= $appBgOpacity ?>" oninput="syncAppBgOpacity(this.value)" class="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-sky-300 rounded-md bg-white">
            <span class="text-xs font-bold text-sky-900">%</span>
          </div>
        </div>
        <input id="abg-opacity" type="range" min="1" max="100" value="<?= $appBgOpacity ?>" oninput="syncAppBgOpacity(this.value)" class="w-full accent-sky-600 cursor-pointer">
      </div>

      <!-- Layar Pilihan Warna Semua Tampilan -->
      <div class="p-2.5 rounded-lg bg-gradient-to-r from-indigo-50/70 via-white to-sky-50/70 border border-indigo-200/80 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-1.5">
            <i data-lucide="palette" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
            <span class="text-[11px] font-bold text-slate-900">Layar Pilihan Warna Semua Tampilan</span>
            <span id="abg-color-badge" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700"><?= $appBgColor !== '' ? strtoupper(e($appBgColor)) : 'Default' ?></span>
          </div>
          <button type="button" id="abg-color-reset-btn" onclick="setAppBgColor('')" class="<?= $appBgColor === '' ? 'hidden ' : '' ?>text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer whitespace-nowrap shrink-0">Pakai Default</button>
        </div>
        <input id="abg-color" type="hidden" value="<?= e($appBgColor) ?>">
        <div class="flex flex-wrap items-center gap-1.5">
          <?php foreach ($screenColorPresets as $preset): $isSel = ($appBgColor === $preset['hex']); ?>
            <button
              type="button"
              data-abg-swatch="<?= e($preset['hex']) ?>"
              onclick="setAppBgColor('<?= e($preset['hex']) ?>')"
              title="<?= e($preset['label']) ?>"
              class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border text-[10.5px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 whitespace-nowrap <?= $isSel ? 'border-indigo-600 bg-white text-indigo-900 ring-2 ring-indigo-500/25 shadow-2xs' : 'border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50' ?>"
            >
              <span class="w-3.5 h-3.5 rounded-md border border-slate-300/80 shrink-0" style="<?= $preset['hex'] !== '' ? 'background-color: ' . e($preset['hex']) . ';' : 'background-image: linear-gradient(135deg, #c7d2fe 0%, #bae6fd 50%, #bbf7d0 100%);' ?>"></span>
              <span><?= e($preset['label']) ?></span>
            </button>
          <?php endforeach; ?>
          <label class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border border-dashed border-indigo-400 bg-white hover:bg-indigo-50 text-[10.5px] font-semibold text-indigo-700 cursor-pointer whitespace-nowrap" title="Pilih warna kustom">
            <input id="abg-color-picker" type="color" value="<?= e($appBgColor !== '' ? $appBgColor : '#e0f2fe') ?>" oninput="setAppBgColor(this.value)" class="w-4 h-4 rounded border-0 p-0 bg-transparent cursor-pointer">
            <span>Warna Kustom</span>
          </label>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
        <div class="p-2.5 rounded-lg border border-sky-200/80 bg-gradient-to-br from-sky-50/50 to-white space-y-2.5 flex flex-col justify-between">
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-bold text-slate-800">Gambar Background Semua Tampilan</span>
              <div class="flex items-center gap-2">
                <button type="button" onclick="useSchoolPhotoForAppBg()" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer">
                  Foto Sekolah
                </button>
                <button type="button" id="abg-clear-btn" onclick="clearAppBgImage()" class="<?= $appPreviewBg === '' ? 'hidden ' : '' ?>inline-flex items-center gap-0.5 text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                  <i data-lucide="trash-2" class="w-3 h-3"></i>
                  Hapus
                </button>
              </div>
            </div>
            <div
              id="abg-thumb-screen"
              data-nfc-screen="<?= e($appWhiteScreenAnim) ?>"<?= $appBgColor !== '' ? ' data-abg-tinted="1" style="--abg-tint-color: ' . e($appBgColor) . ';"' : '' ?>
              class="nfc-screen abg-anim-screen relative h-28 rounded-lg border border-slate-200 overflow-hidden flex items-center justify-center"
            >
              <span class="nfc-grid" aria-hidden="true"></span>
              <span class="nfc-orb nfc-orb-a" aria-hidden="true"></span>
              <span class="nfc-orb nfc-orb-b" aria-hidden="true"></span>
              <span class="nfc-sheen" aria-hidden="true"></span>
              <img id="abg-thumb-img" src="<?= e($appPreviewBg) ?>" alt="Background semua tampilan" class="<?= $appPreviewBg === '' ? 'hidden ' : '' ?>relative z-10 w-full h-full object-cover" style="opacity: <?= e((string)$appPreviewImageAlpha) ?>;">
              <span id="abg-thumb-empty" class="<?= $appPreviewBg !== '' ? 'hidden ' : '' ?>relative z-10 text-[11px] text-slate-600 font-medium px-3 text-center">Latar animasi sejuk default (opsional: pilih atau unggah gambar)</span>
            </div>

            <input id="abg-white-anim" type="hidden" value="<?= e($appWhiteScreenAnim) ?>">
            <div class="rounded-lg bg-white/95 border border-sky-200/80 p-2 space-y-1.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[10.5px] font-bold text-slate-800">Sisipan Animasi Layar Sejuk (10 Variasi)</span>
                <span id="abg-white-anim-label" class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200/80 text-[10px] font-bold text-sky-700"><?= e($appWhiteScreenAnimLabel) ?></span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-1">
                <?php foreach ($whiteScreenAnimOptions as $wOpt): $isDefAppScreen = ($wOpt['mode'] === $appWhiteScreenAnim); ?>
                  <button
                    type="button"
                    data-abg-white-anim-opt="<?= e($wOpt['mode']) ?>"
                    data-abg-white-anim-label="<?= e($wOpt['label']) ?>"
                    onclick="setAppWhiteScreenAnim('<?= e($wOpt['mode']) ?>')"
                    class="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap <?= $isDefAppScreen ? 'border-sky-600 bg-white text-sky-950 ring-2 ring-sky-500/25 shadow-2xs' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900' ?>"
                  >
                    <span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0" style="background: <?= e($wOpt['dot']) ?>;"></span>
                    <span class="truncate"><?= e($wOpt['label']) ?></span>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <input id="abg-url" type="hidden" value="<?= e($loginSettings['appBackgroundUrl'] ?? '') ?>">
          <input id="abg-file" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="uploadAppBgImg(event)">
          <div class="grid grid-cols-2 gap-1.5">
            <button type="button" onclick="openMediaModal('appBackground')" class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-sky-900 bg-white hover:bg-sky-50 border border-sky-200 rounded-lg cursor-pointer">
              <i data-lucide="folder-open" class="w-3.5 h-3.5 text-sky-600 shrink-0"></i>
              Pilih dari Drive
            </button>
            <button type="button" onclick="document.getElementById('abg-file').click()" class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg cursor-pointer">
              <i data-lucide="image-plus" class="w-3.5 h-3.5 shrink-0"></i>
              Unggah Baru
            </button>
          </div>
        </div>

        <div class="p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/40 to-white space-y-2 flex flex-col justify-between">
          <div class="space-y-1.5">
            <span class="block text-[11px] font-bold text-slate-800">
              Pratinjau Langsung (<span id="abg-preview-pct"><?= $appBgOpacity ?></span>% Transparan)
            </span>
            <?php
            $abgLiveStyle = $appBgColor !== '' ? 'background-color: ' . e($appBgColor) . ';' : '';
            $abgLiveAnimParts = ['opacity: ' . e((string)$appPreviewAnimAlpha) . ';'];
            if ($appBgColor !== '') $abgLiveAnimParts[] = '--abg-tint-color: ' . e($appBgColor) . ';';
            $abgLiveAnimStyle = implode(' ', $abgLiveAnimParts);
            ?>
            <div id="abg-live-screen" class="relative h-44 sm:h-52 rounded-lg bg-[#f8fafc] overflow-hidden border border-sky-200 p-2.5 flex gap-2.5"<?= $abgLiveStyle !== '' ? ' style="' . $abgLiveStyle . '"' : '' ?>>
              <div id="abg-live-anim" data-nfc-screen="<?= e($appWhiteScreenAnim) ?>"<?= $appBgColor !== '' ? ' data-abg-tinted="1"' : '' ?> class="nfc-screen abg-anim-screen border-0 rounded-none shadow-none absolute inset-0 w-full h-full pointer-events-none" style="<?= $abgLiveAnimStyle ?>">
                <span class="nfc-grid" aria-hidden="true"></span>
                <span class="nfc-orb nfc-orb-a" aria-hidden="true"></span>
                <span class="nfc-orb nfc-orb-b" aria-hidden="true"></span>
                <span class="nfc-sheen" aria-hidden="true"></span>
              </div>
              <img id="abg-live-img" src="<?= e($appPreviewBg) ?>" alt="Pratinjau background semua tampilan" class="<?= $appPreviewBg === '' ? 'hidden ' : '' ?>z-0 absolute inset-0 w-full h-full object-cover pointer-events-none" style="opacity: <?= e((string)$appPreviewImageAlpha) ?>;">
              <div class="relative z-10 w-14 rounded-md bg-white/90 border border-indigo-100 p-1.5 space-y-1.5 shrink-0">
                <div class="h-3 rounded bg-indigo-500/80"></div>
                <div class="h-2 rounded bg-slate-300"></div>
                <div class="h-2 rounded bg-slate-300"></div>
                <div class="h-2 rounded bg-slate-200"></div>
                <div class="h-2 rounded bg-slate-200"></div>
              </div>
              <div class="relative z-10 flex-1 flex flex-col gap-1.5 min-w-0">
                <div class="h-6 rounded-md bg-white/90 border border-indigo-100 px-2 flex items-center justify-between">
                  <div class="h-2 w-20 rounded bg-slate-700/70"></div>
                  <div class="h-3 w-8 rounded bg-indigo-500/80"></div>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                  <div class="rounded-md bg-white/90 border border-slate-200/90 p-2 space-y-1">
                    <div class="h-1.5 w-10 rounded bg-sky-500/70"></div>
                    <div class="h-3 w-8 rounded bg-slate-800/80"></div>
                  </div>
                  <div class="rounded-md bg-white/90 border border-slate-200/90 p-2 space-y-1">
                    <div class="h-1.5 w-10 rounded bg-emerald-500/70"></div>
                    <div class="h-3 w-8 rounded bg-slate-800/80"></div>
                  </div>
                </div>
                <div class="flex-1 rounded-md bg-white/90 border border-slate-200/90 p-2 space-y-1.5">
                  <div class="h-2 w-2/5 rounded bg-slate-300"></div>
                  <div class="h-1.5 w-full rounded bg-slate-200/90"></div>
                  <div class="h-1.5 w-4/5 rounded bg-slate-200/90"></div>
                </div>
              </div>
            </div>
          </div>
          <button type="submit" id="abg-submit-btn" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-sky-600 to-indigo-600 hover:from-sky-700 hover:to-indigo-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="save" class="w-3.5 h-3.5"></i>
            <span id="abg-submit-label">Simpan Tampilan Semua Halaman</span>
          </button>
        </div>
      </div>
    </div>
  </form>

  <!-- BAGIAN 5: PENGATURAN GAMBAR & TRANSPARANSI MENU NAVIGASI -->
  <form id="nav-bg-settings-form" class="bg-white border border-teal-200/80 rounded-xl overflow-hidden shadow-2xs">
    <div class="h-1 w-full bg-gradient-to-r from-teal-500 via-emerald-500 to-indigo-500"></div>
    <div class="p-3.5 space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-emerald-600 text-white flex items-center justify-center shrink-0">
            <i id="nbg-header-anim-icon" data-lucide="panel-left" class="w-4 h-4 <?= e($appIconAnimClass) ?>"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-bold text-slate-900 leading-tight">Pengaturan Gambar &amp; Transparansi Menu Navigasi</h3>
            <p class="text-[11px] text-slate-500 leading-snug">Gambar latar, warna layar, animasi ikon gerak, sentuhan, warna font &amp; layar blok menu yang dipilih.</p>
          </div>
        </div>
        <button type="button" onclick="resetNavBgSettings()" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0">
          <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
          Reset Default
        </button>
      </div>

      <div id="nbg-notice" class="hidden flex items-center gap-1.5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
        <span id="nbg-notice-text"></span>
      </div>
      <div id="nbg-error" class="hidden text-xs font-medium text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>

      <!-- Slider Transparansi Menu Navigasi 1-100% -->
      <div class="p-2.5 rounded-lg bg-gradient-to-r from-teal-50/80 via-emerald-50/70 to-indigo-50/70 border border-teal-200/80 space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
            <label class="text-[11px] font-bold text-teal-950">Transparansi Gambar Menu Navigasi (1% – 100%)</label>
            <span class="text-[11px] text-slate-600">
              · Kejelasan gambar:
              <strong id="nbg-clarity-val" class="font-mono tabular-nums text-teal-900"><?= 100 - $navBgOpacity ?>%</strong>
            </span>
          </div>
          <div class="flex items-center gap-1">
            <input id="nbg-opacity-num" type="number" min="1" max="100" value="<?= $navBgOpacity ?>" oninput="syncNavBgOpacity(this.value)" class="w-14 px-2 py-1 text-xs font-mono tabular-nums font-bold text-center border border-teal-300 rounded-md bg-white">
            <span class="text-xs font-bold text-teal-900">%</span>
          </div>
        </div>
        <input id="nbg-opacity" type="range" min="1" max="100" value="<?= $navBgOpacity ?>" oninput="syncNavBgOpacity(this.value)" class="w-full accent-teal-600 cursor-pointer">
      </div>

      <!-- Layar Pilihan Warna Menu Navigasi + Warna Animasi Ikon & Saat Disentuh -->
      <div class="space-y-2">
        <div class="p-2.5 rounded-lg bg-gradient-to-r from-teal-50/70 via-sky-50/60 to-indigo-50/60 border border-teal-200/80 space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
              <i data-lucide="palette" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i>
              <span class="text-[11px] font-bold text-slate-900">Layar Pilihan Warna Menu Navigasi</span>
              <span id="nbg-color-badge" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700"><?= $navBgColor !== '' ? strtoupper(e($navBgColor)) : 'Default' ?></span>
            </div>
            <button type="button" id="nbg-color-reset-btn" onclick="setNavBgColor('')" class="<?= $navBgColor === '' ? 'hidden ' : '' ?>text-[11px] font-semibold text-teal-700 hover:text-teal-800 cursor-pointer">Pakai Default</button>
          </div>
          <input id="nbg-color" type="hidden" value="<?= e($navBgColor) ?>">
          <div class="flex flex-wrap items-center gap-1.5">
            <?php foreach ($screenColorPresets as $preset): $isSel = ($navBgColor === $preset['hex']); ?>
              <button
                type="button"
                data-nbg-swatch="<?= e($preset['hex']) ?>"
                onclick="setNavBgColor('<?= e($preset['hex']) ?>')"
                title="<?= e($preset['label']) ?>"
                class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border text-[10.5px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 <?= $isSel ? 'border-teal-600 bg-white text-teal-900 ring-2 ring-teal-500/25 shadow-2xs' : 'border-slate-200/90 bg-white/80 text-slate-700 hover:bg-white' ?>"
              >
                <span class="w-3.5 h-3.5 rounded-md border border-slate-300/80 shrink-0" style="<?= $preset['hex'] !== '' ? 'background-color: ' . e($preset['hex']) . ';' : 'background-image: linear-gradient(180deg, #ffffff 0%, #e0e7ff 55%, #e0f2fe 100%);' ?>"></span>
                <span><?= e($preset['label']) ?></span>
              </button>
            <?php endforeach; ?>
            <label class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border border-dashed border-teal-400 bg-white hover:bg-teal-50 text-[10.5px] font-semibold text-teal-700 cursor-pointer" title="Pilih warna layar menu kustom">
              <input id="nbg-color-picker" type="color" value="<?= e($navBgColor !== '' ? $navBgColor : '#e0e7ff') ?>" oninput="setNavBgColor(this.value)" class="w-4 h-4 rounded border-0 p-0 bg-transparent cursor-pointer">
              <span>Warna Kustom</span>
            </label>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
          <!-- Warna Animasi Ikon -->
          <div class="p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/60 to-white space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-1.5">
                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
                <span class="text-[11px] font-bold text-slate-900">Warna Animasi Ikon</span>
                <span id="nbg-icon-color-badge" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700"><?= $navIconColor !== '' ? strtoupper(e($navIconColor)) : 'Default' ?></span>
              </div>
              <button type="button" id="nbg-icon-color-reset-btn" onclick="setNavIconColor('')" class="<?= $navIconColor === '' ? 'hidden ' : '' ?>text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer">Reset</button>
            </div>
            <input id="nbg-icon-color" type="hidden" value="<?= e($navIconColor) ?>">
            <div class="flex flex-wrap items-center gap-1.5">
              <?php foreach ($navAccentColorPresets as $preset): $isSel = ($navIconColor === $preset['hex']); ?>
                <button
                  type="button"
                  data-nbg-icon-swatch="<?= e($preset['hex']) ?>"
                  onclick="setNavIconColor('<?= e($preset['hex']) ?>')"
                  title="<?= e($preset['label']) ?>"
                  class="inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border text-[10px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 <?= $isSel ? 'border-indigo-600 bg-white text-indigo-900 ring-2 ring-indigo-500/25 shadow-2xs' : 'border-slate-200/90 bg-white/80 text-slate-700 hover:bg-white' ?>"
                >
                  <span class="w-3 h-3 rounded-md border border-slate-300/80 shrink-0" style="<?= $preset['hex'] !== '' ? 'background-color: ' . e($preset['hex']) . ';' : 'background-image: linear-gradient(135deg, #6366f1 0%, #0ea5e9 50%, #10b981 100%);' ?>"></span>
                  <span><?= e($preset['label']) ?></span>
                </button>
              <?php endforeach; ?>
              <label class="inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border border-dashed border-indigo-400 bg-white hover:bg-indigo-50 text-[10px] font-semibold text-indigo-700 cursor-pointer">
                <input id="nbg-icon-color-picker" type="color" value="<?= e($navIconColor !== '' ? $navIconColor : '#4f46e5') ?>" oninput="setNavIconColor(this.value)" class="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer">
                <span>Kustom</span>
              </label>
            </div>
          </div>

          <!-- Warna Animasi Saat Disentuh -->
          <div class="p-2.5 rounded-lg border border-rose-200/80 bg-gradient-to-br from-rose-50/50 to-white space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-1.5">
                <i data-lucide="mouse-pointer-click" class="w-3.5 h-3.5 text-rose-600 shrink-0"></i>
                <span class="text-[11px] font-bold text-slate-900">Warna Animasi Saat Disentuh</span>
                <span id="nbg-hover-color-badge" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-semibold text-slate-700"><?= $navHoverColor !== '' ? strtoupper(e($navHoverColor)) : 'Default' ?></span>
              </div>
              <button type="button" id="nbg-hover-color-reset-btn" onclick="setNavHoverColor('')" class="<?= $navHoverColor === '' ? 'hidden ' : '' ?>text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">Reset</button>
            </div>
            <input id="nbg-hover-color" type="hidden" value="<?= e($navHoverColor) ?>">
            <div class="flex flex-wrap items-center gap-1.5">
              <?php foreach ($navAccentColorPresets as $preset): $isSel = ($navHoverColor === $preset['hex']); ?>
                <button
                  type="button"
                  data-nbg-hover-swatch="<?= e($preset['hex']) ?>"
                  onclick="setNavHoverColor('<?= e($preset['hex']) ?>')"
                  title="<?= e($preset['label']) ?>"
                  class="inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border text-[10px] font-semibold cursor-pointer transition-transform hover:-translate-y-0.5 <?= $isSel ? 'border-rose-600 bg-white text-rose-900 ring-2 ring-rose-500/25 shadow-2xs' : 'border-slate-200/90 bg-white/80 text-slate-700 hover:bg-white' ?>"
                >
                  <span class="w-3 h-3 rounded-md border border-slate-300/80 shrink-0" style="<?= $preset['hex'] !== '' ? 'background-color: ' . e($preset['hex']) . ';' : 'background-image: linear-gradient(135deg, #f43f5e 0%, #f59e0b 50%, #6366f1 100%);' ?>"></span>
                  <span><?= e($preset['label']) ?></span>
                </button>
              <?php endforeach; ?>
              <label class="inline-flex items-center gap-1 px-1.5 py-1 rounded-lg border border-dashed border-rose-400 bg-white hover:bg-rose-50 text-[10px] font-semibold text-rose-700 cursor-pointer">
                <input id="nbg-hover-color-picker" type="color" value="<?= e($navHoverColor !== '' ? $navHoverColor : '#e11d48') ?>" oninput="setNavHoverColor(this.value)" class="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer">
                <span>Kustom</span>
              </label>
            </div>
          </div>
        </div>

        <!-- Animasi Ikon Gerak & Warna Font Saat Menu Dipilih -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2.5">
          <div class="p-2.5 rounded-lg bg-gradient-to-br from-amber-50/70 via-white to-sky-50/60 border border-amber-200/80 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-1.5">
                <i id="nbg-anim-title-icon" data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-600 shrink-0 <?= e($appIconAnimClass) ?>"></i>
                <span class="text-[11px] font-bold text-slate-900">Animasi Ikon Gerak</span>
                <span class="px-1.5 py-0.5 rounded bg-gradient-to-r from-rose-50 via-amber-50 to-sky-50 border border-amber-200 text-[9.5px] font-semibold text-amber-800">Gerak Berwarna</span>
              </div>
              <span id="nbg-icon-anim-badge" class="px-1.5 py-0.5 rounded bg-white border border-amber-200 text-[10px] font-semibold text-amber-800">
                <?php
                $curAnimLbl = 'Melayang';
                foreach ($appIconAnimOptions as $ao) { if ($ao['mode'] === $appIconAnim) { $curAnimLbl = $ao['label']; break; } }
                echo e($curAnimLbl);
                ?>
              </span>
            </div>
            <input id="nbg-icon-anim" type="hidden" value="<?= e($appIconAnim) ?>">
            <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-3 gap-1.5">
              <?php foreach ($appIconAnimOptions as $opt): $isSel = ($appIconAnim === $opt['mode']); $isColorful = !empty($opt['colorful']); ?>
                <button
                  type="button"
                  data-nbg-anim-btn="<?= e($opt['mode']) ?>"
                  data-nbg-anim-label="<?= e($opt['label']) ?>"
                  data-nbg-anim-colorful="<?= $isColorful ? '1' : '0' ?>"
                  onclick="setNavIconAnim('<?= e($opt['mode']) ?>')"
                  title="<?= e($opt['desc']) ?>"
                  class="relative flex flex-col items-center justify-center gap-1 px-1.5 py-2 rounded-lg border text-center cursor-pointer transition-colors <?= $isSel ? ($isColorful ? 'border-fuchsia-500 bg-gradient-to-br from-rose-50/90 via-amber-50/80 to-sky-50/90 text-slate-900 ring-2 ring-fuchsia-400/25 shadow-2xs' : 'border-amber-500 bg-amber-50/90 text-amber-950 ring-2 ring-amber-400/25 shadow-2xs') : ($isColorful ? 'border-rose-200/80 bg-gradient-to-br from-white via-amber-50/35 to-sky-50/45 text-slate-800 hover:bg-white' : 'border-slate-200/90 bg-white/85 text-slate-700 hover:bg-white') ?>"
                >
                  <span class="nbg-anim-chip w-6 h-6 rounded-md flex items-center justify-center <?= $isColorful ? ($isSel ? 'bg-white ring-2 ring-fuchsia-400/60 shadow-2xs' : 'bg-gradient-to-br from-rose-100/80 via-amber-100/80 to-sky-100/80') : ($isSel ? 'bg-gradient-to-br from-amber-500 to-orange-500 text-white' : 'bg-slate-100 text-indigo-600') ?>">
                    <i data-lucide="<?= e($opt['icon']) ?>" class="w-3.5 h-3.5 <?= e($opt['cls']) ?>"></i>
                  </span>
                  <span class="text-[10px] font-semibold leading-tight"><?= e($opt['label']) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <?php
          $nfcPreviewDarkFont = ($navActiveFontMode === 'solid' && $isHexDarkHelper($navActiveFontColor));
          $nfcInitBg = $navActiveBgColor !== '' ? $navActiveBgColor : ($nfcPreviewDarkFont ? '#e2e8f0' : '#4f46e5');
          $nfcInitBgMode = str_starts_with($nfcInitBg, 'grad-') ? $nfcInitBg : 'solid';
          $nfcInitBgDark = $nfcInitBgMode === 'solid' ? ($isHexDarkHelper($nfcInitBg) ? '1' : '0') : '';
          $nfcStageStyleParts = [];
          if ($nfcInitBgMode === 'solid') $nfcStageStyleParts[] = '--nav-active-bg-color: ' . e($nfcInitBg) . ';';
          if ($navActiveFontMode === 'solid') $nfcStageStyleParts[] = '--nav-active-font-color: ' . e($navActiveFontColor) . ';';
          $nfcStageAttrs = ($navActiveFontMode !== '' ? ' data-nav-active-font="' . e($navActiveFontMode) . '"' : '')
              . ' data-nav-active-bg="' . e($nfcInitBgMode) . '"'
              . ($nfcInitBgDark !== '' ? ' data-nav-active-bg-dark="' . e($nfcInitBgDark) . '"' : '')
              . (count($nfcStageStyleParts) > 0 ? ' style="' . implode(' ', $nfcStageStyleParts) . '"' : '');
          ?>
          <div id="nfc-font-screen" data-nfc-screen="<?= e($navWhiteScreenAnim) ?>" class="nfc-screen rounded-xl p-3 space-y-2.5">
            <span class="nfc-grid" aria-hidden="true"></span>
            <span class="nfc-orb nfc-orb-a" aria-hidden="true"></span>
            <span class="nfc-orb nfc-orb-b" aria-hidden="true"></span>
            <span class="nfc-sheen" aria-hidden="true"></span>

            <div class="relative z-10 flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-1.5 min-w-0">
                <i data-lucide="type" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
                <span class="text-[11px] font-bold text-slate-900">Warna Font Saat Menu Dipilih</span>
                <span id="nbg-font-color-badge" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-mono font-semibold text-slate-800">
                  <?php
                  if ($navActiveFontColor === '') {
                      echo 'Default';
                  } elseif (str_starts_with($navActiveFontColor, 'grad-')) {
                      $gLbl = $navActiveFontColor;
                      foreach ($activeFontGradientPresets as $gp) { if ($gp['value'] === $navActiveFontColor) { $gLbl = $gp['label']; break; } }
                      echo e($gLbl);
                  } else {
                      echo strtoupper(e($navActiveFontColor));
                  }
                  ?>
                </span>
              </div>
              <button type="button" id="nbg-font-color-reset-btn" onclick="setNavActiveFontColor('')" class="<?= $navActiveFontColor === '' ? 'hidden ' : '' ?>text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer whitespace-nowrap shrink-0">Reset</button>
            </div>

            <div id="nfc-preview-stage"<?= $nfcStageAttrs ?> class="relative z-10 rounded-lg bg-white/90 border border-slate-200 px-2.5 py-2 flex items-center justify-between gap-2">
              <div id="nfc-live-preview-row" class="nav-item nav-item-active relative overflow-hidden flex items-center gap-2 min-w-0 rounded-md px-2.5 py-1 border border-slate-200/60">
                <span id="nfc-live-preview-chip" class="nav-icon-chip w-5 h-5 rounded flex items-center justify-center shrink-0">
                  <i data-lucide="layout-dashboard" class="w-3 h-3"></i>
                </span>
                <span id="nfc-live-preview-label" data-nav-label="1" class="truncate text-xs font-bold tracking-tight">Menu Aktif Terpilih</span>
              </div>
              <span class="text-[10px] font-medium text-slate-500 shrink-0 whitespace-nowrap">Pratinjau di layar putih</span>
            </div>

            <input id="nbg-font-color" type="hidden" value="<?= e($navActiveFontColor) ?>">
            <div class="relative z-10 flex flex-wrap items-center gap-1">
              <?php foreach ($activeFontSolidPresets as $preset): $isSel = ($navActiveFontColor === $preset['value']); $isDarkHex = $isHexDarkHelper($preset['value']); ?>
                <button
                  type="button"
                  data-nbg-font-swatch="<?= e($preset['value']) ?>"
                  onclick="setNavActiveFontColor('<?= e($preset['value']) ?>')"
                  title="<?= e($preset['label']) ?>"
                  class="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap <?= $isSel ? 'border-indigo-600 bg-white text-indigo-950 ring-2 ring-indigo-500/25 shadow-2xs' : 'border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50' ?>"
                >
                  <span class="w-3 h-3 rounded border border-slate-300 shrink-0 flex items-center justify-center text-[8px] font-extrabold" style="<?= $preset['value'] !== '' ? 'background-color: ' . e($preset['value']) . '; color: ' . ($isDarkHex ? '#fff' : '#0f172a') . ';' : 'background-color: #4f46e5; color: #fff;' ?>">A</span>
                  <span><?= e($preset['label']) ?></span>
                </button>
              <?php endforeach; ?>
              <label class="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border border-dashed border-indigo-400 bg-white hover:bg-indigo-50 text-[10px] font-semibold text-indigo-700 cursor-pointer whitespace-nowrap">
                <input id="nbg-font-color-picker" type="color" value="<?= e(($navActiveFontColor !== '' && !str_starts_with($navActiveFontColor, 'grad-')) ? $navActiveFontColor : '#fef08a') ?>" oninput="setNavActiveFontColor(this.value)" class="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer">
                <span>Kustom</span>
              </label>
            </div>
            <div class="relative z-10 flex flex-wrap items-center gap-1 pt-0.5">
              <?php foreach ($activeFontGradientPresets as $grad): $isSel = ($navActiveFontColor === $grad['value']); ?>
                <button
                  type="button"
                  data-nbg-font-grad="<?= e($grad['value']) ?>"
                  data-nbg-font-grad-label="<?= e($grad['label']) ?>"
                  onclick="setNavActiveFontColor('<?= e($grad['value']) ?>')"
                  class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap <?= $isSel ? 'border-indigo-600 bg-white text-indigo-950 ring-2 ring-indigo-500/30 shadow-2xs' : 'border-slate-200/90 bg-white text-slate-800 hover:bg-slate-50' ?>"
                >
                  <span class="w-3.5 h-3.5 rounded-sm border border-slate-300 shrink-0 <?= e($grad['cls']) ?>"></span>
                  <span><?= e($grad['label']) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Setingan Khusus: Nama di Atas Menu Dashboard -->
        <div class="p-3.5 rounded-xl bg-white border border-slate-200 space-y-3.5">
          <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div class="min-w-0">
              <h4 class="text-[13px] font-bold text-slate-900 leading-tight">Nama di Atas Menu Dashboard</h4>
              <p class="text-[11px] text-slate-500 leading-snug mt-0.5">Atur animasi warna teks, animasi ikon gerak, serta warna layar dan animasi latar header sidebar.</p>
            </div>
            <button type="button" onclick="resetNavBrandSettings(true)" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg cursor-pointer whitespace-nowrap shrink-0 transition-colors">
              <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
              Reset Header
            </button>
          </div>

          <input id="nbh-text-anim" type="hidden" value="<?= e($navBrandTextAnim) ?>">
          <input id="nbh-text-color" type="hidden" value="<?= e($navBrandTextColor) ?>">
          <input id="nbh-icon-anim" type="hidden" value="<?= e($navBrandIconAnim) ?>">
          <input id="nbh-screen-color" type="hidden" value="<?= e($navBrandScreenColor) ?>">
          <input id="nbh-screen-anim" type="hidden" value="<?= e($navBrandScreenAnim) ?>">

          <!-- Pratinjau Langsung Header Nama di Atas Menu Dashboard -->
          <div class="rounded-lg overflow-hidden border border-slate-200">
            <div id="nbh-preview-ribbon" aria-hidden="true" class="nbh-ribbon" data-nbh-screen-anim="<?= e($navBrandScreenAnim) ?>"></div>
            <div
              id="nbh-preview-bar"
              data-nbh-text-anim="<?= e($navBrandTextAnim) ?>"
              data-nbh-icon-anim="<?= e($navBrandIconAnim) ?>"
              data-nbh-screen-anim="<?= e($navBrandScreenAnim) ?>"<?= $navBrandScreenColor !== '' ? ' data-nbh-custom-screen="1"' : '' ?><?= $isNavBrandPreviewLight ? ' data-nbh-screen-light="1"' : '' ?><?= $nbhPreviewStyle !== '' ? ' style="' . $nbhPreviewStyle . '"' : '' ?>
              class="nav-header-bar nbh-screen nbh-sheen h-16 px-4 flex items-center justify-between gap-2"
            >
              <span aria-hidden="true" class="nbh-grid"></span>
              <span aria-hidden="true" class="nbh-orb nbh-orb-a"></span>
              <span aria-hidden="true" class="nbh-orb nbh-orb-b"></span>
              <div class="nbh-brand-btn relative z-10 flex items-center gap-2.5 min-w-0">
                <div id="nbh-preview-logo-wrap" class="<?= $previewWebsiteLogo === '' ? 'hidden ' : '' ?>nbh-logo-wrap">
                  <div class="nbh-logo-inner bg-white/95 p-0.5">
                    <img id="nbh-preview-logo-img" src="<?= e($previewWebsiteLogo) ?>" alt="Logo Header" class="nbh-logo-img w-full h-full rounded-[8px] object-contain">
                  </div>
                </div>
                <div id="nbh-preview-logo-fallback" class="<?= $previewWebsiteLogo !== '' ? 'hidden ' : '' ?>nbh-logo-wrap">
                  <div class="nbh-logo-inner bg-gradient-to-br from-[#0f2947] via-[#0e4a62] to-[#2e2469] text-sky-100">
                    <i data-lucide="graduation-cap" class="nbh-logo-icon w-5 h-5"></i>
                  </div>
                </div>
                <span class="nbh-brand-stack">
                  <span id="nbh-preview-brand-name" class="nbh-brand-name text-[20px] sm:text-[22px] font-extrabold tracking-tight truncate whitespace-nowrap"><?= e($nbhPreviewAppName) ?></span>
                  <span aria-hidden="true" class="nbh-brand-underline"></span>
                </span>
              </div>
              <span aria-hidden="true" class="nbh-divider"></span>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-1">
            <!-- 1. Animasi Warna Nama -->
            <div class="space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                <span class="font-bold text-slate-900">Animasi Warna Nama</span>
                <span id="nbh-text-anim-label" class="text-slate-500 font-medium"><?= e($navBrandTextAnimLabel) ?></span>
              </div>
              <div class="flex flex-wrap items-center gap-1.5">
                <?php foreach ($navBrandTextAnimOptions as $opt): $isSel = ($navBrandTextAnim === $opt['mode']); ?>
                  <button
                    type="button"
                    data-nbh-text-opt="<?= e($opt['mode']) ?>"
                    data-nbh-text-label="<?= e($opt['label']) ?>"
                    onclick="setNavBrandTextAnim('<?= e($opt['mode']) ?>')"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold cursor-pointer transition-colors whitespace-nowrap shrink-0 <?= $isSel ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>"
                  >
                    <span class="w-3.5 h-3.5 rounded-full border border-black/10 shrink-0" style="background-image: <?= e($opt['swatch']) ?>;"></span>
                    <span><?= e($opt['label']) ?></span>
                  </button>
                <?php endforeach; ?>
              </div>
              <div id="nbh-static-text-color-panel" class="<?= $navBrandTextAnim !== 'static' ? 'hidden ' : '' ?>pt-2.5 border-t border-slate-100 space-y-2">
                <div class="flex items-center justify-between text-[11px]">
                  <span class="font-semibold text-slate-700">Warna Teks Solid</span>
                  <span id="nbh-text-color-label" class="font-mono text-slate-500"><?= $navBrandTextColor !== '' ? strtoupper(e($navBrandTextColor)) : 'Otomatis' ?></span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                  <?php foreach ($navBrandTextColorPresets as $preset): $isSel = ($navBrandTextColor === $preset['hex']); ?>
                    <button
                      type="button"
                      data-nbh-text-color-swatch="<?= e($preset['hex']) ?>"
                      onclick="setNavBrandTextColor('<?= e($preset['hex']) ?>')"
                      class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[10.5px] font-semibold cursor-pointer transition-colors whitespace-nowrap shrink-0 <?= $isSel ? 'border-slate-900 bg-slate-100 text-slate-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>"
                    >
                      <span class="w-2.5 h-2.5 rounded-sm border border-slate-300 shrink-0" style="background-color: <?= e($preset['hex'] !== '' ? $preset['hex'] : ($isNavBrandPreviewLight ? '#0f172a' : '#f8fafc')) ?>;"></span>
                      <span><?= e($preset['label']) ?></span>
                    </button>
                  <?php endforeach; ?>
                  <label class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-dashed border-slate-400 bg-white hover:bg-slate-50 text-[10.5px] font-semibold text-slate-700 cursor-pointer whitespace-nowrap shrink-0">
                    <input id="nbh-text-color-picker" type="color" value="<?= e($navBrandTextColor !== '' ? $navBrandTextColor : ($isNavBrandPreviewLight ? '#0f172a' : '#ffffff')) ?>" oninput="setNavBrandTextColor(this.value)" class="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer">
                    <span>Kustom</span>
                  </label>
                </div>
              </div>
            </div>

            <!-- 2. Animasi Ikon Gerak Header -->
            <div class="space-y-2.5 lg:border-l lg:border-slate-100 lg:pl-4">
              <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                <span class="font-bold text-slate-900">Animasi Ikon Gerak Header</span>
                <span id="nbh-icon-anim-label" class="text-slate-500 font-medium"><?= e($navBrandIconAnimLabel) ?></span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                <?php foreach ($navBrandIconAnimOptions as $opt): $isSel = ($navBrandIconAnim === $opt['mode']); ?>
                  <button
                    type="button"
                    data-nbh-icon-opt="<?= e($opt['mode']) ?>"
                    data-nbh-icon-label="<?= e($opt['label']) ?>"
                    onclick="setNavBrandIconAnim('<?= e($opt['mode']) ?>')"
                    class="flex flex-col items-center justify-center gap-1 px-1.5 py-2 rounded-lg border text-center cursor-pointer transition-colors <?= $isSel ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>"
                  >
                    <span class="nbh-icon-preview-box w-6 h-6 rounded-md flex items-center justify-center <?= $isSel ? 'bg-white/15 text-sky-200' : 'bg-slate-100 text-slate-700' ?>">
                      <i data-lucide="graduation-cap" class="w-3.5 h-3.5 <?= e($opt['animClass']) ?>"></i>
                    </span>
                    <span class="text-[10px] font-semibold leading-tight whitespace-nowrap"><?= e($opt['label']) ?></span>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- 3. Layar Warna & Animasi Latar Header -->
          <div class="pt-3 border-t border-slate-100 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
              <div class="flex flex-wrap items-center gap-2">
                <span class="font-bold text-slate-900">Layar Warna &amp; Animasi Latar Header</span>
                <span aria-hidden="true" class="text-slate-300">·</span>
                <span id="nbh-screen-color-label" class="font-mono text-slate-500"><?= $navBrandScreenColor !== '' ? strtoupper(e($navBrandScreenColor)) : 'Default' ?></span>
              </div>
              <button type="button" id="nbh-screen-color-reset-btn" onclick="setNavBrandScreenColor('')" class="<?= $navBrandScreenColor === '' ? 'hidden ' : '' ?>text-[11px] font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                Pakai Default
              </button>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
              <?php foreach ($navBrandScreenColorPresets as $preset): $isSel = ($navBrandScreenColor === $preset['hex']); ?>
                <button
                  type="button"
                  data-nbh-screen-color-swatch="<?= e($preset['hex']) ?>"
                  onclick="setNavBrandScreenColor('<?= e($preset['hex']) ?>')"
                  class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[10.5px] font-semibold cursor-pointer transition-colors whitespace-nowrap shrink-0 <?= $isSel ? 'border-slate-900 bg-slate-100 text-slate-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>"
                >
                  <span class="w-3.5 h-3 rounded-sm border border-slate-300/80 shrink-0" style="<?= $preset['hex'] !== '' ? 'background-color: ' . e($preset['hex']) . ';' : 'background-image: linear-gradient(125deg, #091326 0%, #0f2c4c 45%, #241b52 100%);' ?>"></span>
                  <span><?= e($preset['label']) ?></span>
                </button>
              <?php endforeach; ?>
              <label class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border border-dashed border-slate-400 bg-white hover:bg-slate-50 text-[10.5px] font-semibold text-slate-700 cursor-pointer whitespace-nowrap shrink-0">
                <input id="nbh-screen-color-picker" type="color" value="<?= e($navBrandScreenColor !== '' ? $navBrandScreenColor : '#0f2c4c') ?>" oninput="setNavBrandScreenColor(this.value)" class="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer">
                <span>Kustom</span>
              </label>
            </div>
            <div class="pt-2 flex flex-wrap items-center gap-1.5">
              <span class="text-[11px] font-semibold text-slate-600 mr-1">Animasi Layar:</span>
              <?php foreach ($navBrandScreenAnimOptions as $opt): $isSel = ($navBrandScreenAnim === $opt['mode']); ?>
                <button
                  type="button"
                  data-nbh-screen-anim-opt="<?= e($opt['mode']) ?>"
                  title="<?= e($opt['desc']) ?>"
                  onclick="setNavBrandScreenAnim('<?= e($opt['mode']) ?>')"
                  class="px-2.5 py-1 rounded-md border text-[11px] font-semibold cursor-pointer transition-colors whitespace-nowrap shrink-0 <?= $isSel ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>"
                >
                  <?= e($opt['label']) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Layar Blok Warna Saat Menu Dipilih & Berhenti (ditempatkan untuk Gambar Latar Menu Navigasi) -->
        <div id="nbc-bg-screen" data-nfc-screen="<?= e($navWhiteScreenAnim) ?>" class="nfc-screen rounded-xl p-3 space-y-2.5">
          <span class="nfc-grid" aria-hidden="true"></span>
          <span class="nfc-orb nfc-orb-a" aria-hidden="true"></span>
          <span class="nfc-orb nfc-orb-b" aria-hidden="true"></span>
          <span class="nfc-sheen" aria-hidden="true"></span>

          <div class="relative z-10 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 min-w-0">
              <i data-lucide="palette" class="w-3.5 h-3.5 text-cyan-700 shrink-0"></i>
              <span class="text-[11px] font-bold text-slate-900">Layar Blok Warna Saat Menu Dipilih &amp; Berhenti</span>
              <span id="nbg-active-bg-badge" class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-mono font-semibold text-slate-800">
                <?php
                if ($navActiveBgColor === '') {
                    echo 'Default';
                } elseif (str_starts_with($navActiveBgColor, 'grad-')) {
                    $bLbl = $navActiveBgColor;
                    foreach ($activeBgGradientPresets as $gp) { if ($gp['value'] === $navActiveBgColor) { $bLbl = $gp['label']; break; } }
                    echo e($bLbl);
                } else {
                    echo strtoupper(e($navActiveBgColor));
                }
                ?>
              </span>
            </div>
            <button type="button" id="nbg-active-bg-reset-btn" onclick="setNavActiveBgColor('')" class="<?= $navActiveBgColor === '' ? 'hidden ' : '' ?>text-[11px] font-semibold text-cyan-700 hover:text-cyan-800 cursor-pointer whitespace-nowrap shrink-0">Reset</button>
          </div>

          <div id="nbc-preview-stage"<?= $nfcStageAttrs ?> class="relative z-10 rounded-lg bg-white/90 border border-slate-200 px-2.5 py-2 flex items-center justify-between gap-2">
            <div id="nbc-live-preview-row" class="nav-item nav-item-active relative overflow-hidden flex items-center gap-2 min-w-0 rounded-md px-2.5 py-1 border border-slate-200/60">
              <span class="nav-icon-chip w-5 h-5 rounded flex items-center justify-center shrink-0">
                <i data-lucide="layout-dashboard" class="w-3 h-3"></i>
              </span>
              <span data-nav-label="1" class="truncate text-xs font-bold tracking-tight">Blok Menu Aktif &amp; Berhenti</span>
            </div>
            <span class="text-[10px] font-medium text-slate-500 shrink-0 whitespace-nowrap">Pratinjau di layar putih</span>
          </div>

          <input id="nbg-active-bg" type="hidden" value="<?= e($navActiveBgColor) ?>">
          <div class="relative z-10 flex flex-wrap items-center gap-1">
            <?php foreach ($activeBgSolidPresets as $preset): $isSel = ($navActiveBgColor === $preset['value']); ?>
              <button
                type="button"
                data-nbg-active-bg-swatch="<?= e($preset['value']) ?>"
                onclick="setNavActiveBgColor('<?= e($preset['value']) ?>')"
                title="<?= e($preset['label']) ?>"
                class="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap <?= $isSel ? 'border-cyan-600 bg-white text-cyan-950 ring-2 ring-cyan-500/25 shadow-2xs' : 'border-slate-200/90 bg-white text-slate-700 hover:bg-slate-50' ?>"
              >
                <span class="w-3.5 h-3 rounded-sm border border-slate-300/80 shrink-0" style="<?= $preset['value'] !== '' ? 'background-color: ' . e($preset['value']) . ';' : 'background-image: linear-gradient(120deg, #4f46e5 0%, #0ea5e9 100%);' ?>"></span>
                <span><?= e($preset['label']) ?></span>
              </button>
            <?php endforeach; ?>
            <label class="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border border-dashed border-cyan-500 bg-white hover:bg-cyan-50 text-[10px] font-semibold text-cyan-800 cursor-pointer whitespace-nowrap">
              <input id="nbg-active-bg-picker" type="color" value="<?= e(($navActiveBgColor !== '' && !str_starts_with($navActiveBgColor, 'grad-')) ? $navActiveBgColor : '#4f46e5') ?>" oninput="setNavActiveBgColor(this.value)" class="w-3.5 h-3.5 rounded border-0 p-0 bg-transparent cursor-pointer">
              <span>Kustom</span>
            </label>
          </div>
          <div class="relative z-10 flex flex-wrap items-center gap-1 pt-0.5">
            <?php foreach ($activeBgGradientPresets as $grad): $isSel = ($navActiveBgColor === $grad['value']); ?>
              <button
                type="button"
                data-nbg-active-bg-grad="<?= e($grad['value']) ?>"
                data-nbg-active-bg-grad-label="<?= e($grad['label']) ?>"
                onclick="setNavActiveBgColor('<?= e($grad['value']) ?>')"
                class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap <?= $isSel ? 'border-cyan-600 bg-white text-cyan-950 ring-2 ring-cyan-500/30 shadow-2xs' : 'border-slate-200/90 bg-white text-slate-800 hover:bg-slate-50' ?>"
              >
                <span class="w-4 h-3 rounded-sm border border-black/10 shrink-0 <?= e($grad['cls']) ?>"></span>
                <span>Gradasi <?= e($grad['label']) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
        <div class="lg:col-span-5 p-2.5 rounded-lg border border-teal-200/80 bg-gradient-to-br from-teal-50/50 to-white space-y-2.5 flex flex-col justify-between">
          <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-bold text-slate-800">Gambar Latar Menu Navigasi</span>
              <div class="flex items-center gap-2">
                <button type="button" onclick="useSchoolPhotoForNavBg()" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer">
                  Foto Sekolah
                </button>
                <button type="button" id="nbg-clear-btn" onclick="clearNavBgImage()" class="<?= $navPreviewBg === '' ? 'hidden ' : '' ?>inline-flex items-center gap-0.5 text-[11px] font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                  <i data-lucide="trash-2" class="w-3 h-3"></i>
                  Hapus
                </button>
              </div>
            </div>
            <div id="nbg-thumb-screen" data-nfc-screen="<?= e($navWhiteScreenAnim) ?>" class="nfc-screen relative h-28 rounded-lg border border-slate-200 overflow-hidden flex items-center justify-center">
              <span class="nfc-grid" aria-hidden="true"></span>
              <span class="nfc-orb nfc-orb-a" aria-hidden="true"></span>
              <span class="nfc-orb nfc-orb-b" aria-hidden="true"></span>
              <span class="nfc-sheen" aria-hidden="true"></span>
              <img id="nbg-thumb-img" src="<?= e($navPreviewBg) ?>" alt="Gambar latar menu navigasi" class="<?= $navPreviewBg === '' ? 'hidden ' : '' ?>relative z-10 w-full h-full object-cover" style="opacity: <?= e((string)$navPreviewImageAlpha) ?>;">
              <span id="nbg-thumb-empty" class="<?= $navPreviewBg !== '' ? 'hidden ' : '' ?>relative z-10 text-[11px] text-slate-600 font-medium px-3 text-center">Latar animasi putih default (opsional: pilih atau unggah gambar)</span>
            </div>

            <input id="nbg-white-anim" type="hidden" value="<?= e($navWhiteScreenAnim) ?>">
            <div class="rounded-lg bg-white/95 border border-teal-200/80 p-2 space-y-1.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[10.5px] font-bold text-slate-800">Animasi Latar Putih (10 Variasi)</span>
                <span id="nbg-white-anim-label" class="px-1.5 py-0.5 rounded bg-teal-50 border border-teal-200/80 text-[10px] font-bold text-teal-700"><?= e($navWhiteScreenAnimLabel) ?></span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 lg:grid-cols-2 xl:grid-cols-5 gap-1">
                <?php foreach ($whiteScreenAnimOptions as $wOpt): $isDefScreen = ($wOpt['mode'] === $navWhiteScreenAnim); ?>
                  <button
                    type="button"
                    data-nbg-white-anim-opt="<?= e($wOpt['mode']) ?>"
                    data-nbg-white-anim-label="<?= e($wOpt['label']) ?>"
                    onclick="setNavWhiteScreenAnim('<?= e($wOpt['mode']) ?>')"
                    class="inline-flex items-center gap-1 px-1.5 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-colors whitespace-nowrap <?= $isDefScreen ? 'border-teal-600 bg-white text-teal-950 ring-2 ring-teal-500/25 shadow-2xs' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900' ?>"
                  >
                    <span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0" style="background: <?= e($wOpt['dot']) ?>;"></span>
                    <span class="truncate"><?= e($wOpt['label']) ?></span>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <input id="nbg-url" type="hidden" value="<?= e($loginSettings['navBackgroundUrl'] ?? '') ?>">
          <input id="nbg-file" type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="uploadNavBgImg(event)">
          <div class="grid grid-cols-2 gap-1.5">
            <button type="button" onclick="openMediaModal('navBackground')" class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-teal-900 bg-white hover:bg-teal-50 border border-teal-200 rounded-lg cursor-pointer">
              <i data-lucide="folder-open" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i>
              Pilih dari Drive
            </button>
            <button type="button" onclick="document.getElementById('nbg-file').click()" class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg cursor-pointer">
              <i data-lucide="image-plus" class="w-3.5 h-3.5 shrink-0"></i>
              Unggah Baru
            </button>
          </div>
        </div>

        <div class="lg:col-span-7 p-2.5 rounded-lg border border-indigo-200/80 bg-gradient-to-br from-indigo-50/40 to-white space-y-2 flex flex-col justify-between">
          <div class="space-y-1.5">
            <div class="flex flex-wrap items-center justify-between gap-1">
              <span class="text-[11px] font-bold text-slate-800">
                Pratinjau Langsung (<span id="nbg-preview-pct"><?= $navBgOpacity ?></span>% Transparan)
              </span>
              <span class="text-[10px] font-medium text-teal-700">Klik menu untuk coba layar blok &amp; warna font</span>
            </div>
            <?php
            $nbgPrevStyleParts = [];
            if ($navBgColor !== '') $nbgPrevStyleParts[] = 'background-color: ' . e($navBgColor) . '; background-image: none;';
            if ($navIconColor !== '') $nbgPrevStyleParts[] = '--nav-icon-color: ' . e($navIconColor) . ';';
            if ($navHoverColor !== '') $nbgPrevStyleParts[] = '--nav-hover-color: ' . e($navHoverColor) . ';';
            if ($navActiveFontMode === 'solid') $nbgPrevStyleParts[] = '--nav-active-font-color: ' . e($navActiveFontColor) . ';';
            if ($navActiveBgMode === 'solid') $nbgPrevStyleParts[] = '--nav-active-bg-color: ' . e($navActiveBgColor) . ';';
            $nbgPrevStyle = implode(' ', $nbgPrevStyleParts);
            ?>
            <div class="h-72 sm:h-80 rounded-xl bg-[#f8fafc] overflow-hidden border border-teal-200 p-3 flex items-center justify-center shadow-inner">
              <div id="nbg-live-screen"<?= $navIconColor !== '' ? ' data-nav-icon-color="1"' : '' ?><?= $navHoverColor !== '' ? ' data-nav-hover-color="1"' : '' ?> data-nav-icon-anim="<?= e($appIconAnim) ?>"<?= $navActiveFontMode !== '' ? ' data-nav-active-font="' . e($navActiveFontMode) . '"' : '' ?><?= $navActiveBgMode !== '' ? ' data-nav-active-bg="' . e($navActiveBgMode) . '"' : '' ?><?= $navActiveBgDarkAttr !== '' ? ' data-nav-active-bg-dark="' . e($navActiveBgDarkAttr) . '"' : '' ?><?= $isNavPreviewDark ? ' data-nav-dark="1"' : '' ?><?= $nbgPrevStyle !== '' ? ' style="' . $nbgPrevStyle . '"' : '' ?> class="nav-preview-screen relative w-full max-w-sm sm:max-w-md rounded-xl <?= $navBgColor === '' ? 'bg-white ' : '' ?>border border-indigo-100 overflow-hidden p-3 flex flex-col gap-2 shadow-sm">
                <div id="nbg-live-white-anim" data-nfc-screen="<?= e($navWhiteScreenAnim) ?>" class="<?= $navBgColor !== '' ? 'hidden ' : '' ?>nfc-screen border-0 rounded-none shadow-none absolute inset-0 w-full h-full pointer-events-none">
                  <span class="nfc-grid" aria-hidden="true"></span>
                  <span class="nfc-orb nfc-orb-a" aria-hidden="true"></span>
                  <span class="nfc-orb nfc-orb-b" aria-hidden="true"></span>
                  <span class="nfc-sheen" aria-hidden="true"></span>
                </div>
                <img id="nbg-live-img" src="<?= e($navPreviewBg) ?>" alt="Pratinjau menu navigasi" class="<?= $navPreviewBg === '' ? 'hidden ' : '' ?>absolute inset-0 w-full h-full object-cover pointer-events-none" style="opacity: <?= e((string)$navPreviewImageAlpha) ?>;">
                <div id="nbg-live-bg-icons" class="<?= $appIconAnim === 'none' ? 'hidden ' : '' ?>absolute inset-0 pointer-events-none overflow-hidden opacity-[0.16]">
                  <i data-lucide="graduation-cap" class="nbg-live-anim-icon absolute bottom-3 right-3 w-8 h-8 text-indigo-500 <?= e($appIconAnimClass) ?>"></i>
                  <i data-lucide="award" class="nbg-live-anim-icon absolute top-16 right-3 w-6 h-6 text-emerald-500 <?= e($appIconAnimClass) ?> app-bg-icon-float-delay-2"></i>
                </div>
                <div
                  id="nbg-live-brand-bar"
                  data-nbh-text-anim="<?= e($navBrandTextAnim) ?>"
                  data-nbh-icon-anim="<?= e($navBrandIconAnim) ?>"
                  data-nbh-screen-anim="<?= e($navBrandScreenAnim) ?>"<?= $navBrandScreenColor !== '' ? ' data-nbh-custom-screen="1"' : '' ?><?= $isNavBrandPreviewLight ? ' data-nbh-screen-light="1"' : '' ?><?= $nbhPreviewStyle !== '' ? ' style="' . $nbhPreviewStyle . '"' : '' ?>
                  class="nav-header-bar nbh-screen nbh-sheen relative z-10 flex items-center gap-2.5 px-2.5 py-2 rounded-lg border border-sky-400/25"
                >
                  <span aria-hidden="true" class="nbh-grid"></span>
                  <span aria-hidden="true" class="nbh-orb nbh-orb-a"></span>
                  <span aria-hidden="true" class="nbh-orb nbh-orb-b"></span>
                  <div class="nbh-logo-wrap !w-6 !h-6 !p-[2px] !rounded-md">
                    <div class="nbh-logo-inner bg-gradient-to-br from-[#0f2947] via-[#0e4a62] to-[#2e2469] text-sky-100 !rounded-[5px] flex items-center justify-center">
                      <i data-lucide="graduation-cap" class="nbh-logo-icon w-3.5 h-3.5"></i>
                    </div>
                  </div>
                  <span class="nbh-brand-stack relative z-10">
                    <span id="nbg-live-brand" class="nbh-brand-name text-xs sm:text-[13px] font-extrabold truncate"><?= e($nbhPreviewAppName) ?></span>
                    <span aria-hidden="true" class="nbh-brand-underline !h-[1.5px] !mt-[1px]"></span>
                  </span>
                  <span aria-hidden="true" class="nbh-divider"></span>
                </div>
                <div class="relative z-10 space-y-1.5 flex-1 overflow-y-auto pr-0.5">
                  <?php foreach ([
                      ['Dashboard', 'layout-dashboard', 'bg-indigo-100 text-indigo-700'],
                      ['Data Siswa', 'users', 'bg-sky-100 text-sky-700'],
                      ['Absensi Kelas', 'check-circle-2', 'bg-teal-100 text-teal-700'],
                      ['Jadwal KBM', 'calendar', 'bg-emerald-100 text-emerald-700'],
                      ['Penilaian STS', 'award', 'bg-violet-100 text-violet-700'],
                      ['Pengaturan', 'settings', 'bg-amber-100 text-amber-700'],
                  ] as $pIdx => $pItem): $isPActive = ($pIdx === 0); ?>
                    <button
                      type="button"
                      data-nav-preview-item="1"
                      data-nbg-prev-menu="<?= $pIdx ?>"
                      data-idle-chip="<?= e($pItem[2]) ?>"
                      onclick="selectNavPreviewMenu(<?= $pIdx ?>)"
                      class="nav-item <?= $isPActive ? 'nav-item-active bg-indigo-600/90 text-white font-semibold' : 'nbg-live-row font-medium ' . ($isNavPreviewDark ? 'bg-white/10 text-slate-100' : 'bg-white/80 text-slate-700') ?> w-full rounded-md px-2.5 py-2 flex items-center gap-2.5 text-xs cursor-pointer text-left border border-transparent"
                    >
                      <span class="nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 <?= $isPActive ? 'bg-white/20 text-white' : e($pItem[2]) ?>">
                        <i data-lucide="<?= e($pItem[1]) ?>" class="w-3.5 h-3.5"></i>
                      </span>
                      <span data-nav-label="1" class="truncate"><?= e($pItem[0]) ?></span>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
          <button type="submit" id="nbg-submit-btn" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="save" class="w-3.5 h-3.5"></i>
            <span id="nbg-submit-label">Simpan Gambar Menu Navigasi</span>
          </button>
        </div>
      </div>
    </div>
  </form>

  <!-- Modal Galeri Folder Tersimpan (Google Drive) -->
  <div id="media-library-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3" onclick="if (event.target === this) closeMediaModal();">
    <div class="bg-white rounded-xl shadow-2xl border border-indigo-100 max-w-3xl w-full overflow-hidden flex flex-col max-h-[85vh]">
      <div class="px-4 py-3 bg-gradient-to-r from-indigo-600 to-violet-600 text-white flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-bold flex items-center gap-1.5">
            <i data-lucide="folder-open" class="w-4 h-4"></i>
            <span>Galeri Folder Tersimpan (Google Drive)</span>
          </h3>
          <p class="text-[11px] text-indigo-100 mt-0.5">
            Folder ID: <span id="media-drive-folder-label" class="font-mono font-semibold">1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf</span>
          </p>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
          <a id="media-drive-open-link" href="https://drive.google.com/drive/folders/1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-md bg-white/15 hover:bg-white/25 text-white">
            <i data-lucide="external-link" class="w-3 h-3"></i>
            Buka Drive
          </a>
          <button type="button" onclick="loadMediaLibraryItems()" class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-md bg-white/15 hover:bg-white/25 text-white cursor-pointer">
            <i data-lucide="refresh-cw" class="w-3 h-3"></i>
            Muat Ulang
          </button>
          <button type="button" onclick="closeMediaModal()" class="text-[11px] font-semibold px-2.5 py-1 rounded-md bg-white/10 hover:bg-white/20 text-white cursor-pointer">
            Tutup
          </button>
        </div>
      </div>

      <div class="p-3.5 overflow-y-auto space-y-2.5 flex-1">
        <div id="media-modal-notice" class="hidden text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 leading-relaxed"></div>
        <div id="media-modal-error" class="hidden text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2"></div>

        <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded-lg bg-indigo-50/70 border border-indigo-200/80">
          <div>
            <span class="text-xs font-bold text-indigo-950 block">Unggah Gambar Baru ke Google Drive</span>
            <span class="text-[11px] text-slate-600">Folder ID <span id="media-drive-upload-folder-label" class="font-mono">1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf</span></span>
          </div>
          <div>
            <input type="file" id="media-modal-upload-input" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" onchange="handleMediaModalUpload(event)">
            <label for="media-modal-upload-input" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 rounded-lg shadow-2xs cursor-pointer whitespace-nowrap">
              <i data-lucide="image-plus" class="w-3.5 h-3.5"></i>
              Pilih File &amp; Unggah
            </label>
          </div>
        </div>

        <div id="media-modal-status" class="hidden py-12 text-center text-xs text-slate-500">Memuat galeri dari Google Drive...</div>
        <div id="media-modal-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5"></div>
      </div>

      <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end">
        <button type="button" onclick="closeMediaModal()" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 rounded-lg cursor-pointer">
          Batal
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const DEFAULT_LOGIN_SETTINGS = <?= json_encode($defaultLoginSettings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const ADMIN_STAFF_USERS = <?= json_encode($staffUsers, JSON_UNESCAPED_UNICODE) ?>;
const PORTAL_CLASSES = <?= json_encode($classes, JSON_UNESCAPED_UNICODE) ?>;
const PORTAL_STUDENTS = <?= json_encode($activeStudents, JSON_UNESCAPED_UNICODE) ?>;
const SEK_DEFAULT_MENUS = <?= json_encode($sekDefaultMenus) ?>;
const CBT1_ALL_KEYS = <?= json_encode($cbt1AllKeys) ?>;
const CBT1_SISWA_KEYS = <?= json_encode($cbt1SiswaKeys) ?>;
const CBT2_ALL_KEYS = <?= json_encode($cbt2AllKeys) ?>;
const CBT2_SISWA_DEFAULT_KEYS = <?= json_encode($cbt2SiswaDefaultKeys) ?>;

function escAdminHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function normalizeClientMediaUrl(url) {
  const u = String(url || '').trim();
  if (!u) return '';
  const mExpressDrive = u.match(/^(?:\.?\/)?(?:sekolahku\/)?api\/media-library\/drive\/([A-Za-z0-9_-]{10,120})$/i);
  if (mExpressDrive && mExpressDrive[1]) return 'api.php?action=media_drive_file&id=' + mExpressDrive[1];
  const mPhpDrive = u.match(/^(?:\.?\/)?(?:sekolahku\/)?api\.php\?[^#]*action=media_drive_file&id=([A-Za-z0-9_-]{10,120})$/i);
  if (mPhpDrive && mPhpDrive[1]) return 'api.php?action=media_drive_file&id=' + mPhpDrive[1];
  if (u.startsWith('/sekolahku/assets/images/')) return 'assets/images/' + u.slice('/sekolahku/assets/images/'.length);
  if (u.startsWith('sekolahku/assets/images/')) return 'assets/images/' + u.slice('sekolahku/assets/images/'.length);
  if (u.startsWith('/assets/images/')) return u.slice(1);
  if (u.startsWith('/src/assets/images/')) return 'assets/images/' + u.slice('/src/assets/images/'.length);
  if (u.startsWith('src/assets/images/')) return 'assets/images/' + u.slice('src/assets/images/'.length);
  if (u.startsWith('/src/assets/')) return u.slice(5);
  if (u.startsWith('src/assets/')) return u.slice(4);
  if (u.startsWith('/data gambar/') || u.startsWith('data gambar/')) {
    const clean = u.replace(/^\/?data gambar\//, '');
    return 'assets/images/' + clean;
  }
  return u;
}

function syncCheckboxLabelHighlight(cb, theme) {
  if (cb.value === 'dashboard') {
    cb.checked = true;
    return;
  }
  const lbl = cb.closest('label');
  if (!lbl) return;
  if (theme === 'indigo') {
    lbl.classList.toggle('bg-indigo-50/90', cb.checked);
    lbl.classList.toggle('border-indigo-200', cb.checked);
    lbl.classList.toggle('text-indigo-950', cb.checked);
    lbl.classList.toggle('font-medium', cb.checked);
    lbl.classList.toggle('bg-white', !cb.checked);
    lbl.classList.toggle('border-slate-200/80', !cb.checked);
    lbl.classList.toggle('text-slate-600', !cb.checked);
  } else {
    lbl.classList.toggle('bg-teal-50/90', cb.checked);
    lbl.classList.toggle('border-teal-300', cb.checked);
    lbl.classList.toggle('text-teal-950', cb.checked);
    lbl.classList.toggle('font-medium', cb.checked);
    lbl.classList.toggle('bg-white', !cb.checked);
    lbl.classList.toggle('border-slate-200/80', !cb.checked);
    lbl.classList.toggle('text-slate-600', !cb.checked);
  }
}

const ALL_MODULE_KEYS = <?= json_encode($allModuleKeys) ?>;

function normalizeModuleSelection(menus, roleHint = '') {
  if (!Array.isArray(menus) || menus.length === 0) return [];
  const expanded = new Set(['dashboard']);
  menus.forEach((k) => {
    if (k === 'curhat') {
      expanded.add('curhat-tulis');
      expanded.add('curhat-daftar');
    } else if (k === 'penilaian') {
      expanded.add('penilaian-input');
      expanded.add('penilaian-rekap');
    } else if (k === 'kedisiplinan-pelanggaran') {
      expanded.add('kedisiplinan-catat');
      expanded.add('kedisiplinan-harian');
      expanded.add('kedisiplinan-bulanan');
      expanded.add('kedisiplinan-tahunan');
    } else if (k === 'ujian-cbt') {
      if (roleHint === 'siswa') {
        expanded.add('ujian-cbt-peserta');
        expanded.add('ujian-cbt-upl-filesoal');
      } else {
        CBT1_ALL_KEYS.forEach((ck) => expanded.add(ck));
      }
    } else if (k === 'ujian-cbt-2') {
      if (roleHint === 'siswa') {
        CBT2_SISWA_DEFAULT_KEYS.forEach((ck) => expanded.add(ck));
      } else if (roleHint === 'sekretaris') {
        expanded.add('ujian-cbt-2-dashboard');
      } else {
        CBT2_ALL_KEYS.forEach((ck) => expanded.add(ck));
      }
    } else if (ALL_MODULE_KEYS.includes(k)) {
      expanded.add(k);
    }
  });
  return ALL_MODULE_KEYS.filter((k) => expanded.has(k));
}

function refreshModuleCounters(prefix) {
  const cbs = Array.from(document.querySelectorAll(`.${prefix}-mod-cb`));
  const checkedCount = cbs.filter((cb) => cb.value === 'dashboard' || cb.checked).length;
  const counterEl = document.getElementById(`${prefix}-mod-counter`);
  if (counterEl) {
    counterEl.textContent = `${checkedCount} / ${cbs.length}`;
  }
  document.querySelectorAll(`[data-mod-group^="${prefix}-grp-"]`).forEach((box) => {
    const grpId = box.getAttribute('data-mod-group');
    const grpCbs = Array.from(box.querySelectorAll(`.${prefix}-mod-cb[data-group="${grpId}"]`));
    const grpChecked = grpCbs.filter((cb) => cb.value === 'dashboard' || cb.checked).length;
    const countBadge = box.querySelector(`.${prefix}-grp-count`);
    if (countBadge) countBadge.textContent = `${grpChecked}/${grpCbs.length}`;
    const toggleBtn = box.querySelector(`.${prefix}-grp-toggle`);
    if (toggleBtn) toggleBtn.textContent = grpChecked === grpCbs.length ? 'Kosongkan' : 'Pilih Grup';
  });
}

function toggleModuleGroup(prefix, grpSlug) {
  const theme = prefix === 'sf' ? 'indigo' : 'teal';
  const grpCbs = Array.from(document.querySelectorAll(`.${prefix}-mod-cb[data-group="${grpSlug}"]`));
  const allChecked = grpCbs.length > 0 && grpCbs.every((cb) => cb.value === 'dashboard' || cb.checked);
  grpCbs.forEach((cb) => {
    if (cb.value === 'dashboard') {
      cb.checked = true;
    } else {
      cb.checked = !allChecked;
      syncCheckboxLabelHighlight(cb, theme);
    }
  });
  refreshModuleCounters(prefix);
}

/* === BAGIAN 1: AKUN PENGELOLA & PENGAJAR === */
function toggleStaffModules(checked) {
  document.querySelectorAll('.sf-mod-cb').forEach((cb) => {
    if (cb.value === 'dashboard') {
      cb.checked = true;
    } else {
      cb.checked = checked;
      syncCheckboxLabelHighlight(cb, 'indigo');
    }
  });
  refreshModuleCounters('sf');
}

function applyStaffDefaultPreset() {
  const role = document.getElementById('sf-role').value;
  const defaults = role === 'sekretaris' ? SEK_DEFAULT_MENUS : ALL_MODULE_KEYS;
  document.querySelectorAll('.sf-mod-cb').forEach((cb) => {
    cb.checked = cb.value === 'dashboard' || defaults.includes(cb.value);
    syncCheckboxLabelHighlight(cb, 'indigo');
  });
  refreshModuleCounters('sf');
}

let prevSekClassValue = '';

function filterSekClassOptions(selectedClassId = '') {
  const gEl = document.getElementById('sf-sek-grade');
  const cEl = document.getElementById('sf-sek-class');
  if (!gEl || !cEl) return;
  const gl = gEl.value;
  const list = gl ? PORTAL_CLASSES.filter((c) => (c.gradeLevel || 'Lainnya') === gl) : PORTAL_CLASSES;
  cEl.innerHTML = '<option value="">Semua Kelas (Bebas Pilih)</option>' +
    list.map((c) => `<option value="${escAdminHtml(c.id)}">${escAdminHtml(c.name)}</option>`).join('');
  if (selectedClassId && list.some((c) => c.id === selectedClassId)) {
    cEl.value = selectedClassId;
  } else {
    cEl.value = '';
  }
  prevSekClassValue = cEl.value;
}

function syncSekLockState() {
  const cEl = document.getElementById('sf-sek-class');
  const lockCb = document.getElementById('sf-sek-lock');
  const wrap = document.getElementById('sf-sek-lock-wrap');
  const hint = document.getElementById('sf-sek-lock-hint');
  if (!cEl || !lockCb || !wrap || !hint) return;
  const hasClass = !!cEl.value;
  lockCb.disabled = !hasClass;
  if (!hasClass) {
    lockCb.checked = false;
  }
  wrap.className = 'flex items-start gap-2.5 p-2 rounded-lg border transition-colors ' + (hasClass
    ? 'bg-white border-teal-200 cursor-pointer hover:bg-teal-50/40'
    : 'bg-slate-50/80 border-slate-200 opacity-75 cursor-not-allowed');
  hint.textContent = hasClass
    ? 'Akun sekretaris kelas ini hanya bisa mengakses dan menginput data pada Tingkat & Kelas tersebut.'
    : 'Pilih kelas spesifik di atas terlebih dahulu untuk mengaktifkan penguncian.';
}

function handleSekGradeChange() {
  const cEl = document.getElementById('sf-sek-class');
  const currentClsId = cEl ? cEl.value : '';
  filterSekClassOptions(currentClsId);
  syncSekLockState();
}

function handleSekClassChange() {
  const gEl = document.getElementById('sf-sek-grade');
  const cEl = document.getElementById('sf-sek-class');
  const lockCb = document.getElementById('sf-sek-lock');
  if (!cEl) return;
  const nextClsId = cEl.value;
  if (!nextClsId) {
    if (lockCb) lockCb.checked = false;
  } else {
    const cls = PORTAL_CLASSES.find((c) => c.id === nextClsId);
    if (cls && gEl && cls.gradeLevel) {
      gEl.value = cls.gradeLevel;
      filterSekClassOptions(nextClsId);
    }
    if (!prevSekClassValue && lockCb) {
      lockCb.checked = true;
    }
  }
  prevSekClassValue = nextClsId;
  syncSekLockState();
}

function handleStaffRoleChange() {
  const role = document.getElementById('sf-role').value;
  document.getElementById('sf-modules-wrap').classList.toggle('hidden', role === 'admin');
  document.getElementById('sf-sekretaris-info').classList.toggle('hidden', role !== 'sekretaris');
  if (role !== 'sekretaris') {
    const gEl = document.getElementById('sf-sek-grade');
    const cEl = document.getElementById('sf-sek-class');
    const lockCb = document.getElementById('sf-sek-lock');
    if (gEl) gEl.value = '';
    filterSekClassOptions('');
    if (cEl) cEl.value = '';
    if (lockCb) lockCb.checked = false;
    prevSekClassValue = '';
    syncSekLockState();
  }
  const presetBtn = document.getElementById('sf-preset-btn');
  if (presetBtn) {
    presetBtn.textContent = role === 'sekretaris' ? 'Default Sekretaris' : 'Default Guru';
  }
  if (!document.getElementById('sf-id').value) {
    if (role === 'sekretaris') {
      document.querySelectorAll('.sf-mod-cb').forEach((cb) => {
        cb.checked = SEK_DEFAULT_MENUS.includes(cb.value);
        syncCheckboxLabelHighlight(cb, 'indigo');
      });
      if (!document.getElementById('sf-username').value.trim()) {
        const hasDefaultSekUsername = ADMIN_STAFF_USERS.some((u) => String(u.username || '').trim().toLowerCase() === 'sekretaris');
        document.getElementById('sf-username').value = hasDefaultSekUsername ? '' : 'sekretaris';
      }
      if (!document.getElementById('sf-name').value.trim()) {
        document.getElementById('sf-name').value = 'Sekretaris Kelas';
      }
      refreshModuleCounters('sf');
    } else if (role === 'guru') {
      toggleStaffModules(true);
    }
  }
  const titleEl = document.getElementById('staff-form-title');
  if (titleEl && !document.getElementById('sf-id').value) {
    titleEl.textContent = role === 'sekretaris'
      ? 'Tambah Akun Sekretaris Kelas'
      : 'Tambah Akun & Atur Akses Menu';
  }
}

function highlightEditingStaffRow(editingId) {
  document.querySelectorAll('.staff-user-row').forEach((tr) => {
    const isEditing = editingId && tr.getAttribute('data-staff-row') === editingId;
    tr.classList.toggle('bg-indigo-50/70', !!isEditing);
  });
}

function openStaffForm(item = null) {
  const form = document.getElementById('staff-user-form');
  const errEl = document.getElementById('staff-form-error');
  if (errEl) errEl.classList.add('hidden');
  document.getElementById('staff-notice')?.classList.add('hidden');

  const editingId = item ? item.id : '';
  const roleVal = item ? item.role : 'guru';
  document.getElementById('sf-id').value = editingId;
  document.getElementById('sf-username').value = item ? item.username : '';
  document.getElementById('sf-name').value = item ? item.name : '';
  document.getElementById('sf-password').value = item ? (item.password || '123456') : '123456';
  document.getElementById('sf-role').value = roleVal;
  highlightEditingStaffRow(editingId);

  const gEl = document.getElementById('sf-sek-grade');
  const lockCb = document.getElementById('sf-sek-lock');
  if (roleVal === 'sekretaris' && item && item.classId) {
    const cls = PORTAL_CLASSES.find((c) => c.id === item.classId);
    if (gEl) gEl.value = (cls && cls.gradeLevel) ? cls.gradeLevel : '';
    filterSekClassOptions(item.classId);
    if (lockCb) lockCb.checked = !!item.lockLoginSelection;
  } else {
    if (gEl) gEl.value = '';
    filterSekClassOptions('');
    if (lockCb) lockCb.checked = false;
  }
  syncSekLockState();

  const sekOpt = document.getElementById('sf-role-sekretaris');
  if (sekOpt) {
    sekOpt.disabled = false;
    sekOpt.textContent = 'Sekretaris Kelas';
  }

  document.getElementById('staff-form-title').textContent = item
    ? `Edit Akun: ${item.username || item.name}`
    : 'Tambah Akun & Atur Akses Menu';
  document.getElementById('sf-submit-btn').textContent = item ? 'Simpan Perubahan' : 'Simpan Akun';

  const normalized = normalizeModuleSelection(item ? item.allowedMenus : null, roleVal);
  const allowed = normalized.length > 0
    ? normalized
    : (roleVal === 'sekretaris' ? SEK_DEFAULT_MENUS : ALL_MODULE_KEYS);

  document.querySelectorAll('.sf-mod-cb').forEach((cb) => {
    cb.checked = cb.value === 'dashboard' || allowed.includes(cb.value);
    syncCheckboxLabelHighlight(cb, 'indigo');
  });
  refreshModuleCounters('sf');

  handleStaffRoleChange();
  form.classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function closeStaffForm() {
  document.getElementById('staff-user-form')?.classList.add('hidden');
  document.getElementById('sf-id').value = '';
  highlightEditingStaffRow('');
}

document.getElementById('staff-user-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const id = document.getElementById('sf-id').value;
  const role = document.getElementById('sf-role').value;
  const username = document.getElementById('sf-username').value.trim();
  const name = document.getElementById('sf-name').value.trim();
  const password = document.getElementById('sf-password').value;
  const errEl = document.getElementById('staff-form-error');
  const btn = document.getElementById('sf-submit-btn');

  if (!id && !password.trim()) {
    errEl.textContent = 'Sandi / Password wajib diisi untuk akun baru.';
    errEl.classList.remove('hidden');
    return;
  }

  const rawSelectedStaffMenus = Array.from(document.querySelectorAll('.sf-mod-cb:checked')).map((cb) => cb.value);
  const allowedMenus = role === 'admin'
    ? null
    : normalizeModuleSelection(rawSelectedStaffMenus.length > 0 ? rawSelectedStaffMenus : ['dashboard'], role);

  if (role !== 'admin' && allowedMenus.length === 0) {
    const msg = 'Pilih minimal satu menu / modul yang boleh diakses.';
    errEl.textContent = msg;
    errEl.classList.remove('hidden');
    SKSD.toast(msg, 'warning');
    return;
  }

  const sekClassId = role === 'sekretaris'
    ? (document.getElementById('sf-sek-class')?.value || '').trim()
    : '';
  const sekLockSelection = role === 'sekretaris' && sekClassId !== ''
    ? !!document.getElementById('sf-sek-lock')?.checked
    : false;

  errEl.classList.add('hidden');
  btn.disabled = true;
  btn.textContent = 'Menyimpan...';

  try {
    await SKSD.post(id ? 'users_update' : 'users_create', {
      id,
      username,
      name,
      role,
      password,
      classId: sekClassId || null,
      studentId: null,
      lockLoginSelection: sekLockSelection,
      allowedMenus,
    });
    SKSD.toast(id ? 'Akun pengguna berhasil diperbarui.' : 'Akun pengguna baru berhasil ditambahkan.', 'success');
    SKSD.reloadWithMenu('users-admin');
  } catch (err) {
    errEl.textContent = err.message || 'Gagal menyimpan akun pengguna.';
    errEl.classList.remove('hidden');
    btn.disabled = false;
    btn.textContent = id ? 'Simpan Perubahan' : 'Simpan Akun';
  }
});

/* === BAGIAN 2: PENGATURAN LOGIN PAGE === */
function syncLoginOpacity(raw) {
  const val = Math.max(1, Math.min(100, Math.round(Number(raw) || 1)));
  document.getElementById('ls-opacity').value = val;
  document.getElementById('ls-opacity-num').value = val;
  document.getElementById('ls-clarity-val').textContent = (100 - val) + '%';
  document.getElementById('ls-preview-pct').textContent = String(val);
  updateLoginPreview();
}

function updateLoginPreview() {
  const name = document.getElementById('ls-name').value.trim() || DEFAULT_LOGIN_SETTINGS.schoolName;
  const websiteLogoUrl = normalizeClientMediaUrl(document.getElementById('ls-website-logo')?.value || '');
  const logoUrl = normalizeClientMediaUrl(document.getElementById('ls-logo').value);
  const bgUrl = normalizeClientMediaUrl(document.getElementById('ls-bg').value);
  const opPct = Math.max(1, Math.min(100, Math.round(Number(document.getElementById('ls-opacity').value) || 40)));
  const bgAlpha = ((100 - opPct) / 100).toFixed(2);

  document.getElementById('ls-live-school').textContent = name;

  const webLogoImg = document.getElementById('ls-website-logo-img');
  const webLogoEmpty = document.getElementById('ls-website-logo-empty');
  const clearWebLogoBtn = document.getElementById('ls-clear-website-logo');
  if (webLogoImg && webLogoEmpty && clearWebLogoBtn) {
    if (websiteLogoUrl) {
      webLogoImg.src = websiteLogoUrl;
      webLogoImg.classList.remove('hidden');
      webLogoEmpty.classList.add('hidden');
      clearWebLogoBtn.classList.remove('hidden');
    } else {
      webLogoImg.classList.add('hidden');
      webLogoEmpty.classList.remove('hidden');
      clearWebLogoBtn.classList.add('hidden');
    }
  }

  const logoImg = document.getElementById('ls-logo-img');
  const logoEmpty = document.getElementById('ls-logo-empty');
  const liveLogo = document.getElementById('ls-live-logo');
  const liveFallback = document.getElementById('ls-live-logo-fallback');
  const clearLogoBtn = document.getElementById('ls-clear-logo');
  if (logoUrl) {
    logoImg.src = logoUrl;
    logoImg.classList.remove('hidden');
    logoEmpty.classList.add('hidden');
    liveLogo.src = logoUrl;
    liveLogo.classList.remove('hidden');
    liveFallback.classList.add('hidden');
    clearLogoBtn.classList.remove('hidden');
  } else {
    logoImg.classList.add('hidden');
    logoEmpty.classList.remove('hidden');
    liveLogo.classList.add('hidden');
    liveFallback.classList.remove('hidden');
    clearLogoBtn.classList.add('hidden');
  }

  const bgImg = document.getElementById('ls-bg-img');
  const bgEmpty = document.getElementById('ls-bg-empty');
  const liveBg = document.getElementById('ls-live-bg');
  const clearBgBtn = document.getElementById('ls-clear-bg');
  if (bgUrl) {
    bgImg.src = bgUrl;
    bgImg.classList.remove('hidden');
    bgEmpty.classList.add('hidden');
    liveBg.src = bgUrl;
    liveBg.style.opacity = bgAlpha;
    liveBg.classList.remove('hidden');
    clearBgBtn.classList.remove('hidden');
  } else {
    bgImg.classList.add('hidden');
    bgEmpty.classList.remove('hidden');
    liveBg.classList.add('hidden');
    clearBgBtn.classList.add('hidden');
  }
}

function clearLoginImage(type) {
  const targetId = type === 'websiteLogo' ? 'ls-website-logo' : (type === 'logo' ? 'ls-logo' : 'ls-bg');
  const el = document.getElementById(targetId);
  if (el) el.value = '';
  updateLoginPreview();
}

function resetLoginSettings() {
  document.getElementById('ls-app-name').value = DEFAULT_LOGIN_SETTINGS.appName || 'RuangKelas';
  document.getElementById('ls-name').value = DEFAULT_LOGIN_SETTINGS.schoolName;
  document.getElementById('ls-tagline').value = DEFAULT_LOGIN_SETTINGS.schoolTagline;
  const webLogoEl = document.getElementById('ls-website-logo');
  if (webLogoEl) webLogoEl.value = DEFAULT_LOGIN_SETTINGS.websiteLogoUrl || '';
  document.getElementById('ls-logo').value = DEFAULT_LOGIN_SETTINGS.logoUrl;
  document.getElementById('ls-bg').value = DEFAULT_LOGIN_SETTINGS.backgroundUrl;
  syncLoginOpacity(DEFAULT_LOGIN_SETTINGS.backgroundOpacity);
  document.getElementById('ls-error')?.classList.add('hidden');
  const nEl = document.getElementById('ls-notice');
  const ntEl = document.getElementById('ls-notice-text');
  if (nEl && ntEl) {
    ntEl.textContent = 'Pratinjau dikembalikan ke setingan default. Klik "Simpan Tampilan Login" untuk menerapkan.';
    nEl.classList.remove('hidden');
  }
}

async function uploadImgToInput(ev, inputId, maxWidth, maxHeight, preserveAlpha) {
  const file = ev.target.files?.[0];
  ev.target.value = '';
  if (!file) return;
  const errEl = document.getElementById('ls-error');
  if (errEl) errEl.classList.add('hidden');
  try {
    document.getElementById(inputId).value = await SKSD.readAndResizeImage(file, { maxWidth, maxHeight, preserveAlpha });
    updateLoginPreview();
  } catch (err) {
    if (errEl) {
      errEl.textContent = err.message || 'Gagal membaca berkas gambar.';
      errEl.classList.remove('hidden');
    }
    SKSD.toast(err.message || 'Gagal membaca berkas gambar.', 'error');
  }
}

document.getElementById('login-settings-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const nEl = document.getElementById('ls-notice');
  const ntEl = document.getElementById('ls-notice-text');
  const eEl = document.getElementById('ls-error');
  const btn = document.getElementById('ls-submit-btn');
  const lbl = document.getElementById('ls-submit-label');
  nEl?.classList.add('hidden');
  eEl?.classList.add('hidden');
  btn.disabled = true;
  lbl.textContent = 'Menyimpan...';

  try {
    const saved = await SKSD.post('login_settings_save', {
      appName: document.getElementById('ls-app-name').value,
      schoolName: document.getElementById('ls-name').value,
      schoolTagline: document.getElementById('ls-tagline').value,
      websiteLogoUrl: document.getElementById('ls-website-logo')?.value || '',
      logoUrl: document.getElementById('ls-logo').value,
      backgroundUrl: document.getElementById('ls-bg').value,
      backgroundOpacity: Number(document.getElementById('ls-opacity').value) || 40,
    });
    document.getElementById('ls-app-name').value = saved.appName || 'RuangKelas';
    const nextAppName = saved.appName || 'RuangKelas';
    const sidebarAppEl = document.getElementById('sksd-sidebar-app-name');
    if (sidebarAppEl) sidebarAppEl.textContent = nextAppName;
    const topbarAppEl = document.getElementById('sksd-topbar-app-name');
    if (topbarAppEl && topbarAppEl.textContent !== 'Portal Peserta Didik' && topbarAppEl.textContent !== 'Portal Sekretaris Kelas') {
      topbarAppEl.textContent = nextAppName;
    }
    syncNavBrandLiveName(nextAppName);
    const webLogoNorm = normalizeClientMediaUrl(saved.websiteLogoUrl || '');
    const effectiveAdminLogo = webLogoNorm || normalizeClientMediaUrl(saved.logoUrl || '');
    const sidebarLogoImg = document.getElementById('sksd-sidebar-logo-img');
    const sidebarLogoWrap = document.getElementById('sksd-sidebar-logo-wrap');
    const sidebarLogoFallback = document.getElementById('sksd-sidebar-logo-fallback');
    if (sidebarLogoImg) {
      sidebarLogoImg.src = webLogoNorm;
      sidebarLogoImg.classList.toggle('hidden', !webLogoNorm);
    }
    if (sidebarLogoWrap) {
      sidebarLogoWrap.classList.toggle('hidden', !webLogoNorm);
    }
    if (sidebarLogoFallback) {
      sidebarLogoFallback.classList.toggle('hidden', Boolean(webLogoNorm));
    }
    const nbhPrevLogoImg = document.getElementById('nbh-preview-logo-img');
    const nbhPrevLogoWrap = document.getElementById('nbh-preview-logo-wrap');
    const nbhPrevLogoFallback = document.getElementById('nbh-preview-logo-fallback');
    if (nbhPrevLogoImg) {
      nbhPrevLogoImg.src = webLogoNorm;
      nbhPrevLogoImg.classList.toggle('hidden', !webLogoNorm);
    }
    if (nbhPrevLogoWrap) nbhPrevLogoWrap.classList.toggle('hidden', !webLogoNorm);
    if (nbhPrevLogoFallback) nbhPrevLogoFallback.classList.toggle('hidden', Boolean(webLogoNorm));
    const adminSidebarLogoImg = document.getElementById('sksd-admin-sidebar-logo-img');
    if (adminSidebarLogoImg && effectiveAdminLogo) {
      adminSidebarLogoImg.src = effectiveAdminLogo;
    }
    const adminHeaderLogoImg = document.getElementById('sksd-admin-header-logo-img');
    if (adminHeaderLogoImg && effectiveAdminLogo) {
      adminHeaderLogoImg.src = effectiveAdminLogo;
    }
    if (webLogoNorm) {
      let fav = document.getElementById('sksd-favicon');
      if (!fav) {
        fav = document.createElement('link');
        fav.id = 'sksd-favicon';
        fav.rel = 'icon';
        document.head.appendChild(fav);
      }
      fav.href = webLogoNorm;
    }
    const webLogoInput = document.getElementById('ls-website-logo');
    if (webLogoInput) webLogoInput.value = saved.websiteLogoUrl || '';
    document.getElementById('ls-name').value = saved.schoolName || '';
    document.getElementById('ls-tagline').value = saved.schoolTagline || '';
    document.getElementById('ls-logo').value = saved.logoUrl || '';
    document.getElementById('ls-bg').value = saved.backgroundUrl || '';
    syncLoginOpacity(saved.backgroundOpacity || 40);
    const okMsg = 'Tampilan Login Page, Logo Website & Nama Header berhasil disimpan.';
    if (nEl && ntEl) {
      ntEl.textContent = okMsg;
      nEl.classList.remove('hidden');
    }
    SKSD.toast(okMsg, 'success');
  } catch (err) {
    const errMsg = err.message || 'Gagal menyimpan pengaturan login page.';
    if (eEl) {
      eEl.textContent = errMsg;
      eEl.classList.remove('hidden');
    }
    SKSD.toast(errMsg, 'error');
  } finally {
    btn.disabled = false;
    lbl.textContent = 'Simpan Tampilan Login';
  }
});

/* === BAGIAN 4: BACKGROUND & TRANSPARANSI SEMUA TAMPILAN === */
function sanitizeAdminHex(val) {
  const s = String(val || '').trim();
  return /^#[0-9a-fA-F]{6}$/.test(s) ? s.toLowerCase() : '';
}

function isDarkAdminHex(val) {
  const hex = sanitizeAdminHex(val);
  if (!hex) return false;
  const r = parseInt(hex.slice(1, 3), 16) / 255;
  const g = parseInt(hex.slice(3, 5), 16) / 255;
  const b = parseInt(hex.slice(5, 7), 16) / 255;
  return (0.2126 * r + 0.7152 * g + 0.0722 * b) < 0.45;
}

function setAppBgColor(hex) {
  const clean = sanitizeAdminHex(hex);
  const input = document.getElementById('abg-color');
  const badge = document.getElementById('abg-color-badge');
  const resetBtn = document.getElementById('abg-color-reset-btn');
  const picker = document.getElementById('abg-color-picker');
  if (input) input.value = clean;
  if (badge) badge.textContent = clean ? clean.toUpperCase() : 'Default';
  if (resetBtn) resetBtn.classList.toggle('hidden', !clean);
  if (picker && clean) picker.value = clean;
  document.querySelectorAll('[data-abg-swatch]').forEach((btn) => {
    const active = btn.getAttribute('data-abg-swatch') === clean;
    btn.classList.toggle('border-indigo-600', active);
    btn.classList.toggle('bg-white', active);
    btn.classList.toggle('text-indigo-900', active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-indigo-500/25', active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200/90', !active);
    btn.classList.toggle('bg-white/80', !active);
    btn.classList.toggle('text-slate-700', !active);
  });
  updateAppBgPreview();
}

function syncAppBgOpacity(val) {
  const clamped = Math.max(1, Math.min(100, Math.round(Number(val) || 1)));
  document.getElementById('abg-opacity').value = clamped;
  document.getElementById('abg-opacity-num').value = clamped;
  document.getElementById('abg-clarity-val').textContent = (100 - clamped) + '%';
  document.getElementById('abg-preview-pct').textContent = clamped;
  updateAppBgPreview();
}

const APP_ICON_ANIM_CLASSES = [
  'app-icon-anim-float',
  'app-icon-anim-swing',
  'app-icon-anim-pulse',
  'app-icon-anim-orbit',
  'app-icon-anim-rainbow-float',
  'app-icon-anim-prism-bounce',
  'app-icon-anim-aurora-spin',
  'app-icon-anim-neon-wave',
  'app-icon-anim-none',
];
const APP_FONT_GRAD_LABELS = {
  'grad-pelangi': 'Pelangi Gerak',
  'grad-aurora': 'Aurora Biru',
  'grad-sunset': 'Senja Emas',
  'grad-emerald': 'Zamrud Segar',
  'grad-sakura': 'Sakura Neon',
  'grad-tropis': 'Cerah Tropis',
  'grad-permata': 'Permata Cerah',
};

function sanitizeAppIconAnim(val) {
  const s = String(val || '').trim().toLowerCase();
  return ['none', 'float', 'swing', 'pulse', 'orbit', 'rainbow-float', 'prism-bounce', 'aurora-spin', 'neon-wave'].includes(s) ? s : 'float';
}

function sanitizeActiveFontColor(val) {
  const s = String(val || '').trim().toLowerCase();
  if (Object.prototype.hasOwnProperty.call(APP_FONT_GRAD_LABELS, s)) return s;
  return sanitizeAdminHex(s);
}

const APP_BG_GRAD_LABELS = {
  'grad-indigo': 'Indigo',
  'grad-ocean': 'Samudra',
  'grad-emerald': 'Zamrud',
  'grad-sunset': 'Senja',
  'grad-rose': 'Mawar',
  'grad-pelangi': 'Pelangi',
  'grad-aurora': 'Aurora Cerah',
  'grad-sakura': 'Sakura Manis',
  'grad-tropis': 'Tropis Segar',
  'grad-coral-sun': 'Mentari Koral',
  'grad-pastel-pelangi': 'Pastel Pelangi',
};

function sanitizeActiveBgColor(val) {
  const s = String(val || '').trim().toLowerCase();
  if (Object.prototype.hasOwnProperty.call(APP_BG_GRAD_LABELS, s)) return s;
  return sanitizeAdminHex(s);
}

function selectNavPreviewMenu(idx) {
  const isDark = isDarkAdminHex(sanitizeAdminHex(document.getElementById('nbg-color')?.value || ''));
  document.querySelectorAll('[data-nbg-prev-menu]').forEach((btn) => {
    const active = Number(btn.getAttribute('data-nbg-prev-menu')) === Number(idx);
    const idleChip = btn.getAttribute('data-idle-chip') || 'bg-indigo-100 text-indigo-700';
    btn.classList.toggle('nav-item-active', active);
    btn.classList.toggle('bg-indigo-600/90', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('font-semibold', active);
    btn.classList.toggle('nbg-live-row', !active);
    btn.classList.toggle('font-medium', !active);
    if (active) {
      btn.classList.remove('bg-white/10', 'text-slate-100', 'bg-white/75', 'text-slate-700');
    } else {
      btn.classList.toggle('bg-white/10', isDark);
      btn.classList.toggle('text-slate-100', isDark);
      btn.classList.toggle('bg-white/80', !isDark);
      btn.classList.toggle('text-slate-700', !isDark);
    }
    const chip = btn.querySelector('.nav-icon-chip');
    if (chip) {
      chip.className = 'nav-icon-chip w-5 h-5 rounded-md flex items-center justify-center shrink-0 ' + (active ? 'bg-white/20 text-white' : idleChip);
    }
  });
}

function setNavIconAnim(mode) {
  const clean = sanitizeAppIconAnim(mode);
  const input = document.getElementById('nbg-icon-anim');
  const badge = document.getElementById('nbg-icon-anim-badge');
  if (input) input.value = clean;
  document.querySelectorAll('[data-nbg-anim-btn]').forEach((btn) => {
    const active = btn.getAttribute('data-nbg-anim-btn') === clean;
    const isColorful = btn.getAttribute('data-nbg-anim-colorful') === '1';
    if (active && badge) badge.textContent = btn.getAttribute('data-nbg-anim-label') || 'Melayang';
    btn.classList.remove(
      'border-amber-500', 'bg-amber-50/90', 'text-amber-950', 'ring-amber-400/25',
      'border-fuchsia-500', 'from-rose-50/90', 'via-amber-50/80', 'to-sky-50/90', 'text-slate-900', 'ring-fuchsia-400/25',
      'border-rose-200/80', 'from-white', 'via-amber-50/35', 'to-sky-50/45', 'text-slate-800', 'hover:bg-white',
      'border-slate-200/90', 'bg-white/85', 'text-slate-700', 'bg-gradient-to-br', 'ring-2', 'shadow-2xs'
    );
    if (active) {
      if (isColorful) {
        btn.classList.add('border-fuchsia-500', 'bg-gradient-to-br', 'from-rose-50/90', 'via-amber-50/80', 'to-sky-50/90', 'text-slate-900', 'ring-2', 'ring-fuchsia-400/25', 'shadow-2xs');
      } else {
        btn.classList.add('border-amber-500', 'bg-amber-50/90', 'text-amber-950', 'ring-2', 'ring-amber-400/25', 'shadow-2xs');
      }
    } else if (isColorful) {
      btn.classList.add('border-rose-200/80', 'bg-gradient-to-br', 'from-white', 'via-amber-50/35', 'to-sky-50/45', 'text-slate-800', 'hover:bg-white');
    } else {
      btn.classList.add('border-slate-200/90', 'bg-white/85', 'text-slate-700', 'hover:bg-white');
    }
    const chip = btn.querySelector('.nbg-anim-chip');
    if (chip) {
      chip.classList.remove(
        'bg-gradient-to-br', 'from-amber-500', 'to-orange-500', 'text-white', 'bg-slate-100', 'text-indigo-600',
        'bg-white', 'ring-2', 'ring-fuchsia-400/60', 'shadow-2xs', 'from-rose-100/80', 'via-amber-100/80', 'to-sky-100/80'
      );
      if (isColorful) {
        if (active) {
          chip.classList.add('bg-white', 'ring-2', 'ring-fuchsia-400/60', 'shadow-2xs');
        } else {
          chip.classList.add('bg-gradient-to-br', 'from-rose-100/80', 'via-amber-100/80', 'to-sky-100/80');
        }
      } else if (active) {
        chip.classList.add('bg-gradient-to-br', 'from-amber-500', 'to-orange-500', 'text-white');
      } else {
        chip.classList.add('bg-slate-100', 'text-indigo-600');
      }
    }
  });
  const animCls = clean === 'none' ? '' : ('app-icon-anim-' + clean);
  ['nbg-header-anim-icon', 'nbg-anim-title-icon'].forEach((id) => {
    const el = document.getElementById(id);
    if (!el) return;
    APP_ICON_ANIM_CLASSES.forEach((c) => el.classList.remove(c));
    if (animCls) el.classList.add(animCls);
  });
  const liveIcons = document.getElementById('nbg-live-bg-icons');
  if (liveIcons) liveIcons.classList.toggle('hidden', clean === 'none');
  document.querySelectorAll('.nbg-live-anim-icon').forEach((el) => {
    APP_ICON_ANIM_CLASSES.forEach((c) => el.classList.remove(c));
    if (animCls) el.classList.add(animCls);
  });
  updateNavBgPreview();
}

const WHITE_SCREEN_ANIMS = ['aurora', 'pearl', 'wave', 'frost', 'pulse', 'prism', 'sakura', 'mint', 'grid', 'solid'];
const WHITE_SCREEN_LABELS = {
  aurora: 'Aurora Putih',
  pearl: 'Kilau Mutiara',
  wave: 'Gelombang Salju',
  frost: 'Kristal Putih',
  pulse: 'Denyut Sutra',
  prism: 'Prisma Pelangi',
  sakura: 'Embun Sakura',
  mint: 'Awan Mint',
  grid: 'Kisi Cahaya',
  solid: 'Putih Bersih',
};

function sanitizeWhiteScreenAnim(val) {
  const v = String(val || '').trim().toLowerCase();
  if (v === 'carbon') return 'pearl';
  if (v === 'stars') return 'frost';
  return WHITE_SCREEN_ANIMS.includes(v) ? v : 'aurora';
}

function setNavWhiteScreenAnim(mode) {
  const clean = sanitizeWhiteScreenAnim(mode);
  const input = document.getElementById('nbg-white-anim');
  const lbl = document.getElementById('nbg-white-anim-label');
  if (input) input.value = clean;
  if (lbl) lbl.textContent = WHITE_SCREEN_LABELS[clean] || 'Aurora Putih';
  ['nbg-thumb-screen', 'nbg-live-white-anim', 'nfc-font-screen', 'nbc-bg-screen'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.setAttribute('data-nfc-screen', clean);
  });
  document.querySelectorAll('[data-nbg-white-anim-opt]').forEach((btn) => {
    const active = btn.getAttribute('data-nbg-white-anim-opt') === clean;
    btn.classList.toggle('border-teal-600', active);
    btn.classList.toggle('text-teal-950', active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-teal-500/25', active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200', !active);
    btn.classList.toggle('text-slate-700', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
    btn.classList.toggle('hover:text-slate-900', !active);
  });
  try {
    localStorage.setItem('sksd_nav_white_screen_anim', clean);
  } catch (_) {}
  updateNavBgPreview();
}

function setAppWhiteScreenAnim(mode) {
  const clean = sanitizeWhiteScreenAnim(mode);
  const input = document.getElementById('abg-white-anim');
  const lbl = document.getElementById('abg-white-anim-label');
  if (input) input.value = clean;
  if (lbl) lbl.textContent = WHITE_SCREEN_LABELS[clean] || 'Aurora Putih';
  ['abg-thumb-screen', 'abg-live-anim'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.setAttribute('data-nfc-screen', clean);
  });
  document.querySelectorAll('[data-abg-white-anim-opt]').forEach((btn) => {
    const active = btn.getAttribute('data-abg-white-anim-opt') === clean;
    btn.classList.toggle('border-sky-600', active);
    btn.classList.toggle('text-sky-950', active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-sky-500/25', active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200', !active);
    btn.classList.toggle('text-slate-700', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
    btn.classList.toggle('hover:text-slate-900', !active);
  });
  updateAppBgPreview();
}

function applyWhiteStagePreviewAttrs(stageEl, cleanFont, cleanBg) {
  if (!stageEl) return;
  const isFontGrad = Boolean(cleanFont && cleanFont.startsWith('grad-'));
  const isDarkFont = Boolean(cleanFont && !isFontGrad && isDarkAdminHex(cleanFont));
  const resolvedBg = cleanBg || (isDarkFont ? '#e2e8f0' : '#4f46e5');
  const isBgGrad = resolvedBg.startsWith('grad-');

  if (!cleanFont) {
    stageEl.removeAttribute('data-nav-active-font');
    stageEl.style.removeProperty('--nav-active-font-color');
  } else if (isFontGrad) {
    stageEl.setAttribute('data-nav-active-font', cleanFont);
    stageEl.style.removeProperty('--nav-active-font-color');
  } else {
    stageEl.setAttribute('data-nav-active-font', 'solid');
    stageEl.style.setProperty('--nav-active-font-color', cleanFont);
  }

  if (isBgGrad) {
    stageEl.setAttribute('data-nav-active-bg', resolvedBg);
    stageEl.removeAttribute('data-nav-active-bg-dark');
    stageEl.style.removeProperty('--nav-active-bg-color');
  } else {
    stageEl.setAttribute('data-nav-active-bg', 'solid');
    stageEl.setAttribute('data-nav-active-bg-dark', isDarkAdminHex(resolvedBg) ? '1' : '0');
    stageEl.style.setProperty('--nav-active-bg-color', resolvedBg);
  }
}

function syncWhitePanelPreviews(fontOverride, bgOverride) {
  const cleanFont = fontOverride !== undefined
    ? sanitizeActiveFontColor(fontOverride)
    : sanitizeActiveFontColor(document.getElementById('nbg-font-color')?.value || '');
  const cleanBg = bgOverride !== undefined
    ? sanitizeActiveBgColor(bgOverride)
    : sanitizeActiveBgColor(document.getElementById('nbg-active-bg')?.value || '');
  applyWhiteStagePreviewAttrs(document.getElementById('nfc-preview-stage'), cleanFont, cleanBg);
  applyWhiteStagePreviewAttrs(document.getElementById('nbc-preview-stage'), cleanFont, cleanBg);
}

  // Initial sync of white-screen animation for Gambar Latar Menu Navigasi from server-normalized input
  setNavWhiteScreenAnim(document.getElementById('nbg-white-anim')?.value || 'aurora');

function setNavActiveFontColor(val) {
  const clean = sanitizeActiveFontColor(val);
  const input = document.getElementById('nbg-font-color');
  const badge = document.getElementById('nbg-font-color-badge');
  const resetBtn = document.getElementById('nbg-font-color-reset-btn');
  const picker = document.getElementById('nbg-font-color-picker');
  const isGrad = clean.startsWith('grad-');
  if (input) input.value = clean;
  if (badge) badge.textContent = !clean ? 'Default' : (isGrad ? (APP_FONT_GRAD_LABELS[clean] || clean) : clean.toUpperCase());
  if (resetBtn) resetBtn.classList.toggle('hidden', !clean);
  if (picker && clean && !isGrad) picker.value = clean;
  document.querySelectorAll('[data-nbg-font-swatch]').forEach((btn) => {
    const active = btn.getAttribute('data-nbg-font-swatch') === clean;
    btn.classList.toggle('border-indigo-600', active);
    btn.classList.toggle('text-indigo-950', active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-indigo-500/25', active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200/90', !active);
    btn.classList.toggle('text-slate-700', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
  });
  document.querySelectorAll('[data-nbg-font-grad]').forEach((btn) => {
    const active = btn.getAttribute('data-nbg-font-grad') === clean;
    btn.classList.toggle('border-indigo-600', active);
    btn.classList.toggle('text-indigo-950', active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-indigo-500/30', active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200/90', !active);
    btn.classList.toggle('text-slate-800', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
  });
  syncWhitePanelPreviews(clean, undefined);
  updateNavBgPreview();
}

function setNavActiveBgColor(val) {
  const clean = sanitizeActiveBgColor(val);
  const input = document.getElementById('nbg-active-bg');
  const badge = document.getElementById('nbg-active-bg-badge');
  const resetBtn = document.getElementById('nbg-active-bg-reset-btn');
  const picker = document.getElementById('nbg-active-bg-picker');
  const isGrad = clean.startsWith('grad-');
  if (input) input.value = clean;
  if (badge) badge.textContent = !clean ? 'Default' : (isGrad ? (APP_BG_GRAD_LABELS[clean] || clean) : clean.toUpperCase());
  if (resetBtn) resetBtn.classList.toggle('hidden', !clean);
  if (picker && clean && !isGrad) picker.value = clean;
  document.querySelectorAll('[data-nbg-active-bg-swatch]').forEach((btn) => {
    const active = btn.getAttribute('data-nbg-active-bg-swatch') === clean;
    btn.classList.toggle('border-cyan-600', active);
    btn.classList.toggle('text-cyan-950', active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-cyan-500/25', active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200/90', !active);
    btn.classList.toggle('text-slate-700', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
  });
  document.querySelectorAll('[data-nbg-active-bg-grad]').forEach((btn) => {
    const active = btn.getAttribute('data-nbg-active-bg-grad') === clean;
    btn.classList.toggle('border-cyan-600', active);
    btn.classList.toggle('text-cyan-950', active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle('ring-cyan-500/30', active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200/90', !active);
    btn.classList.toggle('text-slate-800', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
  });
  syncWhitePanelPreviews(undefined, clean);
  updateNavBgPreview();
}

function updateAppBgPreview() {
  const rawUrl = (document.getElementById('abg-url').value || '').trim();
  const bgUrl = normalizeClientMediaUrl(rawUrl);
  const bgColor = sanitizeAdminHex(document.getElementById('abg-color')?.value || '');
  const whiteAnim = sanitizeWhiteScreenAnim(document.getElementById('abg-white-anim')?.value || 'aurora');
  const clamped = Math.max(1, Math.min(100, Math.round(Number(document.getElementById('abg-opacity').value) || 80)));
  const bgAlpha = ((100 - clamped) / 100).toFixed(2);
  const animAlpha = bgUrl ? '1' : Math.max(0.28, (100 - clamped) / 100).toFixed(2);

  const thumbScreen = document.getElementById('abg-thumb-screen');
  const thumbImg = document.getElementById('abg-thumb-img');
  const thumbEmpty = document.getElementById('abg-thumb-empty');
  const liveScreen = document.getElementById('abg-live-screen');
  const liveAnim = document.getElementById('abg-live-anim');
  const liveImg = document.getElementById('abg-live-img');
  const clearBtn = document.getElementById('abg-clear-btn');

  if (thumbScreen) {
    thumbScreen.setAttribute('data-nfc-screen', whiteAnim);
    if (bgColor) {
      thumbScreen.setAttribute('data-abg-tinted', '1');
      thumbScreen.style.setProperty('--abg-tint-color', bgColor);
    } else {
      thumbScreen.removeAttribute('data-abg-tinted');
      thumbScreen.style.removeProperty('--abg-tint-color');
    }
  }
  if (liveScreen) {
    liveScreen.style.backgroundColor = bgColor || '';
  }
  if (liveAnim) {
    liveAnim.setAttribute('data-nfc-screen', whiteAnim);
    liveAnim.style.opacity = animAlpha;
    if (bgColor) {
      liveAnim.setAttribute('data-abg-tinted', '1');
      liveAnim.style.setProperty('--abg-tint-color', bgColor);
    } else {
      liveAnim.removeAttribute('data-abg-tinted');
      liveAnim.style.removeProperty('--abg-tint-color');
    }
  }

  if (bgUrl) {
    thumbImg.src = bgUrl;
    thumbImg.style.opacity = bgAlpha;
    thumbImg.classList.remove('hidden');
    thumbEmpty.classList.add('hidden');
    liveImg.src = bgUrl;
    liveImg.style.opacity = bgAlpha;
    liveImg.classList.remove('hidden');
    clearBtn.classList.remove('hidden');
  } else {
    thumbImg.classList.add('hidden');
    thumbEmpty.classList.remove('hidden');
    liveImg.classList.add('hidden');
    clearBtn.classList.add('hidden');
  }
}

function applySavedAppBgToShell(savedUrl, savedOpacity, savedColor, savedAnim) {
  const globalLayer = document.getElementById('sksd-app-bg-layer');
  const globalAnim = document.getElementById('sksd-app-bg-anim');
  const globalImg = document.getElementById('sksd-app-bg-img');
  if (!globalImg || !globalAnim) return;
  const clamped = Math.max(1, Math.min(100, Math.round(Number(savedOpacity) || 80)));
  const alpha = ((100 - clamped) / 100).toFixed(2);
  const cleanUrl = normalizeClientMediaUrl(savedUrl || '');
  const animAlpha = cleanUrl ? '1' : Math.max(0.28, (100 - clamped) / 100).toFixed(2);
  const cleanColor = sanitizeAdminHex(savedColor || '');
  const cleanAnim = sanitizeWhiteScreenAnim(savedAnim || document.getElementById('abg-white-anim')?.value || 'aurora');
  if (globalLayer) {
    globalLayer.style.backgroundColor = cleanColor || '';
  }
  globalAnim.setAttribute('data-nfc-screen', cleanAnim);
  globalAnim.style.opacity = animAlpha;
  if (cleanColor) {
    globalAnim.setAttribute('data-abg-tinted', '1');
    globalAnim.style.setProperty('--abg-tint-color', cleanColor);
  } else {
    globalAnim.removeAttribute('data-abg-tinted');
    globalAnim.style.removeProperty('--abg-tint-color');
  }
  if (cleanUrl) {
    globalImg.src = cleanUrl;
    globalImg.style.opacity = alpha;
    globalImg.classList.remove('hidden');
  } else {
    globalImg.classList.add('hidden');
  }
}

function useSchoolPhotoForAppBg() {
  document.getElementById('abg-url').value = DEFAULT_LOGIN_SETTINGS.backgroundUrl || '';
  updateAppBgPreview();
}

function clearAppBgImage() {
  document.getElementById('abg-url').value = '';
  updateAppBgPreview();
}

function resetAppBgSettings() {
  document.getElementById('abg-url').value = '';
  setAppBgColor('');
  setAppWhiteScreenAnim('aurora');
  syncAppBgOpacity(80);
  document.getElementById('abg-error')?.classList.add('hidden');
  const nEl = document.getElementById('abg-notice');
  const ntEl = document.getElementById('abg-notice-text');
  if (nEl && ntEl) {
    ntEl.textContent = 'Pratinjau dikembalikan ke setingan default. Klik "Simpan Tampilan Semua Halaman" untuk menerapkan.';
    nEl.classList.remove('hidden');
  }
}

async function uploadAppBgImg(ev) {
  const file = ev.target.files?.[0];
  ev.target.value = '';
  if (!file) return;
  const errEl = document.getElementById('abg-error');
  if (errEl) errEl.classList.add('hidden');
  try {
    document.getElementById('abg-url').value = await SKSD.readAndResizeImage(file, { maxWidth: 1600, maxHeight: 1000, preserveAlpha: false });
    updateAppBgPreview();
  } catch (err) {
    if (errEl) {
      errEl.textContent = err.message || 'Gagal membaca berkas gambar.';
      errEl.classList.remove('hidden');
    }
    SKSD.toast(err.message || 'Gagal membaca berkas gambar.', 'error');
  }
}

document.getElementById('app-bg-settings-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const nEl = document.getElementById('abg-notice');
  const ntEl = document.getElementById('abg-notice-text');
  const eEl = document.getElementById('abg-error');
  const btn = document.getElementById('abg-submit-btn');
  const lbl = document.getElementById('abg-submit-label');
  nEl?.classList.add('hidden');
  eEl?.classList.add('hidden');
  btn.disabled = true;
  lbl.textContent = 'Menyimpan...';

  try {
    const saved = await SKSD.post('login_settings_save', {
      appBackgroundUrl: document.getElementById('abg-url').value,
      appBackgroundOpacity: Number(document.getElementById('abg-opacity').value) || 80,
      appBackgroundColor: document.getElementById('abg-color')?.value || '',
      appWhiteScreenAnim: document.getElementById('abg-white-anim')?.value || 'aurora',
    });
    document.getElementById('abg-url').value = saved.appBackgroundUrl || '';
    setAppBgColor(saved.appBackgroundColor || '');
    setAppWhiteScreenAnim(saved.appWhiteScreenAnim || 'aurora');
    syncAppBgOpacity(saved.appBackgroundOpacity || 80);
    applySavedAppBgToShell(
      saved.appBackgroundUrl || '',
      saved.appBackgroundOpacity || 80,
      saved.appBackgroundColor || '',
      saved.appWhiteScreenAnim || 'aurora'
    );
    const okMsg = 'Background, warna layar & animasi sejuk semua tampilan berhasil disimpan.';
    if (nEl && ntEl) {
      ntEl.textContent = okMsg;
      nEl.classList.remove('hidden');
    }
    SKSD.toast(okMsg, 'success');
  } catch (err) {
    const errMsg = err.message || 'Gagal menyimpan background semua tampilan.';
    if (eEl) {
      eEl.textContent = errMsg;
      eEl.classList.remove('hidden');
    }
    SKSD.toast(errMsg, 'error');
  } finally {
    btn.disabled = false;
    lbl.textContent = 'Simpan Tampilan Semua Halaman';
  }
});

/* === BAGIAN 5: GAMBAR & TRANSPARANSI MENU NAVIGASI === */
function toggleSwatchHighlight(selector, attr, activeValue, tone) {
  const activeBorder = tone === 'rose' ? 'border-rose-600' : (tone === 'indigo' ? 'border-indigo-600' : 'border-teal-600');
  const activeText = tone === 'rose' ? 'text-rose-900' : (tone === 'indigo' ? 'text-indigo-900' : 'text-teal-900');
  const activeRing = tone === 'rose' ? 'ring-rose-500/25' : (tone === 'indigo' ? 'ring-indigo-500/25' : 'ring-teal-500/25');
  document.querySelectorAll(selector).forEach((btn) => {
    const active = btn.getAttribute(attr) === activeValue;
    btn.classList.toggle(activeBorder, active);
    btn.classList.toggle('bg-white', active);
    btn.classList.toggle(activeText, active);
    btn.classList.toggle('ring-2', active);
    btn.classList.toggle(activeRing, active);
    btn.classList.toggle('shadow-2xs', active);
    btn.classList.toggle('border-slate-200/90', !active);
    btn.classList.toggle('bg-white/80', !active);
    btn.classList.toggle('text-slate-700', !active);
  });
}

function setNavBgColor(hex) {
  const clean = sanitizeAdminHex(hex);
  const input = document.getElementById('nbg-color');
  const badge = document.getElementById('nbg-color-badge');
  const resetBtn = document.getElementById('nbg-color-reset-btn');
  const picker = document.getElementById('nbg-color-picker');
  if (input) input.value = clean;
  if (badge) badge.textContent = clean ? clean.toUpperCase() : 'Default';
  if (resetBtn) resetBtn.classList.toggle('hidden', !clean);
  if (picker && clean) picker.value = clean;
  toggleSwatchHighlight('[data-nbg-swatch]', 'data-nbg-swatch', clean, 'teal');
  updateNavBgPreview();
}

function setNavIconColor(hex) {
  const clean = sanitizeAdminHex(hex);
  const input = document.getElementById('nbg-icon-color');
  const badge = document.getElementById('nbg-icon-color-badge');
  const resetBtn = document.getElementById('nbg-icon-color-reset-btn');
  const picker = document.getElementById('nbg-icon-color-picker');
  if (input) input.value = clean;
  if (badge) badge.textContent = clean ? clean.toUpperCase() : 'Default';
  if (resetBtn) resetBtn.classList.toggle('hidden', !clean);
  if (picker && clean) picker.value = clean;
  toggleSwatchHighlight('[data-nbg-icon-swatch]', 'data-nbg-icon-swatch', clean, 'indigo');
  updateNavBgPreview();
}

function setNavHoverColor(hex) {
  const clean = sanitizeAdminHex(hex);
  const input = document.getElementById('nbg-hover-color');
  const badge = document.getElementById('nbg-hover-color-badge');
  const resetBtn = document.getElementById('nbg-hover-color-reset-btn');
  const picker = document.getElementById('nbg-hover-color-picker');
  if (input) input.value = clean;
  if (badge) badge.textContent = clean ? clean.toUpperCase() : 'Default';
  if (resetBtn) resetBtn.classList.toggle('hidden', !clean);
  if (picker && clean) picker.value = clean;
  toggleSwatchHighlight('[data-nbg-hover-swatch]', 'data-nbg-hover-swatch', clean, 'rose');
  updateNavBgPreview();
}

function syncNavBgOpacity(val) {
  const clamped = Math.max(1, Math.min(100, Math.round(Number(val) || 1)));
  document.getElementById('nbg-opacity').value = clamped;
  document.getElementById('nbg-opacity-num').value = clamped;
  document.getElementById('nbg-clarity-val').textContent = (100 - clamped) + '%';
  document.getElementById('nbg-preview-pct').textContent = clamped;
  updateNavBgPreview();
}

function updateNavBgPreview() {
  const rawUrl = (document.getElementById('nbg-url').value || '').trim();
  const bgUrl = normalizeClientMediaUrl(rawUrl);
  const bgColor = sanitizeAdminHex(document.getElementById('nbg-color')?.value || '');
  const iconColor = sanitizeAdminHex(document.getElementById('nbg-icon-color')?.value || '');
  const hoverColor = sanitizeAdminHex(document.getElementById('nbg-hover-color')?.value || '');
  const iconAnim = sanitizeAppIconAnim(document.getElementById('nbg-icon-anim')?.value || 'float');
  const activeFont = sanitizeActiveFontColor(document.getElementById('nbg-font-color')?.value || '');
  const activeBg = sanitizeActiveBgColor(document.getElementById('nbg-active-bg')?.value || '');
  const isDark = isDarkAdminHex(bgColor);
  const clamped = Math.max(1, Math.min(100, Math.round(Number(document.getElementById('nbg-opacity').value) || 80)));
  const bgAlpha = ((100 - clamped) / 100).toFixed(2);

  const thumbImg = document.getElementById('nbg-thumb-img');
  const thumbEmpty = document.getElementById('nbg-thumb-empty');
  const liveScreen = document.getElementById('nbg-live-screen');
  const liveWhiteAnimEl = document.getElementById('nbg-live-white-anim');
  const liveBrand = document.getElementById('nbg-live-brand');
  const liveImg = document.getElementById('nbg-live-img');
  const liveIconDot = document.getElementById('nbg-live-icon-dot');
  const liveHoverPill = document.getElementById('nbg-live-hover-pill');
  const clearBtn = document.getElementById('nbg-clear-btn');

  if (liveScreen) {
    if (bgColor) {
      liveScreen.style.backgroundColor = bgColor;
      liveScreen.style.backgroundImage = 'none';
      liveScreen.classList.remove('bg-white');
    } else {
      liveScreen.style.backgroundColor = '';
      liveScreen.style.backgroundImage = '';
      liveScreen.classList.add('bg-white');
    }
    if (liveWhiteAnimEl) {
      liveWhiteAnimEl.classList.toggle('hidden', Boolean(bgColor));
    }
    if (iconColor) {
      liveScreen.setAttribute('data-nav-icon-color', '1');
      liveScreen.style.setProperty('--nav-icon-color', iconColor);
    } else {
      liveScreen.removeAttribute('data-nav-icon-color');
      liveScreen.style.removeProperty('--nav-icon-color');
    }
    if (hoverColor) {
      liveScreen.setAttribute('data-nav-hover-color', '1');
      liveScreen.style.setProperty('--nav-hover-color', hoverColor);
    } else {
      liveScreen.removeAttribute('data-nav-hover-color');
      liveScreen.style.removeProperty('--nav-hover-color');
    }
    liveScreen.setAttribute('data-nav-icon-anim', iconAnim);
    if (!activeFont) {
      liveScreen.removeAttribute('data-nav-active-font');
      liveScreen.style.removeProperty('--nav-active-font-color');
    } else if (activeFont.startsWith('grad-')) {
      liveScreen.setAttribute('data-nav-active-font', activeFont);
      liveScreen.style.removeProperty('--nav-active-font-color');
    } else {
      liveScreen.setAttribute('data-nav-active-font', 'solid');
      liveScreen.style.setProperty('--nav-active-font-color', activeFont);
    }
    if (!activeBg) {
      liveScreen.removeAttribute('data-nav-active-bg');
      liveScreen.removeAttribute('data-nav-active-bg-dark');
      liveScreen.style.removeProperty('--nav-active-bg-color');
    } else if (activeBg.startsWith('grad-')) {
      liveScreen.setAttribute('data-nav-active-bg', activeBg);
      liveScreen.removeAttribute('data-nav-active-bg-dark');
      liveScreen.style.removeProperty('--nav-active-bg-color');
    } else {
      liveScreen.setAttribute('data-nav-active-bg', 'solid');
      liveScreen.setAttribute('data-nav-active-bg-dark', isDarkAdminHex(activeBg) ? '1' : '0');
      liveScreen.style.setProperty('--nav-active-bg-color', activeBg);
    }
    if (isDark) {
      liveScreen.setAttribute('data-nav-dark', '1');
    } else {
      liveScreen.removeAttribute('data-nav-dark');
    }
  }
  if (liveBrand) {
    liveBrand.classList.remove('text-white', 'text-indigo-800');
  }
  document.querySelectorAll('.nbg-live-row').forEach((row) => {
    row.classList.toggle('bg-white/10', isDark);
    row.classList.toggle('text-slate-100', isDark);
    row.classList.toggle('bg-white/75', !isDark);
    row.classList.toggle('text-slate-700', !isDark);
  });
  if (liveIconDot) liveIconDot.style.backgroundColor = iconColor || '#6366f1';
  if (liveHoverPill) liveHoverPill.style.backgroundColor = hoverColor || '#14b8a6';

  if (bgUrl) {
    thumbImg.src = bgUrl;
    thumbImg.style.opacity = bgAlpha;
    thumbImg.classList.remove('hidden');
    thumbEmpty.classList.add('hidden');
    liveImg.src = bgUrl;
    liveImg.style.opacity = bgAlpha;
    liveImg.classList.remove('hidden');
    clearBtn.classList.remove('hidden');
  } else {
    thumbImg.classList.add('hidden');
    thumbEmpty.classList.remove('hidden');
    liveImg.classList.add('hidden');
    clearBtn.classList.add('hidden');
  }
}

/* === KUSTOMISASI NAMA DI ATAS MENU DASHBOARD (nbh-*) === */
const NBH_TEXT_ANIMS = ['aurora', 'rainbow', 'sunset', 'emerald', 'sakura', 'ocean', 'static'];
const NBH_ICON_ANIMS = ['breathe', 'float', 'swing', 'pulse', 'orbit', 'rainbow-float', 'prism-bounce', 'aurora-spin', 'neon-wave', 'none'];
const NBH_SCREEN_ANIMS = ['aurora', 'sheen', 'pulse', 'wave', 'stars', 'solid'];

function sanitizeNbhTextAnim(val) {
  const v = String(val || '').trim().toLowerCase();
  return NBH_TEXT_ANIMS.includes(v) ? v : 'aurora';
}
function sanitizeNbhIconAnim(val) {
  const v = String(val || '').trim().toLowerCase();
  return NBH_ICON_ANIMS.includes(v) ? v : 'breathe';
}
function sanitizeNbhScreenAnim(val) {
  const v = String(val || '').trim().toLowerCase();
  return NBH_SCREEN_ANIMS.includes(v) ? v : 'aurora';
}

function syncNavBrandLiveName(val) {
  const nextName = String(val || '').trim() || 'RuangKelas';
  const prevEl = document.getElementById('nbh-preview-brand-name');
  if (prevEl) prevEl.textContent = nextName;
  const miniEl = document.getElementById('nbg-live-brand');
  if (miniEl) miniEl.textContent = nextName;
}

function applyNbhAttrsToBar(barEl, ribbonEl, cfg) {
  if (!barEl) return;
  const textAnim = sanitizeNbhTextAnim(cfg.textAnim);
  const textColor = sanitizeAdminHex(cfg.textColor || '');
  const iconAnim = sanitizeNbhIconAnim(cfg.iconAnim);
  const screenColor = sanitizeAdminHex(cfg.screenColor || '');
  const screenAnim = sanitizeNbhScreenAnim(cfg.screenAnim);
  const isLight = Boolean(screenColor && !isDarkAdminHex(screenColor));
  barEl.setAttribute('data-nbh-text-anim', textAnim);
  barEl.setAttribute('data-nbh-icon-anim', iconAnim);
  barEl.setAttribute('data-nbh-screen-anim', screenAnim);
  if (screenColor) {
    barEl.setAttribute('data-nbh-custom-screen', '1');
    barEl.style.setProperty('--nbh-screen-color', screenColor);
  } else {
    barEl.removeAttribute('data-nbh-custom-screen');
    barEl.style.removeProperty('--nbh-screen-color');
  }
  if (isLight) {
    barEl.setAttribute('data-nbh-screen-light', '1');
  } else {
    barEl.removeAttribute('data-nbh-screen-light');
  }
  if (textColor) {
    barEl.style.setProperty('--nbh-text-color', textColor);
  } else {
    barEl.style.removeProperty('--nbh-text-color');
  }
  if (ribbonEl) {
    ribbonEl.setAttribute('data-nbh-screen-anim', screenAnim);
  }
}

function setNavBrandTextAnim(mode) {
  const clean = sanitizeNbhTextAnim(mode);
  const input = document.getElementById('nbh-text-anim');
  const lbl = document.getElementById('nbh-text-anim-label');
  const staticPanel = document.getElementById('nbh-static-text-color-panel');
  if (input) input.value = clean;
  if (staticPanel) staticPanel.classList.toggle('hidden', clean !== 'static');
  document.querySelectorAll('[data-nbh-text-opt]').forEach((btn) => {
    const active = btn.getAttribute('data-nbh-text-opt') === clean;
    btn.classList.toggle('border-slate-900', active);
    btn.classList.toggle('bg-slate-900', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('border-slate-200', !active);
    btn.classList.toggle('bg-white', !active);
    btn.classList.toggle('text-slate-700', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
    if (active && lbl) lbl.textContent = btn.getAttribute('data-nbh-text-label') || 'Aurora';
  });
  updateNavBrandPreview();
}

function setNavBrandTextColor(hex) {
  const clean = sanitizeAdminHex(hex);
  const input = document.getElementById('nbh-text-color');
  const lbl = document.getElementById('nbh-text-color-label');
  const picker = document.getElementById('nbh-text-color-picker');
  if (input) input.value = clean;
  if (lbl) lbl.textContent = clean ? clean.toUpperCase() : 'Otomatis';
  if (picker && clean) picker.value = clean;
  document.querySelectorAll('[data-nbh-text-color-swatch]').forEach((btn) => {
    const active = btn.getAttribute('data-nbh-text-color-swatch') === clean;
    btn.classList.toggle('border-slate-900', active);
    btn.classList.toggle('bg-slate-100', active);
    btn.classList.toggle('text-slate-900', active);
    btn.classList.toggle('border-slate-200', !active);
    btn.classList.toggle('bg-white', !active);
    btn.classList.toggle('text-slate-700', !active);
  });
  updateNavBrandPreview();
}

function setNavBrandIconAnim(mode) {
  const clean = sanitizeNbhIconAnim(mode);
  const input = document.getElementById('nbh-icon-anim');
  const lbl = document.getElementById('nbh-icon-anim-label');
  if (input) input.value = clean;
  document.querySelectorAll('[data-nbh-icon-opt]').forEach((btn) => {
    const active = btn.getAttribute('data-nbh-icon-opt') === clean;
    btn.classList.toggle('border-slate-900', active);
    btn.classList.toggle('bg-slate-900', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('border-slate-200', !active);
    btn.classList.toggle('bg-white', !active);
    btn.classList.toggle('text-slate-700', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
    const box = btn.querySelector('.nbh-icon-preview-box');
    if (box) {
      box.classList.toggle('bg-white/15', active);
      box.classList.toggle('text-sky-200', active);
      box.classList.toggle('bg-slate-100', !active);
      box.classList.toggle('text-slate-700', !active);
    }
    if (active && lbl) lbl.textContent = btn.getAttribute('data-nbh-icon-label') || 'Bernapas';
  });
  updateNavBrandPreview();
}

function setNavBrandScreenColor(hex) {
  const clean = sanitizeAdminHex(hex);
  const input = document.getElementById('nbh-screen-color');
  const lbl = document.getElementById('nbh-screen-color-label');
  const resetBtn = document.getElementById('nbh-screen-color-reset-btn');
  const picker = document.getElementById('nbh-screen-color-picker');
  if (input) input.value = clean;
  if (lbl) lbl.textContent = clean ? clean.toUpperCase() : 'Default';
  if (resetBtn) resetBtn.classList.toggle('hidden', !clean);
  if (picker && clean) picker.value = clean;
  document.querySelectorAll('[data-nbh-screen-color-swatch]').forEach((btn) => {
    const active = btn.getAttribute('data-nbh-screen-color-swatch') === clean;
    btn.classList.toggle('border-slate-900', active);
    btn.classList.toggle('bg-slate-100', active);
    btn.classList.toggle('text-slate-900', active);
    btn.classList.toggle('border-slate-200', !active);
    btn.classList.toggle('bg-white', !active);
    btn.classList.toggle('text-slate-700', !active);
  });
  updateNavBrandPreview();
}

function setNavBrandScreenAnim(mode) {
  const clean = sanitizeNbhScreenAnim(mode);
  const input = document.getElementById('nbh-screen-anim');
  if (input) input.value = clean;
  document.querySelectorAll('[data-nbh-screen-anim-opt]').forEach((btn) => {
    const active = btn.getAttribute('data-nbh-screen-anim-opt') === clean;
    btn.classList.toggle('border-slate-900', active);
    btn.classList.toggle('bg-slate-900', active);
    btn.classList.toggle('text-white', active);
    btn.classList.toggle('border-slate-200', !active);
    btn.classList.toggle('bg-white', !active);
    btn.classList.toggle('text-slate-700', !active);
    btn.classList.toggle('hover:bg-slate-50', !active);
  });
  updateNavBrandPreview();
}

function updateNavBrandPreview() {
  const cfg = {
    textAnim: document.getElementById('nbh-text-anim')?.value || 'aurora',
    textColor: document.getElementById('nbh-text-color')?.value || '',
    iconAnim: document.getElementById('nbh-icon-anim')?.value || 'breathe',
    screenColor: document.getElementById('nbh-screen-color')?.value || '',
    screenAnim: document.getElementById('nbh-screen-anim')?.value || 'aurora',
  };
  applyNbhAttrsToBar(document.getElementById('nbh-preview-bar'), document.getElementById('nbh-preview-ribbon'), cfg);
  applyNbhAttrsToBar(document.getElementById('nbg-live-brand-bar'), null, cfg);
}

function applySavedNavBrandToShell(cfg) {
  applyNbhAttrsToBar(
    document.getElementById('sksd-sidebar-brand-bar'),
    document.getElementById('sksd-sidebar-brand-ribbon'),
    cfg
  );
}

function resetNavBrandSettings(showNotice) {
  setNavBrandTextAnim('aurora');
  setNavBrandTextColor('');
  setNavBrandIconAnim('breathe');
  setNavBrandScreenColor('');
  setNavBrandScreenAnim('aurora');
  if (showNotice) {
    const nEl = document.getElementById('nbg-notice');
    const ntEl = document.getElementById('nbg-notice-text');
    if (nEl && ntEl) {
      ntEl.textContent = 'Pratinjau header dikembalikan ke default. Klik "Simpan Gambar Menu Navigasi" untuk menerapkan.';
      nEl.classList.remove('hidden');
    }
  }
}

function applySavedNavBgToShell(savedUrl, savedOpacity, savedColor, savedIconColor, savedHoverColor, savedIconAnim, savedActiveFont, savedActiveBg, savedWhiteAnim) {
  const sidebar = document.getElementById('app-sidebar');
  const sidebarAnim = document.getElementById('sksd-sidebar-bg-anim');
  const sidebarImg = document.getElementById('sksd-sidebar-bg-img');
  const sidebarIcons = document.getElementById('sksd-sidebar-bg-icons');
  const cleanBgColor = sanitizeAdminHex(savedColor || '');
  const cleanWhiteAnim = sanitizeWhiteScreenAnim(savedWhiteAnim || 'aurora');
  const cleanIconColor = sanitizeAdminHex(savedIconColor || '');
  const cleanHoverColor = sanitizeAdminHex(savedHoverColor || '');
  const cleanAnim = sanitizeAppIconAnim(savedIconAnim || 'float');
  const cleanFont = sanitizeActiveFontColor(savedActiveFont || '');
  const cleanActiveBg = sanitizeActiveBgColor(savedActiveBg || '');
  if (sidebar) {
    if (cleanBgColor) {
      sidebar.style.backgroundColor = cleanBgColor;
      sidebar.style.backgroundImage = 'none';
      sidebar.classList.remove('bg-white');
    } else {
      sidebar.style.backgroundColor = '';
      sidebar.style.backgroundImage = '';
      sidebar.classList.add('bg-white');
    }
    if (sidebarAnim) {
      sidebarAnim.setAttribute('data-nfc-screen', cleanWhiteAnim);
      sidebarAnim.classList.toggle('hidden', Boolean(cleanBgColor));
    }
    if (cleanIconColor) {
      sidebar.setAttribute('data-nav-icon-color', '1');
      sidebar.style.setProperty('--nav-icon-color', cleanIconColor);
    } else {
      sidebar.removeAttribute('data-nav-icon-color');
      sidebar.style.removeProperty('--nav-icon-color');
    }
    if (cleanHoverColor) {
      sidebar.setAttribute('data-nav-hover-color', '1');
      sidebar.style.setProperty('--nav-hover-color', cleanHoverColor);
    } else {
      sidebar.removeAttribute('data-nav-hover-color');
      sidebar.style.removeProperty('--nav-hover-color');
    }
    sidebar.setAttribute('data-nav-icon-anim', cleanAnim);
    if (!cleanFont) {
      sidebar.removeAttribute('data-nav-active-font');
      sidebar.style.removeProperty('--nav-active-font-color');
    } else if (cleanFont.startsWith('grad-')) {
      sidebar.setAttribute('data-nav-active-font', cleanFont);
      sidebar.style.removeProperty('--nav-active-font-color');
    } else {
      sidebar.setAttribute('data-nav-active-font', 'solid');
      sidebar.style.setProperty('--nav-active-font-color', cleanFont);
    }
    if (!cleanActiveBg) {
      sidebar.removeAttribute('data-nav-active-bg');
      sidebar.removeAttribute('data-nav-active-bg-dark');
      sidebar.style.removeProperty('--nav-active-bg-color');
    } else if (cleanActiveBg.startsWith('grad-')) {
      sidebar.setAttribute('data-nav-active-bg', cleanActiveBg);
      sidebar.removeAttribute('data-nav-active-bg-dark');
      sidebar.style.removeProperty('--nav-active-bg-color');
    } else {
      sidebar.setAttribute('data-nav-active-bg', 'solid');
      sidebar.setAttribute('data-nav-active-bg-dark', isDarkAdminHex(cleanActiveBg) ? '1' : '0');
      sidebar.style.setProperty('--nav-active-bg-color', cleanActiveBg);
    }
    if (isDarkAdminHex(cleanBgColor)) {
      sidebar.setAttribute('data-nav-dark', '1');
    } else {
      sidebar.removeAttribute('data-nav-dark');
    }
  }
  if (sidebarIcons) {
    sidebarIcons.classList.toggle('hidden', cleanAnim === 'none');
    sidebarIcons.setAttribute('data-icon-anim', cleanAnim);
    sidebarIcons.querySelectorAll('.sksd-bg-anim-icon').forEach((el) => {
      APP_ICON_ANIM_CLASSES.forEach((c) => el.classList.remove(c));
      if (cleanAnim !== 'none') el.classList.add('app-icon-anim-' + cleanAnim);
    });
  }
  if (!sidebarImg) return;
  const clamped = Math.max(1, Math.min(100, Math.round(Number(savedOpacity) || 80)));
  const alpha = ((100 - clamped) / 100).toFixed(2);
  const cleanUrl = normalizeClientMediaUrl(savedUrl || '');
  if (cleanUrl) {
    sidebarImg.src = cleanUrl;
    sidebarImg.style.opacity = alpha;
    sidebarImg.classList.remove('hidden');
  } else {
    sidebarImg.classList.add('hidden');
  }
}

function useSchoolPhotoForNavBg() {
  document.getElementById('nbg-url').value = DEFAULT_LOGIN_SETTINGS.backgroundUrl || '';
  updateNavBgPreview();
}

function clearNavBgImage() {
  document.getElementById('nbg-url').value = '';
  updateNavBgPreview();
}

function resetNavBgSettings() {
  document.getElementById('nbg-url').value = '';
  setNavBgColor('');
  setNavWhiteScreenAnim('aurora');
  setNavIconColor('');
  setNavHoverColor('');
  setNavIconAnim('float');
  setNavActiveFontColor('');
  setNavActiveBgColor('');
  resetNavBrandSettings(false);
  syncNavBgOpacity(80);
  document.getElementById('nbg-error')?.classList.add('hidden');
  const nEl = document.getElementById('nbg-notice');
  const ntEl = document.getElementById('nbg-notice-text');
  if (nEl && ntEl) {
    ntEl.textContent = 'Pratinjau dikembalikan ke setingan default. Klik "Simpan Gambar Menu Navigasi" untuk menerapkan.';
    nEl.classList.remove('hidden');
  }
}

async function uploadNavBgImg(ev) {
  const file = ev.target.files?.[0];
  ev.target.value = '';
  if (!file) return;
  const errEl = document.getElementById('nbg-error');
  if (errEl) errEl.classList.add('hidden');
  try {
    document.getElementById('nbg-url').value = await SKSD.readAndResizeImage(file, { maxWidth: 800, maxHeight: 1600, preserveAlpha: false });
    updateNavBgPreview();
  } catch (err) {
    if (errEl) {
      errEl.textContent = err.message || 'Gagal membaca berkas gambar.';
      errEl.classList.remove('hidden');
    }
    SKSD.toast(err.message || 'Gagal membaca berkas gambar.', 'error');
  }
}

document.getElementById('nav-bg-settings-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const nEl = document.getElementById('nbg-notice');
  const ntEl = document.getElementById('nbg-notice-text');
  const eEl = document.getElementById('nbg-error');
  const btn = document.getElementById('nbg-submit-btn');
  const lbl = document.getElementById('nbg-submit-label');
  nEl?.classList.add('hidden');
  eEl?.classList.add('hidden');
  btn.disabled = true;
  lbl.textContent = 'Menyimpan...';

  try {
    const saved = await SKSD.post('login_settings_save', {
      navBackgroundUrl: document.getElementById('nbg-url').value,
      navBackgroundOpacity: Number(document.getElementById('nbg-opacity').value) || 80,
      navBackgroundColor: document.getElementById('nbg-color')?.value || '',
      navWhiteScreenAnim: document.getElementById('nbg-white-anim')?.value || 'aurora',
      navIconColor: document.getElementById('nbg-icon-color')?.value || '',
      navHoverColor: document.getElementById('nbg-hover-color')?.value || '',
      appIconAnimation: document.getElementById('nbg-icon-anim')?.value || 'float',
      navActiveFontColor: document.getElementById('nbg-font-color')?.value || '',
      navActiveBgColor: document.getElementById('nbg-active-bg')?.value || '',
      navBrandTextAnim: document.getElementById('nbh-text-anim')?.value || 'aurora',
      navBrandTextColor: document.getElementById('nbh-text-color')?.value || '',
      navBrandIconAnim: document.getElementById('nbh-icon-anim')?.value || 'breathe',
      navBrandScreenColor: document.getElementById('nbh-screen-color')?.value || '',
      navBrandScreenAnim: document.getElementById('nbh-screen-anim')?.value || 'aurora',
    });
    document.getElementById('nbg-url').value = saved.navBackgroundUrl || '';
    setNavBgColor(saved.navBackgroundColor || '');
    setNavWhiteScreenAnim(saved.navWhiteScreenAnim || 'aurora');
    setNavIconColor(saved.navIconColor || '');
    setNavHoverColor(saved.navHoverColor || '');
    setNavIconAnim(saved.appIconAnimation || 'float');
    setNavActiveFontColor(saved.navActiveFontColor || '');
    setNavActiveBgColor(saved.navActiveBgColor || '');
    setNavBrandTextAnim(saved.navBrandTextAnim || 'aurora');
    setNavBrandTextColor(saved.navBrandTextColor || '');
    setNavBrandIconAnim(saved.navBrandIconAnim || 'breathe');
    setNavBrandScreenColor(saved.navBrandScreenColor || '');
    setNavBrandScreenAnim(saved.navBrandScreenAnim || 'aurora');
    syncNavBgOpacity(saved.navBackgroundOpacity || 80);
    applySavedNavBgToShell(
      saved.navBackgroundUrl || '',
      saved.navBackgroundOpacity || 80,
      saved.navBackgroundColor || '',
      saved.navIconColor || '',
      saved.navHoverColor || '',
      saved.appIconAnimation || 'float',
      saved.navActiveFontColor || '',
      saved.navActiveBgColor || '',
      saved.navWhiteScreenAnim || 'aurora'
    );
    applySavedNavBrandToShell({
      textAnim: saved.navBrandTextAnim || 'aurora',
      textColor: saved.navBrandTextColor || '',
      iconAnim: saved.navBrandIconAnim || 'breathe',
      screenColor: saved.navBrandScreenColor || '',
      screenAnim: saved.navBrandScreenAnim || 'aurora',
    });
    const okMsg = 'Pengaturan menu navigasi & tampilan Nama di Atas Menu Dashboard berhasil disimpan.';
    if (nEl && ntEl) {
      ntEl.textContent = okMsg;
      nEl.classList.remove('hidden');
    }
    SKSD.toast(okMsg, 'success');
  } catch (err) {
    const errMsg = err.message || 'Gagal menyimpan pengaturan menu navigasi.';
    if (eEl) {
      eEl.textContent = errMsg;
      eEl.classList.remove('hidden');
    }
    SKSD.toast(errMsg, 'error');
  } finally {
    btn.disabled = false;
    lbl.textContent = 'Simpan Gambar Menu Navigasi';
  }
});

/* === BAGIAN 3: AKUN PORTAL PESERTA DIDIK === */
function togglePortalModules(checked) {
  document.querySelectorAll('.pf-mod-cb').forEach((cb) => {
    if (cb.value === 'dashboard') {
      cb.checked = true;
    } else {
      cb.checked = checked;
      syncCheckboxLabelHighlight(cb, 'teal');
    }
  });
  refreshModuleCounters('pf');
}

function filterPortalStudentOptions(selectedStuId = '') {
  const cid = document.getElementById('pf-class').value;
  const stuSel = document.getElementById('pf-student');
  const filtered = PORTAL_STUDENTS.filter((s) => !cid || s.classId === cid);
  stuSel.innerHTML = '<option value="">Semua Siswa (Akun Bersama)</option>' +
    filtered.map((s) => `<option value="${escAdminHtml(s.id)}">${escAdminHtml(s.name)} (${escAdminHtml(s.nis)})</option>`).join('');
  stuSel.value = (selectedStuId && filtered.some((s) => s.id === selectedStuId)) ? selectedStuId : '';
}

function handlePortalClassChange() {
  const cid = document.getElementById('pf-class').value;
  const id = document.getElementById('pf-id').value;
  filterPortalStudentOptions('');
  if (!id) {
    const cls = PORTAL_CLASSES.find((c) => c.id === cid);
    if (cls) {
      document.getElementById('pf-name').value = `Portal Peserta Didik · ${cls.name}`;
      const slug = cls.name.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
      document.getElementById('pf-username').value = `siswa_${slug}`;
    } else {
      document.getElementById('pf-name').value = 'Portal Peserta Didik';
      document.getElementById('pf-username').value = 'siswa';
    }
  }
}

function handlePortalStudentChange() {
  const sid = document.getElementById('pf-student').value;
  const stu = PORTAL_STUDENTS.find((s) => s.id === sid);
  if (stu) {
    document.getElementById('pf-class').value = stu.classId;
    document.getElementById('pf-username').value = stu.nis;
    document.getElementById('pf-name').value = stu.name;
  }
}

function highlightEditingPortalRow(editingId) {
  document.querySelectorAll('.portal-user-row').forEach((tr) => {
    const isEditing = editingId && tr.getAttribute('data-portal-row') === editingId;
    tr.classList.toggle('bg-teal-50/70', !!isEditing);
  });
}

function openPortalForm(item = null) {
  const form = document.getElementById('portal-user-form');
  document.getElementById('portal-form-error')?.classList.add('hidden');
  document.getElementById('portal-notice')?.classList.add('hidden');

  const editingId = item ? item.id : '';
  document.getElementById('pf-id').value = editingId;
  document.getElementById('pf-username').value = item ? item.username : 'siswa';
  document.getElementById('pf-password').value = item ? (item.password || '123456') : '123456';
  document.getElementById('pf-name').value = item ? item.name : 'Portal Peserta Didik';
  document.getElementById('pf-class').value = item ? (item.classId || '') : '';
  document.getElementById('pf-lock-login').checked = item ? !!item.lockLoginSelection : true;
  filterPortalStudentOptions(item ? (item.studentId || '') : '');
  highlightEditingPortalRow(editingId);

  document.getElementById('portal-form-title').textContent = item
    ? `Edit Akun Portal: ${item.username || item.name}`
    : 'Tambah Akun Portal Peserta Didik';
  document.getElementById('pf-submit-btn').textContent = item ? 'Simpan Perubahan' : 'Simpan Akun Portal';

  const normalized = normalizeModuleSelection(item ? item.allowedMenus : null, 'siswa');
  const allowed = normalized.length > 0 ? normalized : ['dashboard'];

  document.querySelectorAll('.pf-mod-cb').forEach((cb) => {
    cb.checked = cb.value === 'dashboard' || allowed.includes(cb.value);
    syncCheckboxLabelHighlight(cb, 'teal');
  });
  refreshModuleCounters('pf');

  form.classList.remove('hidden');
  form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function closePortalForm() {
  document.getElementById('portal-user-form')?.classList.add('hidden');
  document.getElementById('pf-id').value = '';
  highlightEditingPortalRow('');
}

document.getElementById('portal-user-form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const id = document.getElementById('pf-id').value;
  const errEl = document.getElementById('portal-form-error');
  const btn = document.getElementById('pf-submit-btn');
  const cleanPortalPassword = (document.getElementById('pf-password')?.value || '').trim();

  if (!cleanPortalPassword) {
    const msg = 'Sandi / Password akun Portal Peserta Didik wajib diisi.';
    errEl.textContent = msg;
    errEl.classList.remove('hidden');
    SKSD.toast(msg, 'warning');
    return;
  }

  const rawPortalMenus = Array.from(document.querySelectorAll('.pf-mod-cb:checked')).map((cb) => cb.value);
  const allowedMenus = normalizeModuleSelection(rawPortalMenus.length > 0 ? rawPortalMenus : ['dashboard'], 'siswa');

  if (allowedMenus.length === 0) {
    const msg = 'Pilih minimal satu modul yang diizinkan untuk Portal Peserta Didik.';
    errEl.textContent = msg;
    errEl.classList.remove('hidden');
    SKSD.toast(msg, 'warning');
    return;
  }

  errEl.classList.add('hidden');
  btn.disabled = true;
  btn.textContent = 'Menyimpan...';

  try {
    await SKSD.post(id ? 'users_update' : 'users_create', {
      id,
      username: document.getElementById('pf-username').value.trim(),
      name: document.getElementById('pf-name').value.trim(),
      role: 'siswa',
      password: cleanPortalPassword,
      classId: document.getElementById('pf-class').value || null,
      studentId: document.getElementById('pf-student').value || null,
      lockLoginSelection: !!document.getElementById('pf-lock-login').checked,
      allowedMenus,
    });
    SKSD.toast(id ? 'Akun Portal Peserta Didik diperbarui.' : 'Akun Portal Peserta Didik ditambahkan.', 'success');
    SKSD.reloadWithMenu('users-admin');
  } catch (err) {
    errEl.textContent = err.message || 'Gagal menyimpan akun portal peserta didik.';
    errEl.classList.remove('hidden');
    btn.disabled = false;
    btn.textContent = id ? 'Simpan Perubahan' : 'Simpan Akun Portal';
  }
});

/* === HAPUS AKUN (INLINE KONFIRMASI TANPA NATIVE CONFIRM) === */
function toggleDeleteUserConfirm(group, id, showConfirm) {
  const act = document.getElementById(`${group}-actions-${id}`);
  const conf = document.getElementById(`${group}-confirm-${id}`);
  if (act) act.classList.toggle('hidden', showConfirm);
  if (conf) conf.classList.toggle('hidden', !showConfirm);
}

async function confirmDeleteUser(group, id, btn) {
  if (btn) {
    btn.disabled = true;
    btn.textContent = 'Hapus...';
  }
  const errEl = document.getElementById(group === 'staff' ? 'staff-list-error' : 'portal-list-error');
  if (errEl) errEl.classList.add('hidden');
  try {
    await SKSD.post('users_delete', { id });
    SKSD.toast('Akun pengguna berhasil dihapus dan diarsipkan ke Recycle Bin.', 'success');
    SKSD.reloadWithMenu('users-admin');
  } catch (err) {
    const msg = err.message || 'Gagal menghapus akun pengguna.';
    if (errEl) {
      errEl.textContent = msg;
      errEl.classList.remove('hidden');
    }
    SKSD.toast(msg, 'error');
    if (btn) {
      btn.disabled = false;
      btn.textContent = 'Ya, Hapus';
    }
  }
}

/* === MODAL GALERI FOLDER TERSIMPAN (GOOGLE DRIVE) === */
let activeMediaTarget = null;
let mediaGalleryItems = [];

function showMediaModalError(msg) {
  const errEl = document.getElementById('media-modal-error');
  if (!errEl) return;
  if (msg) {
    errEl.textContent = msg;
    errEl.classList.remove('hidden');
  } else {
    errEl.classList.add('hidden');
  }
}

function showMediaModalNotice(msg) {
  const noticeEl = document.getElementById('media-modal-notice');
  if (!noticeEl) return;
  if (msg) {
    noticeEl.textContent = msg;
    noticeEl.classList.remove('hidden');
  } else {
    noticeEl.classList.add('hidden');
  }
}

function applyMediaUrlToTarget(target, url) {
  const cleanUrl = normalizeClientMediaUrl(url);
  if (target === 'websiteLogo') {
    const el = document.getElementById('ls-website-logo');
    if (el) el.value = cleanUrl;
    updateLoginPreview();
  } else if (target === 'logo') {
    document.getElementById('ls-logo').value = cleanUrl;
    updateLoginPreview();
  } else if (target === 'background') {
    document.getElementById('ls-bg').value = cleanUrl;
    updateLoginPreview();
  } else if (target === 'appBackground') {
    document.getElementById('abg-url').value = cleanUrl;
    updateAppBgPreview();
  } else if (target === 'navBackground') {
    document.getElementById('nbg-url').value = cleanUrl;
    updateNavBgPreview();
  }
}

function renderMediaLibraryGrid() {
  const statusEl = document.getElementById('media-modal-status');
  const gridEl = document.getElementById('media-modal-grid');
  if (!statusEl || !gridEl) return;

  if (!Array.isArray(mediaGalleryItems) || mediaGalleryItems.length === 0) {
    gridEl.innerHTML = '';
    gridEl.classList.add('hidden');
    statusEl.textContent = 'Belum ada file gambar terbaca di folder Google Drive ini.';
    statusEl.classList.remove('hidden');
    return;
  }

  statusEl.classList.add('hidden');
  gridEl.classList.remove('hidden');
  gridEl.innerHTML = mediaGalleryItems.map((item, idx) => {
    const imgUrl = escAdminHtml(normalizeClientMediaUrl(item.url));
    const fname = escAdminHtml(item.filename);
    const kb = (Number(item.sizeBytes || 0) / 1024).toFixed(1);
    const usedTitle = escAdminHtml(Array.isArray(item.usedBy) ? item.usedBy.join(', ') : '');
    const statusBadge = item.isInUse
      ? `<span class="text-indigo-600 font-semibold" title="${usedTitle}">Digunakan</span>`
      : `<span class="text-emerald-600 font-semibold">Tersedia</span>`;
    const delBtn = !item.isInUse
      ? `<button type="button" onclick="event.stopPropagation(); deleteMediaLibraryItem(${idx})" title="Hapus file" class="p-1 text-rose-600 hover:bg-rose-50 rounded cursor-pointer"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>`
      : '';
    return `
      <div class="group relative rounded-lg border border-slate-200 bg-slate-50/70 p-2 flex flex-col gap-1.5 hover:border-indigo-400 hover:shadow-sm transition-all cursor-pointer" onclick="selectMediaLibraryItem(${idx})">
        <div class="h-24 rounded bg-white border border-slate-200 overflow-hidden flex items-center justify-center p-1">
          <img src="${imgUrl}" alt="${fname}" class="max-h-full max-w-full object-contain group-hover:scale-105 transition-transform">
        </div>
        <div class="min-w-0 space-y-0.5">
          <span class="text-[11px] font-bold text-slate-900 truncate block" title="${fname}">${fname}</span>
          <div class="flex items-center justify-between text-[10px] text-slate-500 tabular-nums">
            <span>${kb} KB</span>
            ${statusBadge}
          </div>
        </div>
        <div class="flex items-center gap-1 pt-1 border-t border-slate-200/80">
          <button type="button" onclick="event.stopPropagation(); selectMediaLibraryItem(${idx})" class="flex-1 px-2 py-1 text-[11px] font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded text-center cursor-pointer">
            Pilih
          </button>
          ${delBtn}
        </div>
      </div>
    `;
  }).join('');

  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
}

async function loadMediaLibraryItems() {
  const statusEl = document.getElementById('media-modal-status');
  const gridEl = document.getElementById('media-modal-grid');
  if (statusEl) {
    statusEl.textContent = 'Memuat galeri dari Google Drive...';
    statusEl.classList.remove('hidden');
  }
  if (gridEl) gridEl.classList.add('hidden');
  showMediaModalError('');
  showMediaModalNotice('');

  try {
    let res;
    try {
      res = await SKSD.get('media_list', { _t: String(Date.now()) });
    } catch (getErr) {
      const msg = String((getErr && getErr.message) || '');
      if (/metode http|405|method not allowed/i.test(msg)) {
        res = await SKSD.post('media_list', {});
      } else {
        throw getErr;
      }
    }
    if (res && res.driveFolderId) {
      const f1 = document.getElementById('media-drive-folder-label');
      const f2 = document.getElementById('media-drive-upload-folder-label');
      const lnk = document.getElementById('media-drive-open-link');
      if (f1) f1.textContent = res.driveFolderId;
      if (f2) f2.textContent = res.driveFolderId;
      if (lnk) lnk.href = 'https://drive.google.com/drive/folders/' + encodeURIComponent(res.driveFolderId);
    }
    if (res && res.message) {
      showMediaModalNotice(res.message);
    }
    mediaGalleryItems = Array.isArray(res.items) ? res.items : [];
    renderMediaLibraryGrid();
  } catch (err) {
    if (statusEl) statusEl.classList.add('hidden');
    showMediaModalError(err.message || 'Gagal memuat folder Google Drive tersimpan.');
  }
}

function openMediaModal(target) {
  activeMediaTarget = target;
  const modal = document.getElementById('media-library-modal');
  if (modal) modal.classList.remove('hidden');
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
  loadMediaLibraryItems();
}

function closeMediaModal() {
  const modal = document.getElementById('media-library-modal');
  if (modal) modal.classList.add('hidden');
  activeMediaTarget = null;
}

function selectMediaLibraryItem(idx) {
  const item = mediaGalleryItems[idx];
  if (!item) return;
  applyMediaUrlToTarget(activeMediaTarget, item.url);
  closeMediaModal();
}

async function deleteMediaLibraryItem(idx) {
  const item = mediaGalleryItems[idx];
  if (!item || (!item.fileId && !item.filename)) return;
  showMediaModalError('');
  try {
    await SKSD.post('media_delete', { fileId: item.fileId || '', filename: item.filename || '' });
    await loadMediaLibraryItems();
    SKSD.toast('File gambar berhasil dihapus dari Google Drive.', 'success');
  } catch (err) {
    showMediaModalError(err.message || 'Gagal menghapus file gambar dari Google Drive.');
  }
}

async function handleMediaModalUpload(ev) {
  const file = ev.target.files && ev.target.files[0];
  ev.target.value = '';
  if (!file) return;
  showMediaModalError('');
  try {
    const isLogo = activeMediaTarget === 'logo' || activeMediaTarget === 'websiteLogo';
    const resized = await SKSD.readAndResizeImage(file, {
      maxWidth: activeMediaTarget === 'websiteLogo' ? 256 : (isLogo ? 420 : 1600),
      maxHeight: activeMediaTarget === 'websiteLogo' ? 256 : (isLogo ? 420 : 1000),
      preserveAlpha: isLogo,
    });
    const uploaded = await SKSD.post('media_upload', {
      filename: file.name,
      dataUrl: resized,
      category: isLogo ? 'logo' : 'background',
    });
    if (uploaded && uploaded.item && uploaded.item.url) {
      applyMediaUrlToTarget(activeMediaTarget, uploaded.item.url);
    }
    closeMediaModal();
    SKSD.toast('Gambar baru berhasil diunggah ke folder Google Drive.', 'success');
  } catch (err) {
    showMediaModalError(err.message || 'Gagal mengunggah file gambar ke Google Drive.');
  }
}
</script>
