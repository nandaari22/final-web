<?php if ($absSection === 'ketidakhadiran'): ?>
  <!-- INPUT KETIDAKHADIRAN (SAKIT, IZIN, ALPHA) — CLEAN SIMPLE WARMTH (apx-*) -->
  <style>
    @keyframes apxColorFlow { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
    @keyframes apxLineSlide { 0% { background-position: 0% 50%; } 100% { background-position: 240% 50%; } }
    @keyframes apxTintBreathe { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
    @keyframes apxIconFloat { 0%, 100% { transform: translate3d(0, 0, 0) rotate(-2deg); } 50% { transform: translate3d(0, -3px, 0) rotate(2deg); } }
    @keyframes apxIconOrbit { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    @keyframes apxIconSway { 0%, 100% { transform: rotate(-9deg); } 50% { transform: rotate(9deg); } }
    @keyframes apxIconPulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.13); } }
    @keyframes apxIconBob { 0%, 100% { transform: translate3d(0, 0, 0); } 50% { transform: translate3d(0, -2.5px, 0); } }
    @keyframes apxIconNudge { 0%, 100% { transform: translate3d(0, 0, 0); } 50% { transform: translate3d(3px, 0, 0); } }
    @keyframes apxBarGrow { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    @keyframes apxBtnSheen { 0% { transform: translate3d(-160%, 0, 0) skewX(-20deg); } 100% { transform: translate3d(280%, 0, 0) skewX(-20deg); } }
    @keyframes apxSoftGlow { 0%, 100% { box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06); } 50% { box-shadow: 0 4px 14px -4px rgba(14, 165, 233, 0.34); } }
    @keyframes apxFadeIn { from { opacity: 0; transform: translate3d(0, 6px, 0); } to { opacity: 1; transform: translate3d(0, 0, 0); } }
    .apx-fade { animation: apxFadeIn 0.32s cubic-bezier(0.16, 1, 0.3, 1) both; }
    .apx-fade-1 { animation-delay: 0.04s; }
    .apx-fade-2 { animation-delay: 0.08s; }
    .apx-accent-line { background: linear-gradient(90deg, #f59e0b, #0ea5e9, #f43f5e, #10b981, #f59e0b); background-size: 240% 100%; animation: apxLineSlide 7.5s linear infinite; }
    .apx-surface-tint { background: linear-gradient(110deg, #ffffff 0%, #fffbeb 38%, #f0f9ff 72%, #ecfdf5 100%); background-size: 220% 220%; animation: apxTintBreathe 12s ease-in-out infinite; }
    .apx-title-flow { background: linear-gradient(90deg, #b45309, #0369a1, #be123c, #047857, #b45309); background-size: 240% auto; -webkit-background-clip: text; background-clip: text; color: transparent; animation: apxColorFlow 9s ease-in-out infinite; }
    .apx-icon-float { animation: apxIconFloat 3.4s ease-in-out infinite; }
    .apx-icon-orbit { animation: apxIconOrbit 10s linear infinite; }
    .apx-icon-sway { animation: apxIconSway 2.6s ease-in-out infinite; }
    .apx-icon-pulse { animation: apxIconPulse 2.2s ease-in-out infinite; }
    .apx-icon-bob { animation: apxIconBob 2.8s ease-in-out infinite; }
    .apx-icon-nudge { animation: apxIconNudge 2s ease-in-out infinite; }
    .apx-stat-bar { transform-origin: left center; background-size: 220% 100%; animation: apxBarGrow 0.55s cubic-bezier(0.22, 1, 0.36, 1) both, apxLineSlide 5s linear 0.55s infinite; }
    .apx-btn-action { position: relative; overflow: hidden; background-image: linear-gradient(95deg, #0d9488 0%, #0284c7 50%, #d97706 100%); background-size: 220% 100%; animation: apxColorFlow 5.8s ease-in-out infinite, apxSoftGlow 3.6s ease-in-out infinite; transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, filter 0.18s ease; }
    .apx-btn-action::after { content: ''; position: absolute; inset: 0; width: 38%; background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.36), transparent); transform: translate3d(-160%, 0, 0) skewX(-20deg); pointer-events: none; }
    .apx-btn-action:hover:not(:disabled) { transform: translate3d(0, -1.5px, 0); filter: brightness(1.05); box-shadow: 0 8px 18px -8px rgba(2, 132, 199, 0.45); }
    .apx-btn-action:hover:not(:disabled)::after { animation: apxBtnSheen 0.72s cubic-bezier(0.16, 1, 0.3, 1); }
    .apx-btn-action:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
    .apx-btn-warn { position: relative; overflow: hidden; background-image: linear-gradient(95deg, #d97706 0%, #ea580c 50%, #e11d48 100%); background-size: 220% 100%; animation: apxColorFlow 5s ease-in-out infinite; transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, filter 0.18s ease; }
    .apx-btn-warn::after { content: ''; position: absolute; inset: 0; width: 38%; background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.36), transparent); transform: translate3d(-160%, 0, 0) skewX(-20deg); pointer-events: none; }
    .apx-btn-warn:hover:not(:disabled) { transform: translate3d(0, -1.5px, 0); filter: brightness(1.05); box-shadow: 0 8px 18px -8px rgba(234, 88, 12, 0.45); }
    .apx-btn-warn:hover:not(:disabled)::after { animation: apxBtnSheen 0.72s cubic-bezier(0.16, 1, 0.3, 1); }
    .apx-btn-warn:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
    .apx-btn-soft { transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease; }
    .apx-btn-soft:hover:not(:disabled) { transform: translate3d(0, -1px, 0); box-shadow: 0 5px 12px -8px rgba(15, 23, 42, 0.25); }
    .apx-btn-soft:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
    .apx-btn-soft:hover .apx-hover-shift, .apx-btn-action:hover .apx-hover-shift { transform: translate3d(3px, 0, 0); }
    .apx-hover-shift { transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1); }
    .apx-status-btn { transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease; }
    .apx-status-btn:hover { transform: translate3d(0, -1px, 0); }
    .apx-status-btn:active { transform: scale(0.97); }
    .apx-stat-item { transition: background-color 0.18s ease; }
    .apx-stat-item:hover { background-color: #f8fafc; }
    .apx-step-num { transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1); }
    .apx-field:focus-within .apx-step-num { transform: scale(1.12); }
    @media (prefers-reduced-motion: reduce) {
      .apx-fade, .apx-accent-line, .apx-surface-tint, .apx-title-flow, .apx-icon-float, .apx-icon-orbit, .apx-icon-sway, .apx-icon-pulse, .apx-icon-bob, .apx-icon-nudge, .apx-stat-bar, .apx-btn-action, .apx-btn-warn, .apx-btn-action:hover::after, .apx-btn-warn:hover::after { animation: none !important; }
      .apx-btn-action, .apx-btn-warn, .apx-btn-soft, .apx-hover-shift, .apx-status-btn, .apx-stat-item, .apx-step-num { transition: none !important; }
      .apx-btn-action:hover:not(:disabled), .apx-btn-action:active:not(:disabled), .apx-btn-warn:hover:not(:disabled), .apx-btn-warn:active:not(:disabled), .apx-btn-soft:hover:not(:disabled), .apx-btn-soft:active:not(:disabled), .apx-btn-soft:hover .apx-hover-shift, .apx-btn-action:hover .apx-hover-shift, .apx-status-btn:hover, .apx-status-btn:active, .apx-field:focus-within .apx-step-num { transform: none !important; }
      .apx-title-flow { color: #0369a1 !important; background: none !important; -webkit-background-clip: border-box !important; background-clip: border-box !important; }
    }
  </style>

  <?php
    $initSakitSeg = $initDateAbsentTotal > 0 ? round(($initDateSakit / $initDateAbsentTotal) * 100, 2) : 0;
    $initIzinSeg  = $initDateAbsentTotal > 0 ? round(($initDateIzin / $initDateAbsentTotal) * 100, 2) : 0;
    $initAlphaSeg = $initDateAbsentTotal > 0 ? round(($initDateAlpha / $initDateAbsentTotal) * 100, 2) : 0;
    $initSakitPct = $initDateAbsentTotal > 0 ? max(12, (int)round(($initDateSakit / $initDateAbsentTotal) * 100)) : 8;
    $initIzinPct  = $initDateAbsentTotal > 0 ? max(12, (int)round(($initDateIzin / $initDateAbsentTotal) * 100)) : 8;
    $initAlphaPct = $initDateAbsentTotal > 0 ? max(12, (int)round(($initDateAlpha / $initDateAbsentTotal) * 100)) : 8;
    $initFullPct  = $initTotalClassesCount > 0 ? max(8, (int)round(($initDateFullCount / max(1, $initTotalClassesCount)) * 100)) : 8;
  ?>
  <div class="space-y-4">
    <!-- Clean Header Card + Ultra-Compact 4-Stat Strip -->
    <section class="apx-fade bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
      <div aria-hidden="true" class="apx-accent-line h-1 w-full"></div>
      <div class="apx-surface-tint px-4 py-3.5 sm:px-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="apx-icon-float w-10 h-10 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center shrink-0">
            <i data-lucide="clipboard-check" class="w-5 h-5"></i>
          </div>
          <div class="min-w-0">
            <h2 class="apx-title-flow text-lg sm:text-xl font-bold tracking-tight truncate">Absensi — Sakit / Izin / Alpha</h2>
            <p class="text-xs text-slate-500 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
              <span class="font-mono tabular-nums"><?= (int)$absActiveStudentsCount ?> siswa aktif</span>
              <span aria-hidden="true">&middot;</span>
              <span id="abs-hero-date-absent" class="font-mono tabular-nums"><?= (int)$initDateAbsentTotal ?> tidak hadir (<?= e(formatIndoDate($defaultEntryDate)) ?>)</span>
              <span aria-hidden="true">&middot;</span>
              <span id="abs-hero-date-full" class="font-mono tabular-nums"><?= (int)$initDateFullCount ?> kelas 100%</span>
            </p>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=absensi-masuk-semua" class="apx-btn-soft inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-teal-700 bg-white hover:bg-teal-50 border border-teal-200 rounded-xl whitespace-nowrap shrink-0">
            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-teal-600"></i>
            Masuk Semua
          </a>
          <a href="index.php?menu=absensi-daftar-tidak-hadir" class="apx-btn-action inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white rounded-xl shadow-xs whitespace-nowrap shrink-0">
            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
            Daftar Tidak Hadir
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 apx-hover-shift"></i>
          </a>
        </div>
      </div>

      <!-- Compact 4-Stat Strip -->
      <div class="grid grid-cols-2 sm:grid-cols-4 border-t border-slate-200/80 divide-x divide-y sm:divide-y-0 divide-slate-200/80 bg-white">
        <div class="apx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="abs-kpi-sakit-label" class="text-[11px] font-semibold text-amber-700 truncate">Sakit (<?= e(formatIndoDate($defaultEntryDate)) ?>)</div>
              <div id="abs-kpi-sakit" class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight"><?= (int)$initDateSakit ?></div>
            </div>
            <i data-lucide="heart-pulse" class="w-4 h-4 text-amber-500 apx-icon-pulse shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-amber-100 overflow-hidden">
            <div id="abs-kpi-bar-sakit" class="apx-stat-bar h-full rounded-full bg-gradient-to-r from-amber-400 via-yellow-400 to-orange-500" style="width: <?= $initSakitPct ?>%;"></div>
          </div>
        </div>

        <div class="apx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="abs-kpi-izin-label" class="text-[11px] font-semibold text-sky-700 truncate">Izin (<?= e(formatIndoDate($defaultEntryDate)) ?>)</div>
              <div id="abs-kpi-izin" class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight"><?= (int)$initDateIzin ?></div>
            </div>
            <i data-lucide="file-text" class="w-4 h-4 text-sky-500 apx-icon-bob shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-sky-100 overflow-hidden">
            <div id="abs-kpi-bar-izin" class="apx-stat-bar h-full rounded-full bg-gradient-to-r from-sky-400 via-cyan-400 to-blue-500" style="width: <?= $initIzinPct ?>%;"></div>
          </div>
        </div>

        <div class="apx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="abs-kpi-alpha-label" class="text-[11px] font-semibold text-rose-700 truncate">Alpha (<?= e(formatIndoDate($defaultEntryDate)) ?>)</div>
              <div id="abs-kpi-alpha" class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight"><?= (int)$initDateAlpha ?></div>
            </div>
            <i data-lucide="user-x" class="w-4 h-4 text-rose-500 apx-icon-sway shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-rose-100 overflow-hidden">
            <div id="abs-kpi-bar-alpha" class="apx-stat-bar h-full rounded-full bg-gradient-to-r from-rose-400 via-pink-400 to-red-500" style="width: <?= $initAlphaPct ?>%;"></div>
          </div>
        </div>

        <div class="apx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="abs-kpi-full-label" class="text-[11px] font-semibold text-emerald-700 truncate">Masuk Semua (<?= e(formatIndoDate($defaultEntryDate)) ?>)</div>
              <div class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight">
                <span id="abs-kpi-full"><?= (int)$initDateFullCount ?></span><span class="text-xs font-medium text-slate-400 ml-1">/ <?= (int)$initTotalClassesCount ?> kls</span>
              </div>
            </div>
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 apx-icon-nudge shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
            <div id="abs-kpi-bar-full" class="apx-stat-bar h-full rounded-full bg-gradient-to-r from-emerald-400 via-teal-400 to-cyan-500" style="width: <?= $initFullPct ?>%;"></div>
          </div>
        </div>
      </div>

      <!-- Thin Proportional Distribution Line -->
      <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-2 flex flex-wrap items-center gap-x-4 gap-y-1">
        <span id="abs-dist-label-date" class="text-[11px] font-medium text-slate-500 shrink-0">Proporsi Ketidakhadiran Tanggal <?= e(formatIndoDate($defaultEntryDate)) ?></span>
        <div id="abs-dist-bar" class="h-1.5 flex-1 min-w-[120px] rounded-full bg-slate-200/70 overflow-hidden flex">
          <?php if ($initDateAbsentTotal > 0): ?>
            <?php if ($initDateSakit > 0): ?><div class="apx-stat-bar h-full bg-gradient-to-r from-amber-400 to-orange-400" style="width: <?= $initSakitSeg ?>%;"></div><?php endif; ?>
            <?php if ($initDateIzin > 0): ?><div class="apx-stat-bar h-full bg-gradient-to-r from-sky-400 to-blue-500" style="width: <?= $initIzinSeg ?>%;"></div><?php endif; ?>
            <?php if ($initDateAlpha > 0): ?><div class="apx-stat-bar h-full bg-gradient-to-r from-rose-400 to-red-500" style="width: <?= $initAlphaSeg ?>%;"></div><?php endif; ?>
          <?php else: ?>
            <div class="apx-stat-bar h-full w-full bg-gradient-to-r from-emerald-300 via-teal-300 to-sky-300"></div>
          <?php endif; ?>
        </div>
        <div class="flex items-center gap-2.5 text-[11px] font-mono tabular-nums shrink-0">
          <span id="abs-dist-sakit" class="text-amber-700 font-semibold">Sakit <?= (int)$initDateSakit ?></span>
          <span class="text-slate-300">&middot;</span>
          <span id="abs-dist-izin" class="text-sky-700 font-semibold">Izin <?= (int)$initDateIzin ?></span>
          <span class="text-slate-300">&middot;</span>
          <span id="abs-dist-alpha" class="text-rose-700 font-semibold">Alpha <?= (int)$initDateAlpha ?></span>
        </div>
      </div>
    </section>

    <?php if ($canManage): ?>
      <!-- Formulir Catat Sakit, Izin, atau Alpha Hari Ini -->
      <form id="today-abs-form" class="apx-fade apx-fade-1 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <span class="apx-icon-orbit w-8 h-8 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
              <i data-lucide="sun" class="w-4 h-4"></i>
            </span>
            <div>
              <h3 id="today-abs-form-heading" class="text-sm sm:text-base font-bold text-slate-900">Formulir Catat Sakit, Izin, atau Alpha Hari Ini (<?= e(formatIndoDate($today)) ?>)</h3>
              <p class="text-xs text-slate-500">Input cepat ketidakhadiran khusus hari ini tanpa memilih tanggal.</p>
            </div>
          </div>
          <div id="today-abs-summary" class="flex flex-wrap items-center gap-2 shrink-0 text-xs font-mono tabular-nums font-bold">
            <span class="text-[#85621e]">S:0</span>
            <span class="text-[#dfd6c9]">&middot;</span>
            <span class="text-[#2f5d8c]">I:0</span>
            <span class="text-[#dfd6c9]">&middot;</span>
            <span class="text-[#8f483b]">A:0</span>
          </div>
        </div>

        <div class="p-5 space-y-5">
          <div id="today-abs-msg" class="hidden text-xs rounded-xl p-3"></div>
          <div id="today-abs-overwrite-banner" class="hidden text-xs text-[#6e4f1a] bg-gradient-to-r from-[#fff8e8] via-[#fdfbf3] to-[#eef7f4] border border-[#ebd8ad] rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-2">
            <div id="today-abs-overwrite-text"></div>
            <div class="flex items-center gap-2 shrink-0">
              <button type="button" id="today-abs-load-existing-btn" onclick="loadExistingTodayAbsenceIntoForm()" class="hidden px-3 py-1.5 text-xs font-semibold text-[#75531a] bg-white border border-[#e0c78d] hover:bg-[#fcf2da] rounded-lg cursor-pointer whitespace-nowrap">
                Muat Data Lama
              </button>
              <button type="button" id="today-abs-cancel-edit-btn" onclick="cancelEditTodayAbsence()" class="hidden px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">
                Batal Edit
              </button>
            </div>
          </div>

          <input type="hidden" id="today-abs-replace-id" value="">
          <input type="hidden" id="today-abs-status" value="Sakit">

          <!-- Langkah 1: Identitas Siswa (Tanggal Terkunci Hari Ini) -->
          <div class="apx-step-row space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2.5">
                <span class="apx-step-badge inline-flex items-center justify-center w-6 h-6 rounded-lg bg-gradient-to-br from-[#eab986] to-[#d99d6a] text-white text-xs font-bold font-mono tabular-nums shadow-xs">1</span>
                <span class="text-sm font-bold text-[#2f3644]">Identitas Siswa (Khusus Hari Ini)</span>
              </div>
              <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#75593b] font-mono tabular-nums">
                <i data-lucide="lock" class="w-3.5 h-3.5 shrink-0"></i>
                Tanggal otomatis: <?= e(formatIndoDate($today)) ?>
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
              <div class="lg:col-span-3">
                <label for="today-abs-grade" class="flex items-center justify-between gap-1 text-xs font-semibold text-[#475060] mb-1.5">
                  <span>Kelas Tingkat</span>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#85621e]">
                      <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </label>
                <select id="today-abs-grade" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-[#e3d7c8] rounded-xl bg-[#fffcf7] focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-[#99d2be] transition-colors">
                  <?php foreach ($gradeLevels as $gl): ?>
                    <option value="<?= e($gl) ?>" <?= ($filterGrade === $gl) ? 'selected' : '' ?>><?= e($gl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="lg:col-span-4">
                <label for="today-abs-class" class="flex items-center justify-between gap-1 text-xs font-semibold text-[#475060] mb-1.5">
                  <span>Kelas</span>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#85621e]">
                      <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </label>
                <select id="today-abs-class" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-[#e3d7c8] rounded-xl bg-[#fffcf7] focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-[#99d2be] transition-colors"></select>
              </div>

              <div class="lg:col-span-5">
                <label for="today-abs-student" class="block text-xs font-semibold text-[#475060] mb-1.5">Nama Siswa</label>
                <select id="today-abs-student" onchange="checkTodayAbsDuplicateState()" class="w-full px-3 py-2 text-sm border border-[#e3d7c8] rounded-xl bg-[#fffcf7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#99d2be] transition-colors"></select>
              </div>
            </div>
          </div>

          <!-- Langkah 2: Status Ketidakhadiran Hari Ini -->
          <div class="apx-step-row pt-5 border-t border-[#f0e3d6] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2.5">
                <span class="apx-step-badge inline-flex items-center justify-center w-6 h-6 rounded-lg bg-gradient-to-br from-[#89c9b2] to-[#63a993] text-white text-xs font-bold font-mono tabular-nums shadow-xs">2</span>
                <span class="text-sm font-bold text-[#2f3644]">Pilih Status Ketidakhadiran Hari Ini</span>
              </div>
              <span class="text-xs text-[#5d6472]">
                Status aktif: <strong id="today-abs-status-active-label" class="text-[#85621e]">Sakit</strong>
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <button type="button" data-today-abs-status="Sakit" onclick="setTodayAbsStatusBtn('Sakit')" class="today-abs-status-btn flex items-center gap-3 p-3 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-[#ebd088] to-[#dcac57] border-[#d29e4a] text-[#3d2d0c] shadow-sm ring-2 ring-[#f6e8c3]">
                <span class="today-abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-white/45 text-[#4a360c]">
                  <i data-lucide="heart-pulse" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-sm font-bold leading-tight">Sakit</div>
                  <div class="today-abs-status-desc text-xs truncate text-[#5c4312]">Istirahat / Surat dokter</div>
                </div>
                <i data-lucide="check" class="today-abs-status-check w-4 h-4 shrink-0"></i>
              </button>

              <button type="button" data-today-abs-status="Izin" onclick="setTodayAbsStatusBtn('Izin')" class="today-abs-status-btn flex items-center gap-3 p-3 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-[#f5faff] border-[#c8dcf0] text-[#284c73] hover:border-[#98bde3]">
                <span class="today-abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-[#e3effa] text-[#356391]">
                  <i data-lucide="file-text" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-sm font-bold leading-tight">Izin</div>
                  <div class="today-abs-status-desc text-xs truncate text-[#4f7296]">Acara keluarga / Keperluan</div>
                </div>
                <i data-lucide="check" class="today-abs-status-check hidden w-4 h-4 shrink-0"></i>
              </button>

              <button type="button" data-today-abs-status="Alpha" onclick="setTodayAbsStatusBtn('Alpha')" class="today-abs-status-btn flex items-center gap-3 p-3 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-[#fff6f4] border-[#eccbc3] text-[#693227] hover:border-[#d9a295]">
                <span class="today-abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-[#f7e5e0] text-[#8c4739]">
                  <i data-lucide="user-x" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-sm font-bold leading-tight">Alpha</div>
                  <div class="today-abs-status-desc text-xs truncate text-[#965f54]">Tanpa keterangan</div>
                </div>
                <i data-lucide="check" class="today-abs-status-check hidden w-4 h-4 shrink-0"></i>
              </button>
            </div>
          </div>

          <!-- Langkah 3: Keterangan Cepat & Simpan -->
          <div class="apx-step-row pt-5 border-t border-[#f0e3d6] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2.5">
                <span class="apx-step-badge inline-flex items-center justify-center w-6 h-6 rounded-lg bg-gradient-to-br from-[#9dc5eb] to-[#74a9dd] text-white text-xs font-bold font-mono tabular-nums shadow-xs">3</span>
                <label for="today-abs-note" class="text-sm font-bold text-[#2f3644]">Keterangan / Catatan Hari Ini</label>
              </div>
              <div id="today-abs-note-presets" class="flex flex-wrap items-center gap-1.5"></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
              <div class="lg:col-span-8">
                <input id="today-abs-note" type="text" oninput="renderTodayAbsNotePresets(document.getElementById('today-abs-status')?.value || 'Sakit')" placeholder="Misal: Surat dokter, izin acara keluarga, atau belum ada keterangan..." class="w-full px-3 py-2 text-sm bg-[#fffcf7] focus:bg-white border border-[#e3d7c8] rounded-xl focus:outline-none focus:ring-2 focus:ring-[#99d2be] transition-colors">
              </div>
              <div class="lg:col-span-4">
                <button id="today-abs-submit-btn" type="submit" class="apx-btn-action w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50 rounded-xl shadow-xs whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="plus" class="w-4 h-4"></i>
                  <span id="today-abs-submit-label">Catat Hari Ini</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Daftar Ringkas Tercatat Hari Ini -->
          <div id="today-abs-list-wrap" class="pt-5 border-t border-[#f0e3d6] space-y-2.5"></div>
        </div>
      </form>

      <!-- Full-Width 3-Step Form (Any Date) -->
      <form id="abs-form" class="apx-fade apx-fade-2 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <span class="apx-icon-sway w-8 h-8 rounded-lg bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0">
              <i data-lucide="user-x" class="w-4 h-4"></i>
            </span>
            <div>
              <h3 id="abs-form-heading" class="text-sm sm:text-base font-bold text-slate-900">Formulir Catat Sakit, Izin, atau Alpha</h3>
              <p class="text-xs text-slate-500">Tentukan tanggal dan siswa, pilih status ketidakhadiran, lalu tambahkan keterangan.</p>
            </div>
          </div>
          <a href="index.php?menu=absensi-daftar-tidak-hadir" class="apx-btn-soft inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-sky-700 bg-white hover:bg-sky-50 border border-sky-200 rounded-xl whitespace-nowrap shrink-0">
            Daftar Tidak Hadir
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 apx-hover-shift"></i>
          </a>
        </div>

        <div class="p-5 space-y-5">
          <div id="abs-msg" class="hidden text-xs rounded-xl p-3"></div>
          <div id="abs-overwrite-banner" class="hidden text-xs text-[#6e4f1a] bg-gradient-to-r from-[#fff8e8] via-[#fdfbf3] to-[#eef7f4] border border-[#ebd8ad] rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-2">
            <div id="abs-overwrite-text"></div>
            <div class="flex items-center gap-2 shrink-0">
              <button type="button" id="abs-load-existing-btn" onclick="loadExistingAbsenceIntoForm()" class="hidden px-3 py-1.5 text-xs font-semibold text-[#75531a] bg-white border border-[#e0c78d] hover:bg-[#fcf2da] rounded-lg cursor-pointer whitespace-nowrap">
                Muat Data Lama
              </button>
              <button type="button" id="abs-cancel-edit-btn" onclick="cancelEditAbsence()" class="hidden px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">
                Batal Edit
              </button>
            </div>
          </div>

          <input type="hidden" id="abs-replace-id" value="">
          <input type="hidden" id="abs-status" value="Sakit">

          <!-- Langkah 1: Tanggal & Identitas Siswa -->
          <div class="apx-step-row space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2.5">
                <span class="apx-step-badge inline-flex items-center justify-center w-6 h-6 rounded-lg bg-gradient-to-br from-[#9dc5eb] to-[#74a9dd] text-white text-xs font-bold font-mono tabular-nums shadow-xs">1</span>
                <span class="text-sm font-bold text-[#2f3644]">Tanggal Kejadian &amp; Identitas Siswa</span>
              </div>
              <span class="text-xs text-[#69707d]">Pilih tingkat lalu kelas dan siswa</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
              <div class="lg:col-span-3">
                <label for="abs-date" class="flex items-center gap-1 text-xs font-semibold text-[#475060] mb-1.5">
                  <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#366a9c]"></i>
                  <span>Tanggal</span>
                </label>
                <input id="abs-date" type="date" required value="<?= e($defaultEntryDate) ?>" onchange="checkAbsDuplicateState()" class="w-full px-3 py-2 text-sm font-mono tabular-nums bg-[#f7fbff] focus:bg-white border border-[#cce0f2] rounded-xl focus:outline-none focus:ring-2 focus:ring-[#9dc5eb] transition-colors">
              </div>

              <div class="lg:col-span-3">
                <label for="abs-grade" class="flex items-center justify-between gap-1 text-xs font-semibold text-[#475060] mb-1.5">
                  <span>Kelas Tingkat</span>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#85621e]">
                      <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </label>
                <select id="abs-grade" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-[#cce0f2] rounded-xl bg-[#f7fbff] focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-[#9dc5eb] transition-colors">
                  <?php foreach ($gradeLevels as $gl): ?>
                    <option value="<?= e($gl) ?>" <?= ($filterGrade === $gl) ? 'selected' : '' ?>><?= e($gl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="lg:col-span-3">
                <label for="abs-class" class="flex items-center justify-between gap-1 text-xs font-semibold text-[#475060] mb-1.5">
                  <span>Kelas</span>
                  <?php if ($isLockClass): ?>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#85621e]">
                      <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </label>
                <select id="abs-class" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-[#cce0f2] rounded-xl bg-[#f7fbff] focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:opacity-80 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-[#9dc5eb] transition-colors"></select>
              </div>

              <div class="lg:col-span-3">
                <label for="abs-student" class="block text-xs font-semibold text-[#475060] mb-1.5">Nama Siswa</label>
                <select id="abs-student" onchange="checkAbsDuplicateState()" class="w-full px-3 py-2 text-sm border border-[#cce0f2] rounded-xl bg-[#f7fbff] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#9dc5eb] transition-colors"></select>
              </div>
            </div>
          </div>

          <!-- Langkah 2: Pilih Status Ketidakhadiran -->
          <div class="apx-step-row pt-5 border-t border-[#d9ebe5] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2.5">
                <span class="apx-step-badge inline-flex items-center justify-center w-6 h-6 rounded-lg bg-gradient-to-br from-[#89c9b2] to-[#63a993] text-white text-xs font-bold font-mono tabular-nums shadow-xs">2</span>
                <span class="text-sm font-bold text-[#2f3644]">Pilih Status Ketidakhadiran</span>
              </div>
              <span class="text-xs text-[#5d6472]">
                Status aktif: <strong id="abs-status-active-label" class="text-[#85621e]">Sakit</strong>
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <button type="button" data-abs-status="Sakit" onclick="setAbsStatusBtn('Sakit')" class="abs-status-btn flex items-center gap-3 p-3 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-gradient-to-br from-[#ebd088] to-[#dcac57] border-[#d29e4a] text-[#3d2d0c] shadow-sm ring-2 ring-[#f6e8c3]">
                <span class="abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-white/45 text-[#4a360c]">
                  <i data-lucide="heart-pulse" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-sm font-bold leading-tight">Sakit</div>
                  <div class="abs-status-desc text-xs truncate text-[#5c4312]">Istirahat / Surat dokter</div>
                </div>
                <i data-lucide="check" class="abs-status-check w-4 h-4 shrink-0"></i>
              </button>

              <button type="button" data-abs-status="Izin" onclick="setAbsStatusBtn('Izin')" class="abs-status-btn flex items-center gap-3 p-3 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-[#f5faff] border-[#c8dcf0] text-[#284c73] hover:border-[#98bde3]">
                <span class="abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-[#e3effa] text-[#356391]">
                  <i data-lucide="file-text" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-sm font-bold leading-tight">Izin</div>
                  <div class="abs-status-desc text-xs truncate text-[#4f7296]">Acara keluarga / Keperluan</div>
                </div>
                <i data-lucide="check" class="abs-status-check hidden w-4 h-4 shrink-0"></i>
              </button>

              <button type="button" data-abs-status="Alpha" onclick="setAbsStatusBtn('Alpha')" class="abs-status-btn flex items-center gap-3 p-3 rounded-xl border text-left transition-all duration-150 cursor-pointer bg-[#fff6f4] border-[#eccbc3] text-[#693227] hover:border-[#d9a295]">
                <span class="abs-status-icon p-2 rounded-lg shrink-0 transition-colors bg-[#f7e5e0] text-[#8c4739]">
                  <i data-lucide="user-x" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                  <div class="text-sm font-bold leading-tight">Alpha</div>
                  <div class="abs-status-desc text-xs truncate text-[#965f54]">Tanpa keterangan</div>
                </div>
                <i data-lucide="check" class="abs-status-check hidden w-4 h-4 shrink-0"></i>
              </button>
            </div>
          </div>

          <!-- Langkah 3: Keterangan / Catatan & Simpan -->
          <div class="apx-step-row pt-5 border-t border-[#d9ebe5] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2.5">
                <span class="apx-step-badge inline-flex items-center justify-center w-6 h-6 rounded-lg bg-gradient-to-br from-[#eab986] to-[#d99d6a] text-white text-xs font-bold font-mono tabular-nums shadow-xs">3</span>
                <label for="abs-note" class="text-sm font-bold text-[#2f3644]">Keterangan / Catatan &amp; Simpan</label>
              </div>
              <div id="abs-note-presets" class="flex flex-wrap items-center gap-1.5"></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
              <div class="lg:col-span-8">
                <input id="abs-note" type="text" oninput="renderAbsNotePresets(document.getElementById('abs-status')?.value || 'Sakit')" placeholder="Misal: Surat dokter, izin acara keluarga, atau belum ada keterangan..." class="w-full px-3 py-2 text-sm bg-[#f7fbff] focus:bg-white border border-[#cce0f2] rounded-xl focus:outline-none focus:ring-2 focus:ring-[#9dc5eb] transition-colors">
              </div>
              <div class="lg:col-span-4">
                <button id="abs-submit-btn" type="submit" class="apx-btn-action w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50 rounded-xl shadow-xs whitespace-nowrap shrink-0 cursor-pointer">
                  <i data-lucide="plus" class="w-4 h-4"></i>
                  <span id="abs-submit-label">Simpan Ketidakhadiran</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </form>
    <?php else: ?>
      <div class="relative z-10 bg-[#fffaf0] border border-[#ebdcb8] rounded-xl p-4 text-sm text-[#614a18]">
        Mode hanya-baca aktif. Silakan buka <a href="index.php?menu=absensi-daftar-tidak-hadir" class="font-semibold underline text-[#236652] hover:text-[#154536]">Daftar Siswa Tidak Hadir</a> untuk melihat catatan ketidakhadiran.
      </div>
    <?php endif; ?>
  </div>


<?php elseif ($absSection === 'daftar-tidak-hadir'):
  $dthSakit = count(array_filter($filteredAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
  $dthIzin = count(array_filter($filteredAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
  $dthAlpha = count(array_filter($filteredAbsences, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));
?>
  <!-- DAFTAR SISWA TIDAK HADIR (SAKIT, IZIN, ALPHA) -->
  <div class="space-y-2.5">
    <!-- Colorful Compact KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
      <div class="bg-gradient-to-br from-sky-50 via-white to-blue-50/80 border border-sky-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-sky-700">Sakit (Filter)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $dthSakit ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="heart-pulse" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-amber-50 via-white to-orange-50/80 border border-amber-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-1">
        <div class="h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-amber-700">Izin (Filter)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $dthIzin ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="file-text" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-rose-50 via-white to-pink-50/80 border border-rose-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-rose-500 to-pink-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-rose-700">Alpha (Filter)</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= $dthAlpha ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="user-x" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-indigo-50 via-white to-violet-50/80 border border-indigo-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-indigo-500 to-violet-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-indigo-700">Total Ditampilkan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($filteredAbsences) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="clipboard-list" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
    </div>
    <?php if ($isAdmin): ?>
      <div id="confirm-delete-all-abs-banner" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <div class="text-xs text-rose-900">
          <span class="font-bold">Konfirmasi Hapus Semua Absensi: </span>
          Seluruh <span id="abs-total-count-label"><?= count($absences) ?></span> catatan ketidakhadiran (Sakit, Izin, Alpha) akan dipindahkan ke Arsip Data Terhapus dan dapat dipulihkan oleh Admin.
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="toggleDeleteAllAbsBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
          <button type="button" id="btn-confirm-delete-all-abs" onclick="executeDeleteAllAbsences()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
          </button>
        </div>
      </div>
    <?php endif; ?>

    <div class="bg-white border border-amber-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-amber-50/70 via-white to-rose-50/50 border-b border-amber-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Daftar Siswa Tidak Hadir (Sakit, Izin, Alpha)</h3>
          <p id="list-abs-subtitle" class="text-xs text-slate-500 mt-0.5">Menampilkan <?= count($filteredAbsences) ?> catatan ketidakhadiran</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <?php if ($canManage): ?>
            <a href="index.php?menu=absensi-ketidakhadiran" class="text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline whitespace-nowrap shrink-0">
              Catat Sakit / Izin / Alpha &rarr;
            </a>
          <?php endif; ?>
          <a href="index.php?menu=absensi-data-masuk-semua" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 hover:underline whitespace-nowrap shrink-0">
            Buka Data Kelas Masuk Semua &rarr;
          </a>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllAbsBanner(true)" <?= count($absences) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
            </button>
          <?php else: ?>
            <button type="button" disabled aria-disabled="true" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i> Hapus Semua
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter Tingkat, Kelas, Status, Tanggal & Cari -->
      <div class="p-2.5 sm:px-3.5 bg-slate-50/80 border-b border-amber-100/80 space-y-2.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-abs-grade" class="block text-xs font-semibold text-slate-700">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-abs-grade" onchange="handleListAbsGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-500">
              <?php if (!$isLockClass): ?>
                <option value="ALL" <?= $filterGrade === 'ALL' ? 'selected' : '' ?>>Semua Tingkat</option>
              <?php endif; ?>
              <?php foreach ($gradeLevels as $lvl): ?>
                <option value="<?= e($lvl) ?>" <?= $filterGrade === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-abs-class" class="block text-xs font-semibold text-slate-700">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-abs-class" onchange="applyListAbsFilter()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-amber-500"></select>
          </div>

          <div class="lg:col-span-2">
            <label for="list-abs-status" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
            <select id="list-abs-status" onchange="applyListAbsFilter()" class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
              <option value="ALL" <?= $filterStatus === 'ALL' ? 'selected' : '' ?>>Semua Status</option>
              <option value="Sakit" <?= $filterStatus === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
              <option value="Izin" <?= $filterStatus === 'Izin' ? 'selected' : '' ?>>Izin</option>
              <option value="Alpha" <?= $filterStatus === 'Alpha' ? 'selected' : '' ?>>Alpha</option>
            </select>
          </div>

          <div class="lg:col-span-2">
            <label for="list-abs-date" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
            <input id="list-abs-date" type="date" value="<?= e($filterDate) ?>" onchange="applyListAbsFilter()" class="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500" />
          </div>

          <div class="lg:col-span-2 flex items-center gap-1.5">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
              <input id="list-abs-search" type="text" value="<?= e($searchQuery) ?>" oninput="applyListAbsFilter()" placeholder="Cari nama/NIS..." class="w-full pl-8 pr-2.5 py-2 text-xs border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500" />
            </div>
            <button id="list-abs-reset-btn" type="button" onclick="resetListAbsFilter()" title="Reset filter" class="hidden p-2 text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-200/70 border border-slate-300 rounded-lg bg-white transition-colors cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <div id="list-abs-active-chips" class="hidden flex flex-wrap items-center gap-1.5 pt-1 text-[11px]"></div>
      </div>

      <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-amber-100 bg-gradient-to-r from-amber-50 via-white to-rose-50 text-left text-xs font-semibold text-slate-700">
              <th class="py-2 px-3">Tanggal</th>
              <th class="py-2 px-2.5">Siswa</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5">Status</th>
              <th class="py-2 px-2.5">Keterangan</th>
              <th class="py-2 px-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="list-abs-tbody" class="divide-y divide-slate-100">
            <?php foreach ($absencesSorted as $a):
              $clsObj = $classMap[$a['classId']] ?? null;
              $stuObj = $studentMap[$a['studentId']] ?? null;
              $clsGrade = (string)($clsObj['gradeLevel'] ?? '');
              $stCls = $a['status'] === 'Sakit' ? 'text-sky-700 bg-sky-50 border-sky-200' : ($a['status'] === 'Izin' ? 'text-amber-700 bg-amber-50 border-amber-200' : 'text-rose-700 bg-rose-50 border-rose-200');
              $searchHay = mb_strtolower(($stuObj['name'] ?? '') . ' ' . ($stuObj['nis'] ?? '') . ' ' . ($clsObj['name'] ?? '') . ' ' . ($a['status'] ?? '') . ' ' . ($a['note'] ?? ''));
              $rowHidden = !$matchesTiered((string)$a['classId'])
                || ($filterStatus !== 'ALL' && (string)$a['status'] !== $filterStatus)
                || ($filterDate !== '' && (string)$a['date'] !== $filterDate)
                || ($searchQuery !== '' && !str_contains($searchHay, mb_strtolower($searchQuery)));
            ?>
              <tr class="list-abs-row hover:bg-amber-50/40 transition-colors <?= $rowHidden ? 'hidden' : '' ?>"
                  data-grade="<?= e($clsGrade) ?>"
                  data-class-id="<?= e((string)$a['classId']) ?>"
                  data-status="<?= e((string)$a['status']) ?>"
                  data-date="<?= e((string)$a['date']) ?>"
                  data-search="<?= e($searchHay) ?>">
                <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e(formatIndoDate((string)($a['date'] ?? ''))) ?></td>
                <td class="py-3.5 px-4">
                  <div class="font-semibold text-slate-900"><?= e($stuObj['name'] ?? 'Siswa Dihapus') ?></div>
                  <div class="text-xs font-mono text-slate-500"><?= e($stuObj['nis'] ?? '—') ?></div>
                </td>
                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap"><?= e($clsObj['name'] ?? '—') ?></td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border <?= $stCls ?>"><?= e($a['status']) ?></span>
                </td>
                <td class="py-3.5 px-4 text-xs text-slate-600"><?= e($a['note'] ?: '—') ?></td>
                <td class="py-2 px-3 text-right">
                  <div class="inline-flex items-center justify-end gap-1">
                    <?php if ($canManage): ?>
                      <button type="button" onclick="window.location.href='index.php?menu=absensi-ketidakhadiran&editAbsenceId=' + encodeURIComponent(<?= e(json_encode((string)$a['id'])) ?>)" title="Edit / Kirim Ulang untuk Menimpa" class="p-1.5 text-amber-700 hover:bg-amber-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                      <button type="button" onclick="confirmDeleteAbsence(<?= e(json_encode($a['id'])) ?>, <?= e(json_encode($stuObj['name'] ?? 'Siswa')) ?>, <?= e(json_encode($a['status'])) ?>, <?= e(json_encode($a['date'])) ?>)" title="Hapus catatan" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php else: ?>
                      <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr id="list-abs-empty-row" class="<?= count($filteredAbsences) > 0 ? 'hidden' : '' ?>">
              <td colspan="6" class="py-12 text-center text-sm text-slate-500">Belum ada catatan Sakit, Izin, atau Alpha untuk filter ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php elseif ($absSection === 'masuk-semua'): ?>
  <!-- KELAS MASUK SEMUA — CLEAN SIMPLE BREEZE (kmx-*) -->
  <style>
    @keyframes kmxColorFlow { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
    @keyframes kmxLineSlide { 0% { background-position: 0% 50%; } 100% { background-position: 240% 50%; } }
    @keyframes kmxTintBreathe { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }
    @keyframes kmxIconFloat { 0%, 100% { transform: translate3d(0, 0, 0) rotate(-2deg); } 50% { transform: translate3d(0, -3px, 0) rotate(2deg); } }
    @keyframes kmxIconOrbit { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    @keyframes kmxIconSway { 0%, 100% { transform: rotate(-9deg); } 50% { transform: rotate(9deg); } }
    @keyframes kmxIconPulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.12); } }
    @keyframes kmxIconBob { 0%, 100% { transform: translate3d(0, 0, 0); } 50% { transform: translate3d(0, -2.5px, 0); } }
    @keyframes kmxIconNudge { 0%, 100% { transform: translate3d(0, 0, 0); } 50% { transform: translate3d(3px, 0, 0); } }
    @keyframes kmxBarGrow { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    @keyframes kmxBtnSheen { 0% { transform: translate3d(-160%, 0, 0) skewX(-20deg); } 100% { transform: translate3d(280%, 0, 0) skewX(-20deg); } }
    @keyframes kmxSoftPulse { 0%, 100% { box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06); } 50% { box-shadow: 0 4px 14px -4px rgba(13, 148, 136, 0.36); } }
    @keyframes kmxFadeIn { from { opacity: 0; transform: translate3d(0, 6px, 0); } to { opacity: 1; transform: translate3d(0, 0, 0); } }
    .kmx-fade { animation: kmxFadeIn 0.32s cubic-bezier(0.16, 1, 0.3, 1) both; }
    .kmx-fade-1 { animation-delay: 0.04s; }
    .kmx-fade-2 { animation-delay: 0.08s; }
    .kmx-fade-3 { animation-delay: 0.12s; }
    .kmx-accent-line { background: linear-gradient(90deg, #0d9488, #0284c7, #6366f1, #10b981, #0d9488); background-size: 240% 100%; animation: kmxLineSlide 7s linear infinite; }
    .kmx-surface-tint { background: linear-gradient(110deg, #ffffff 0%, #f0fdfa 42%, #f0f9ff 72%, #eef2ff 100%); background-size: 220% 220%; animation: kmxTintBreathe 12s ease-in-out infinite; }
    .kmx-title-flow { background: linear-gradient(90deg, #0f766e, #0369a1, #4338ca, #0d9488, #0f766e); background-size: 240% auto; -webkit-background-clip: text; background-clip: text; color: transparent; animation: kmxColorFlow 8s ease-in-out infinite; }
    .kmx-icon-float { animation: kmxIconFloat 3.4s ease-in-out infinite; }
    .kmx-icon-orbit { animation: kmxIconOrbit 9s linear infinite; }
    .kmx-icon-sway { animation: kmxIconSway 2.6s ease-in-out infinite; }
    .kmx-icon-pulse { animation: kmxIconPulse 2.4s ease-in-out infinite; }
    .kmx-icon-bob { animation: kmxIconBob 2.8s ease-in-out infinite; }
    .kmx-icon-nudge { animation: kmxIconNudge 2s ease-in-out infinite; }
    .kmx-stat-bar { transform-origin: left center; background-size: 220% 100%; animation: kmxBarGrow 0.55s cubic-bezier(0.22, 1, 0.36, 1) both, kmxLineSlide 5s linear 0.55s infinite; }
    .kmx-row-tile { transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease; }
    .kmx-row-tile:hover { transform: translate3d(0, -1.5px, 0); box-shadow: 0 6px 14px -10px rgba(15, 23, 42, 0.22); }
    .kmx-btn-action { position: relative; overflow: hidden; background-image: linear-gradient(95deg, #0d9488 0%, #0284c7 50%, #4f46e5 100%); background-size: 220% 100%; animation: kmxColorFlow 5.5s ease-in-out infinite, kmxSoftPulse 3.6s ease-in-out infinite; transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, filter 0.18s ease; }
    .kmx-btn-action::after { content: ''; position: absolute; inset: 0; width: 38%; background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.36), transparent); transform: translate3d(-160%, 0, 0) skewX(-20deg); pointer-events: none; }
    .kmx-btn-action:hover:not(:disabled) { transform: translate3d(0, -1.5px, 0); filter: brightness(1.05); box-shadow: 0 8px 18px -8px rgba(2, 132, 199, 0.48); }
    .kmx-btn-action:hover:not(:disabled)::after { animation: kmxBtnSheen 0.72s cubic-bezier(0.16, 1, 0.3, 1); }
    .kmx-btn-action:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
    .kmx-btn-warn { position: relative; overflow: hidden; background-image: linear-gradient(95deg, #d97706 0%, #ea580c 50%, #e11d48 100%); background-size: 220% 100%; animation: kmxColorFlow 5s ease-in-out infinite; transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s ease, filter 0.18s ease; }
    .kmx-btn-warn::after { content: ''; position: absolute; inset: 0; width: 38%; background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.36), transparent); transform: translate3d(-160%, 0, 0) skewX(-20deg); pointer-events: none; }
    .kmx-btn-warn:hover:not(:disabled) { transform: translate3d(0, -1.5px, 0); filter: brightness(1.05); box-shadow: 0 8px 18px -8px rgba(234, 88, 12, 0.45); }
    .kmx-btn-warn:hover:not(:disabled)::after { animation: kmxBtnSheen 0.72s cubic-bezier(0.16, 1, 0.3, 1); }
    .kmx-btn-warn:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
    .kmx-btn-soft { position: relative; overflow: hidden; transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease; }
    .kmx-btn-soft:hover:not(:disabled) { transform: translate3d(0, -1px, 0); box-shadow: 0 5px 12px -8px rgba(15, 23, 42, 0.25); }
    .kmx-btn-soft:active:not(:disabled) { transform: translate3d(0, 0, 0) scale(0.96); }
    .kmx-btn-soft:hover .kmx-hover-spin { transform: rotate(180deg); }
    .kmx-btn-soft:hover .kmx-hover-shift, .kmx-btn-action:hover .kmx-hover-shift { transform: translate3d(3px, 0, 0); }
    .kmx-hover-spin, .kmx-hover-shift { transition: transform 0.26s cubic-bezier(0.16, 1, 0.3, 1); }
    .kmx-stat-item { transition: background-color 0.18s ease; }
    .kmx-stat-item:hover { background-color: #f8fafc; }
    .kmx-step-num { transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1); }
    .kmx-field:focus-within .kmx-step-num { transform: scale(1.12); }
    @media (prefers-reduced-motion: reduce) {
      .kmx-fade, .kmx-accent-line, .kmx-surface-tint, .kmx-title-flow, .kmx-icon-float, .kmx-icon-orbit, .kmx-icon-sway, .kmx-icon-pulse, .kmx-icon-bob, .kmx-icon-nudge, .kmx-stat-bar, .kmx-btn-action, .kmx-btn-warn, .kmx-btn-action:hover::after, .kmx-btn-warn:hover::after { animation: none !important; }
      .kmx-row-tile, .kmx-btn-action, .kmx-btn-warn, .kmx-btn-soft, .kmx-hover-spin, .kmx-hover-shift, .kmx-stat-item, .kmx-step-num { transition: none !important; }
      .kmx-row-tile:hover, .kmx-btn-action:hover:not(:disabled), .kmx-btn-action:active:not(:disabled), .kmx-btn-warn:hover:not(:disabled), .kmx-btn-warn:active:not(:disabled), .kmx-btn-soft:hover:not(:disabled), .kmx-btn-soft:active:not(:disabled), .kmx-btn-soft:hover .kmx-hover-spin, .kmx-btn-soft:hover .kmx-hover-shift, .kmx-btn-action:hover .kmx-hover-shift, .kmx-field:focus-within .kmx-step-num { transform: none !important; }
      .kmx-title-flow { color: #0f766e !important; background: none !important; -webkit-background-clip: border-box !important; background-clip: border-box !important; }
    }
  </style>

  <?php
    $denomFullClasses = max(1, $initTotalClassesCount);
    $pctFullKpi = $initTotalClassesCount > 0 ? max(8, (int)round(($initDateFullClassCount / $denomFullClasses) * 100)) : 8;
    $pctAbsKpi = $initTotalClassesCount > 0 ? max(8, (int)round(($initDateAbsClassCount / $denomFullClasses) * 100)) : 8;
    $pctPendKpi = $initTotalClassesCount > 0 ? max(8, (int)round(($initDatePendingClassCount / $denomFullClasses) * 100)) : 8;
  ?>
  <div class="space-y-4">
    <!-- Clean Header Card + Ultra-Compact 4-Stat Strip -->
    <section class="kmx-fade bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
      <div aria-hidden="true" class="kmx-accent-line h-1 w-full"></div>
      <div class="kmx-surface-tint px-4 py-3.5 sm:px-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="kmx-icon-float w-10 h-10 rounded-xl bg-teal-50 border border-teal-200/80 text-teal-600 flex items-center justify-center shrink-0">
            <i data-lucide="clipboard-check" class="w-5 h-5"></i>
          </div>
          <div class="min-w-0">
            <h2 class="kmx-title-flow text-lg sm:text-xl font-bold tracking-tight truncate"><?= e($subMeta[0]) ?></h2>
            <p class="text-xs text-slate-500 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
              <span class="font-mono tabular-nums"><?= $initTotalClassesCount ?> kelas</span>
              <span aria-hidden="true">&middot;</span>
              <span id="full-hero-date-full" class="font-mono tabular-nums"><?= $initDateFullClassCount ?> kelas 100% (<?= e(formatIndoDate($defaultEntryDate)) ?>)</span>
              <span aria-hidden="true">&middot;</span>
              <span class="font-mono tabular-nums"><?= $absActiveStudentsCount ?> siswa aktif</span>
            </p>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="index.php?menu=absensi-ketidakhadiran" class="kmx-btn-soft inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl whitespace-nowrap shrink-0">
            <i data-lucide="user-x" class="w-3.5 h-3.5 text-rose-500"></i>
            Sakit / Izin / Alpha
          </a>
          <a href="index.php?menu=absensi-data-masuk-semua" class="kmx-btn-action inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white rounded-xl shadow-xs whitespace-nowrap shrink-0">
            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
            Data Masuk Semua
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 kmx-hover-shift"></i>
          </a>
        </div>
      </div>

      <!-- Compact 4-Stat Strip -->
      <div class="grid grid-cols-2 sm:grid-cols-4 border-t border-slate-200/80 divide-x divide-y sm:divide-y-0 divide-slate-200/80 bg-white">
        <div class="kmx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="full-kpi-full-label" class="text-[11px] font-semibold text-emerald-700 truncate">Kelas 100% (<?= e(formatIndoDate($defaultEntryDate)) ?>)</div>
              <div class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight">
                <span id="full-kpi-full"><?= $initDateFullClassCount ?></span><span class="text-xs font-medium text-slate-400 ml-1">/ <?= $initTotalClassesCount ?></span>
              </div>
            </div>
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 kmx-icon-pulse shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-emerald-100 overflow-hidden">
            <div id="full-kpi-bar-full" class="kmx-stat-bar h-full rounded-full bg-gradient-to-r from-emerald-400 via-teal-400 to-cyan-500" style="width: <?= $pctFullKpi ?>%"></div>
          </div>
        </div>

        <div class="kmx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="full-kpi-abs-label" class="text-[11px] font-semibold text-amber-700 truncate">Ada Absen (<?= e(formatIndoDate($defaultEntryDate)) ?>)</div>
              <div class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight">
                <span id="full-kpi-abs"><?= $initDateAbsClassCount ?></span><span class="text-xs font-medium text-slate-400 ml-1">kls</span>
              </div>
            </div>
            <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-500 kmx-icon-sway shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-amber-100 overflow-hidden">
            <div id="full-kpi-bar-abs" class="kmx-stat-bar h-full rounded-full bg-gradient-to-r from-amber-400 via-orange-400 to-amber-500" style="width: <?= $pctAbsKpi ?>%"></div>
          </div>
        </div>

        <div class="kmx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div id="full-kpi-pending-label" class="text-[11px] font-semibold text-sky-700 truncate">Belum Dicatat (<?= e(formatIndoDate($defaultEntryDate)) ?>)</div>
              <div class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight">
                <span id="full-kpi-pending"><?= $initDatePendingClassCount ?></span><span class="text-xs font-medium text-slate-400 ml-1">kls</span>
              </div>
            </div>
            <i data-lucide="clock" class="w-4 h-4 text-sky-500 kmx-icon-bob shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-sky-100 overflow-hidden">
            <div id="full-kpi-bar-pending" class="kmx-stat-bar h-full rounded-full bg-gradient-to-r from-sky-400 via-blue-400 to-indigo-500" style="width: <?= $pctPendKpi ?>%"></div>
          </div>
        </div>

        <div class="kmx-stat-item px-4 py-2.5">
          <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div class="text-[11px] font-semibold text-indigo-700 truncate">Arsip Masuk Semua</div>
              <div class="text-lg font-bold text-slate-900 font-mono tabular-nums leading-tight">
                <span id="full-kpi-archive"><?= $initTotalFullArchiveCount ?></span><span class="text-xs font-medium text-slate-400 ml-1">catatan</span>
              </div>
            </div>
            <i data-lucide="clipboard-check" class="w-4 h-4 text-indigo-500 kmx-icon-nudge shrink-0"></i>
          </div>
          <div class="mt-1.5 h-1 w-full rounded-full bg-indigo-100 overflow-hidden">
            <div class="kmx-stat-bar h-full rounded-full bg-gradient-to-r from-indigo-400 via-violet-400 to-sky-500" style="width: <?= $initTotalFullArchiveCount > 0 ? 82 : 12 ?>%"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- Cek Cepat Kehadiran Penuh Hari Ini -->
    <div class="kmx-fade kmx-fade-1 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
      <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <span class="kmx-icon-orbit w-8 h-8 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
            <i data-lucide="sun" class="w-4 h-4"></i>
          </span>
          <div>
            <h3 class="text-sm sm:text-base font-bold text-slate-900">Cek Cepat Kehadiran Penuh Hari Ini (<?= e(formatIndoDate($today)) ?>)</h3>
            <p class="text-xs text-slate-500">Pilih tingkat lalu kelas untuk menandai 100% hadir dengan sekali klik.</p>
          </div>
        </div>
        <div class="flex items-center gap-2 px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-mono tabular-nums font-semibold text-emerald-700 whitespace-nowrap shrink-0">
          <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
          <span id="quick-full-counter">0 / 0 kelas 100%</span>
        </div>
      </div>

      <div class="p-4 sm:p-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="kmx-field">
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <label for="quick-grade-level" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                <span class="kmx-step-num inline-flex items-center justify-center w-5 h-5 rounded-md bg-teal-600 text-white text-[11px] font-bold font-mono tabular-nums">1</span>
                <span>Pilih Tingkat Kelas</span>
              </label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700">
                  <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="quick-grade-level" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
              <?php foreach ($gradeLevels as $gl): ?>
                <option value="<?= e($gl) ?>" <?= $filterGrade === $gl ? 'selected' : '' ?>><?= e($gl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="kmx-field">
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <label for="quick-class-choice" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                <span class="kmx-step-num inline-flex items-center justify-center w-5 h-5 rounded-md bg-sky-600 text-white text-[11px] font-bold font-mono tabular-nums">2</span>
                <span>Pilih Kelas</span>
              </label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700">
                  <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="quick-class-choice" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-sky-500 transition-colors"></select>
          </div>
        </div>

        <div id="quick-full-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
      </div>
    </div>

    <?php if ($canManage): ?>
      <!-- Form Catat Kelas Masuk Semua -->
      <form id="full-form" class="kmx-fade kmx-fade-2 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2.5">
            <span class="kmx-icon-float w-8 h-8 rounded-lg bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center shrink-0">
              <i data-lucide="clipboard-check" class="w-4 h-4"></i>
            </span>
            <div>
              <h3 id="full-form-heading" class="text-sm sm:text-base font-bold text-slate-900">Formulir Catat Kelas Masuk Semua</h3>
              <p class="text-xs text-slate-500">Simpan kehadiran penuh 100% (nihil Sakit/Izin/Alpha) untuk tanggal tertentu.</p>
            </div>
          </div>
          <a href="index.php?menu=absensi-data-masuk-semua" class="kmx-btn-soft inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-teal-700 bg-white hover:bg-teal-50 border border-teal-200 rounded-xl whitespace-nowrap shrink-0">
            Data Kelas Masuk Semua
            <i data-lucide="arrow-right" class="w-3.5 h-3.5 kmx-hover-shift"></i>
          </a>
        </div>

        <div class="p-4 sm:p-5 space-y-4">
          <div id="full-msg" class="hidden text-xs rounded-xl px-4 py-3"></div>
          <div id="full-overwrite-banner" class="hidden text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-2">
            <div id="full-overwrite-text"></div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" id="full-load-existing-btn" onclick="loadExistingFullIntoForm()" class="hidden px-3 py-1.5 text-xs font-semibold text-amber-800 bg-white border border-amber-300 hover:bg-amber-50 rounded-lg cursor-pointer whitespace-nowrap">
                Muat Data Lama
              </button>
              <button type="button" id="full-cancel-edit-btn" onclick="cancelEditFull()" class="hidden px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 rounded-lg cursor-pointer whitespace-nowrap">
                Batal Edit
              </button>
            </div>
          </div>

          <input type="hidden" id="full-replace-id" value="">

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="kmx-field lg:col-span-3">
              <label for="full-date" class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal</label>
              <input id="full-date" type="date" required value="<?= e($defaultEntryDate) ?>" onchange="checkFullDuplicateState(); renderFullDateKpis();" class="w-full px-3 py-2 text-sm font-mono border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
            </div>
            <div class="kmx-field lg:col-span-3">
              <div class="flex items-center justify-between gap-1.5 mb-1.5">
                <label for="full-grade-level" class="block text-xs font-semibold text-slate-700">Kelas Tingkat</label>
                <?php if ($isLockClass): ?>
                  <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-amber-700">
                    <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                  </span>
                <?php endif; ?>
              </div>
              <select id="full-grade-level" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-sm border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                <option value="">-- Pilih Kelas Tingkat --</option>
                <?php foreach ($gradeLevels as $gl): ?>
                  <option value="<?= e($gl) ?>" <?= (($isLockClass || $gradeParamProvided) && $filterGrade === $gl) ? 'selected' : '' ?>><?= e($gl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="kmx-field lg:col-span-3">
              <div class="flex items-center justify-between gap-1.5 mb-1.5">
                <label for="full-class-select" class="block text-xs font-semibold text-slate-700">Pilih Kelas</label>
                <?php if ($isLockClass): ?>
                  <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-amber-700">
                    <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                  </span>
                <?php endif; ?>
              </div>
              <select id="full-class-select" <?= $isLockClass ? 'disabled' : '' ?> onchange="checkFullDuplicateState()" class="w-full px-3 py-2 text-sm border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-sky-500 transition-colors"></select>
            </div>
            <div class="lg:col-span-3">
              <button id="full-submit-btn" type="submit" disabled class="kmx-btn-action w-full inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50 rounded-xl shadow-xs whitespace-nowrap shrink-0 cursor-pointer">
                <i data-lucide="clipboard-check" class="w-4 h-4 shrink-0"></i>
                <span id="full-submit-label">Simpan 100%</span>
              </button>
            </div>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </div>

<?php elseif ($absSection === 'data-masuk-semua'):
  $dmsDates = [];
  $dmsClasses = [];
  foreach ($filteredFull as $ff) {
      if (!empty($ff['date'])) $dmsDates[(string)$ff['date']] = true;
      if (!empty($ff['classId'])) $dmsClasses[(string)$ff['classId']] = true;
  }
?>
  <!-- DATA KELAS MASUK SEMUA (NIHIL KETIDAKHADIRAN) -->
  <div class="space-y-2.5">
    <!-- Colorful Compact KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
      <div class="bg-gradient-to-br from-emerald-50 via-white to-teal-50/80 border border-emerald-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up">
        <div class="h-1 bg-gradient-to-r from-emerald-500 to-teal-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-emerald-700">Total Ditampilkan</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($filteredFull) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-teal-50 via-white to-cyan-50/80 border border-teal-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-1">
        <div class="h-1 bg-gradient-to-r from-teal-500 to-cyan-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-teal-700">Hari Tercatat</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($dmsDates) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-teal-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="calendar-days" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-sky-50 via-white to-blue-50/80 border border-sky-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-2">
        <div class="h-1 bg-gradient-to-r from-sky-500 to-blue-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-sky-700">Kelas Tercatat</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($dmsClasses) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="school" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
      <div class="bg-gradient-to-br from-indigo-50 via-white to-purple-50/80 border border-indigo-200/90 rounded-xl overflow-hidden shadow-2xs cbt-fade-up cbt-stagger-3">
        <div class="h-1 bg-gradient-to-r from-indigo-500 to-purple-600"></div>
        <div class="px-3 py-2 flex items-center justify-between gap-2">
          <div>
            <div class="text-[10.5px] font-bold text-indigo-700">Total Semua Arsip</div>
            <div class="text-xl font-extrabold text-slate-900 font-mono tabular-nums leading-tight"><?= count($fullAttendance) ?></div>
          </div>
          <span class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 text-white flex items-center justify-center shrink-0 shadow-xs">
            <i data-lucide="award" class="w-4 h-4"></i>
          </span>
        </div>
      </div>
    </div>
    <?php if ($isAdmin): ?>
      <div id="confirm-delete-all-full-banner" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs">
        <div class="text-xs text-rose-900">
          <span class="font-bold">Konfirmasi Hapus Semua Kelas Masuk Semua: </span>
          Seluruh <?= count($fullAttendance) ?> catatan arsip kelas masuk semua (Nihil Ketidakhadiran) akan dipindahkan ke Arsip Data Terhapus.
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="toggleDeleteAllFullBanner(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-100 border border-slate-300 rounded-lg cursor-pointer">Batal</button>
          <button type="button" id="btn-confirm-delete-all-full" onclick="executeDeleteAllFull()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-50 rounded-lg cursor-pointer">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Ya, Hapus Semua
          </button>
        </div>
      </div>
    <?php endif; ?>

    <div class="bg-white border border-emerald-100 rounded-xl overflow-hidden shadow-xs">
      <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500"></div>
      <div class="px-3.5 py-2.5 bg-gradient-to-r from-emerald-50/70 via-white to-teal-50/50 border-b border-emerald-100 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-base font-semibold text-slate-900">Arsip Data Kelas Masuk Semua (Nihil Ketidakhadiran)</h3>
          <p class="text-xs text-slate-500 mt-0.5">Penyimpanan terpisah khusus untuk hari dengan kehadiran kelas 100%</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <?php if ($canManage): ?>
            <a href="index.php?menu=absensi-masuk-semua" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 hover:underline whitespace-nowrap shrink-0">
              Catat Kelas Masuk Semua &rarr;
            </a>
          <?php endif; ?>
          <span id="list-full-count-badge" class="text-xs font-mono tabular-nums font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg whitespace-nowrap"><?= count($filteredFull) ?> catatan</span>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="toggleDeleteAllFullBanner(true)" <?= count($fullAttendance) === 0 ? 'disabled' : '' ?> class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 disabled:opacity-50 rounded-xl shadow-xs transition-colors whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
            </button>
          <?php else: ?>
            <button type="button" disabled aria-disabled="true" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-xl whitespace-nowrap shrink-0 cursor-not-allowed opacity-75">
              <i data-lucide="lock" class="w-3.5 h-3.5"></i> Hapus Semua
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Filter Tingkat, Kelas, Tanggal & Pencarian -->
      <div class="p-2.5 sm:px-3.5 bg-slate-50/80 border-b border-emerald-100/80 space-y-2.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-full-grade" class="block text-xs font-semibold text-slate-700">1. Pilih Kelas Tingkat</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-full-grade" onchange="handleListFullGradeChange()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600">
              <?php if (!$isLockClass): ?>
                <option value="ALL" <?= $filterGrade === 'ALL' ? 'selected' : '' ?>>Semua Tingkat</option>
              <?php endif; ?>
              <?php foreach ($gradeLevels as $lvl): ?>
                <option value="<?= e($lvl) ?>" <?= $filterGrade === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="lg:col-span-3">
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="list-full-class" class="block text-xs font-semibold text-slate-700">2. Pilih Kelas</label>
              <?php if ($isLockClass): ?>
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 rounded-md">
                  <i data-lucide="lock" class="w-2.5 h-2.5"></i> Terkunci
                </span>
              <?php endif; ?>
            </div>
            <select id="list-full-class" onchange="applyListFullFilter()" <?= $isLockClass ? 'disabled' : '' ?> class="w-full px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg bg-white text-slate-800 disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed focus:outline-none focus:ring-2 focus:ring-emerald-600"></select>
          </div>

          <div class="lg:col-span-3">
            <label for="list-full-date" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
            <input id="list-full-date" type="date" value="<?= e($filterDate) ?>" onchange="applyListFullFilter()" class="w-full px-2.5 py-1.5 text-xs font-mono border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600" />
          </div>

          <div class="lg:col-span-3 flex items-center gap-1.5">
            <div class="relative flex-1">
              <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
              <input id="list-full-search" type="text" value="<?= e($searchQuery) ?>" oninput="applyListFullFilter()" placeholder="Cari kelas / pencatat..." class="w-full pl-8 pr-2.5 py-2 text-xs border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-600" />
            </div>
            <button id="list-full-reset-btn" type="button" onclick="resetListFullFilter()" title="Reset filter" class="hidden p-2 text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-200/70 border border-slate-300 rounded-lg bg-white transition-colors cursor-pointer">
              <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
          </div>
        </div>

        <div id="list-full-active-chips" class="hidden flex flex-wrap items-center gap-1.5 pt-1 text-[11px]"></div>
      </div>

      <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
        <table class="w-full text-sm">
          <thead class="sticky top-0 z-10">
            <tr class="border-b border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-teal-50 text-left text-xs font-semibold text-emerald-950">
              <th class="py-2 px-3">Tanggal</th>
              <th class="py-2 px-2.5">Kelas</th>
              <th class="py-2 px-2.5 text-right">Total Hadir</th>
              <th class="py-2 px-2.5">Pencatat</th>
              <th class="py-2 px-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="list-full-tbody" class="divide-y divide-slate-100">
            <?php foreach ($fullSorted as $item):
              $clsObj = $classMap[$item['classId']] ?? null;
              $clsGrade = (string)($clsObj['gradeLevel'] ?? '');
              $searchHay = mb_strtolower(($clsObj['name'] ?? '') . ' ' . ($item['recordedBy'] ?? '') . ' ' . ($item['note'] ?? ''));
              $rowHidden = !$matchesTiered((string)$item['classId'])
                || ($filterDate !== '' && (string)$item['date'] !== $filterDate)
                || ($searchQuery !== '' && !str_contains($searchHay, mb_strtolower($searchQuery)));
            ?>
              <tr class="list-full-row hover:bg-emerald-50/35 transition-colors <?= $rowHidden ? 'hidden' : '' ?>"
                  data-grade="<?= e($clsGrade) ?>"
                  data-class-id="<?= e((string)$item['classId']) ?>"
                  data-date="<?= e((string)$item['date']) ?>"
                  data-search="<?= e($searchHay) ?>">
                <td class="py-2 px-3 font-mono tabular-nums text-xs text-slate-600 whitespace-nowrap"><?= e(formatIndoDate((string)($item['date'] ?? ''))) ?></td>
                <td class="py-3.5 px-4 font-semibold text-slate-900 whitespace-nowrap"><?= e($clsObj['name'] ?? '—') ?></td>
                <td class="py-3.5 px-4 text-right font-mono tabular-nums font-semibold text-emerald-700 whitespace-nowrap"><?= (int)$item['totalStudents'] ?> / <?= (int)$item['totalStudents'] ?> (100%)</td>
                <td class="py-3.5 px-4 text-xs text-slate-700"><?= e($item['recordedBy']) ?></td>
                <td class="py-2 px-3 text-right">
                  <div class="inline-flex items-center justify-end gap-1">
                    <?php if ($canManage): ?>
                      <button type="button" onclick="window.location.href='index.php?menu=absensi-masuk-semua&editFullId=' + encodeURIComponent(<?= e(json_encode((string)$item['id'])) ?>)" title="Edit / Kirim Ulang untuk Menimpa" class="p-1.5 text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                      </button>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                      <button type="button" onclick="confirmDeleteFull(<?= e(json_encode($item['id'])) ?>, <?= e(json_encode($clsObj['name'] ?? 'Kelas')) ?>, <?= e(json_encode($item['date'])) ?>)" title="Hapus catatan" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                      </button>
                    <?php else: ?>
                      <button type="button" disabled aria-disabled="true" data-delete-locked="1" title="Terkunci — hanya akun Administrator yang dapat menghapus" class="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"><i data-lucide="lock" class="w-4 h-4"></i></button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr id="list-full-empty-row" class="<?= count($filteredFull) > 0 ? 'hidden' : '' ?>">
              <td colspan="5" class="py-12 text-center text-sm text-slate-500">Belum ada catatan kelas masuk semua untuk filter ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php elseif ($absSection === 'status-hari-ini'):
  $displayStatusClasses = $filterClassId !== 'ALL'
      ? array_values(array_filter($classesByGrade, static fn (array $c): bool => (string)$c['id'] === $filterClassId))
      : $classesByGrade;
  $teacherByClassMap = [];
  foreach ($homeroomTeachers as $ht) {
      if (!empty($ht['classId'])) {
          $teacherByClassMap[(string)$ht['classId']] = (string)($ht['name'] ?? '');
      }
  }
  $activeStudentsAll = array_values(array_filter($students, static fn (array $s): bool => strcasecmp(trim((string)($s['status'] ?? '')), 'Aktif') === 0));
  $absByClassToday = [];
  foreach ($absences as $a) {
      if ((string)($a['date'] ?? '') === $statusDate) {
          $absByClassToday[(string)$a['classId']][] = $a;
      }
  }
  $fullByClassToday = [];
  foreach ($fullAttendance as $f) {
      if ((string)($f['date'] ?? '') === $statusDate) {
          $fullByClassToday[(string)$f['classId']] = true;
      }
  }
  $stuCntByClass = [];
  foreach ($activeStudentsAll as $s) {
      $cid = (string)($s['classId'] ?? '');
      $stuCntByClass[$cid] = ($stuCntByClass[$cid] ?? 0) + 1;
  }
?>
  <!-- STATUS KELAS HARI INI -->
  <div class="bg-white border border-indigo-100 rounded-xl overflow-hidden shadow-xs">
    <div class="h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500"></div>
    <div class="px-3.5 py-2.5 bg-gradient-to-r from-indigo-50/75 via-sky-50/40 to-white border-b border-indigo-100 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-start gap-3">
        <span class="p-2 rounded-lg bg-indigo-100 text-indigo-700 shrink-0 mt-0.5">
          <i data-lucide="school" class="w-4 h-4"></i>
        </span>
        <div>
          <h3 class="text-base font-semibold text-slate-900">
            Status Kelas <?= $statusDate === $today ? 'Hari Ini' : e('Tanggal ' . $statusDate) ?>
          </h3>
          <p class="text-xs text-slate-500 mt-0.5">
            <?= e($formatFullIndoDatePhp($statusDate)) ?> &middot; Menampilkan <?= count($displayStatusClasses) ?> kelas
          </p>
        </div>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-slate-200 bg-slate-50/80 text-left text-xs font-semibold text-slate-600">
            <th class="py-2 px-3">Kelas</th>
            <th class="py-2 px-2.5">Tingkat</th>
            <th class="py-2 px-2.5">Wali Kelas</th>
            <th class="py-2 px-2.5 text-right">Siswa Aktif</th>
            <th class="py-2 px-3">Kehadiran</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($displayStatusClasses as $cls):
            $cid = (string)$cls['id'];
            $stuCnt = $stuCntByClass[$cid] ?? 0;
            $absList = $absByClassToday[$cid] ?? [];
            $sCnt = count(array_filter($absList, static fn (array $a): bool => ($a['status'] ?? '') === 'Sakit'));
            $iCnt = count(array_filter($absList, static fn (array $a): bool => ($a['status'] ?? '') === 'Izin'));
            $aCnt = count(array_filter($absList, static fn (array $a): bool => ($a['status'] ?? '') === 'Alpha'));
            $isFullDay = !empty($fullByClassToday[$cid]);
            $waliName = ($teacherByClassMap[$cid] ?? '') !== '' ? $teacherByClassMap[$cid] : (trim((string)($cls['homeroomTeacher'] ?? '')) ?: '—');
          ?>
            <tr class="hover:bg-indigo-50/30 transition-colors">
              <td class="py-2 px-3 font-semibold text-slate-900 whitespace-nowrap"><?= e($cls['name']) ?></td>
              <td class="py-3.5 px-4 text-xs font-medium text-violet-700 whitespace-nowrap"><?= e($cls['gradeLevel']) ?></td>
              <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap"><?= e($waliName) ?></td>
              <td class="py-3.5 px-4 text-right font-mono tabular-nums text-slate-700 whitespace-nowrap"><?= $stuCnt ?></td>
              <td class="py-2 px-3 whitespace-nowrap">
                <?php if ($isFullDay): ?>
                  <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                    Masuk Semua (100%)
                  </span>
                <?php elseif (count($absList) > 0): ?>
                  <span class="text-xs font-medium text-amber-800">
                    <?= count($absList) ?> tidak hadir (S:<?= $sCnt ?> &middot; I:<?= $iCnt ?> &middot; A:<?= $aCnt ?>)
                  </span>
                <?php else: ?>
                  <span class="text-xs text-slate-500">Belum dicatat hari ini</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (count($displayStatusClasses) === 0): ?>
            <tr>
              <td colspan="5" class="py-12 text-center text-sm text-slate-500">
                Belum ada data kelas yang sesuai dengan filter tingkat atau kelas.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
