<?php
declare(strict_types=1);

/**
 * Modul: Pengumuman & Running Text (Tampilan Berwarna & Sinkron dengan cbt2-store.json)
 * File: views/cbt2/pengumuman.php
 */

$cbt2ResolveUserNumericId = static function (array $db, array $sessionUser, bool $isAdmin, bool $isStudent): int {
    $uname = strtolower(trim((string)($sessionUser['username'] ?? '')));
    if ($uname !== '') {
        foreach (($db['users'] ?? []) as $u) {
            if (strtolower(trim((string)($u['username'] ?? ''))) === $uname) {
                return (int)($u['id'] ?? 1);
            }
        }
    }
    if (isset($sessionUser['id']) && is_numeric($sessionUser['id'])) {
        return (int)$sessionUser['id'];
    }
    return $isAdmin ? 1 : ($isStudent ? 3 : 2);
};

$cbt2NormalizeKepada = static function (?string $raw): string {
    $val = strtolower(trim((string)($raw ?? '')));
    if (strpos($val, 'guru') !== false) {
        return 'guru';
    }
    if (strpos($val, 'siswa') !== false || strpos($val, 'peserta') !== false) {
        return 'siswa';
    }
    return 'all';
};

$cbt2AudienceTheme = static function (string $key): array {
    if ($key === 'guru') {
        return [
            'key' => 'guru',
            'label' => 'Khusus Guru & Pengawas',
            'rail' => 'bg-gradient-to-b from-teal-500 via-emerald-500 to-cyan-500',
            'avatarBg' => 'from-teal-600 via-emerald-500 to-cyan-600',
            'cardBorder' => 'border-teal-200/80 hover:border-teal-300',
            'metaAccent' => 'text-teal-700',
            'softBg' => 'bg-teal-50/55',
        ];
    }
    if ($key === 'siswa') {
        return [
            'key' => 'siswa',
            'label' => 'Khusus Peserta Didik',
            'rail' => 'bg-gradient-to-b from-rose-500 via-pink-500 to-amber-400',
            'avatarBg' => 'from-rose-500 via-pink-500 to-orange-400',
            'cardBorder' => 'border-rose-200/80 hover:border-rose-300',
            'metaAccent' => 'text-rose-700',
            'softBg' => 'bg-rose-50/55',
        ];
    }
    return [
        'key' => 'all',
        'label' => 'Semua Pengguna (Guru & Siswa)',
        'rail' => 'bg-gradient-to-b from-violet-500 via-purple-500 to-fuchsia-500',
        'avatarBg' => 'from-violet-600 via-purple-500 to-indigo-600',
        'cardBorder' => 'border-violet-200/80 hover:border-violet-300',
        'metaAccent' => 'text-violet-700',
        'softBg' => 'bg-violet-50/50',
    ];
};

