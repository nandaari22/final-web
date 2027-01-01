import React, { useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';
import {
  Award,
  BookOpenCheck,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Clock,
  Eye,
  Flag,
  LayoutGrid,
  Minus,
  Play,
  Plus,
  RotateCcw,
  Shuffle,
  X,
} from 'lucide-react';
import type { CbtBankSoal, CbtSoal, Cbt2Database, JodohkanData } from '../types/cbt2';
import { resolveMediaAssetUrl } from '../../utils/loginDefaults';
import { MathRichContent } from './CbtMathText';
import { MenjodohkanLineBoard } from './MenjodohkanLineBoard';

interface ExamSimulationModalProps {
  bank: CbtBankSoal;
  db: Cbt2Database;
  onClose: () => void;
}

interface SimOption {
  key: 'A' | 'B' | 'C' | 'D' | 'E';
  text: string;
  image: string;
}

interface SimQuestionItem {
  soal: CbtSoal;
  options: SimOption[];
  jodohkanData: JodohkanData | null;
}

function shuffleArr<T>(arr: T[]): T[] {
  const copy = [...arr];
  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [copy[i], copy[j]] = [copy[j], copy[i]];
  }
  return copy;
}

function parseJodohkan(raw: string): JodohkanData | null {
  try {
    const parsed = JSON.parse(raw || '{}');
    if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
      return parsed as JodohkanData;
    }
    return null;
  } catch {
    return null;
  }
}

function formatClock(sec: number): string {
  const s = Math.max(0, Math.floor(sec));
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  const r = s % 60;
  return [h, m, r].map((v) => String(v).padStart(2, '0')).join(':');
}

function isAnswered(val: string | undefined): boolean {
  const s = String(val || '').trim();
  return s !== '' && s !== '[]' && s !== '{}';
}

