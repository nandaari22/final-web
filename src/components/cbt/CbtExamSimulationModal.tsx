import React, { useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';
import {
  BookOpenCheck,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Clock,
  Eye,
  Flag,
  Image as ImageIcon,
  LayoutGrid,
  Minus,
  Play,
  Plus,
  RotateCcw,
  Shuffle,
  Video,
  Volume2,
  X,
} from 'lucide-react';
import type { CbtPaketSoal, CbtSoal } from './types.ts';
import { MathText } from './MathText.tsx';
import { resolveMediaAssetUrl } from '../../utils/loginDefaults';

interface CbtExamSimulationModalProps {
  paket: CbtPaketSoal;
  mapelName: string;
  soalList: CbtSoal[];
  onClose: () => void;
}

interface SimOption {
  origNum: number;
  letter: string;
  text: string;
  image: string;
}

interface SimItem {
  soal: CbtSoal;
  jenis: 1 | 2;
  options: SimOption[];
}

interface SimAnswerState {
  origNum?: number;
  displayLetter?: string;
  essay?: string;
}

function shuffleArr<T>(arr: T[]): T[] {
  const copy = [...arr];
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  return copy;
}

function formatSeconds(sec: number): string {
  const s = Math.max(0, Math.floor(sec));
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  const r = s % 60;
  return [h, m, r].map((v) => String(v).padStart(2, '0')).join(':');
}

function isPlayableMediaUrl(raw?: string): boolean {
  const s = String(raw || '').trim();
  return /^(data:|blob:|https?:\/\/|\/)/i.test(s);
}

function getNormalizedWeights(pilRaw: unknown, esaiRaw: unknown): { pil: number; esai: number } {
  const p = Number(pilRaw);
  const e = Number(esaiRaw);
  const hp = pilRaw !== null && pilRaw !== undefined && pilRaw !== '' && Number.isFinite(p);
  const he = esaiRaw !== null && esaiRaw !== undefined && esaiRaw !== '' && Number.isFinite(e);
  if (!hp && !he) return { pil: 70, esai: 30 };
  if (hp && !he) {
    const pil = Math.max(0, Math.min(100, Math.round(p)));
    return { pil, esai: 100 - pil };
  }
  if (!hp && he) {
    const esai = Math.max(0, Math.min(100, Math.round(e)));
    return { pil: 100 - esai, esai };
  }
  const sum = p + e;
  if (sum === 100 && p >= 0 && e >= 0) return { pil: Math.round(p), esai: Math.round(e) };
  if (sum > 0 && p >= 0 && e >= 0) {
    const pil = Math.max(0, Math.min(100, Math.round((p / sum) * 100)));
    return { pil, esai: 100 - pil };
  }
  return { pil: 70, esai: 30 };
}

function isSimAnswered(ans: SimAnswerState | undefined, jenis: 1 | 2): boolean {
  if (!ans) return false;
  if (jenis === 2) return String(ans.essay || '').trim() !== '';
  return typeof ans.origNum === 'number' && ans.origNum >= 1 && ans.origNum <= 5;
}

const DEFAULT_DURATION_SEC = 90 * 60;

export const CbtExamSimulationModal: React.FC<CbtExamSimulationModalProps> = ({
  paket,
  mapelName,
  soalList,
  onClose,
}) => {
  const [acakSoal, setAcakSoal] = useState(false);
  const [acakOpsi, setAcakOpsi] = useState(false);
  const [runSeed, setRunSeed] = useState(0);
  const [currentIdx, setCurrentIdx] = useState(0);
  const [answers, setAnswers] = useState<Record<number, SimAnswerState>>({});
  const [raguMap, setRaguMap] = useState<Record<number, boolean>>({});
  const [remainingSec, setRemainingSec] = useState(DEFAULT_DURATION_SEC);
  const [fontScale, setFontScale] = useState<number>(1);
  const [showGrid, setShowGrid] = useState(false);
  const [finished, setFinished] = useState(false);
  const [mediaLoadFailed, setMediaLoadFailed] = useState<Record<string, boolean>>({});

  const items: SimItem[] = useMemo(() => {
    const pgAll = soalList
      .filter((s) => Number(s.XJenisSoal || 1) === 1)
      .sort(
        (a, b) =>
          (Number(a.XNomerSoal) || 0) - (Number(b.XNomerSoal) || 0) ||
          (Number(a.Urut) || 0) - (Number(b.Urut) || 0)
      );
    const esaiAll = soalList
      .filter((s) => Number(s.XJenisSoal || 1) === 2)
      .sort(
        (a, b) =>
          (Number(a.XNomerSoal) || 0) - (Number(b.XNomerSoal) || 0) ||
          (Number(a.Urut) || 0) - (Number(b.Urut) || 0)
      );

    const pgPool = acakSoal ? shuffleArr(pgAll) : pgAll;
    const esaiPool = acakSoal ? shuffleArr(esaiAll) : esaiAll;

    const tampilPg =
      paket.XTampilPilGanda != null && Number(paket.XTampilPilGanda) > 0
        ? Number(paket.XTampilPilGanda)
        : 0;
    const tampilEsai =
      paket.XTampilEsai != null && Number(paket.XTampilEsai) > 0
        ? Number(paket.XTampilEsai)
        : 0;

    const ordered = [
      ...(tampilPg > 0 ? pgPool.slice(0, tampilPg) : pgPool),
      ...(tampilEsai > 0 ? esaiPool.slice(0, tampilEsai) : esaiPool),
    ];

    const maxJum = Math.max(4, Math.min(5, Number(paket.XJumPilihan || 5)));

    return ordered.map((soal) => {
      const jenis: 1 | 2 = Number(soal.XJenisSoal || 1) === 2 ? 2 : 1;
      if (jenis === 2) {
        return { soal, jenis, options: [] };
      }

      const rawOptions: Array<{ origNum: number; text: string; image: string }> = [];
      for (let n = 1; n <= 5; n++) {
        const text = String((soal as unknown as Record<string, unknown>)[`XJawab${n}`] || '').trim();
        const image = String((soal as unknown as Record<string, unknown>)[`XGambarJawab${n}`] || '').trim();
        if (n <= maxJum || text !== '' || image !== '') {
          if (text !== '' || image !== '') {
            rawOptions.push({ origNum: n, text, image });
          }
        }
      }

      const shouldShuffleOpts =
        acakOpsi && String(soal.XAcakOpsi || 'Y').toUpperCase() !== 'T';
      const orderedOpts = shouldShuffleOpts ? shuffleArr(rawOptions) : rawOptions;
      const letters = ['A', 'B', 'C', 'D', 'E'];

      return {
        soal,
        jenis,
        options: orderedOpts.map((opt, idx) => ({
          ...opt,
          letter: letters[idx] || String(idx + 1),
        })),
      };
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [soalList, paket, acakSoal, acakOpsi, runSeed]);

  useEffect(() => {
    const prevOverflow = document.body.style.overflow;
    const prevOverscroll = document.documentElement.style.overscrollBehavior;
    document.body.style.overflow = 'hidden';
    document.documentElement.style.overscrollBehavior = 'none';
    document.documentElement.classList.add('cbt-exam-locked');
    document.body.classList.add('cbt-exam-locked');
    return () => {
      document.body.style.overflow = prevOverflow;
      document.documentElement.style.overscrollBehavior = prevOverscroll;
      document.documentElement.classList.remove('cbt-exam-locked');
      document.body.classList.remove('cbt-exam-locked');
    };
  }, []);

  useEffect(() => {
    if (finished || items.length === 0) return;
    const timer = window.setInterval(() => {
      setRemainingSec((prev) => {
        if (prev <= 1) {
          setFinished(true);
          return 0;
        }
        return prev - 1;
      });
    }, 1000);
    return () => window.clearInterval(timer);
  }, [finished, items.length]);

  useEffect(() => {
    if (currentIdx >= items.length && items.length > 0) {
      setCurrentIdx(0);
    }
  }, [items.length, currentIdx]);

  const handleReset = () => {
    setAnswers({});
    setRaguMap({});
    setCurrentIdx(0);
    setRemainingSec(DEFAULT_DURATION_SEC);
    setFinished(false);
    setShowGrid(false);
    setRunSeed((n) => n + 1);
  };

  const stats = useMemo(() => {
    let answered = 0;
    let ragu = 0;
    for (const it of items) {
      if (isSimAnswered(answers[it.soal.Urut], it.jenis)) answered++;
      if (raguMap[it.soal.Urut]) ragu++;
    }
    const total = items.length;
    const pct = total > 0 ? Math.round((answered / total) * 100) : 0;
    return { total, answered, ragu, pct };
  }, [items, answers, raguMap]);

  const summary = useMemo(() => {
    let pgTotal = 0;
    let pgBenar = 0;
    let pgSalah = 0;
    let esaiTotal = 0;
    let esaiDijawab = 0;
    const weights = getNormalizedWeights(paket.XPersenPil, paket.XPersenEsai);

    const details = items.map((it, idx) => {
      const ans = answers[it.soal.Urut];
      if (it.jenis === 1) {
        pgTotal++;
        const answered = isSimAnswered(ans, 1);
        const kunci = Number(it.soal.XKunciJawaban || 0);
        if (!answered) {
          return { idx, urut: it.soal.Urut, status: 'kosong' as const };
        }
        if (ans?.origNum === kunci) {
          pgBenar++;
          return { idx, urut: it.soal.Urut, status: 'benar' as const };
        }
        pgSalah++;
        return { idx, urut: it.soal.Urut, status: 'salah' as const };
      }
      esaiTotal++;
      const answered = isSimAnswered(ans, 2);
      if (answered) esaiDijawab++;
      return {
        idx,
        urut: it.soal.Urut,
        status: answered ? ('manual' as const) : ('kosong' as const),
      };
    });

    const nilaiPg = pgTotal > 0 ? Number(((pgBenar / pgTotal) * 100).toFixed(2)) : 0;
    const effectivePilWeight = esaiTotal > 0 ? weights.pil / 100 : 1;
    const totalOtomatis = pgTotal > 0 ? Number((nilaiPg * effectivePilWeight).toFixed(2)) : 0;

    return {
      pgTotal,
      pgBenar,
      pgSalah,
      esaiTotal,
      esaiDijawab,
      nilaiPg,
      totalOtomatis,
      weights,
      details,
    };
  }, [items, answers, paket.XPersenPil, paket.XPersenEsai]);

  const currentItem = items[currentIdx];
  const fontPct = Math.round(fontScale * 100);
  const decreaseFontScale = () =>
    setFontScale((s) => Math.max(0.75, Math.round((s - 0.25) * 100) / 100));
  const increaseFontScale = () =>
    setFontScale((s) => Math.min(3, Math.round((s + 0.25) * 100) / 100));
  const elapsedSec = Math.max(0, DEFAULT_DURATION_SEC - remainingSec);

  const timerBadgeClass =
    remainingSec <= 300
      ? 'bg-rose-50 border border-rose-200 text-rose-700'
      : remainingSec <= 900
        ? 'bg-amber-50 border border-amber-200 text-amber-800'
        : 'bg-sky-50 border border-sky-200 text-sky-800';

  const overlay = (
    <div className="fixed inset-0 z-[140] min-h-[100dvh] bg-slate-100 overflow-y-auto overscroll-none">
      <div className="max-w-7xl mx-auto p-2 sm:p-5 lg:p-8 space-y-4 sm:space-y-5">
        {/* Simulation Top Bar */}
        <div className="bg-gradient-to-r from-indigo-900 via-sky-900 to-teal-900 text-slate-100 rounded-2xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2.5 text-xs shadow-sm">
          <div className="flex items-center gap-2 min-w-0">
            <Eye className="w-4 h-4 text-cyan-300 shrink-0" />
            <span className="font-semibold text-cyan-200 whitespace-nowrap">
              Simulasi Ujian Siswa
            </span>
            <span className="text-slate-200 hidden md:inline truncate">
              &middot; Pratinjau layar ujian ({paket.XKodeSoal}) &middot; Jawaban simulasi tidak disimpan ke database.
            </span>
          </div>

          <div className="flex flex-wrap items-center gap-2 shrink-0">
            <label className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 border border-white/20 cursor-pointer hover:bg-white/15">
              <input
                type="checkbox"
                checked={acakSoal}
                onChange={(e) => {
                  setAcakSoal(e.target.checked);
                  setCurrentIdx(0);
                  setRunSeed((n) => n + 1);
                }}
                className="accent-cyan-400"
              />
              <Shuffle className="w-3 h-3" />
              <span>Acak Soal</span>
            </label>
            <label className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 border border-white/20 cursor-pointer hover:bg-white/15">
              <input
                type="checkbox"
                checked={acakOpsi}
                onChange={(e) => {
                  setAcakOpsi(e.target.checked);
                  setRunSeed((n) => n + 1);
                }}
                className="accent-cyan-400"
              />
              <span>Acak Opsi</span>
            </label>
            <button
              type="button"
              onClick={handleReset}
              className="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold inline-flex items-center gap-1 cursor-pointer"
            >
              <RotateCcw className="w-3 h-3" /> Reset
            </button>
            <button
              type="button"
              onClick={onClose}
              className="px-3 py-1 rounded-lg bg-rose-500 hover:bg-rose-600 text-white font-bold inline-flex items-center gap-1 cursor-pointer"
            >
              <X className="w-3.5 h-3.5" /> Tutup Simulasi
            </button>
          </div>
        </div>

        {/* Empty State */}
        {items.length === 0 ? (
          <div className="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 text-center space-y-3">
            <div className="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mx-auto">
              <Play className="w-6 h-6" />
            </div>
            <h3 className="font-display text-lg font-bold text-slate-900">
              Belum Ada Butir Soal untuk Disimulasikan
            </h3>
            <p className="text-xs sm:text-sm text-slate-600 max-w-md mx-auto">
              Paket <strong>{paket.XKodeSoal}</strong> ({paket.XPaketSoal || mapelName}) belum memiliki butir soal. Silakan tambah atau impor soal terlebih dahulu.
            </p>
            <button
              type="button"
              onClick={onClose}
              className="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl cursor-pointer"
            >
              Kembali ke Bank Soal
            </button>
          </div>
        ) : finished ? (
          /* Simulation Finish Summary Matching CBT 1 StudentPortal */
          <div className="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
            <div className="bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 px-6 py-6 text-white text-center">
              <div className="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center mx-auto mb-3">
                <CheckCircle2 className="w-8 h-8" />
              </div>
              <h2 className="font-extrabold text-2xl font-display">Simulasi Ujian Selesai!</h2>
              <p className="text-xs md:text-sm text-white/90 mt-1">
                {mapelName} &middot; {paket.XPaketSoal || paket.XKodeSoal} &middot; Durasi: {formatSeconds(elapsedSec)}
              </p>
            </div>

            <div className="p-6 md:p-8 space-y-6">
              <p className="text-sm text-slate-600 text-center leading-relaxed">
                Pratinjau simulasi paket <strong className="text-slate-900 font-mono">{paket.XKodeSoal}</strong> selesai.{' '}
                Data jawaban pada simulasi ini bersifat sementara dan tidak memengaruhi nilai siswa.
              </p>

              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div className="bg-emerald-50 border border-emerald-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-emerald-700">Benar (PG)</div>
                  <div className="text-2xl font-extrabold text-emerald-700 tabular-nums mt-1">
                    {summary.pgBenar}
                  </div>
                </div>
                <div className="bg-rose-50 border border-rose-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-rose-700">Salah (PG)</div>
                  <div className="text-2xl font-extrabold text-rose-700 tabular-nums mt-1">
                    {summary.pgSalah}
                  </div>
                </div>
                <div className="bg-indigo-50 border border-indigo-200/80 rounded-xl p-4">
                  <div className="text-xs font-medium text-indigo-700">Skor PG (0–100)</div>
                  <div className="text-2xl font-extrabold text-indigo-700 tabular-nums mt-1">
                    {summary.nilaiPg}
                  </div>
                </div>
                <div className="bg-gradient-to-br from-sky-500 to-indigo-600 rounded-xl p-4 text-white shadow-xs">
                  <div className="text-xs font-medium text-sky-100">
                    Nilai Otomatis ({summary.esaiTotal > 0 ? `Bobot PG ${summary.weights.pil}%` : '100% PG'})
                  </div>
                  <div className="text-2xl font-extrabold tabular-nums mt-1">
                    {summary.totalOtomatis}
                  </div>
                </div>
              </div>

              {summary.esaiTotal > 0 && (
                <div className="bg-amber-50/80 border border-amber-200/80 rounded-xl px-4 py-3 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2">
                  <span>
                    Soal Isian / Esai terjawab: <strong>{summary.esaiDijawab} / {summary.esaiTotal}</strong> (Bobot paket {summary.weights.esai}%).
                  </span>
                  <span className="text-amber-700">Penilaian soal esai dikoreksi guru pada ujian asli.</span>
                </div>
              )}

              <div className="space-y-2">
                <div className="text-xs font-bold text-slate-700">
                  Status Per Nomor Soal (Klik nomor untuk meninjau ulang)
                </div>
                <div className="flex flex-wrap gap-1.5">
                  {summary.details.map((d) => (
                    <button
                      key={d.urut}
                      type="button"
                      onClick={() => {
                        setCurrentIdx(d.idx);
                        setFinished(false);
                      }}
                      className={`w-9 h-9 rounded-lg text-xs font-mono font-bold border cursor-pointer transition-all ${
                        d.status === 'benar'
                          ? 'bg-emerald-600 border-emerald-700 text-white'
                          : d.status === 'manual'
                            ? 'bg-sky-600 border-sky-700 text-white'
                            : d.status === 'salah'
                              ? 'bg-rose-600 border-rose-700 text-white'
                              : 'bg-slate-100 border-slate-300 text-slate-600'
                      }`}
                      title={`No. ${d.idx + 1}: ${d.status}`}
                    >
                      {d.idx + 1}
                    </button>
                  ))}
                </div>
                <div className="flex flex-wrap gap-3 text-[11px] text-slate-600 pt-1">
                  <span className="inline-flex items-center gap-1">
                    <span className="w-2.5 h-2.5 rounded bg-emerald-600 inline-block" /> Benar
                  </span>
                  <span className="inline-flex items-center gap-1">
                    <span className="w-2.5 h-2.5 rounded bg-rose-600 inline-block" /> Salah
                  </span>
                  <span className="inline-flex items-center gap-1">
                    <span className="w-2.5 h-2.5 rounded bg-sky-600 inline-block" /> Esai Dijawab
                  </span>
                  <span className="inline-flex items-center gap-1">
                    <span className="w-2.5 h-2.5 rounded bg-slate-200 border border-slate-300 inline-block" /> Kosong
                  </span>
                </div>
              </div>

              <div className="flex flex-wrap justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setFinished(false)}
                  className="px-4 py-2 text-xs font-semibold border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 cursor-pointer"
                >
                  Kembali ke Soal
                </button>
                <button
                  type="button"
                  onClick={handleReset}
                  className="px-4 py-2 text-xs font-semibold bg-sky-600 hover:bg-sky-700 text-white rounded-xl inline-flex items-center gap-1.5 cursor-pointer"
                >
                  <RotateCcw className="w-3.5 h-3.5" /> Ulangi Simulasi
                </button>
                <button
                  type="button"
                  onClick={onClose}
                  className="px-5 py-2 text-xs font-bold bg-gradient-to-r from-indigo-600 to-teal-600 hover:from-indigo-700 hover:to-teal-700 text-white rounded-xl cursor-pointer shadow-xs"
                >
                  Tutup Simulasi
                </button>
              </div>
            </div>
          </div>
        ) : currentItem ? (
          <>
            {/* Distraction-Free CBT 1 Student Exam Header */}
            <div className="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-5 py-3.5 flex flex-wrap items-center justify-between gap-4">
              <div className="flex items-center gap-3 min-w-0">
                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs flex items-center justify-center shrink-0">
                  <BookOpenCheck className="w-5 h-5" />
                </div>
                <div className="min-w-0">
                  <div className="font-bold text-base text-slate-900 font-display truncate">
                    {mapelName || paket.XPaketSoal || paket.XKodeSoal}
                  </div>
                  <div className="text-xs text-slate-500 mt-0.5 truncate">
                    Simulasi Peserta <span className="mx-1 text-slate-300">&middot;</span>{' '}
                    <span className="font-mono font-semibold text-indigo-700">{paket.XKodeSoal}</span>
                    {paket.XPaketSoal && (
                      <>
                        <span className="mx-1 text-slate-300">&middot;</span> {paket.XPaketSoal}
                      </>
                    )}
                  </div>
                </div>
              </div>

              <div className="flex items-center gap-3 shrink-0 ml-auto">
                <div className="hidden md:flex flex-col items-end gap-1 w-32">
                  <div className="text-[11px] font-semibold text-slate-600 tabular-nums">
                    Progres {stats.pct}%
                  </div>
                  <div className="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div
                      className="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 transition-all duration-300"
                      style={{ width: `${stats.pct}%` }}
                    />
                  </div>
                </div>

                <div className={`px-3.5 py-2 rounded-xl flex items-center gap-2 transition-colors ${timerBadgeClass}`}>
                  <Clock className="w-4 h-4 shrink-0" />
                  <span className="font-mono font-bold text-sm tracking-wider tabular-nums">
                    {formatSeconds(remainingSec)}
                  </span>
                </div>

                <button
                  type="button"
                  onClick={() => setShowGrid((s) => !s)}
                  className="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 text-xs font-bold px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums"
                >
                  <LayoutGrid className="w-4 h-4" /> Soal ({stats.answered}/{stats.total})
                </button>
              </div>
            </div>

            {/* Main Exam Body + Sidebar Navigasi Soal */}
            <div className="flex flex-col lg:flex-row gap-5 items-start">
              <div className="flex-1 w-full space-y-4">
                <div className="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70">
                  <div className="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />
                  <div className="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 bg-gradient-to-r from-slate-50/80 to-indigo-50/30 flex flex-wrap items-center justify-between gap-2.5">
                    <div className="flex items-center gap-2 text-sm min-w-0">
                      <span className="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums shrink-0">
                        Soal No. {currentIdx + 1}
                      </span>
                      <span className="text-slate-300" aria-hidden="true">&middot;</span>
                      <span className="text-xs font-semibold text-slate-600 whitespace-nowrap">
                        {currentItem.jenis === 2 ? 'Esai' : 'Pilihan Ganda'}
                      </span>
                      {raguMap[currentItem.soal.Urut] && (
                        <>
                          <span className="text-slate-300" aria-hidden="true">&middot;</span>
                          <span className="text-xs font-bold text-amber-700 whitespace-nowrap">Ragu-ragu</span>
                        </>
                      )}
                    </div>

                    <div
                      className="inline-flex items-center gap-0.5 border border-slate-200 rounded-xl p-1 bg-white shadow-2xs shrink-0"
                      role="group"
                      aria-label="Pengaturan ukuran huruf soal dan opsi"
                    >
                      <button
                        type="button"
                        disabled={fontScale <= 0.75}
                        onClick={decreaseFontScale}
                        aria-label="Perkecil soal dan opsi"
                        title="Perkecil soal dan opsi"
                        className="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"
                      >
                        <Minus className="w-4 h-4" />
                      </button>
                      <button
                        type="button"
                        onClick={() => setFontScale(1)}
                        aria-label="Reset ukuran soal dan opsi ke 100%"
                        title="Klik untuk reset ke 100%"
                        className="min-w-[3.25rem] px-1.5 h-8 text-xs font-mono font-bold text-slate-800 hover:bg-slate-100 rounded-lg tabular-nums transition-colors cursor-pointer"
                      >
                        {fontPct}%
                      </button>
                      <button
                        type="button"
                        disabled={fontScale >= 3}
                        onClick={increaseFontScale}
                        aria-label="Perbesar soal dan opsi hingga 300%"
                        title="Perbesar soal dan opsi (maks. 300%)"
                        className="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed"
                      >
                        <Plus className="w-4 h-4" />
                      </button>
                    </div>
                  </div>

                  <div
                    className="p-4 sm:p-6 md:p-7 overflow-x-auto break-words"
                    style={{ fontSize: `${fontScale}rem` }}
                  >
                    <div className="text-slate-900 leading-relaxed mb-6 whitespace-pre-wrap break-words [&_p]:text-[1em] [&_li]:text-[1em]">
                      <MathText text={currentItem.soal.XTanya} />
                    </div>

                    {(currentItem.soal.XGambarTanya ||
                      currentItem.soal.XAudioTanya ||
                      currentItem.soal.XVideoTanya) && (
                      <div className="mb-6 space-y-3 text-xs text-slate-600">
                        {currentItem.soal.XGambarTanya &&
                          (isPlayableMediaUrl(currentItem.soal.XGambarTanya) &&
                          !mediaLoadFailed[`img-${currentItem.soal.Urut}`] ? (
                            <img
                              src={resolveMediaAssetUrl(currentItem.soal.XGambarTanya)}
                              alt="Gambar Soal"
                              referrerPolicy="no-referrer"
                              onError={() =>
                                setMediaLoadFailed((m) => ({
                                  ...m,
                                  [`img-${currentItem.soal.Urut}`]: true,
                                }))
                              }
                              className="max-h-72 rounded-xl border border-slate-200 object-contain"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-sky-50 border border-sky-200/80 text-sky-800 px-3 py-2 rounded-xl">
                              <ImageIcon className="w-3.5 h-3.5 text-sky-600" />
                              Lampiran Gambar:{' '}
                              <span className="font-mono">{currentItem.soal.XGambarTanya}</span>
                            </div>
                          ))}

                        {currentItem.soal.XAudioTanya &&
                          (isPlayableMediaUrl(currentItem.soal.XAudioTanya) &&
                          !mediaLoadFailed[`aud-${currentItem.soal.Urut}`] ? (
                            <audio
                              controls
                              src={resolveMediaAssetUrl(currentItem.soal.XAudioTanya)}
                              onError={() =>
                                setMediaLoadFailed((m) => ({
                                  ...m,
                                  [`aud-${currentItem.soal.Urut}`]: true,
                                }))
                              }
                              className="w-full max-w-md"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-emerald-50 border border-emerald-200/80 text-emerald-800 px-3 py-2 rounded-xl mr-2">
                              <Volume2 className="w-3.5 h-3.5 text-emerald-600" />
                              Lampiran Audio:{' '}
                              <span className="font-mono">{currentItem.soal.XAudioTanya}</span>
                            </div>
                          ))}

                        {currentItem.soal.XVideoTanya &&
                          (isPlayableMediaUrl(currentItem.soal.XVideoTanya) &&
                          !mediaLoadFailed[`vid-${currentItem.soal.Urut}`] ? (
                            <video
                              controls
                              src={resolveMediaAssetUrl(currentItem.soal.XVideoTanya)}
                              onError={() =>
                                setMediaLoadFailed((m) => ({
                                  ...m,
                                  [`vid-${currentItem.soal.Urut}`]: true,
                                }))
                              }
                              className="max-h-72 rounded-xl border border-slate-200"
                            />
                          ) : (
                            <div className="inline-flex items-center gap-1.5 bg-rose-50 border border-rose-200/80 text-rose-800 px-3 py-2 rounded-xl">
                              <Video className="w-3.5 h-3.5 text-rose-600" />
                              Lampiran Video:{' '}
                              <span className="font-mono">{currentItem.soal.XVideoTanya}</span>
                            </div>
                          ))}
                      </div>
                    )}

                    {currentItem.jenis === 1 ? (
                      <div className="space-y-2.5" style={{ fontSize: `${fontScale}rem` }}>
                        {currentItem.options.map((opt) => {
                          const selected =
                            answers[currentItem.soal.Urut]?.origNum === opt.origNum;
                          return (
                            <button
                              key={`${currentItem.soal.Urut}-${opt.origNum}`}
                              type="button"
                              onClick={() =>
                                setAnswers((prev) => ({
                                  ...prev,
                                  [currentItem.soal.Urut]: {
                                    origNum: opt.origNum,
                                    displayLetter: opt.letter,
                                  },
                                }))
                              }
                              className={`w-full text-left flex items-start gap-3.5 p-3.5 rounded-xl border transition-all duration-150 cursor-pointer ${
                                selected
                                  ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs'
                                  : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800'
                              }`}
                            >
                              <span
                                className={`min-w-[2rem] min-h-[2rem] w-[1.85em] h-[1.85em] rounded-lg flex items-center justify-center font-bold text-[0.8em] shrink-0 transition-all duration-150 ${
                                  selected
                                    ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-600'
                                }`}
                              >
                                {opt.letter}
                              </span>
                              <span className="flex-1 min-w-0 flex flex-col gap-2 break-words">
                                {opt.text && (
                                  <span className="pt-0.5 leading-snug">
                                    <MathText text={opt.text} />
                                  </span>
                                )}
                                {opt.image &&
                                  (isPlayableMediaUrl(opt.image) &&
                                  !mediaLoadFailed[`opt-${currentItem.soal.Urut}-${opt.origNum}`] ? (
                                    <img
                                      src={resolveMediaAssetUrl(opt.image)}
                                      alt={`Gambar Opsi ${opt.letter}`}
                                      referrerPolicy="no-referrer"
                                      onError={() =>
                                        setMediaLoadFailed((m) => ({
                                          ...m,
                                          [`opt-${currentItem.soal.Urut}-${opt.origNum}`]: true,
                                        }))
                                      }
                                      className="max-h-48 max-w-full rounded-xl border border-slate-200 bg-white object-contain self-start"
                                    />
                                  ) : (
                                    <span className="inline-flex items-center gap-1.5 text-xs bg-sky-50 border border-sky-200/80 text-sky-800 px-2.5 py-1.5 rounded-lg self-start">
                                      <ImageIcon className="w-3.5 h-3.5 text-sky-600 shrink-0" />
                                      <span className="font-mono truncate max-w-xs">{opt.image}</span>
                                    </span>
                                  ))}
                              </span>
                            </button>
                          );
                        })}
                      </div>
                    ) : (
                      <div>
                        <label className="block text-xs font-semibold text-indigo-800 mb-2">
                          Ketik jawaban esai Anda di bawah ini
                        </label>
                        <textarea
                          rows={7}
                          value={answers[currentItem.soal.Urut]?.essay || ''}
                          onChange={(e) => {
                            const text = e.target.value;
                            setAnswers((prev) => ({
                              ...prev,
                              [currentItem.soal.Urut]: {
                                ...prev[currentItem.soal.Urut],
                                essay: text,
                              },
                            }));
                          }}
                          placeholder="Tuliskan jawaban uraian Anda secara lengkap..."
                          style={{ fontSize: `${fontScale}rem` }}
                          className="w-full select-text bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-slate-900 leading-relaxed outline-none transition-all"
                        />
                      </div>
                    )}
                  </div>
                </div>

                {/* Bottom Action Bar (Icon-only on mobile, full labels on sm+) */}
                <div className="flex items-center justify-between gap-2.5 sm:gap-3">
                  <button
                    type="button"
                    onClick={() => setCurrentIdx((i) => Math.max(0, i - 1))}
                    disabled={currentIdx === 0}
                    aria-label="Sebelumnya"
                    title="Sebelumnya"
                    className="min-h-[44px] min-w-[48px] sm:min-w-0 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white border border-blue-600 shadow-xs font-semibold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-blue-500"
                  >
                    <ChevronLeft className="w-5 h-5 sm:w-4 sm:h-4" />
                    <span className="hidden sm:inline">Sebelumnya</span>
                  </button>

                  <label
                    aria-label={raguMap[currentItem.soal.Urut] ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                    title={raguMap[currentItem.soal.Urut] ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                    className={`min-h-[44px] min-w-[48px] sm:min-w-0 cursor-pointer font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-2 select-none transition-all border shrink-0 ${
                      raguMap[currentItem.soal.Urut]
                        ? 'bg-gradient-to-r from-amber-500 to-orange-500 border-amber-600 text-white ring-2 ring-amber-300 shadow-xs'
                        : 'bg-amber-400 hover:bg-amber-500 border-amber-500 text-amber-950 shadow-xs'
                    }`}
                  >
                    <input
                      type="checkbox"
                      checked={Boolean(raguMap[currentItem.soal.Urut])}
                      onChange={(e) =>
                        setRaguMap((prev) => ({
                          ...prev,
                          [currentItem.soal.Urut]: e.target.checked,
                        }))
                      }
                      className="sr-only sm:not-sr-only sm:w-4 sm:h-4 accent-amber-700"
                    />
                    <Flag className="w-5 h-5 sm:w-3.5 sm:h-3.5" />
                    <span className="hidden sm:inline">Ragu-ragu</span>
                  </label>

                  {currentIdx < items.length - 1 ? (
                    <button
                      type="button"
                      onClick={() => setCurrentIdx((i) => Math.min(items.length - 1, i + 1))}
                      aria-label="Berikutnya"
                      title="Berikutnya"
                      className="min-h-[44px] min-w-[48px] sm:min-w-0 bg-purple-600 hover:bg-purple-700 border border-purple-600 text-white font-bold text-xs md:text-sm px-3.5 sm:px-5 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-xs whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-purple-500"
                    >
                      <span className="hidden sm:inline">Berikutnya</span>
                      <ChevronRight className="w-5 h-5 sm:w-4 sm:h-4" />
                    </button>
                  ) : (
                    <button
                      type="button"
                      onClick={() => setFinished(true)}
                      aria-label="Selesai Simulasi"
                      title="Selesai Simulasi"
                      className="min-h-[44px] bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs md:text-sm px-4 sm:px-6 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-xs whitespace-nowrap shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-emerald-500"
                    >
                      <CheckCircle2 className="w-5 h-5 sm:w-4 sm:h-4" />
                      <span>
                        Selesai<span className="hidden sm:inline"> Simulasi</span>
                      </span>
                    </button>
                  )}
                </div>
              </div>

              {/* Navigasi Soal Sidebar Grid */}
              {showGrid && (
                <aside className="w-full lg:w-68 shrink-0 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">
                  <div className="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500" />
                  <div className="p-5">
                    <div className="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                      <h3 className="font-bold text-sm text-slate-900 font-display">Navigasi Soal</h3>
                      <button
                        type="button"
                        onClick={() => setShowGrid(false)}
                        className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                        aria-label="Tutup navigasi soal"
                      >
                        <X className="w-4 h-4" />
                      </button>
                    </div>

                    <div className="grid grid-cols-5 gap-2">
                      {items.map((it, idx) => {
                        const ans = answers[it.soal.Urut];
                        const answered = isSimAnswered(ans, it.jenis);
                        const isRagu = Boolean(raguMap[it.soal.Urut]);
                        const isCurr = idx === currentIdx;
                        const btnCls = isRagu
                          ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs'
                          : answered
                            ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs'
                            : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700';

                        return (
                          <button
                            key={it.soal.Urut}
                            type="button"
                            onClick={() => setCurrentIdx(idx)}
                            className={`relative h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer tabular-nums ${btnCls} ${
                              isCurr ? 'ring-2 ring-indigo-500 ring-offset-2' : ''
                            }`}
                          >
                            {idx + 1}
                            {ans?.displayLetter && (
                              <span className="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-white text-teal-700 text-[9px] font-extrabold flex items-center justify-center shadow-xs border border-teal-200">
                                {ans.displayLetter}
                              </span>
                            )}
                          </button>
                        );
                      })}
                    </div>

                    <div className="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">
                      <div className="flex justify-between items-center">
                        <span>Sudah dijawab</span>
                        <strong className="text-emerald-700">{stats.answered}</strong>
                      </div>
                      <div className="flex justify-between items-center">
                        <span>Ragu-ragu</span>
                        <strong className="text-amber-700">{stats.ragu}</strong>
                      </div>
                      <div className="flex justify-between items-center">
                        <span>Belum dijawab</span>
                        <strong className="text-slate-700">{stats.total - stats.answered}</strong>
                      </div>
                    </div>

                    <button
                      type="button"
                      onClick={() => setFinished(true)}
                      className="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl transition-all cursor-pointer shadow-xs"
                    >
                      Selesai &amp; Lihat Hasil
                    </button>
                  </div>
                </aside>
              )}
            </div>
          </>
        ) : null}
      </div>
    </div>
  );

  return typeof document !== 'undefined' ? createPortal(overlay, document.body) : overlay;
};