$cbt2ActorId = $cbt2ResolveUserNumericId($cbt2Db, $user, $cbt2IsAdmin, $cbt2IsStudent);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'add_post' && $cbt2IsStaff) {
        $text = trim((string)($_POST['text'] ?? ''));
        $kepada = $cbt2NormalizeKepada((string)($_POST['kepada'] ?? 'all'));
        if ($text !== '') {
            $posts = is_array($cbt2Db['post'] ?? null) ? $cbt2Db['post'] : [];
            $ts = date('Y-m-d H:i:s');
            array_unshift($posts, [
                'id_post' => cbt2NextId($posts, 'id_post'),
                'dari' => $cbt2ActorId,
                'dari_group' => $cbt2IsAdmin ? 1 : 2,
                'kepada' => $kepada,
                'text' => $text,
                'tanggal' => $ts,
                'updated' => $ts,
            ]);
            $cbt2Db['post'] = $posts;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Pengumuman baru berhasil dipublikasikan.';
        } else {
            $cbt2FlashMsg = 'Isi pengumuman tidak boleh kosong.';
            $cbt2FlashType = 'error';
        }
    } elseif ($action === 'edit_post' && $cbt2IsStaff) {
        $idPost = (int)($_POST['id_post'] ?? 0);
        $text = trim((string)($_POST['text'] ?? ''));
        $kepada = $cbt2NormalizeKepada((string)($_POST['kepada'] ?? 'all'));
        if ($text !== '' && $idPost > 0) {
            $posts = is_array($cbt2Db['post'] ?? null) ? $cbt2Db['post'] : [];
            foreach ($posts as &$pItem) {
                if ((int)($pItem['id_post'] ?? 0) === $idPost) {
                    $pItem['text'] = $text;
                    $pItem['kepada'] = $kepada;
                    $pItem['updated'] = date('Y-m-d H:i:s');
                }
            }
            unset($pItem);
            $cbt2Db['post'] = $posts;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Perubahan pengumuman berhasil disimpan.';
        } else {
            $cbt2FlashMsg = 'Isi pengumuman tidak boleh kosong.';
            $cbt2FlashType = 'error';
        }
    } elseif (in_array($action, ['delete_post'], true) && !($cbt2IsAdmin ?? false)) { // ADMIN_ONLY_DELETE_GUARD
        $cbt2FlashType = 'error';
        $cbt2FlashMsg = 'Akses ditolak. Fungsi hapus terkunci dan hanya dapat dilakukan oleh akun Administrator.';
    } elseif ($action === 'delete_post') {
        $idPost = (int)($_POST['id_post'] ?? 0);
        $removedPost = array_values(array_filter(
            $cbt2Db['post'] ?? [],
            static fn(array $p): bool => (int)($p['id_post'] ?? 0) === $idPost
        ));
        $removedComments = array_values(array_filter(
            $cbt2Db['post_comments'] ?? [],
            static fn(array $c): bool => (int)($c['id_post'] ?? 0) === $idPost
        ));
        if (count($removedPost) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Pengumuman',
                mb_substr(trim(strip_tags((string)($removedPost[0]['text'] ?? ''))), 0, 80) ?: ('Pengumuman #' . $idPost),
                count($removedComments) . ' tanggapan terkait',
                ['post' => $removedPost, 'post_comments' => $removedComments],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['post'] = array_values(array_filter(
            $cbt2Db['post'] ?? [],
            static fn(array $p): bool => (int)($p['id_post'] ?? 0) !== $idPost
        ));
        $cbt2Db['post_comments'] = array_values(array_filter(
            $cbt2Db['post_comments'] ?? [],
            static fn(array $c): bool => (int)($c['id_post'] ?? 0) !== $idPost
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Pengumuman telah dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'add_comment') {
        $idPost = (int)($_POST['id_post'] ?? 0);
        $text = trim((string)($_POST['text'] ?? ''));
        if ($idPost > 0 && $text !== '') {
            $comments = is_array($cbt2Db['post_comments'] ?? null) ? $cbt2Db['post_comments'] : [];
            $comments[] = [
                'id_comment' => cbt2NextId($comments, 'id_comment'),
                'id_post' => $idPost,
                'dari' => $cbt2ActorId,
                'dari_group' => $cbt2IsAdmin ? 1 : ($cbt2IsStudent ? 3 : 2),
                'text' => $text,
                'tanggal' => date('Y-m-d H:i:s'),
                'type' => '1',
            ];
            $cbt2Db['post_comments'] = $comments;
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Tanggapan berhasil dikirim.';
        }
    } elseif (in_array($action, ['delete_comment'], true) && !($cbt2IsAdmin ?? false)) { // ADMIN_ONLY_DELETE_GUARD
        $cbt2FlashType = 'error';
        $cbt2FlashMsg = 'Akses ditolak. Fungsi hapus terkunci dan hanya dapat dilakukan oleh akun Administrator.';
    } elseif ($action === 'delete_comment') {
        $idComment = (int)($_POST['id_comment'] ?? 0);
        $comments = is_array($cbt2Db['post_comments'] ?? null) ? $cbt2Db['post_comments'] : [];
        $removedComments = array_values(array_filter(
            $comments,
            static fn(array $c): bool => (int)($c['id_comment'] ?? 0) === $idComment
                && ($cbt2IsStaff || (int)($c['dari'] ?? 0) === $cbt2ActorId)
        ));
        if (count($removedComments) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Komentar Pengumuman',
                'Komentar #' . $idComment,
                mb_substr(trim(strip_tags((string)($removedComments[0]['text'] ?? ''))), 0, 120),
                ['post_comments' => $removedComments],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['post_comments'] = array_values(array_filter(
            $comments,
            static function (array $c) use ($idComment, $cbt2IsStaff, $cbt2ActorId): bool {
                if ((int)($c['id_comment'] ?? 0) !== $idComment) {
                    return true;
                }
                if ($cbt2IsStaff || (int)($c['dari'] ?? 0) === $cbt2ActorId) {
                    return false;
                }
                return true;
            }
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Tanggapan telah dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'save_running' && $cbt2IsAdmin) {
        $rt = trim((string)($_POST['running_text'] ?? ''));
        if ($rt === '' && !empty($cbt2Db['running_text']) && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Running Text',
                'Running Text Dikosongkan',
                (string)($cbt2Db['running_text'][0]['text'] ?? ''),
                ['running_text' => $cbt2Db['running_text']],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['running_text'] = $rt !== '' ? [['id_text' => 1, 'text' => $rt]] : [];
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = $rt !== '' ? 'Teks berjalan portal CBT 2 berhasil diperbarui.' : 'Teks berjalan berhasil dikosongkan dan diarsipkan.';
    } elseif ($action === 'clear_running' && $cbt2IsAdmin) {
        if (!empty($cbt2Db['running_text']) && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Running Text',
                'Running Text Dikosongkan',
                (string)($cbt2Db['running_text'][0]['text'] ?? ''),
                ['running_text' => $cbt2Db['running_text']],
                (string)($cbt2Role ?? 'admin')
            );
        }
        $cbt2Db['running_text'] = [];
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Teks berjalan berhasil dikosongkan dan diarsipkan.';
    }
}

$rawPosts = array_values($cbt2Db['post'] ?? []);
usort($rawPosts, static function (array $a, array $b): int {
    $cmp = strcmp((string)($b['tanggal'] ?? ''), (string)($a['tanggal'] ?? ''));
    if ($cmp !== 0) {
        return $cmp;
    }
    return ((int)($b['id_post'] ?? 0)) <=> ((int)($a['id_post'] ?? 0));
});
$allComments = array_values($cbt2Db['post_comments'] ?? []);
$runningText = trim((string)($cbt2Db['running_text'][0]['text'] ?? ''));

$profileById = [];
foreach (($cbt2Db['users_profile'] ?? []) as $prof) {
    if (isset($prof['id_user'])) {
        $profileById[(string)$prof['id_user']] = $prof;
    }
}
$userById = [];
foreach (($cbt2Db['users'] ?? []) as $uItem) {
    if (isset($uItem['id'])) {
        $userById[(string)$uItem['id']] = $uItem;
    }
}

$resolveAuthor = static function (int $userId, int $groupId) use ($profileById, $userById): array {
    $prof = $profileById[(string)$userId] ?? null;
    $usr = $userById[(string)$userId] ?? null;
    $name = trim((string)($prof['nama_lengkap'] ?? ''));
    if ($name === '' && is_array($usr)) {
        $name = trim((string)($usr['first_name'] ?? '') . ' ' . (string)($usr['last_name'] ?? ''));
    }
    if ($name === '') {
        $name = $groupId === 2 ? 'Guru' : ($groupId === 3 ? 'Siswa' : 'Administrator');
    }
    $roleLabel = trim((string)($prof['jabatan'] ?? ''));
    if ($roleLabel === '') {
        $roleLabel = $groupId === 1 ? 'Administrator' : ($groupId === 2 ? 'Guru / Pengawas' : 'Peserta Didik');
    }
    $words = preg_split('/\s+/', $name) ?: ['AD'];
    $initials = count($words) === 1
        ? strtoupper(substr($words[0], 0, 2))
        : strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    return ['name' => $name, 'role' => $roleLabel, 'initials' => $initials !== '' ? $initials : 'AD'];
};

$countAll = 0;
$countGuru = 0;
$countSiswa = 0;
foreach ($rawPosts as $pRow) {
    $k = $cbt2NormalizeKepada((string)($pRow['kepada'] ?? 'all'));
    if ($k === 'guru') {
        $countGuru++;
    } elseif ($k === 'siswa') {
        $countSiswa++;
    } else {
        $countAll++;
    }
}

?>
<style>
  @keyframes pgxCanvasDrift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
  }
  @keyframes pgxHeroSilk {
    0%, 100% { background-position: 0% 45%; }
    50% { background-position: 100% 55%; }
  }
  @keyframes pgxTextFlow {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  @keyframes pgxOrbFloatA {
    0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
    50% { transform: translate3d(18px, -14px, 0) scale(1.07); }
  }
  @keyframes pgxOrbFloatB {
    0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
    50% { transform: translate3d(-16px, 12px, 0) scale(1.06); }
  }
  @keyframes pgxMegaphoneRing {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(-4deg) scale(1); }
    25% { transform: translate3d(0, -3px, 0) rotate(5deg) scale(1.05); }
    50% { transform: translate3d(0, -1px, 0) rotate(-3deg) scale(1.02); }
    75% { transform: translate3d(0, -3px, 0) rotate(3deg) scale(1.04); }
  }
  @keyframes pgxIconBob {
    0%, 100% { transform: translate3d(0, 0, 0); }
    50% { transform: translate3d(0, -4px, 0); }
  }
  @keyframes pgxWavePulse {
    0% { transform: scale(0.92); opacity: 0.72; }
    70% { transform: scale(1.55); opacity: 0; }
    100% { transform: scale(1.55); opacity: 0; }
  }
  @keyframes pgxScanSweep {
    0% { transform: translate3d(-120%, 0, 0) skewX(-20deg); }
    55%, 100% { transform: translate3d(260%, 0, 0) skewX(-20deg); }
  }
  @keyframes pgxHaloBreath {
    0%, 100% { opacity: 0.45; transform: scale(1); }
    50% { opacity: 0.85; transform: scale(1.08); }
  }
  @keyframes pgxMarqueeScroll {
    0% { transform: translate3d(0%, 0, 0); }
    100% { transform: translate3d(-50%, 0, 0); }
  }
  @keyframes pgxStripSlide {
    0% { background-position: 0% 50%; }
    100% { background-position: 200% 50%; }
  }
  .pgx-canvas {
    background: linear-gradient(135deg, #fffaf5 0%, #fef1f7 32%, #f4f0ff 68%, #f0fdf9 100%);
    background-size: 220% 220%;
    animation: pgxCanvasDrift 18s ease-in-out infinite;
  }
  .pgx-hero-bg {
    background: linear-gradient(125deg, #ffe4ec 0%, #efe6ff 38%, #ffedd5 72%, #fce7f3 100%);
    background-size: 240% 240%;
    animation: pgxHeroSilk 13s ease-in-out infinite;
  }
  .pgx-head {
    background: linear-gradient(120deg, #fff1f5 0%, #f3efff 48%, #fff5eb 100%);
    background-size: 220% 220%;
    animation: pgxHeroSilk 14s ease-in-out infinite;
  }
  .pgx-broadcast-bg {
    background: linear-gradient(110deg, #4c1d95 0%, #831843 42%, #312e81 78%, #4c1d95 100%);
    background-size: 240% 240%;
    animation: pgxHeroSilk 12s ease-in-out infinite;
  }
  .pgx-strip {
    background: linear-gradient(90deg, #ec4899, #8b5cf6, #f59e0b, #14b8a6, #ec4899);
    background-size: 200% 100%;
    animation: pgxStripSlide 9s linear infinite;
  }
  .pgx-hero-title {
    background: linear-gradient(90deg, #6b21a8, #be185d, #4338ca, #6b21a8);
    background-size: 240% auto;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: pgxTextFlow 8s ease-in-out infinite;
  }
  .pgx-sub-flow {
    background: linear-gradient(90deg, #9d174d, #7e22ce, #4f46e5, #9d174d);
    background-size: 240% auto;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: pgxTextFlow 10s ease-in-out infinite;
  }
  .pgx-panel-title {
    background: linear-gradient(90deg, #1e1b4b, #9d174d, #6d28d9, #1e1b4b);
    background-size: 240% auto;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: pgxTextFlow 9s ease-in-out infinite;
  }
  .pgx-orb-a { animation: pgxOrbFloatA 12s ease-in-out infinite; }
  .pgx-orb-b { animation: pgxOrbFloatB 14s ease-in-out infinite; }
  .pgx-halo { animation: pgxHaloBreath 5.5s ease-in-out infinite; }
  .pgx-icon-ring { animation: pgxMegaphoneRing 4.2s ease-in-out infinite; }
  .pgx-bob-1 { animation: pgxIconBob 3.6s ease-in-out infinite; }
  .pgx-bob-2 { animation: pgxIconBob 3.6s ease-in-out 0.6s infinite; }
  .pgx-bob-3 { animation: pgxIconBob 3.6s ease-in-out 1.2s infinite; }
  .pgx-wave { position: relative; }
  .pgx-wave::before {
    content: '';
    position: absolute;
    inset: -3px;
    border-radius: 9999px;
    border: 2px solid rgba(253, 186, 116, 0.75);
    pointer-events: none;
    animation: pgxWavePulse 2.1s cubic-bezier(0.22, 1, 0.36, 1) infinite;
  }
  .pgx-scan { position: relative; overflow: hidden; }
  .pgx-scan::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 38%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
    pointer-events: none;
    animation: pgxScanSweep 5.8s ease-in-out infinite;
  }
  .pgx-marquee-viewport {
    overflow: hidden;
    mask-image: linear-gradient(90deg, transparent 0%, #000 4%, #000 96%, transparent 100%);
    -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 4%, #000 96%, transparent 100%);
  }
  .pgx-marquee-track {
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
    width: max-content;
    animation: pgxMarqueeScroll 26s linear infinite;
  }
  .pgx-marquee-viewport:hover .pgx-marquee-track { animation-play-state: paused; }
  .pgx-card {
    position: relative;
    overflow: hidden;
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease, border-color 0.28s ease;
  }
  .pgx-card::after {
    content: '';
    position: absolute;
    inset: 0;
    width: 45%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.52), transparent);
    transform: translate3d(-150%, 0, 0) skewX(-18deg);
    transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
    pointer-events: none;
  }
  .pgx-card:hover,
  .pgx-card:focus-within {
    transform: translate3d(0, -3px, 0);
    box-shadow: 0 18px 34px -16px rgba(131, 24, 67, 0.18), 0 6px 14px -8px rgba(76, 29, 149, 0.12);
  }
  .pgx-card:hover::after { transform: translate3d(260%, 0, 0) skewX(-18deg); }
  .pgx-card-icon { transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1); }
  .pgx-card:hover .pgx-card-icon { transform: scale(1.07) rotate(-4deg); }
  .pgx-card:hover .pgx-hover-text {
    background: linear-gradient(90deg, #be185d, #7e22ce, #4338ca, #be185d);
    background-size: 220% auto;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: pgxTextFlow 5s ease-in-out infinite;
  }
  .pgx-send-icon { transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1); }
  .pgx-btn-send:hover .pgx-send-icon { transform: translate3d(2px, -2px, 0) scale(1.08); }
  @media (prefers-reduced-motion: reduce) {
    .pgx-canvas, .pgx-hero-bg, .pgx-head, .pgx-broadcast-bg, .pgx-strip,
    .pgx-hero-title, .pgx-sub-flow, .pgx-panel-title, .pgx-orb-a, .pgx-orb-b,
    .pgx-halo, .pgx-icon-ring, .pgx-bob-1, .pgx-bob-2, .pgx-bob-3,
    .pgx-wave::before, .pgx-scan::after, .pgx-marquee-track,
    .pgx-card:hover .pgx-hover-text { animation: none !important; }
    .pgx-card, .pgx-card::after, .pgx-card-icon, .pgx-send-icon { transition: none !important; }
    .pgx-card:hover, .pgx-card:focus-within, .pgx-card:hover .pgx-card-icon,
    .pgx-btn-send:hover .pgx-send-icon { transform: none !important; }
    .pgx-hero-title, .pgx-sub-flow, .pgx-panel-title {
      color: #581c87 !important;
      background: none !important;
      -webkit-background-clip: border-box !important;
      background-clip: border-box !important;
    }
  }
</style>

<div class="pgx-canvas relative overflow-hidden rounded-3xl border border-rose-200/70 p-3 sm:p-5 shadow-sm space-y-4">
  <span aria-hidden="true" class="pgx-orb-a pointer-events-none absolute -top-20 -left-16 w-72 h-72 rounded-full bg-rose-200/45 blur-3xl"></span>
  <span aria-hidden="true" class="pgx-orb-b pointer-events-none absolute top-1/3 -right-24 w-80 h-80 rounded-full bg-violet-200/45 blur-3xl"></span>
  <span aria-hidden="true" class="pgx-orb-a pointer-events-none absolute -bottom-24 left-1/3 w-72 h-72 rounded-full bg-amber-100/60 blur-3xl"></span>

  <!-- Editorial Masthead Hero — Sunrise Silk -->
  <section class="pgx-hero-bg pgx-scan relative overflow-hidden rounded-2xl border border-white/80 shadow-md px-5 py-5 sm:px-7 sm:py-6">
    <div aria-hidden="true" class="pgx-strip absolute inset-x-0 top-0 h-1"></div>
    <span aria-hidden="true" class="pgx-halo pointer-events-none absolute -right-10 -top-10 w-52 h-52 rounded-full bg-white/55 blur-2xl"></span>

    <div class="relative z-10 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-5">
      <div class="flex items-start gap-4 max-w-2xl">
        <div class="relative shrink-0">
          <div aria-hidden="true" class="pgx-halo absolute -inset-1.5 rounded-2xl bg-gradient-to-br from-rose-400/50 via-violet-400/45 to-amber-300/50 blur-md"></div>
          <div class="pgx-icon-ring relative w-14 h-14 rounded-2xl bg-gradient-to-br from-fuchsia-600 via-rose-500 to-amber-400 text-white flex items-center justify-center shadow-lg border border-white/70">
            <i data-lucide="megaphone" class="w-7 h-7"></i>
          </div>
        </div>

        <div class="min-w-0 space-y-1.5">
          <div class="pgx-sub-flow text-[11px] font-bold tracking-[0.18em] uppercase">
            Ujian CBT 2 · Edisi Siaran Portal
          </div>
          <h2 class="pgx-hero-title font-display text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
            Pusat Pengumuman &amp; Warta Ujian
          </h2>
          <p class="text-xs sm:text-sm text-purple-950/80 leading-relaxed max-w-xl">
            Ruang publikasi terpadu untuk jadwal ujian, tata tertib ruang, koordinasi pengawas, serta teks berjalan langsung ke portal guru dan peserta didik.
          </p>
        </div>
      </div>

      <div class="grid grid-cols-3 gap-2.5 sm:gap-3 shrink-0 xl:min-w-[340px]">
        <div class="pgx-card rounded-2xl bg-white/80 backdrop-blur-md border border-white/90 px-3.5 py-3 shadow-xs">
          <div class="flex items-center justify-between gap-2 mb-1">
            <span class="text-[11px] font-semibold text-purple-900/75">Pengumuman</span>
            <i data-lucide="megaphone" class="w-4 h-4 text-fuchsia-600 pgx-bob-1 shrink-0"></i>
          </div>
          <div class="pgx-hover-text text-xl sm:text-2xl font-extrabold tabular-nums text-purple-950 leading-none"><?= count($rawPosts) ?></div>
          <div class="text-[10px] font-medium text-rose-700/80 mt-1"><?= $countGuru ?> Guru · <?= $countSiswa ?> Siswa</div>
        </div>

        <div class="pgx-card rounded-2xl bg-white/80 backdrop-blur-md border border-white/90 px-3.5 py-3 shadow-xs">
          <div class="flex items-center justify-between gap-2 mb-1">
            <span class="text-[11px] font-semibold text-purple-900/75">Tanggapan</span>
            <i data-lucide="message-square" class="w-4 h-4 text-violet-600 pgx-bob-2 shrink-0"></i>
          </div>
          <div class="pgx-hover-text text-xl sm:text-2xl font-extrabold tabular-nums text-purple-950 leading-none"><?= count($allComments) ?></div>
          <div class="text-[10px] font-medium text-violet-700/80 mt-1">Diskusi aktif</div>
        </div>

        <div class="pgx-card rounded-2xl bg-white/80 backdrop-blur-md border border-white/90 px-3.5 py-3 shadow-xs">
          <div class="flex items-center justify-between gap-2 mb-1">
            <span class="text-[11px] font-semibold text-purple-900/75">Siaran Teks</span>
            <i data-lucide="radio" class="w-4 h-4 text-amber-600 pgx-bob-3 shrink-0"></i>
          </div>
          <div class="pgx-hover-text text-lg sm:text-xl font-extrabold text-purple-950 leading-tight"><?= $runningText !== '' ? 'Aktif' : 'Kosong' ?></div>
          <div class="text-[10px] font-medium text-amber-700/85 mt-1"><?= $runningText !== '' ? 'Tayang di portal' : 'Siap diisi' ?></div>
        </div>
      </div>
    </div>
  </section>

  <div class="relative z-10">
    <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>
  </div>

  <!-- Broadcast Stage: Animated Live Running Text Ticker -->
  <section class="relative z-10 rounded-2xl border border-purple-200/80 bg-white/85 backdrop-blur-md overflow-hidden shadow-sm">
    <div class="pgx-broadcast-bg pgx-scan relative px-4 py-3.5 text-white flex flex-col sm:flex-row sm:items-center gap-3">
      <div class="flex items-center gap-3 shrink-0">
        <div class="pgx-wave w-9 h-9 rounded-full bg-amber-400/20 border border-amber-300/50 text-amber-200 flex items-center justify-center shrink-0">
          <i data-lucide="radio" class="w-4 h-4"></i>
        </div>
        <div>
          <div class="text-[10px] font-bold tracking-[0.16em] uppercase text-amber-200">
            Siaran Langsung · Running Text
          </div>
          <div class="text-[11px] font-medium text-rose-100/90">
            <?= $runningText !== '' ? 'Aktif tampil di dasbor peserta' : 'Belum ada siaran aktif' ?>
          </div>
        </div>
      </div>

      <div class="flex-1 min-w-0 sm:border-l sm:border-white/20 sm:pl-4">
        <?php if ($runningText !== ''): ?>
          <div class="pgx-marquee-viewport py-0.5" title="Arahkan kursor untuk menjeda teks">
            <div class="pgx-marquee-track text-xs sm:text-sm font-semibold text-white">
              <span class="pr-14"><?= e($runningText) ?></span>
              <span class="pr-14" aria-hidden="true">✦ <?= e($runningText) ?></span>
            </div>
          </div>
        <?php else: ?>
          <p class="text-xs sm:text-sm text-purple-100/85 italic">
            Belum ada teks berjalan. Tambahkan pesan singkat di bawah agar langsung bergulir pada layar ujian peserta.
          </p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($cbt2IsAdmin || $runningText !== ''): ?>
      <div class="pgx-head p-3.5 sm:px-4 flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center border-t border-rose-100">
        <?php if ($cbt2IsAdmin): ?>
          <form method="post" class="flex-1 flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
            <input type="hidden" name="cbt2_action" value="save_running">
            <input type="text" name="running_text" value="<?= e($runningText) ?>" placeholder="Contoh: Harap login 15 menit sebelum ujian dimulai dan siapkan kartu peserta..." class="flex-1 px-3.5 py-2.5 text-xs sm:text-sm bg-white/95 border border-purple-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900 placeholder:text-slate-400">
            <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-fuchsia-600 via-rose-500 to-purple-600 hover:from-fuchsia-700 hover:to-purple-700 text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-1.5 shadow-sm transition-all cursor-pointer whitespace-nowrap shrink-0">
              <i data-lucide="check" class="w-3.5 h-3.5"></i>
              <span>Tayangkan Teks</span>
            </button>
          </form>
        <?php endif; ?>
        <?php if ($runningText !== ''): ?>
          <?php if ($cbt2IsAdmin): ?>
            <form method="post" class="shrink-0">
              <input type="hidden" name="cbt2_action" value="clear_running">
              <button type="submit" class="w-full sm:w-auto px-3.5 py-2.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Kosongkan
              </button>
            </form>
          <?php else: ?>
            <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl cursor-not-allowed opacity-80 whitespace-nowrap shrink-0">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i>
              <span>Kosongkan</span>
            </button>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Main Split Grid: Sticky Composer (Staff) + Editorial Feed -->
  <div class="relative z-10 grid grid-cols-1 <?= $cbt2IsStaff ? 'lg:grid-cols-12' : '' ?> gap-4 items-start">
    <?php if ($cbt2IsStaff): ?>
      <section class="lg:col-span-5 lg:sticky lg:top-4 rounded-2xl border border-rose-200/80 bg-white/90 backdrop-blur-md overflow-hidden shadow-sm">
        <div class="pgx-head px-4 py-3.5 border-b border-rose-100 flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 via-fuchsia-500 to-violet-600 text-white flex items-center justify-center shadow-sm pgx-bob-2 shrink-0">
            <i data-lucide="send" class="w-4 h-4"></i>
          </div>
          <div class="min-w-0">
            <h3 class="pgx-panel-title font-display text-sm sm:text-base font-extrabold leading-snug">Tulis Pengumuman Baru</h3>
            <p class="text-[11px] text-purple-900/70">Pilih sasaran penerima dan publikasikan ke papan warta</p>
          </div>
        </div>

        <form method="post" id="cbt2ComposeForm" class="p-4 space-y-4">
          <input type="hidden" name="cbt2_action" value="add_post">
          <input type="hidden" name="kepada" id="cbt2ComposeKepada" value="all">

          <div class="space-y-2">
            <label class="block text-xs font-bold text-purple-950">Sasaran Pengumuman</label>
            <div class="grid grid-cols-3 gap-2">
              <button type="button" data-cbt2-audience-btn="all" onclick="cbt2SetAudience('all')" class="px-3 py-2.5 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 bg-gradient-to-br from-violet-600 to-purple-600 text-white border-violet-600 shadow-sm">
                <i data-lucide="users" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Semua</span>
              </button>
              <button type="button" data-cbt2-audience-btn="guru" onclick="cbt2SetAudience('guru')" class="px-3 py-2.5 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 bg-teal-50/75 text-teal-900 border-teal-200 hover:bg-teal-100/80">
                <i data-lucide="user-check" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Guru</span>
              </button>
              <button type="button" data-cbt2-audience-btn="siswa" onclick="cbt2SetAudience('siswa')" class="px-3 py-2.5 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 bg-rose-50/75 text-rose-900 border-rose-200 hover:bg-rose-100/80">
                <i data-lucide="graduation-cap" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Siswa</span>
              </button>
            </div>
          </div>

          <div class="space-y-2">
            <label class="flex items-center gap-1.5 text-xs font-bold text-purple-950">
              <i data-lucide="sparkles" class="w-3.5 h-3.5 text-fuchsia-500"></i>
              <span>Template Cepat</span>
            </label>
            <div class="flex flex-wrap gap-1.5">
              <button type="button" onclick="cbt2ApplyTemplate('siswa', 'Peserta ujian diharapkan masuk portal CBT 2 minimal 15 menit sebelum sesi dimulai. Token ujian akan dibagikan pengawas ruang tepat sebelum sesi dibuka.')" class="px-2.5 py-1.5 text-[11px] font-semibold text-purple-900 bg-gradient-to-r from-rose-50/90 to-violet-50/90 hover:from-rose-100 hover:to-violet-100 border border-rose-200/80 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Jadwal &amp; Token Ujian
              </button>
              <button type="button" onclick="cbt2ApplyTemplate('siswa', 'Selama ujian berlangsung, peserta dilarang berpindah tab, membuka jendela lain, atau menggunakan split-screen. Pastikan koneksi internet dan baterai perangkat dalam kondisi stabil.')" class="px-2.5 py-1.5 text-[11px] font-semibold text-purple-900 bg-gradient-to-r from-rose-50/90 to-violet-50/90 hover:from-rose-100 hover:to-violet-100 border border-rose-200/80 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Tata Tertib CBT
              </button>
              <button type="button" onclick="cbt2ApplyTemplate('guru', 'Mohon Bapak/Ibu Guru dan Pengawas memeriksa daftar ruang, sesi, serta memastikan status siswa pada panel Status Siswa sebelum mengaktifkan jadwal ujian hari ini.')" class="px-2.5 py-1.5 text-[11px] font-semibold text-purple-900 bg-gradient-to-r from-rose-50/90 to-violet-50/90 hover:from-rose-100 hover:to-violet-100 border border-rose-200/80 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Koordinasi Pengawas
              </button>
            </div>
          </div>

          <div class="space-y-1.5">
            <label class="block text-xs font-bold text-purple-950">Isi Pengumuman</label>
            <textarea name="text" id="cbt2ComposeText" required rows="5" placeholder="Tulis pengumuman jadwal ujian, informasi ruang, atau himbauan penting..." class="w-full px-3.5 py-2.5 text-sm bg-rose-50/30 focus:bg-white border border-purple-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 leading-relaxed text-slate-900"></textarea>
          </div>

          <div class="flex items-center justify-between gap-3 pt-1">
            <span class="text-[11px] text-purple-900/70">Target: <strong id="cbt2ComposeTargetLabel" class="text-purple-950">Semua Pengguna (Guru &amp; Siswa)</strong></span>
            <button type="submit" class="pgx-btn-send px-4 py-2.5 bg-gradient-to-r from-fuchsia-600 via-rose-500 to-amber-500 hover:from-fuchsia-700 hover:to-rose-600 text-white text-xs font-bold rounded-xl inline-flex items-center gap-2 shadow-sm transition-all cursor-pointer whitespace-nowrap shrink-0">
              <i data-lucide="send" class="pgx-send-icon w-3.5 h-3.5"></i>
              <span>Publikasikan</span>
            </button>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <!-- Editorial Feed Section -->
    <section class="<?= $cbt2IsStaff ? 'lg:col-span-7' : '' ?> space-y-3.5">
      <div class="rounded-2xl border border-purple-200/75 bg-white/88 backdrop-blur-md p-3 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
          <div class="flex flex-wrap items-center gap-1 p-1 bg-purple-100/55 border border-purple-200/50 rounded-xl">
            <button type="button" data-cbt2-filter="semua" onclick="cbt2SetFilter('semua')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums bg-gradient-to-r from-fuchsia-600 to-violet-600 text-white shadow-xs">
              Semua (<?= count($rawPosts) ?>)
            </button>
            <button type="button" data-cbt2-filter="all" onclick="cbt2SetFilter('all')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums text-purple-900/75 hover:text-purple-950 hover:bg-white/60">
              Umum (<?= $countAll ?>)
            </button>
            <button type="button" data-cbt2-filter="guru" onclick="cbt2SetFilter('guru')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums text-purple-900/75 hover:text-purple-950 hover:bg-white/60">
              Guru (<?= $countGuru ?>)
            </button>
            <button type="button" data-cbt2-filter="siswa" onclick="cbt2SetFilter('siswa')" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums text-purple-900/75 hover:text-purple-950 hover:bg-white/60">
              Siswa (<?= $countSiswa ?>)
            </button>
          </div>

          <div class="relative flex-1 min-w-[200px]">
            <i data-lucide="search" class="w-3.5 h-3.5 text-fuchsia-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" id="cbt2PostSearch" oninput="cbt2ApplyFilters()" placeholder="Cari pengumuman atau pengirim..." class="w-full pl-8 pr-3 py-2 text-xs bg-rose-50/40 focus:bg-white border border-purple-200/80 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900">
          </div>
        </div>
      </div>

      <?php if (count($rawPosts) === 0): ?>
        <div class="rounded-2xl bg-white/85 backdrop-blur-md border border-dashed border-rose-300 p-6 text-center space-y-2.5 shadow-xs">
          <div class="pgx-icon-ring w-12 h-12 rounded-2xl bg-gradient-to-br from-fuchsia-500 via-rose-500 to-amber-400 text-white mx-auto flex items-center justify-center shadow-sm">
            <i data-lucide="megaphone" class="w-6 h-6"></i>
          </div>
          <h3 class="pgx-panel-title font-display text-base font-extrabold">Belum Ada Pengumuman</h3>
          <p class="text-xs text-purple-900/75 max-w-md mx-auto leading-relaxed">
            <?= $cbt2IsStaff ? 'Publikasikan pengumuman pertama Anda melalui formulir di samping agar langsung terbaca oleh guru dan peserta ujian.' : 'Pengumuman resmi ujian CBT 2 dari admin atau guru akan tampil di halaman ini.' ?>
          </p>
        </div>
      <?php else: ?>
        <div id="cbt2FilterEmpty" class="hidden rounded-2xl bg-white/88 border border-purple-200 p-5 text-center space-y-2.5 shadow-xs">
          <p class="text-xs text-purple-900/80">Tidak ada pengumuman yang cocok dengan pencarian atau filter sasaran saat ini.</p>
          <button type="button" onclick="cbt2ResetFilters()" class="px-3.5 py-1.5 text-xs font-semibold text-fuchsia-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl inline-flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
            <span>Reset Filter</span>
          </button>
        </div>

        <div id="cbt2PostsList" class="space-y-3.5">
          <?php foreach ($rawPosts as $p):
            $idPost = (int)($p['id_post'] ?? 0);
            $targetKey = $cbt2NormalizeKepada((string)($p['kepada'] ?? 'all'));
            $theme = $cbt2AudienceTheme($targetKey);
            $author = $resolveAuthor((int)($p['dari'] ?? 1), (int)($p['dari_group'] ?? 1));
            $postComments = array_values(array_filter($allComments, static fn(array $c): bool => (int)($c['id_post'] ?? 0) === $idPost));
            $postTextVal = (string)($p['text'] ?? '');
            $searchBlob = strtolower($postTextVal . ' ' . $author['name'] . ' ' . $theme['label']);
          ?>
            <article class="cbt2-post-card pgx-card flex bg-white/92 backdrop-blur-md border <?= e($theme['cardBorder']) ?> rounded-2xl shadow-xs" data-audience="<?= e($targetKey) ?>" data-search="<?= e($searchBlob) ?>">
              <div aria-hidden="true" class="w-1.5 shrink-0 <?= e($theme['rail']) ?>"></div>

              <div class="flex-1 min-w-0 p-4 sm:p-5 space-y-3.5">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <div class="pgx-card-icon w-11 h-11 rounded-2xl bg-gradient-to-br <?= e($theme['avatarBg']) ?> text-white text-xs font-extrabold flex items-center justify-center shrink-0 shadow-sm">
                      <?= e($author['initials']) ?>
                    </div>
                    <div class="min-w-0">
                      <div class="pgx-hover-text font-display text-sm sm:text-base font-extrabold text-purple-950 truncate"><?= e($author['name']) ?></div>
                      <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-purple-900/65 mt-0.5 tabular-nums">
                        <span class="font-bold <?= e($theme['metaAccent']) ?>"><?= e($theme['label']) ?></span>
                        <span aria-hidden="true">·</span>
                        <span><?= e(cbt2FormatDateId((string)($p['tanggal'] ?? ''))) ?></span>
                        <span aria-hidden="true">·</span>
                        <span><?= count($postComments) ?> tanggapan</span>
                      </div>
                    </div>
                  </div>

                  <?php if ($cbt2IsStaff): ?>
                    <div class="flex items-center gap-1 shrink-0">
                      <button type="button" onclick="cbt2ToggleEdit(<?= $idPost ?>, true)" title="Edit pengumuman" class="p-2 text-purple-700/75 hover:text-violet-700 hover:bg-violet-50 rounded-xl transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                      <?php if ($cbt2IsAdmin): ?>
                        <button type="button" id="cbt2DelTrig-<?= $idPost ?>" onclick="cbt2ToggleDeleteConfirm(<?= $idPost ?>, true)" title="Hapus pengumuman" class="p-2 text-purple-700/75 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer">
                          <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                        <div id="cbt2DelBox-<?= $idPost ?>" class="hidden items-center gap-1 pl-1">
                          <form method="post">
                            <input type="hidden" name="cbt2_action" value="delete_post">
                            <input type="hidden" name="id_post" value="<?= $idPost ?>">
                            <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer whitespace-nowrap shrink-0">Hapus</button>
                          </form>
                          <button type="button" onclick="cbt2ToggleDeleteConfirm(<?= $idPost ?>, false)" class="px-2 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer">Batal</button>
                        </div>
                      <?php else: ?>
                        <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                          <i data-lucide="lock" class="w-4 h-4"></i>
                        </button>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>

                <p id="cbt2BodyView-<?= $idPost ?>" class="text-sm text-slate-800 leading-relaxed pl-0.5"><?= nl2br(e($postTextVal)) ?></p>

                <?php if ($cbt2IsStaff): ?>
                  <form method="post" id="cbt2EditForm-<?= $idPost ?>" class="hidden p-4 rounded-xl border border-purple-200/80 <?= e($theme['softBg']) ?> space-y-3">
                    <input type="hidden" name="cbt2_action" value="edit_post">
                    <input type="hidden" name="id_post" value="<?= $idPost ?>">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                      <span class="font-bold text-purple-950">Sasaran:</span>
                      <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-purple-200 rounded-lg cursor-pointer">
                        <input type="radio" name="kepada" value="all"<?= $targetKey === 'all' ? ' checked' : '' ?>>
                        <span>Semua Pengguna</span>
                      </label>
                      <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-purple-200 rounded-lg cursor-pointer">
                        <input type="radio" name="kepada" value="guru"<?= $targetKey === 'guru' ? ' checked' : '' ?>>
                        <span>Khusus Guru</span>
                      </label>
                      <label class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white border border-purple-200 rounded-lg cursor-pointer">
                        <input type="radio" name="kepada" value="siswa"<?= $targetKey === 'siswa' ? ' checked' : '' ?>>
                        <span>Khusus Siswa</span>
                      </label>
                    </div>
                    <textarea name="text" required rows="3" class="w-full px-3 py-2 text-sm bg-white border border-purple-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900"><?= e($postTextVal) ?></textarea>
                    <div class="flex items-center justify-end gap-2">
                      <button type="button" onclick="cbt2ToggleEdit(<?= $idPost ?>, false)" class="px-3.5 py-1.5 text-xs font-semibold text-purple-900 bg-white border border-purple-200 hover:bg-rose-50 rounded-lg cursor-pointer">Batal</button>
                      <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-fuchsia-600 to-violet-600 hover:from-fuchsia-700 hover:to-violet-700 rounded-lg cursor-pointer">Simpan Perubahan</button>
                    </div>
                  </form>
                <?php endif; ?>

                <div class="pt-3.5 border-t border-rose-100/90 space-y-3">
                  <?php if (count($postComments) > 0): ?>
                    <div class="space-y-2">
                      <?php foreach ($postComments as $cm):
                        $idCm = (int)($cm['id_comment'] ?? 0);
                        $cmAuthor = $resolveAuthor((int)($cm['dari'] ?? 1), (int)($cm['dari_group'] ?? 1));
                        $canDelCm = $cbt2IsStaff || ((int)($cm['dari'] ?? 0) === $cbt2ActorId);
                      ?>
                        <div class="px-3.5 py-2.5 bg-gradient-to-r from-rose-50/75 via-purple-50/55 to-amber-50/50 border border-purple-100 rounded-xl flex items-start justify-between gap-2 text-xs">
                          <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-purple-900/65">
                              <span class="font-bold text-purple-950"><?= e($cmAuthor['name']) ?></span>
                              <span aria-hidden="true">·</span>
                              <span><?= e($cmAuthor['role']) ?></span>
                              <span aria-hidden="true">·</span>
                              <span class="tabular-nums"><?= e(cbt2FormatDateId((string)($cm['tanggal'] ?? ''))) ?></span>
                            </div>
                            <p class="text-slate-700 mt-1 leading-relaxed"><?= nl2br(e((string)($cm['text'] ?? ''))) ?></p>
                          </div>
                          <?php if ($canDelCm): ?>
                            <?php if ($cbt2IsAdmin): ?>
                              <form method="post" class="shrink-0">
                                <input type="hidden" name="cbt2_action" value="delete_comment">
                                <input type="hidden" name="id_comment" value="<?= $idCm ?>">
                                <button type="submit" title="Hapus tanggapan" class="p-1 text-purple-400 hover:text-rose-600 rounded-lg cursor-pointer">
                                  <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                              </form>
                            <?php else: ?>
                              <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75 shrink-0">
                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                              </button>
                            <?php endif; ?>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>

                  <form method="post" class="flex items-center gap-2">
                    <input type="hidden" name="cbt2_action" value="add_comment">
                    <input type="hidden" name="id_post" value="<?= $idPost ?>">
                    <div class="relative flex-1">
                      <i data-lucide="message-square" class="w-3.5 h-3.5 text-fuchsia-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                      <input type="text" name="text" required placeholder="Tulis tanggapan atau balasan..." class="w-full pl-8 pr-3 py-2 text-xs bg-rose-50/40 focus:bg-white border border-purple-200/80 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900">
                    </div>
                    <button type="submit" class="pgx-btn-send px-3.5 py-2 text-xs font-semibold bg-gradient-to-r from-purple-900 via-fuchsia-800 to-indigo-900 hover:from-purple-800 hover:to-indigo-800 text-white rounded-xl inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0">
                      <i data-lucide="send" class="pgx-send-icon w-3.5 h-3.5"></i>
                      <span>Kirim</span>
                    </button>
                  </form>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<script>
  (function () {
    var activeFilter = 'semua';
    var audienceStyles = {
      all: {
        active: 'bg-gradient-to-br from-violet-600 to-purple-600 text-white border-violet-600 shadow-sm',
        idle: 'bg-violet-50/75 text-violet-900 border-violet-200 hover:bg-violet-100/80',
        label: 'Semua Pengguna (Guru & Siswa)'
      },
      guru: {
        active: 'bg-gradient-to-br from-teal-600 to-emerald-600 text-white border-teal-600 shadow-sm',
        idle: 'bg-teal-50/75 text-teal-900 border-teal-200 hover:bg-teal-100/80',
        label: 'Khusus Guru & Pengawas'
      },
      siswa: {
        active: 'bg-gradient-to-br from-rose-500 to-orange-400 text-white border-rose-500 shadow-sm',
        idle: 'bg-rose-50/75 text-rose-900 border-rose-200 hover:bg-rose-100/80',
        label: 'Khusus Peserta Didik'
      }
    };

    window.cbt2SetAudience = function (val) {
      var input = document.getElementById('cbt2ComposeKepada');
      var lbl = document.getElementById('cbt2ComposeTargetLabel');
      if (input) input.value = val;
      if (lbl && audienceStyles[val]) lbl.textContent = audienceStyles[val].label;
      document.querySelectorAll('[data-cbt2-audience-btn]').forEach(function (btn) {
        var key = btn.getAttribute('data-cbt2-audience-btn');
        var cfg = audienceStyles[key];
        if (!cfg) return;
        btn.className = 'px-3 py-2.5 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 ' + (key === val ? cfg.active : cfg.idle);
      });
    };

    window.cbt2ApplyTemplate = function (kepada, text) {
      window.cbt2SetAudience(kepada);
      var ta = document.getElementById('cbt2ComposeText');
      if (ta) {
        ta.value = text;
        ta.focus();
      }
    };

    window.cbt2SetFilter = function (val) {
      activeFilter = val;
      document.querySelectorAll('[data-cbt2-filter]').forEach(function (btn) {
        var key = btn.getAttribute('data-cbt2-filter');
        btn.className = 'px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums ' +
          (key === val ? 'bg-gradient-to-r from-fuchsia-600 to-violet-600 text-white shadow-xs' : 'text-purple-900/75 hover:text-purple-950 hover:bg-white/60');
      });
      window.cbt2ApplyFilters();
    };

    window.cbt2ApplyFilters = function () {
      var searchEl = document.getElementById('cbt2PostSearch');
      var q = searchEl ? String(searchEl.value || '').trim().toLowerCase() : '';
      var cards = document.querySelectorAll('.cbt2-post-card');
      var visible = 0;
      cards.forEach(function (card) {
        var aud = card.getAttribute('data-audience') || 'all';
        var blob = card.getAttribute('data-search') || '';
        var matchAud = activeFilter === 'semua' || aud === activeFilter;
        var matchQ = q === '' || blob.indexOf(q) !== -1;
        if (matchAud && matchQ) {
          card.classList.remove('hidden');
          visible++;
        } else {
          card.classList.add('hidden');
        }
      });
      var emptyEl = document.getElementById('cbt2FilterEmpty');
      if (emptyEl) {
        emptyEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
      }
    };

    window.cbt2ResetFilters = function () {
      var searchEl = document.getElementById('cbt2PostSearch');
      if (searchEl) searchEl.value = '';
      window.cbt2SetFilter('semua');
    };

    window.cbt2ToggleEdit = function (idPost, open) {
      var body = document.getElementById('cbt2BodyView-' + idPost);
      var form = document.getElementById('cbt2EditForm-' + idPost);
      if (body) body.classList.toggle('hidden', open);
      if (form) form.classList.toggle('hidden', !open);
    };

    window.cbt2ToggleDeleteConfirm = function (idPost, open) {
      var trig = document.getElementById('cbt2DelTrig-' + idPost);
      var box = document.getElementById('cbt2DelBox-' + idPost);
      if (trig) trig.classList.toggle('hidden', open);
      if (box) {
        box.classList.toggle('hidden', !open);
        box.classList.toggle('flex', open);
      }
    };
  })();
</script>