export const ExamSimulationModal: React.FC<ExamSimulationModalProps> = ({ bank, db, onClose }) => {
  const linkedJadwal = useMemo(
    () => db.cbt_jadwal.find((j) => j.id_bank === bank.id_bank),
    [db.cbt_jadwal, bank.id_bank]
  );
  const mapel = useMemo(
    () => db.master_mapel.find((m) => m.id_mapel === bank.bank_mapel_id),
    [db.master_mapel, bank.bank_mapel_id]
  );
  const durationMinutes = Math.max(10, Number(linkedJadwal?.durasi_ujian || 90));
  const totalDurationSec = durationMinutes * 60;

  const [acakSoal, setAcakSoal] = useState<boolean>(Number(linkedJadwal?.acak_soal ?? 0) === 1);
  const [acakOpsi, setAcakOpsi] = useState<boolean>(Number(linkedJadwal?.acak_opsi ?? 0) === 1);
  const [runSeed, setRunSeed] = useState<number>(0);

  const [currentIdx, setCurrentIdx] = useState(0);
  const [answers, setAnswers] = useState<Record<number, string>>({});
  const [raguMap, setRaguMap] = useState<Record<number, number>>({});
  const [remainingSeconds, setRemainingSeconds] = useState(totalDurationSec);
  const [fontScale, setFontScale] = useState(1);
  const [showNavGrid, setShowNavGrid] = useState(false);
  const [finished, setFinished] = useState(false);

  const items: SimQuestionItem[] = useMemo(() => {
    const activeSoals = db.cbt_soal.filter(
      (s) => s.bank_id === bank.id_bank && Number(s.tampilkan ?? 1) === 1
    );
    const pickByType = (jenis: number, limit: number) => {
      const sorted = activeSoals
        .filter((s) => Number(s.jenis) === jenis)
        .sort(
          (a, b) =>
            (Number(a.nomor_soal) || 0) - (Number(b.nomor_soal) || 0) ||
            (Number(a.id_soal) || 0) - (Number(b.id_soal) || 0)
        );
      const list = acakSoal ? shuffleArr(sorted) : sorted;
      return limit > 0 ? list.slice(0, limit) : list;
    };

    const ordered = [
      ...pickByType(1, Number(bank.tampil_pg || 0)),
      ...pickByType(2, Number(bank.tampil_kompleks || 0)),
      ...pickByType(3, Number(bank.tampil_jodohkan || 0)),
      ...pickByType(4, Number(bank.tampil_isian || 0)),
      ...pickByType(5, Number(bank.tampil_esai || 0)),
    ];

    return ordered.map((soal) => {
      const rawOpts: SimOption[] = (
        [
          { key: 'A', text: soal.opsi_a || '', image: resolveMediaAssetUrl(soal.file_a) },
          { key: 'B', text: soal.opsi_b || '', image: resolveMediaAssetUrl(soal.file_b) },
          { key: 'C', text: soal.opsi_c || '', image: resolveMediaAssetUrl(soal.file_c) },
          { key: 'D', text: soal.opsi_d || '', image: resolveMediaAssetUrl(soal.file_d) },
          { key: 'E', text: soal.opsi_e || '', image: resolveMediaAssetUrl(soal.file_e) },
        ] as SimOption[]
      ).filter((o) => (o.text && o.text.trim() !== '') || (o.image && o.image.trim() !== ''));

      const options =
        acakOpsi && (Number(soal.jenis) === 1 || Number(soal.jenis) === 2)
          ? shuffleArr(rawOpts)
          : rawOpts;

      return {
        soal,
        options,
        jodohkanData: Number(soal.jenis) === 3 ? parseJodohkan(soal.jawaban) : null,
      };
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [db.cbt_soal, bank, acakSoal, acakOpsi, runSeed]);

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
    const id = window.setInterval(() => {
      setRemainingSeconds((prev) => {
        if (prev <= 1) {
          setFinished(true);
          return 0;
        }
        return prev - 1;
      });
    }, 1000);
    return () => window.clearInterval(id);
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
    setRemainingSeconds(totalDurationSec);
    setFinished(false);
    setShowNavGrid(false);
    setRunSeed((n) => n + 1);
  };

  const setAnswer = (soalId: number, val: string) => {
    setAnswers((prev) => ({ ...prev, [soalId]: val }));
  };

  const toggleRagu = (soalId: number) => {
    setRaguMap((prev) => ({ ...prev, [soalId]: prev[soalId] === 1 ? 0 : 1 }));
  };

  const answeredCount = items.filter((it) => isAnswered(answers[it.soal.id_soal])).length;
  const raguCount = items.filter((it) => raguMap[it.soal.id_soal] === 1).length;
  const elapsedSec = Math.max(0, totalDurationSec - remainingSeconds);

  const summary = useMemo(() => {
    let pgBenar = 0;
    let pgTotal = 0;
    let kompEarned = 0;
    let kompTotal = 0;
    let jodEarned = 0;
    let jodTotal = 0;
    let isianBenar = 0;
    let isianTotal = 0;
    let esaiTotal = 0;

    const details = items.map((it, idx) => {
      const s = it.soal;
      const ans = String(answers[s.id_soal] || '');
      let status: 'benar' | 'salah' | 'sebagian' | 'kosong' | 'manual' = isAnswered(ans) ? 'salah' : 'kosong';
      if (s.jenis === 1) {
        pgTotal++;
        if (isAnswered(ans)) {
          if (ans.toUpperCase() === String(s.jawaban || '').toUpperCase()) {
            pgBenar++;
            status = 'benar';
          } else {
            status = 'salah';
          }
        }
      } else if (s.jenis === 2) {
        kompTotal++;
        if (isAnswered(ans)) {
          try {
            const expected = (JSON.parse(s.jawaban || '[]') as string[]).map((x) => String(x).toUpperCase());
            const actual = (JSON.parse(ans || '[]') as string[]).map((x) => String(x).toUpperCase());
            if (expected.length > 0) {
              const matches = actual.filter((a) => expected.includes(a)).length;
              const wrong = actual.filter((a) => !expected.includes(a)).length;
              const ratio = Math.max(0, (matches - wrong * 0.5) / expected.length);
              kompEarned += ratio;
              status = ratio >= 0.99 ? 'benar' : ratio > 0 ? 'sebagian' : 'salah';
            }
          } catch {
            status = 'salah';
          }
        }
      } else if (s.jenis === 3) {
        jodTotal++;
        if (isAnswered(ans) && it.jodohkanData) {
          try {
            const expectedMap = it.jodohkanData.jawaban || {};
            const actualMap = JSON.parse(ans || '{}') as Record<string, string[]>;
            const keys = Object.keys(expectedMap);
            if (keys.length > 0) {
              let matches = 0;
              for (const k of keys) {
                const exp = (expectedMap[k] || []).slice().sort().join(',');
                const act = (actualMap[k] || []).slice().sort().join(',');
                if (exp && exp === act) matches++;
              }
              const ratio = matches / keys.length;
              jodEarned += ratio;
              status = ratio >= 0.99 ? 'benar' : ratio > 0 ? 'sebagian' : 'salah';
            }
          } catch {
            status = 'salah';
          }
        }
      } else if (s.jenis === 4) {
        isianTotal++;
        if (isAnswered(ans)) {
          const exp = String(s.jawaban || '').trim().toLowerCase();
          if (exp && exp === ans.trim().toLowerCase()) {
            isianBenar++;
            status = 'benar';
          } else {
            status = 'salah';
          }
        }
      } else if (s.jenis === 5) {
        esaiTotal++;
        status = isAnswered(ans) ? 'manual' : 'kosong';
      }
      return { idx, soal: s, status };
    });

    const pgNilai = pgTotal > 0 ? (pgBenar / pgTotal) * Number(bank.bobot_pg || 0) : 0;
    const kompNilai = kompTotal > 0 ? (kompEarned / kompTotal) * Number(bank.bobot_kompleks || 0) : 0;
    const jodNilai = jodTotal > 0 ? (jodEarned / jodTotal) * Number(bank.bobot_jodohkan || 0) : 0;
    const isianNilai = isianTotal > 0 ? (isianBenar / isianTotal) * Number(bank.bobot_isian || 0) : 0;
    const totalOtomatis = pgNilai + kompNilai + jodNilai + isianNilai;

    return {
      pgBenar,
      pgTotal,
      pgNilai,
      kompNilai,
      kompTotal,
      jodNilai,
      jodTotal,
      isianBenar,
      isianTotal,
      isianNilai,
      esaiTotal,
      totalOtomatis,
      details,
    };
  }, [items, answers, bank]);

  const currentItem = items[currentIdx];
  const progressPct = items.length > 0 ? Math.round((answeredCount / items.length) * 100) : 0;
  const fontPct = Math.round(fontScale * 100);
  const timerBadgeClass =
    remainingSeconds <= 300
      ? 'bg-rose-50 border border-rose-200 text-rose-700'
      : remainingSeconds <= 900
        ? 'bg-amber-50 border border-amber-200 text-amber-800'
        : 'bg-sky-50 border border-sky-200 text-sky-800';
  const activeJenisLabel = currentItem
    ? currentItem.soal.jenis === 1
      ? 'Pilihan Ganda'
      : currentItem.soal.jenis === 2
        ? 'PG Kompleks'
        : currentItem.soal.jenis === 3
          ? 'Menjodohkan'
          : currentItem.soal.jenis === 4
            ? 'Isian Singkat'
            : 'Uraian / Esai'
    : 'Soal';

  const overlay = (
    <div className="fixed inset-0 z-[140] min-h-[100dvh] bg-white overflow-y-auto overscroll-none">
      <div className="max-w-7xl mx-auto p-2 sm:p-5 lg:p-8 space-y-3.5 sm:space-y-5">
        {/* Simulation Info Bar */}
        <div className="bg-gradient-to-r from-indigo-950 via-slate-900 to-teal-950 text-slate-100 rounded-2xl px-3.5 sm:px-5 py-2.5 flex flex-wrap items-center justify-between gap-2.5 text-xs shadow-sm">
          <div className="flex items-center gap-2 min-w-0">
            <Eye className="w-4 h-4 text-cyan-300 shrink-0" />
            <span className="font-semibold text-cyan-200 whitespace-nowrap">Simulasi Ujian Siswa</span>
            <span className="text-slate-300 hidden md:inline truncate">
              &middot; Pratinjau layar ujian aktif ({bank.bank_kode}) · Jawaban tidak disimpan ke database.
            </span>
          </div>
          <div className="flex flex-wrap items-center gap-2 shrink-0">
            <label className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white/10 border border-white/15 cursor-pointer hover:bg-white/15 transition-colors">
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
            <label className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white/10 border border-white/15 cursor-pointer hover:bg-white/15 transition-colors">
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
              className="px-2.5 py-1 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white font-semibold inline-flex items-center gap-1 cursor-pointer transition-colors"
            >
              <RotateCcw className="w-3 h-3" /> Reset
            </button>
            <button
              type="button"
              onClick={onClose}
              className="px-3 py-1 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold inline-flex items-center gap-1 cursor-pointer transition-colors shadow-2xs"
            >
              <X className="w-3.5 h-3.5" /> Keluar Simulasi
            </button>
          </div>
        </div>

        {/* Empty State if no active questions */}
        {items.length === 0 ? (
          <div className="bg-white border border-amber-100 rounded-2xl shadow-sm overflow-hidden">
            <div className="h-1.5 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500" />
            <div className="p-8 text-center space-y-3">
              <div className="w-14 h-14 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white flex items-center justify-center mx-auto shadow-sm">
                <Play className="w-7 h-7" />
              </div>
              <h3 className="font-display text-lg font-bold text-slate-900">
                Belum Ada Soal Aktif untuk Disimulasikan
              </h3>
              <p className="text-xs sm:text-sm text-slate-600 max-w-md mx-auto">
                Bank soal <strong>{bank.bank_kode} - {bank.bank_nama}</strong> belum memiliki butir soal yang aktif ditampilkan. Tambahkan atau impor soal terlebih dahulu.
              </p>
              <button
                type="button"
                onClick={onClose}
                className="px-5 py-2.5 bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white text-xs font-bold rounded-xl cursor-pointer shadow-xs"
              >
                Kembali ke Bank Soal
              </button>
            </div>
          </div>
        ) : finished ? (
          /* Vibrant Simulation Summary */
          <div className="bg-white border border-indigo-100/80 rounded-2xl shadow-md overflow-hidden">
            <div className="relative overflow-hidden bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 cbt-animated-gradient px-5 sm:px-7 py-5 text-white">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div className="flex items-start gap-3.5 min-w-0">
                  <div className="w-12 h-12 rounded-2xl bg-white/20 border border-white/25 flex items-center justify-center shrink-0 shadow-xs">
                    <Award className="w-6 h-6 text-white" />
                  </div>
                  <div className="min-w-0">
                    <div className="text-xs font-semibold text-emerald-50">Ringkasan Hasil Simulasi</div>
                    <h3 className="font-display text-xl font-extrabold tracking-tight mt-0.5 truncate">
                      {mapel?.nama_mapel ? `${mapel.nama_mapel} · ` : ''}{bank.bank_nama}
                    </h3>
                    <p className="text-xs text-sky-50 mt-0.5 tabular-nums">
                      Durasi terpakai: <span className="font-mono font-bold text-white">{formatClock(elapsedSec)}</span> &middot; Tidak disimpan ke nilai siswa.
                    </p>
                  </div>
                </div>
                <div className="px-5 py-3 rounded-2xl bg-white/15 backdrop-blur-xs border border-white/25 text-center shrink-0">
                  <div className="text-[11px] font-semibold uppercase tracking-wide text-emerald-50">Skor Otomatis</div>
                  <div className="font-mono text-3xl font-extrabold text-white tabular-nums mt-0.5">
                    {summary.totalOtomatis.toFixed(2)}
                  </div>
                </div>
              </div>
            </div>

            <div className="p-5 sm:p-7 space-y-5">
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs tabular-nums">
                <div className="p-3.5 rounded-xl bg-sky-50/80 border border-sky-200/80">
                  <div className="font-medium text-sky-700">Total Soal</div>
                  <div className="font-mono text-xl font-extrabold text-slate-900 mt-0.5">{items.length}</div>
                </div>
                <div className="p-3.5 rounded-xl bg-emerald-50/80 border border-emerald-200/80">
                  <div className="font-medium text-emerald-700">Terjawab</div>
                  <div className="font-mono text-xl font-extrabold text-emerald-900 mt-0.5">{answeredCount}</div>
                </div>
                <div className="p-3.5 rounded-xl bg-amber-50/80 border border-amber-200/80">
                  <div className="font-medium text-amber-700">Ragu-ragu</div>
                  <div className="font-mono text-xl font-extrabold text-amber-900 mt-0.5">{raguCount}</div>
                </div>
                <div className="p-3.5 rounded-xl bg-rose-50/80 border border-rose-200/80">
                  <div className="font-medium text-rose-700">Belum Dijawab</div>
                  <div className="font-mono text-xl font-extrabold text-rose-900 mt-0.5">{items.length - answeredCount}</div>
                </div>
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs tabular-nums">
                <div className="px-3.5 py-2.5 rounded-xl border border-indigo-100 bg-indigo-50/40">
                  <div className="text-[11px] font-medium text-indigo-700">PG ({summary.pgBenar}/{summary.pgTotal})</div>
                  <div className="font-mono text-sm font-bold text-slate-900 mt-0.5">{summary.pgNilai.toFixed(2)}</div>
                </div>
                <div className="px-3.5 py-2.5 rounded-xl border border-sky-100 bg-sky-50/40">
                  <div className="text-[11px] font-medium text-sky-700">Kompleks ({summary.kompTotal})</div>
                  <div className="font-mono text-sm font-bold text-slate-900 mt-0.5">{summary.kompNilai.toFixed(2)}</div>
                </div>
                <div className="px-3.5 py-2.5 rounded-xl border border-violet-100 bg-violet-50/40">
                  <div className="text-[11px] font-medium text-violet-700">Jodohkan ({summary.jodTotal})</div>
                  <div className="font-mono text-sm font-bold text-slate-900 mt-0.5">{summary.jodNilai.toFixed(2)}</div>
                </div>
                <div className="px-3.5 py-2.5 rounded-xl border border-teal-100 bg-teal-50/40">
                  <div className="text-[11px] font-medium text-teal-700">Isian ({summary.isianBenar}/{summary.isianTotal})</div>
                  <div className="font-mono text-sm font-bold text-slate-900 mt-0.5">{summary.isianNilai.toFixed(2)}</div>
                </div>
                <div className="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70">
                  <div className="text-[11px] font-medium text-slate-600">Esai ({summary.esaiTotal})</div>
                  <div className="font-mono text-sm font-bold text-slate-700 mt-0.5">{summary.esaiTotal > 0 ? 'Manual' : '0.00'}</div>
                </div>
              </div>

              <div className="space-y-2.5 bg-slate-50/70 border border-slate-200/70 rounded-2xl p-4">
                <div className="text-xs font-bold text-slate-800">Status Per Nomor Soal (Klik nomor untuk meninjau)</div>
                <div className="flex flex-wrap gap-2">
                  {summary.details.map((d) => (
                    <button
                      key={d.soal.id_soal}
                      type="button"
                      onClick={() => {
                        setCurrentIdx(d.idx);
                        setFinished(false);
                      }}
                      className={`w-10 h-10 rounded-xl text-xs font-mono font-bold cursor-pointer transition-all tabular-nums shadow-2xs ${
                        d.status === 'benar'
                          ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white'
                          : d.status === 'sebagian'
                            ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white'
                            : d.status === 'manual'
                              ? 'bg-gradient-to-br from-sky-500 to-indigo-600 text-white'
                              : d.status === 'salah'
                                ? 'bg-gradient-to-br from-rose-500 to-red-600 text-white'
                                : 'bg-white border border-slate-300 text-slate-600 hover:bg-slate-100'
                      }`}
                      title={`No. ${d.idx + 1}: ${d.status}`}
                    >
                      {d.idx + 1}
                    </button>
                  ))}
                </div>
                <div className="flex flex-wrap gap-3 text-[11px] text-slate-600 pt-1">
                  <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded bg-emerald-500" /> Benar</span>
                  <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded bg-amber-400" /> Sebagian</span>
                  <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded bg-rose-500" /> Salah</span>
                  <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded bg-sky-500" /> Koreksi Manual (Esai)</span>
                  <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded bg-white border border-slate-300" /> Kosong</span>
                </div>
              </div>

              <div className="flex flex-wrap justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setFinished(false)}
                  className="px-4 py-2.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer transition-colors"
                >
                  Kembali ke Soal
                </button>
                <button
                  type="button"
                  onClick={handleReset}
                  className="px-4 py-2.5 text-xs font-bold bg-gradient-to-r from-indigo-600 to-sky-600 hover:from-indigo-700 hover:to-sky-700 text-white rounded-xl inline-flex items-center gap-1.5 cursor-pointer shadow-xs"
                >
                  <RotateCcw className="w-3.5 h-3.5" /> Ulangi Simulasi
                </button>
                <button
                  type="button"
                  onClick={onClose}
                  className="px-5 py-2.5 text-xs font-bold bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white rounded-xl cursor-pointer shadow-xs"
                >
                  Keluar Simulasi
                </button>
              </div>
            </div>
          </div>
        ) : currentItem ? (
          <>
            {/* Vibrant Top Exam Header — Identical to Student Exam Player */}
            <div className="bg-white rounded-2xl shadow-sm border border-indigo-100/80 px-3.5 py-3 sm:px-5 sm:py-3.5 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
              <div className="flex items-center gap-3 min-w-0">
                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 via-sky-500 to-teal-500 text-white shadow-xs flex items-center justify-center shrink-0">
                  <BookOpenCheck className="w-5 h-5" />
                </div>
                <div className="min-w-0">
                  <div className="font-bold text-sm sm:text-base text-slate-900 font-display truncate">
                    {mapel?.nama_mapel || bank.bank_nama}
                  </div>
                  <div className="text-xs text-slate-500 mt-0.5 truncate tabular-nums">
                    Simulasi Peserta <span className="mx-1 text-slate-300">&middot;</span> {bank.bank_kode}
                    <span className="mx-1 text-slate-300 hidden sm:inline">&middot;</span>
                    <span className="hidden sm:inline font-medium text-indigo-700">{bank.bank_nama}</span>
                  </div>
                </div>
              </div>

              <div className="flex items-center gap-2 sm:gap-3 shrink-0 ml-auto">
                <div className="hidden md:flex flex-col items-end gap-1 w-32">
                  <div className="text-[11px] font-semibold text-slate-600 tabular-nums">
                    Progres {progressPct}%
                  </div>
                  <div className="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div
                      className="h-full bg-gradient-to-r from-emerald-500 via-teal-500 to-sky-500 transition-all duration-300"
                      style={{ width: `${progressPct}%` }}
                    />
                  </div>
                </div>

                <div className={`px-3 py-2 rounded-xl flex items-center gap-1.5 sm:gap-2 transition-colors ${timerBadgeClass}`}>
                  <Clock className="w-4 h-4 shrink-0" />
                  <span className="font-mono font-bold text-xs sm:text-sm tracking-wider tabular-nums">
                    {formatClock(remainingSeconds)}
                  </span>
                </div>

                <button
                  type="button"
                  onClick={() => setShowNavGrid((v) => !v)}
                  className="bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 text-indigo-800 text-xs font-bold px-3 sm:px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition-colors whitespace-nowrap shrink-0 cursor-pointer tabular-nums"
                >
                  <LayoutGrid className="w-4 h-4" /> Soal ({answeredCount}/{items.length})
                </button>
              </div>
            </div>

            <div className="flex flex-col lg:flex-row gap-5 items-start">
              {/* Question Card + Bottom Navigation */}
              <div className="flex-1 w-full space-y-4">
                <div className="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200/70">
                  <div className="h-1.5 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500" />
                  <div className="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 bg-white flex flex-wrap items-center justify-between gap-2.5">
                    <div className="flex items-center gap-2 text-sm min-w-0">
                      <span className="inline-flex items-center justify-center bg-gradient-to-br from-indigo-600 to-sky-600 text-white font-bold text-xs px-3 py-1 rounded-lg tabular-nums shrink-0 shadow-2xs">
                        Soal No. {currentIdx + 1} / {items.length}
                      </span>
                      <span className="text-slate-300" aria-hidden="true">&middot;</span>
                      <span className="text-xs font-semibold text-slate-600 whitespace-nowrap">
                        {activeJenisLabel}
                      </span>
                      {raguMap[currentItem.soal.id_soal] === 1 && (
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
                        onClick={() => setFontScale((s) => Math.max(0.75, Math.round((s - 0.25) * 100) / 100))}
                        className="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg cursor-pointer transition-colors disabled:opacity-35 disabled:cursor-not-allowed"
                        aria-label="Perkecil soal dan opsi"
                        title="Perkecil soal dan opsi"
                      >
                        <Minus className="w-4 h-4" />
                      </button>
                      <button
                        type="button"
                        onClick={() => setFontScale(1)}
                        className="min-w-[3.25rem] px-1.5 h-8 text-xs font-mono font-bold text-slate-800 hover:bg-slate-100 rounded-lg tabular-nums cursor-pointer transition-colors"
                        aria-label="Reset ukuran soal dan opsi ke 100%"
                        title="Klik untuk reset ke 100%"
                      >
                        {fontPct}%
                      </button>
                      <button
                        type="button"
                        disabled={fontScale >= 3}
                        onClick={() => setFontScale((s) => Math.min(3, Math.round((s + 0.25) * 100) / 100))}
                        className="w-8 h-8 flex items-center justify-center text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg cursor-pointer transition-colors disabled:opacity-35 disabled:cursor-not-allowed"
                        aria-label="Perbesar soal dan opsi hingga 300%"
                        title="Perbesar soal dan opsi (maks. 300%)"
                      >
                        <Plus className="w-4 h-4" />
                      </button>
                    </div>
                  </div>

                  <div className="p-4 sm:p-6 md:p-7 space-y-5 overflow-x-auto break-words">
                    <div className="space-y-3 break-words overflow-x-auto" style={{ fontSize: `${fontScale}rem` }}>
                      <MathRichContent
                        content={currentItem.soal.soal}
                        className="text-slate-900 leading-relaxed [&_p]:text-[1em] [&_li]:text-[1em] [&_img]:max-h-72 [&_img]:rounded-xl"
                      />
                      {currentItem.soal.file && (
                        <img
                          src={resolveMediaAssetUrl(currentItem.soal.file)}
                          alt="Gambar Soal"
                          className="max-h-72 rounded-xl border border-slate-200 bg-slate-50 object-contain"
                          referrerPolicy="no-referrer"
                        />
                      )}
                    </div>

                    {/* TYPE 1: PILIHAN GANDA */}
                    {currentItem.soal.jenis === 1 && (
                      <div className="space-y-2.5" style={{ fontSize: `${fontScale}rem` }}>
                        {currentItem.options.map((opt, idx) => {
                          const displayLetter = ['A', 'B', 'C', 'D', 'E'][idx];
                          const selected =
                            String(answers[currentItem.soal.id_soal] || '').toUpperCase() === opt.key;
                          return (
                            <button
                              key={opt.key}
                              type="button"
                              onClick={() => setAnswer(currentItem.soal.id_soal, opt.key)}
                              className={`w-full text-left p-3.5 rounded-xl border flex items-start gap-3.5 transition-all duration-150 cursor-pointer ${
                                selected
                                  ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 font-medium shadow-xs'
                                  : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800'
                              }`}
                            >
                              <span
                                className={`min-w-[2rem] min-h-[2rem] w-[1.85em] h-[1.85em] rounded-lg flex items-center justify-center font-mono text-[0.8em] font-bold shrink-0 mt-0.5 transition-all duration-150 ${
                                  selected
                                    ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-600'
                                }`}
                              >
                                {displayLetter}
                              </span>
                              <div className="min-w-0 flex-1 space-y-2 overflow-x-auto break-words">
                                {opt.text && (
                                  <MathRichContent
                                    content={opt.text}
                                    className="pt-0.5 leading-relaxed [&_p]:inline [&_p]:text-[1em] [&_li]:text-[1em] [&_img]:max-h-36 [&_img]:rounded [&_img]:my-1"
                                  />
                                )}
                                {opt.image && (
                                  <img
                                    src={opt.image}
                                    alt={`Gambar pilihan ${displayLetter}`}
                                    className="max-h-40 rounded-xl border border-slate-200 bg-white object-contain"
                                    referrerPolicy="no-referrer"
                                  />
                                )}
                              </div>
                            </button>
                          );
                        })}
                      </div>
                    )}

                    {/* TYPE 2: PG KOMPLEKS */}
                    {currentItem.soal.jenis === 2 && (
                      <div className="space-y-2.5" style={{ fontSize: `${fontScale}rem` }}>
                        <p className="text-xs font-medium text-indigo-700">Pilih lebih dari satu jawaban yang benar:</p>
                        {currentItem.options.map((opt, idx) => {
                          const displayLetter = ['A', 'B', 'C', 'D', 'E'][idx];
                          let selectedArr: string[] = [];
                          try {
                            selectedArr = JSON.parse(answers[currentItem.soal.id_soal] || '[]');
                          } catch {
                            selectedArr = [];
                          }
                          const checked = selectedArr.includes(opt.key);
                          return (
                            <label
                              key={opt.key}
                              className={`w-full p-3.5 rounded-xl border flex items-start gap-3 transition-all duration-150 cursor-pointer ${
                                checked
                                  ? 'bg-gradient-to-r from-indigo-50 via-sky-50 to-indigo-50/70 border-indigo-500 ring-1 ring-indigo-300 text-slate-900 shadow-xs'
                                  : 'bg-white border-slate-200/90 hover:bg-sky-50/50 hover:border-sky-300 text-slate-800'
                              }`}
                            >
                              <input
                                type="checkbox"
                                className="mt-1.5 shrink-0 w-4 h-4 accent-indigo-600 rounded"
                                checked={checked}
                                onChange={(e) => {
                                  const next = e.target.checked
                                    ? [...selectedArr, opt.key]
                                    : selectedArr.filter((x) => x !== opt.key);
                                  setAnswer(currentItem.soal.id_soal, JSON.stringify(next));
                                }}
                              />
                              <span
                                className={`min-w-[1.85rem] min-h-[1.85rem] w-[1.75em] h-[1.75em] rounded-lg flex items-center justify-center font-mono text-[0.78em] font-bold shrink-0 mt-0.5 ${
                                  checked
                                    ? 'bg-gradient-to-br from-indigo-600 to-sky-500 text-white'
                                    : 'bg-slate-100 text-slate-600'
                                }`}
                              >
                                {displayLetter}
                              </span>
                              <div className="min-w-0 flex-1 space-y-2 overflow-x-auto break-words">
                                {opt.text && (
                                  <MathRichContent
                                    content={opt.text}
                                    className="pt-0.5 leading-relaxed text-slate-800 [&_p]:inline [&_p]:text-[1em] [&_li]:text-[1em] [&_img]:max-h-36 [&_img]:rounded [&_img]:my-1"
                                  />
                                )}
                                {opt.image && (
                                  <img
                                    src={opt.image}
                                    alt={`Gambar pilihan ${displayLetter}`}
                                    className="max-h-40 rounded-xl border border-slate-200 bg-white object-contain"
                                    referrerPolicy="no-referrer"
                                  />
                                )}
                              </div>
                            </label>
                          );
                        })}
                      </div>
                    )}

                    {/* Supporting A-E options/images if provided on Menjodohkan / Isian / Esai */}
                    {(currentItem.soal.jenis === 3 ||
                      currentItem.soal.jenis === 4 ||
                      currentItem.soal.jenis === 5) &&
                      currentItem.options.length > 0 && (
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5" style={{ fontSize: `${fontScale}rem` }}>
                          {currentItem.options.map((opt) => (
                            <div
                              key={opt.key}
                              className="p-3 rounded-xl border border-sky-200/80 bg-sky-50/40 flex items-start gap-2.5"
                            >
                              <span className="w-6 h-6 rounded-md bg-white border border-sky-200 flex items-center justify-center font-mono text-xs font-bold text-indigo-700 shrink-0">
                                {opt.key}
                              </span>
                              <div className="min-w-0 flex-1 space-y-1.5 overflow-x-auto break-words">
                                {opt.text && (
                                  <MathRichContent
                                    content={opt.text}
                                    className="leading-relaxed text-slate-800 [&_p]:text-[1em] [&_li]:text-[1em]"
                                  />
                                )}
                                {opt.image && (
                                  <img
                                    src={opt.image}
                                    alt={`Lampiran ${opt.key}`}
                                    className="max-h-32 rounded-xl border border-slate-200 bg-white object-contain"
                                    referrerPolicy="no-referrer"
                                  />
                                )}
                              </div>
                            </div>
                          ))}
                        </div>
                      )}

                    {/* TYPE 3: MENJODOHKAN */}
                    {currentItem.soal.jenis === 3 &&
                      currentItem.jodohkanData &&
                      (() => {
                        const jd = currentItem.jodohkanData!;
                        let rawMap: Record<string, string[]> = {};
                        try {
                          const parsed = JSON.parse(answers[currentItem.soal.id_soal] || '{}');
                          if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                            rawMap = parsed;
                          }
                        } catch {
                          rawMap = {};
                        }
                        const hasArrays =
                          Array.isArray(jd.kiri) &&
                          jd.kiri.length > 0 &&
                          Array.isArray(jd.kanan) &&
                          jd.kanan.length > 0;
                        const rowsMap = jd.jawaban || {};
                        const legacyKeys = !hasArrays ? Object.keys(rowsMap) : [];
                        const legacyRights: string[] = [];
                        if (!hasArrays) {
                          legacyKeys.forEach((rk) => {
                            (rowsMap[rk] || []).forEach((rv) => {
                              if (!legacyRights.includes(rv)) legacyRights.push(rv);
                            });
                          });
                        }
                        const kiriList = hasArrays ? jd.kiri : legacyKeys;
                        const kananList = hasArrays ? jd.kanan : legacyRights;

                        if (kiriList.length === 0 || kananList.length === 0) {
                          return (
                            <div className="text-xs text-slate-500 p-3 rounded-xl border border-slate-200 bg-slate-50">
                              Data pasangan menjodohkan belum tersedia.
                            </div>
                          );
                        }

                        const normalizedMap: Record<string, string[]> = hasArrays
                          ? rawMap
                          : (() => {
                              const m: Record<string, string[]> = {};
                              legacyKeys.forEach((kl, kIdx) => {
                                const vals = Array.isArray(rawMap[kl]) ? rawMap[kl] : [];
                                const mapped = vals
                                  .map((v) => String(legacyRights.indexOf(v)))
                                  .filter((idxStr) => idxStr !== '-1');
                                if (mapped.length > 0) m[String(kIdx)] = mapped;
                              });
                              return m;
                            })();

                        return (
                          <MenjodohkanLineBoard
                            mode="exam"
                            kiri={kiriList}
                            kanan={kananList}
                            valueMap={normalizedMap}
                            allowMulti={true}
                            fontScale={fontScale}
                            onChangeMap={(nextIdxMap) => {
                              if (hasArrays) {
                                setAnswer(currentItem.soal.id_soal, JSON.stringify(nextIdxMap));
                              } else {
                                const out: Record<string, string[]> = {};
                                Object.keys(nextIdxMap).forEach((kIdxStr) => {
                                  const kl = legacyKeys[Number(kIdxStr)];
                                  if (!kl) return;
                                  const vals = (nextIdxMap[kIdxStr] || [])
                                    .map((rIdxStr) => legacyRights[Number(rIdxStr)])
                                    .filter((v): v is string => typeof v === 'string');
                                  if (vals.length > 0) out[kl] = vals;
                                });
                                setAnswer(currentItem.soal.id_soal, JSON.stringify(out));
                              }
                            }}
                          />
                        );
                      })()}

                    {/* TYPE 4: ISIAN SINGKAT */}
                    {currentItem.soal.jenis === 4 && (
                      <div>
                        <label className="block text-xs font-semibold text-indigo-800 mb-2">
                          Ketik jawaban singkat Anda di bawah ini:
                        </label>
                        <input
                          type="text"
                          value={answers[currentItem.soal.id_soal] || ''}
                          onChange={(e) => setAnswer(currentItem.soal.id_soal, e.target.value)}
                          placeholder="Tulis jawaban singkat di sini..."
                          style={{ fontSize: `${fontScale}rem` }}
                          className="w-full max-w-md bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-4 py-3 text-slate-900 outline-none transition-all"
                        />
                      </div>
                    )}

                    {/* TYPE 5: URAIAN / ESAI */}
                    {currentItem.soal.jenis === 5 && (
                      <div>
                        <label className="block text-xs font-semibold text-indigo-800 mb-2">
                          Tuliskan langkah penyelesaian dan jawaban uraian Anda:
                        </label>
                        <textarea
                          rows={6}
                          value={answers[currentItem.soal.id_soal] || ''}
                          onChange={(e) => setAnswer(currentItem.soal.id_soal, e.target.value)}
                          placeholder="Tuliskan langkah penyelesaian dan jawaban uraian Anda..."
                          style={{ fontSize: `${fontScale}rem` }}
                          className="w-full bg-sky-50/40 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl p-4 text-slate-900 leading-relaxed outline-none transition-all"
                        />
                      </div>
                    )}
                  </div>
                </div>

                {/* Footer Controls (Icon-only on HP, Purple Berikutnya, Blue Sebelumnya) */}
                <div className="flex items-center justify-between gap-2.5 sm:gap-3">
                  <button
                    type="button"
                    disabled={currentIdx === 0}
                    onClick={() => setCurrentIdx((i) => Math.max(0, i - 1))}
                    aria-label="Sebelumnya"
                    title="Sebelumnya"
                    className="min-h-[44px] min-w-[48px] sm:min-w-0 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white border border-blue-600 shadow-xs font-semibold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer shrink-0 transition-colors whitespace-nowrap"
                  >
                    <ChevronLeft className="w-5 h-5 sm:w-4 sm:h-4" />
                    <span className="hidden sm:inline">Sebelumnya</span>
                  </button>

                  <button
                    type="button"
                    onClick={() => toggleRagu(currentItem.soal.id_soal)}
                    aria-label={raguMap[currentItem.soal.id_soal] === 1 ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                    title={raguMap[currentItem.soal.id_soal] === 1 ? 'Ragu-ragu (Aktif)' : 'Ragu-ragu'}
                    className={`min-h-[44px] min-w-[48px] sm:min-w-0 font-bold text-xs md:text-sm px-3.5 sm:px-4 py-2.5 rounded-xl border inline-flex items-center justify-center gap-2 cursor-pointer shrink-0 transition-all shadow-xs ${
                      raguMap[currentItem.soal.id_soal] === 1
                        ? 'bg-gradient-to-r from-amber-500 to-orange-500 border-amber-600 text-white ring-2 ring-amber-300'
                        : 'bg-amber-400 hover:bg-amber-500 border-amber-500 text-amber-950'
                    }`}
                  >
                    <Flag className="w-5 h-5 sm:w-3.5 sm:h-3.5" />
                    <span className="hidden sm:inline">Ragu-ragu</span>
                  </button>

                  <div className="flex items-center gap-2 shrink-0">
                    {currentIdx < items.length - 1 ? (
                      <button
                        type="button"
                        onClick={() => setCurrentIdx((i) => Math.min(items.length - 1, i + 1))}
                        aria-label="Berikutnya"
                        title="Berikutnya"
                        className="min-h-[44px] min-w-[48px] sm:min-w-0 bg-purple-600 hover:bg-purple-700 border border-purple-600 text-white font-bold text-xs md:text-sm px-3.5 sm:px-5 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs transition-colors whitespace-nowrap shrink-0"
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
                        className="min-h-[44px] bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs md:text-sm px-4 sm:px-6 py-2.5 rounded-xl inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs whitespace-nowrap shrink-0 transition-all"
                      >
                        <CheckCircle2 className="w-5 h-5 sm:w-4 sm:h-4" />
                        <span>
                          Selesai<span className="hidden sm:inline"> Simulasi</span>
                        </span>
                      </button>
                    )}
                  </div>
                </div>
              </div>

              {showNavGrid && (
                <aside className="w-full lg:w-68 shrink-0 bg-white rounded-2xl shadow-sm overflow-hidden border border-indigo-100/80">
                  <div className="h-1.5 bg-gradient-to-r from-sky-500 via-indigo-500 to-violet-500" />
                  <div className="p-5">
                    <div className="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                      <h3 className="font-bold text-sm text-slate-900 font-display">Navigasi Nomor Soal</h3>
                      <button
                        type="button"
                        onClick={() => setShowNavGrid(false)}
                        className="p-1 text-slate-400 hover:text-slate-700 rounded-lg cursor-pointer"
                        aria-label="Tutup navigasi soal"
                      >
                        <X className="w-4 h-4" />
                      </button>
                    </div>

                    <div className="grid grid-cols-5 gap-2">
                      {items.map((it, idx) => {
                        const answered = isAnswered(answers[it.soal.id_soal]);
                        const ragu = raguMap[it.soal.id_soal] === 1;
                        const active = idx === currentIdx;
                        const btnCls = ragu
                          ? 'bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-xs'
                          : answered
                            ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs'
                            : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700';

                        return (
                          <button
                            key={it.soal.id_soal}
                            type="button"
                            onClick={() => setCurrentIdx(idx)}
                            className={`relative h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer tabular-nums ${btnCls} ${
                              active ? 'ring-2 ring-indigo-500 ring-offset-2' : ''
                            }`}
                          >
                            {idx + 1}
                          </button>
                        );
                      })}
                    </div>

                    <div className="mt-4 pt-3 border-t border-slate-100 text-xs space-y-2 text-slate-600 tabular-nums">
                      <div className="flex justify-between items-center">
                        <span>Sudah dijawab</span>
                        <strong className="text-emerald-700">{answeredCount}</strong>
                      </div>
                      <div className="flex justify-between items-center">
                        <span>Ragu-ragu</span>
                        <strong className="text-amber-700">{raguCount}</strong>
                      </div>
                      <div className="flex justify-between items-center">
                        <span>Belum dijawab</span>
                        <strong className="text-slate-700">{Math.max(0, items.length - answeredCount)}</strong>
                      </div>
                    </div>

                    <button
                      type="button"
                      onClick={() => setFinished(true)}
                      className="mt-4 w-full bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold text-xs py-2.5 rounded-xl flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-xs"
                    >
                      <CheckCircle2 className="w-4 h-4" /> Selesai &amp; Lihat Ringkasan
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
