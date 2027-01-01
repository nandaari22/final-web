import React, { useEffect, useMemo, useState } from 'react';
import { ADMIN_DELETE_LOCK_TITLE, isCurrentActorAdmin } from '../../../utils/deleteGuard.ts';
import {
  Check,
  CheckCircle2,
  Edit3,
  GraduationCap,
  Lock,
  Megaphone,
  MessageSquare,
  Radio,
  RotateCcw,
  Search,
  Send,
  Sparkles,
  Trash2,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import type { AuthSession, Cbt2Database, PostItem } from '../../types/cbt2';
import { apiFetch } from '../../lib/api';

interface PengumumanViewProps {
  session: AuthSession;
  db: Cbt2Database;
  onRefresh: () => Promise<void>;
}

type AudienceFilter = 'semua' | 'all' | 'guru' | 'siswa';

function normalizeKepadaKey(raw: string | undefined): 'all' | 'guru' | 'siswa' {
  const val = String(raw || '').trim().toLowerCase();
  if (val === 'guru' || val.includes('guru')) return 'guru';
  if (val === 'siswa' || val.includes('siswa') || val.includes('peserta')) return 'siswa';
  return 'all';
}

function getAudienceTheme(raw: string | undefined) {
  const key = normalizeKepadaKey(raw);
  if (key === 'guru') {
    return {
      key,
      label: 'Khusus Guru & Pengawas',
      shortLabel: 'Guru',
      rail: 'bg-gradient-to-b from-teal-500 via-emerald-500 to-cyan-500',
      avatarBg: 'from-teal-600 via-emerald-500 to-cyan-600',
      cardBorder: 'border-teal-200/80 hover:border-teal-300',
      metaAccent: 'text-teal-700',
      softBg: 'bg-teal-50/55',
      badgeBg: 'bg-teal-50 border-teal-200/80 text-teal-800',
    };
  }
  if (key === 'siswa') {
    return {
      key,
      label: 'Khusus Peserta Didik',
      shortLabel: 'Siswa',
      rail: 'bg-gradient-to-b from-rose-500 via-pink-500 to-amber-400',
      avatarBg: 'from-rose-500 via-pink-500 to-orange-400',
      cardBorder: 'border-rose-200/80 hover:border-rose-300',
      metaAccent: 'text-rose-700',
      softBg: 'bg-rose-50/55',
      badgeBg: 'bg-rose-50 border-rose-200/80 text-rose-800',
    };
  }
  return {
    key,
    label: 'Semua Pengguna (Guru & Siswa)',
    shortLabel: 'Umum',
    rail: 'bg-gradient-to-b from-violet-500 via-purple-500 to-fuchsia-500',
    avatarBg: 'from-violet-600 via-purple-500 to-indigo-600',
    cardBorder: 'border-violet-200/80 hover:border-violet-300',
    metaAccent: 'text-violet-700',
    softBg: 'bg-violet-50/50',
    badgeBg: 'bg-violet-50 border-violet-200/80 text-violet-800',
  };
}

function getAuthorInitials(name: string): string {
  const parts = String(name || 'AD').trim().split(/\s+/).filter(Boolean);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0] || ''}${parts[1][0] || ''}`.toUpperCase();
}

const QUICK_TEMPLATES = [
  {
    id: 'jadwal',
    label: 'Jadwal & Token Ujian',
    kepada: 'siswa' as const,
    text: 'Peserta ujian diharapkan masuk portal CBT 2 minimal 15 menit sebelum sesi dimulai. Token ujian akan dibagikan pengawas ruang tepat sebelum sesi dibuka.',
  },
  {
    id: 'tatib',
    label: 'Tata Tertib CBT',
    kepada: 'siswa' as const,
    text: 'Selama ujian berlangsung, peserta dilarang berpindah tab, membuka jendela lain, atau menggunakan split-screen. Pastikan koneksi internet dan baterai perangkat dalam kondisi stabil.',
  },
  {
    id: 'pengawas',
    label: 'Koordinasi Pengawas',
    kepada: 'guru' as const,
    text: 'Mohon Bapak/Ibu Guru dan Pengawas memeriksa daftar ruang, sesi, serta memastikan status siswa pada panel Status Siswa sebelum mengaktifkan jadwal ujian hari ini.',
  },
];

export const PengumumanView: React.FC<PengumumanViewProps> = ({ session, db, onRefresh }) => {
  const isAdmin = session.role === 'admin';
  const isStaff = session.role === 'admin' || session.role === 'guru';

  const [postText, setPostText] = useState('');
  const [postKepada, setPostKepada] = useState<'all' | 'guru' | 'siswa'>('all');
  const [runningTextInput, setRunningTextInput] = useState(db.running_text[0]?.text || '');

  const [filterAudience, setFilterAudience] = useState<AudienceFilter>('semua');
  const [searchQuery, setSearchQuery] = useState('');

  const [editingPostId, setEditingPostId] = useState<number | null>(null);
  const [editText, setEditText] = useState('');
  const [editKepada, setEditKepada] = useState<'all' | 'guru' | 'siswa'>('all');

  const [confirmDeletePostId, setConfirmDeletePostId] = useState<number | null>(null);
  const [commentText, setCommentText] = useState<Record<number, string>>({});
  const [busyAction, setBusyAction] = useState<string | null>(null);
  const [feedback, setFeedback] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

  useEffect(() => {
    setRunningTextInput(db.running_text[0]?.text || '');
  }, [db.running_text]);

  const showNotice = (type: 'success' | 'error', text: string) => {
    setFeedback({ type, text });
    window.setTimeout(() => {
      setFeedback((prev) => (prev?.text === text ? null : prev));
    }, 4000);
  };

  const resolveAuthor = (userId: number, groupId?: number) => {
    const prof = db.users_profile.find((u) => u.id_user === userId);
    const usr = db.users.find((u) => u.id === userId);
    const name =
      prof?.nama_lengkap?.trim() ||
      (usr ? `${usr.first_name || ''} ${usr.last_name || ''}`.trim() : '') ||
      (groupId === 2 ? 'Guru' : groupId === 3 ? 'Siswa' : 'Administrator');
    const roleLabel =
      prof?.jabatan?.trim() ||
      (groupId === 1 ? 'Administrator' : groupId === 2 ? 'Guru / Pengawas' : 'Peserta Didik');
    return { name, roleLabel };
  };

  const activeRunningText = db.running_text[0]?.text?.trim() || '';

  const filteredPosts = useMemo(() => {
    const query = searchQuery.trim().toLowerCase();
    return db.post.filter((p) => {
      const targetKey = normalizeKepadaKey(p.kepada);
      if (filterAudience !== 'semua' && targetKey !== filterAudience) return false;
      if (!query) return true;
      const author = resolveAuthor(p.dari, p.dari_group);
      return (
        p.text.toLowerCase().includes(query) ||
        author.name.toLowerCase().includes(query) ||
        String(p.kepada || '').toLowerCase().includes(query)
      );
    });
  }, [db.post, db.users_profile, db.users, filterAudience, searchQuery]);

  const audienceCounts = useMemo(() => {
    let allCount = 0;
    let guruCount = 0;
    let siswaCount = 0;
    for (const p of db.post) {
      const k = normalizeKepadaKey(p.kepada);
      if (k === 'guru') guruCount++;
      else if (k === 'siswa') siswaCount++;
      else allCount++;
    }
    return {
      total: db.post.length,
      all: allCount,
      guru: guruCount,
      siswa: siswaCount,
      comments: db.post_comments.length,
    };
  }, [db.post, db.post_comments]);

  const handleSaveRunningText = async (e: React.FormEvent, overrideText?: string) => {
    e.preventDefault();
    if (!isAdmin) return;
    const nextText = (overrideText !== undefined ? overrideText : runningTextInput).trim();
    setBusyAction('running');
    try {
      await apiFetch('/api/running-text', {
        method: 'POST',
        body: JSON.stringify({ text: nextText }),
      });
      if (overrideText !== undefined) setRunningTextInput(overrideText);
      await onRefresh();
      showNotice(
        'success',
        nextText ? 'Teks berjalan portal CBT 2 berhasil diperbarui.' : 'Teks berjalan berhasil dikosongkan.'
      );
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal memperbarui teks berjalan.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleCreatePost = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!isStaff || !postText.trim()) return;
    setBusyAction('create-post');
    try {
      await apiFetch('/api/pengumuman', {
        method: 'POST',
        body: JSON.stringify({ text: postText.trim(), kepada: postKepada }),
      });
      setPostText('');
      await onRefresh();
      showNotice('success', 'Pengumuman baru berhasil dipublikasikan.');
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal mempublikasikan pengumuman.');
    } finally {
      setBusyAction(null);
    }
  };

  const startEditPost = (p: PostItem) => {
    setEditingPostId(p.id_post);
    setEditText(p.text);
    setEditKepada(normalizeKepadaKey(p.kepada));
    setConfirmDeletePostId(null);
  };

  const handleSaveEditPost = async (idPost: number) => {
    if (!isStaff || !editText.trim()) return;
    setBusyAction(`edit-${idPost}`);
    try {
      await apiFetch(`/api/pengumuman/${idPost}`, {
        method: 'PUT',
        body: JSON.stringify({ text: editText.trim(), kepada: editKepada }),
      });
      setEditingPostId(null);
      await onRefresh();
      showNotice('success', 'Perubahan pengumuman berhasil disimpan.');
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menyimpan perubahan pengumuman.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleDeletePost = async (idPost: number) => {
    if (!isStaff) return;
    setBusyAction(`delete-${idPost}`);
    try {
      await apiFetch(`/api/pengumuman/${idPost}`, { method: 'DELETE' });
      setConfirmDeletePostId(null);
      await onRefresh();
      showNotice('success', 'Pengumuman telah dihapus.');
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menghapus pengumuman.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleAddComment = async (e: React.FormEvent, idPost: number) => {
    e.preventDefault();
    const txt = (commentText[idPost] || '').trim();
    if (!txt) return;
    setBusyAction(`comment-${idPost}`);
    try {
      await apiFetch('/api/pengumuman/comment', {
        method: 'POST',
        body: JSON.stringify({ id_post: idPost, text: txt }),
      });
      setCommentText((prev) => ({ ...prev, [idPost]: '' }));
      await onRefresh();
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal mengirim tanggapan.');
    } finally {
      setBusyAction(null);
    }
  };

  const handleDeleteComment = async (idComment: number) => {
    setBusyAction(`del-comment-${idComment}`);
    try {
      await apiFetch(`/api/pengumuman/comment/${idComment}`, { method: 'DELETE' });
      await onRefresh();
    } catch (err) {
      showNotice('error', err instanceof Error ? err.message : 'Gagal menghapus tanggapan.');
    } finally {
      setBusyAction(null);
    }
  };

  return (
    <div className="pgx-canvas relative overflow-hidden rounded-3xl border border-rose-200/70 p-3 sm:p-5 shadow-sm space-y-4">
      {/* Ambient Floating Pastel Orbs */}
      <span
        aria-hidden="true"
        className="pgx-orb-a pointer-events-none absolute -top-20 -left-16 w-72 h-72 rounded-full bg-rose-200/45 blur-3xl"
      />
      <span
        aria-hidden="true"
        className="pgx-orb-b pointer-events-none absolute top-1/3 -right-24 w-80 h-80 rounded-full bg-violet-200/45 blur-3xl"
      />
      <span
        aria-hidden="true"
        className="pgx-orb-a pointer-events-none absolute -bottom-24 left-1/3 w-72 h-72 rounded-full bg-amber-100/60 blur-3xl"
      />

      {/* Editorial Masthead Hero — Sunrise Silk */}
      <section className="pgx-hero-bg pgx-scan relative overflow-hidden rounded-2xl border border-white/80 shadow-md px-5 py-5 sm:px-7 sm:py-6">
        <div aria-hidden="true" className="pgx-strip absolute inset-x-0 top-0 h-1" />
        <span
          aria-hidden="true"
          className="pgx-halo pointer-events-none absolute -right-10 -top-10 w-52 h-52 rounded-full bg-white/55 blur-2xl"
        />

        <div className="relative z-10 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-5">
          {/* Masthead Title Block */}
          <div className="flex items-start gap-4 max-w-2xl">
            <div className="relative shrink-0">
              <div
                aria-hidden="true"
                className="pgx-halo absolute -inset-1.5 rounded-2xl bg-gradient-to-br from-rose-400/50 via-violet-400/45 to-amber-300/50 blur-md"
              />
              <div className="pgx-icon-ring relative w-14 h-14 rounded-2xl bg-gradient-to-br from-fuchsia-600 via-rose-500 to-amber-400 text-white flex items-center justify-center shadow-lg border border-white/70">
                <Megaphone className="w-7 h-7" />
              </div>
            </div>

            <div className="min-w-0 space-y-1.5">
              <div className="pgx-sub-flow text-[11px] font-bold tracking-[0.18em] uppercase">
                Ujian CBT 2 · Edisi Siaran Portal
              </div>
              <h2 className="pgx-hero-title font-display text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight [text-wrap:balance]">
                Pusat Pengumuman &amp; Warta Ujian
              </h2>
              <p className="text-xs sm:text-sm text-purple-950/80 leading-relaxed max-w-xl">
                Ruang publikasi terpadu untuk jadwal ujian, tata tertib ruang, koordinasi pengawas, serta teks berjalan langsung ke portal guru dan peserta didik.
              </p>
            </div>
          </div>

          {/* 3 Frosted Pearl Summary Tiles */}
          <div className="grid grid-cols-3 gap-2.5 sm:gap-3 shrink-0 xl:min-w-[340px]">
            <div className="pgx-card rounded-2xl bg-white/80 backdrop-blur-md border border-white/90 px-3.5 py-3 shadow-xs">
              <div className="flex items-center justify-between gap-2 mb-1">
                <span className="text-[11px] font-semibold text-purple-900/75">Pengumuman</span>
                <Megaphone className="w-4 h-4 text-fuchsia-600 pgx-bob-1 shrink-0" />
              </div>
              <div className="pgx-hover-text text-xl sm:text-2xl font-extrabold tabular-nums text-purple-950 leading-none">
                {audienceCounts.total}
              </div>
              <div className="text-[10px] font-medium text-rose-700/80 mt-1">
                {audienceCounts.guru} Guru · {audienceCounts.siswa} Siswa
              </div>
            </div>

            <div className="pgx-card rounded-2xl bg-white/80 backdrop-blur-md border border-white/90 px-3.5 py-3 shadow-xs">
              <div className="flex items-center justify-between gap-2 mb-1">
                <span className="text-[11px] font-semibold text-purple-900/75">Tanggapan</span>
                <MessageSquare className="w-4 h-4 text-violet-600 pgx-bob-2 shrink-0" />
              </div>
              <div className="pgx-hover-text text-xl sm:text-2xl font-extrabold tabular-nums text-purple-950 leading-none">
                {audienceCounts.comments}
              </div>
              <div className="text-[10px] font-medium text-violet-700/80 mt-1">Diskusi aktif</div>
            </div>

            <div className="pgx-card rounded-2xl bg-white/80 backdrop-blur-md border border-white/90 px-3.5 py-3 shadow-xs">
              <div className="flex items-center justify-between gap-2 mb-1">
                <span className="text-[11px] font-semibold text-purple-900/75">Siaran Teks</span>
                <Radio className="w-4 h-4 text-amber-600 pgx-bob-3 shrink-0" />
              </div>
              <div className="pgx-hover-text text-lg sm:text-xl font-extrabold text-purple-950 leading-tight">
                {activeRunningText ? 'Aktif' : 'Kosong'}
              </div>
              <div className="text-[10px] font-medium text-amber-700/85 mt-1">
                {activeRunningText ? 'Tayang di portal' : 'Siap diisi'}
              </div>
            </div>
          </div>
        </div>
      </section>

      {feedback && (
        <div
          role="status"
          className={`relative z-10 flex items-center gap-2.5 px-4 py-3 rounded-2xl border text-xs font-semibold shadow-xs backdrop-blur-sm ${
            feedback.type === 'error'
              ? 'bg-rose-50/95 border-rose-200 text-rose-800'
              : 'bg-teal-50/95 border-teal-200 text-teal-900'
          }`}
        >
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{feedback.text}</span>
        </div>
      )}

      {/* Broadcast Stage: Animated Live Running Text Ticker */}
      <section className="relative z-10 rounded-2xl border border-purple-200/80 bg-white/85 backdrop-blur-md overflow-hidden shadow-sm">
        <div className="pgx-broadcast-bg pgx-scan relative px-4 py-3.5 text-white flex flex-col sm:flex-row sm:items-center gap-3">
          <div className="flex items-center gap-3 shrink-0">
            <div className="pgx-wave w-9 h-9 rounded-full bg-amber-400/20 border border-amber-300/50 text-amber-200 flex items-center justify-center shrink-0">
              <Radio className="w-4 h-4" />
            </div>
            <div>
              <div className="text-[10px] font-bold tracking-[0.16em] uppercase text-amber-200">
                Siaran Langsung · Running Text
              </div>
              <div className="text-[11px] font-medium text-rose-100/90">
                {activeRunningText ? 'Aktif tampil di dasbor peserta' : 'Belum ada siaran aktif'}
              </div>
            </div>
          </div>

          <div className="flex-1 min-w-0 sm:border-l sm:border-white/20 sm:pl-4">
            {activeRunningText ? (
              <div className="pgx-marquee-viewport py-0.5" title="Arahkan kursor untuk menjeda teks">
                <div className="pgx-marquee-track text-xs sm:text-sm font-semibold text-white">
                  <span className="pr-14">{activeRunningText}</span>
                  <span className="pr-14" aria-hidden="true">
                    ✦ {activeRunningText}
                  </span>
                </div>
              </div>
            ) : (
              <p className="text-xs sm:text-sm text-purple-100/85 italic">
                Belum ada teks berjalan. Tambahkan pesan singkat di bawah agar langsung bergulir pada layar ujian peserta.
              </p>
            )}
          </div>
        </div>

        {isAdmin && (
          <form
            onSubmit={(e) => void handleSaveRunningText(e)}
            className="pgx-head p-3.5 sm:px-4 flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center border-t border-rose-100"
          >
            <input
              type="text"
              value={runningTextInput}
              onChange={(e) => setRunningTextInput(e.target.value)}
              placeholder="Contoh: Harap login 15 menit sebelum ujian dimulai dan siapkan kartu peserta..."
              className="flex-1 px-3.5 py-2.5 text-xs sm:text-sm bg-white/95 border border-purple-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900 placeholder:text-slate-400"
            />
            <div className="flex items-center gap-2 shrink-0">
              {activeRunningText && (
                <button
                  type="button"
                  disabled={busyAction === 'running'}
                  onClick={(e) => void handleSaveRunningText(e, '')}
                  className="px-3.5 py-2.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition-colors cursor-pointer whitespace-nowrap shrink-0"
                >
                  Kosongkan
                </button>
              )}
              <button
                type="submit"
                disabled={busyAction === 'running'}
                className="px-4 py-2.5 bg-gradient-to-r from-fuchsia-600 via-rose-500 to-purple-600 hover:from-fuchsia-700 hover:to-purple-700 disabled:opacity-60 text-white text-xs font-semibold rounded-xl inline-flex items-center justify-center gap-1.5 shadow-sm transition-all cursor-pointer whitespace-nowrap shrink-0"
              >
                <Check className="w-3.5 h-3.5" />
                <span>{busyAction === 'running' ? 'Menyimpan...' : 'Tayangkan Teks'}</span>
              </button>
            </div>
          </form>
        )}
      </section>

      {/* Main Split Grid: Sticky Composer (Staff) + Editorial Feed */}
      <div className={`relative z-10 grid grid-cols-1 ${isStaff ? 'lg:grid-cols-12' : ''} gap-4 items-start`}>
        {isStaff && (
          <section className="lg:col-span-5 lg:sticky lg:top-4 rounded-2xl border border-rose-200/80 bg-white/90 backdrop-blur-md overflow-hidden shadow-sm">
            <div className="pgx-head px-4 py-3.5 border-b border-rose-100 flex items-center gap-3">
              <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-500 via-fuchsia-500 to-violet-600 text-white flex items-center justify-center shadow-sm pgx-bob-2 shrink-0">
                <Send className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <h3 className="pgx-panel-title font-display text-sm sm:text-base font-extrabold leading-snug">
                  Tulis Pengumuman Baru
                </h3>
                <p className="text-[11px] text-purple-900/70">
                  Pilih sasaran penerima dan publikasikan ke papan warta
                </p>
              </div>
            </div>

            <form onSubmit={(e) => void handleCreatePost(e)} className="p-4 space-y-4">
              <div className="space-y-2">
                <label className="block text-xs font-bold text-purple-950">Sasaran Pengumuman</label>
                <div className="grid grid-cols-3 gap-2">
                  {(
                    [
                      {
                        id: 'all',
                        label: 'Semua',
                        icon: Users,
                        active:
                          'bg-gradient-to-br from-violet-600 to-purple-600 text-white border-violet-600 shadow-sm',
                        idle:
                          'bg-violet-50/75 text-violet-900 border-violet-200 hover:bg-violet-100/80',
                      },
                      {
                        id: 'guru',
                        label: 'Guru',
                        icon: UserCheck,
                        active:
                          'bg-gradient-to-br from-teal-600 to-emerald-600 text-white border-teal-600 shadow-sm',
                        idle: 'bg-teal-50/75 text-teal-900 border-teal-200 hover:bg-teal-100/80',
                      },
                      {
                        id: 'siswa',
                        label: 'Siswa',
                        icon: GraduationCap,
                        active:
                          'bg-gradient-to-br from-rose-500 to-orange-400 text-white border-rose-500 shadow-sm',
                        idle: 'bg-rose-50/75 text-rose-900 border-rose-200 hover:bg-rose-100/80',
                      },
                    ] as const
                  ).map((opt) => {
                    const Icon = opt.icon;
                    const isSelected = postKepada === opt.id;
                    return (
                      <button
                        key={opt.id}
                        type="button"
                        onClick={() => setPostKepada(opt.id)}
                        className={`px-3 py-2.5 text-xs font-semibold rounded-xl border inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer whitespace-nowrap shrink-0 ${
                          isSelected ? opt.active : opt.idle
                        }`}
                      >
                        <Icon className="w-3.5 h-3.5 shrink-0" />
                        <span>{opt.label}</span>
                      </button>
                    );
                  })}
                </div>
              </div>

              <div className="space-y-2">
                <label className="flex items-center gap-1.5 text-xs font-bold text-purple-950">
                  <Sparkles className="w-3.5 h-3.5 text-fuchsia-500" />
                  <span>Template Cepat</span>
                </label>
                <div className="flex flex-wrap gap-1.5">
                  {QUICK_TEMPLATES.map((tpl) => (
                    <button
                      key={tpl.id}
                      type="button"
                      onClick={() => {
                        setPostText(tpl.text);
                        setPostKepada(tpl.kepada);
                      }}
                      className="px-2.5 py-1.5 text-[11px] font-semibold text-purple-900 bg-gradient-to-r from-rose-50/90 to-violet-50/90 hover:from-rose-100 hover:to-violet-100 border border-rose-200/80 rounded-lg transition-colors cursor-pointer whitespace-nowrap shrink-0"
                    >
                      {tpl.label}
                    </button>
                  ))}
                </div>
              </div>

              <div className="space-y-1.5">
                <label className="block text-xs font-bold text-purple-950">Isi Pengumuman</label>
                <textarea
                  rows={5}
                  value={postText}
                  onChange={(e) => setPostText(e.target.value)}
                  placeholder="Tulis pengumuman jadwal ujian, informasi ruang, atau himbauan penting..."
                  className="w-full px-3.5 py-2.5 text-sm bg-rose-50/30 focus:bg-white border border-purple-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 leading-relaxed text-slate-900"
                  required
                />
              </div>

              <div className="flex items-center justify-between gap-3 pt-1">
                <span className="text-[11px] text-purple-900/70">
                  Target:{' '}
                  <strong className="text-purple-950">{getAudienceTheme(postKepada).label}</strong>
                </span>
                <button
                  type="submit"
                  disabled={busyAction === 'create-post' || !postText.trim()}
                  className="pgx-btn-send px-4 py-2.5 bg-gradient-to-r from-fuchsia-600 via-rose-500 to-amber-500 hover:from-fuchsia-700 hover:to-rose-600 disabled:opacity-60 text-white text-xs font-bold rounded-xl inline-flex items-center gap-2 shadow-sm transition-all cursor-pointer whitespace-nowrap shrink-0"
                >
                  <Send className="pgx-send-icon w-3.5 h-3.5" />
                  <span>{busyAction === 'create-post' ? 'Mengirim...' : 'Publikasikan'}</span>
                </button>
              </div>
            </form>
          </section>
        )}

        {/* Editorial Feed Section */}
        <section className={`${isStaff ? 'lg:col-span-7' : ''} space-y-3.5`}>
          {/* Filter & Search Bar */}
          <div className="rounded-2xl border border-purple-200/75 bg-white/88 backdrop-blur-md p-3 shadow-xs">
            <div className="flex flex-wrap items-center justify-between gap-2.5">
              <div className="flex flex-wrap items-center gap-1 p-1 bg-purple-100/55 border border-purple-200/50 rounded-xl">
                {(
                  [
                    { id: 'semua', label: `Semua (${audienceCounts.total})` },
                    { id: 'all', label: `Umum (${audienceCounts.all})` },
                    { id: 'guru', label: `Guru (${audienceCounts.guru})` },
                    { id: 'siswa', label: `Siswa (${audienceCounts.siswa})` },
                  ] as const
                ).map((tab) => (
                  <button
                    key={tab.id}
                    type="button"
                    onClick={() => setFilterAudience(tab.id)}
                    className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-all cursor-pointer whitespace-nowrap shrink-0 tabular-nums ${
                      filterAudience === tab.id
                        ? 'bg-gradient-to-r from-fuchsia-600 to-violet-600 text-white shadow-xs'
                        : 'text-purple-900/75 hover:text-purple-950 hover:bg-white/60'
                    }`}
                  >
                    {tab.label}
                  </button>
                ))}
              </div>

              <div className="relative flex-1 min-w-[200px]">
                <Search className="w-3.5 h-3.5 text-fuchsia-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  type="text"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  placeholder="Cari pengumuman atau pengirim..."
                  className="w-full pl-8 pr-3 py-2 text-xs bg-rose-50/40 focus:bg-white border border-purple-200/80 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900"
                />
              </div>
            </div>
          </div>

          {/* Empty / Filtered Empty / Populated Editorial Cards */}
          {db.post.length === 0 ? (
            <div className="rounded-2xl bg-white/85 backdrop-blur-md border border-dashed border-rose-300 p-6 text-center space-y-2.5 shadow-xs">
              <div className="pgx-icon-ring w-12 h-12 rounded-2xl bg-gradient-to-br from-fuchsia-500 via-rose-500 to-amber-400 text-white mx-auto flex items-center justify-center shadow-sm">
                <Megaphone className="w-6 h-6" />
              </div>
              <h3 className="pgx-panel-title font-display text-base font-extrabold">
                Belum Ada Pengumuman
              </h3>
              <p className="text-xs text-purple-900/75 max-w-md mx-auto leading-relaxed">
                {isStaff
                  ? 'Publikasikan pengumuman pertama Anda melalui formulir di samping agar langsung terbaca oleh guru dan peserta ujian.'
                  : 'Pengumuman resmi ujian CBT 2 dari admin atau guru akan tampil di halaman ini.'}
              </p>
            </div>
          ) : filteredPosts.length === 0 ? (
            <div className="rounded-2xl bg-white/88 border border-purple-200 p-5 text-center space-y-2.5 shadow-xs">
              <p className="text-xs text-purple-900/80">
                Tidak ada pengumuman yang cocok dengan pencarian atau filter sasaran saat ini.
              </p>
              <button
                type="button"
                onClick={() => {
                  setFilterAudience('semua');
                  setSearchQuery('');
                }}
                className="px-3.5 py-1.5 text-xs font-semibold text-fuchsia-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl inline-flex items-center gap-1.5 cursor-pointer"
              >
                <RotateCcw className="w-3.5 h-3.5" />
                <span>Reset Filter</span>
              </button>
            </div>
          ) : (
            <div className="space-y-3.5">
              {filteredPosts.map((p) => {
                const author = resolveAuthor(p.dari, p.dari_group);
                const theme = getAudienceTheme(p.kepada);
                const comments = db.post_comments.filter((c) => c.id_post === p.id_post);
                const isEditing = editingPostId === p.id_post;
                const isConfirmingDelete = confirmDeletePostId === p.id_post;

                return (
                  <article
                    key={p.id_post}
                    className={`pgx-card flex bg-white/92 backdrop-blur-md border ${theme.cardBorder} rounded-2xl shadow-xs`}
                  >
                    {/* Distinct Left Editorial Accent Rail */}
                    <div aria-hidden="true" className={`w-1.5 shrink-0 ${theme.rail}`} />

                    <div className="flex-1 min-w-0 p-4 sm:p-5 space-y-3.5">
                      {/* Header */}
                      <div className="flex items-start justify-between gap-3">
                        <div className="flex items-center gap-3 min-w-0">
                          <div
                            className={`pgx-card-icon w-11 h-11 rounded-2xl bg-gradient-to-br ${theme.avatarBg} text-white text-xs font-extrabold flex items-center justify-center shrink-0 shadow-sm`}
                          >
                            {getAuthorInitials(author.name)}
                          </div>
                          <div className="min-w-0">
                            <div className="pgx-hover-text font-display text-sm sm:text-base font-extrabold text-purple-950 truncate">
                              {author.name}
                            </div>
                            <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-purple-900/65 mt-0.5 tabular-nums">
                              <span className={`font-bold ${theme.metaAccent}`}>{theme.label}</span>
                              <span aria-hidden="true">·</span>
                              <span>{p.tanggal}</span>
                              <span aria-hidden="true">·</span>
                              <span>{comments.length} tanggapan</span>
                            </div>
                          </div>
                        </div>

                        {isStaff && !isEditing && (
                          <div className="flex items-center gap-1 shrink-0">
                            <button
                              type="button"
                              onClick={() => startEditPost(p)}
                              title="Edit pengumuman"
                              className="p-2 text-purple-700/75 hover:text-violet-700 hover:bg-violet-50 rounded-xl transition-colors cursor-pointer"
                            >
                              <Edit3 className="w-4 h-4" />
                            </button>
                            {isConfirmingDelete ? (
                              <div className="flex items-center gap-1 pl-1">
                                <button
                                  type="button"
                                  disabled={busyAction === `delete-${p.id_post}`}
                                  onClick={() => void handleDeletePost(p.id_post)}
                                  className="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer whitespace-nowrap shrink-0"
                                >
                                  Hapus
                                </button>
                                <button
                                  type="button"
                                  onClick={() => setConfirmDeletePostId(null)}
                                  className="px-2 py-1.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer"
                                >
                                  Batal
                                </button>
                              </div>
                            ) : isCurrentActorAdmin() ? (
                              <button
                                type="button"
                                onClick={() => setConfirmDeletePostId(p.id_post)}
                                title="Hapus pengumuman"
                                className="p-2 text-purple-700/75 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-colors cursor-pointer"
                              >
                                <Trash2 className="w-4 h-4" />
                              </button>
                            ) : (
                              <button
                                type="button"
                                disabled
                                aria-disabled="true"
                                title={ADMIN_DELETE_LOCK_TITLE}
                                className="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                              >
                                <Lock className="w-4 h-4" />
                              </button>
                            )}
                          </div>
                        )}
                      </div>

                      {/* Body or Inline Edit Form */}
                      {isEditing ? (
                        <div className={`p-4 rounded-xl border border-purple-200/80 ${theme.softBg} space-y-3`}>
                          <div className="flex flex-wrap items-center gap-2">
                            <span className="text-xs font-bold text-purple-950">Sasaran:</span>
                            {(
                              [
                                { id: 'all', label: 'Semua Pengguna' },
                                { id: 'guru', label: 'Khusus Guru' },
                                { id: 'siswa', label: 'Khusus Siswa' },
                              ] as const
                            ).map((opt) => (
                              <button
                                key={opt.id}
                                type="button"
                                onClick={() => setEditKepada(opt.id)}
                                className={`px-2.5 py-1 text-xs font-semibold rounded-lg border cursor-pointer whitespace-nowrap shrink-0 ${
                                  editKepada === opt.id
                                    ? 'bg-gradient-to-r from-fuchsia-600 to-violet-600 text-white border-transparent'
                                    : 'bg-white text-purple-900/80 border-purple-200 hover:text-purple-950'
                                }`}
                              >
                                {opt.label}
                              </button>
                            ))}
                          </div>
                          <textarea
                            rows={3}
                            value={editText}
                            onChange={(e) => setEditText(e.target.value)}
                            className="w-full px-3 py-2 text-sm bg-white border border-purple-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900"
                          />
                          <div className="flex items-center justify-end gap-2">
                            <button
                              type="button"
                              onClick={() => setEditingPostId(null)}
                              className="px-3.5 py-1.5 text-xs font-semibold text-purple-900 bg-white border border-purple-200 hover:bg-rose-50 rounded-lg inline-flex items-center gap-1 cursor-pointer"
                            >
                              <X className="w-3.5 h-3.5" /> Batal
                            </button>
                            <button
                              type="button"
                              disabled={busyAction === `edit-${p.id_post}` || !editText.trim()}
                              onClick={() => void handleSaveEditPost(p.id_post)}
                              className="px-3.5 py-1.5 text-xs font-semibold text-white bg-gradient-to-r from-fuchsia-600 to-violet-600 hover:from-fuchsia-700 hover:to-violet-700 disabled:opacity-60 rounded-lg inline-flex items-center gap-1 cursor-pointer"
                            >
                              <Check className="w-3.5 h-3.5" /> Simpan Perubahan
                            </button>
                          </div>
                        </div>
                      ) : (
                        <p className="text-sm text-slate-800 leading-relaxed whitespace-pre-line pl-0.5">
                          {p.text}
                        </p>
                      )}

                      {/* Comments / Discussion Thread */}
                      <div className="pt-3.5 border-t border-rose-100/90 space-y-3">
                        {comments.length > 0 && (
                          <div className="space-y-2">
                            {comments.map((c) => {
                              const commenter = resolveAuthor(c.dari, c.dari_group);
                              const canDeleteComment = isStaff || c.dari === session.user.id;
                              return (
                                <div
                                  key={c.id_comment}
                                  className="px-3.5 py-2.5 bg-gradient-to-r from-rose-50/75 via-purple-50/55 to-amber-50/50 border border-purple-100 rounded-xl flex items-start justify-between gap-2 text-xs"
                                >
                                  <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-purple-900/65">
                                      <span className="font-bold text-purple-950">
                                        {commenter.name}
                                      </span>
                                      <span aria-hidden="true">·</span>
                                      <span>{commenter.roleLabel}</span>
                                      <span aria-hidden="true">·</span>
                                      <span className="tabular-nums">{c.tanggal}</span>
                                    </div>
                                    <p className="text-slate-700 mt-1 leading-relaxed">{c.text}</p>
                                  </div>
                                  {canDeleteComment &&
                                    (isCurrentActorAdmin() ? (
                                      <button
                                        type="button"
                                        disabled={busyAction === `del-comment-${c.id_comment}`}
                                        onClick={() => void handleDeleteComment(c.id_comment)}
                                        title="Hapus tanggapan"
                                        className="p-1 text-purple-400 hover:text-rose-600 rounded-lg cursor-pointer shrink-0"
                                      >
                                        <Trash2 className="w-3.5 h-3.5" />
                                      </button>
                                    ) : (
                                      <button
                                        type="button"
                                        disabled
                                        aria-disabled="true"
                                        title={ADMIN_DELETE_LOCK_TITLE}
                                        className="p-1.5 text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed opacity-75"
                                      >
                                        <Lock className="w-3.5 h-3.5" />
                                      </button>
                                    ))}
                                </div>
                              );
                            })}
                          </div>
                        )}

                        <form
                          onSubmit={(e) => void handleAddComment(e, p.id_post)}
                          className="flex items-center gap-2"
                        >
                          <div className="relative flex-1">
                            <MessageSquare className="w-3.5 h-3.5 text-fuchsia-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                              type="text"
                              value={commentText[p.id_post] || ''}
                              onChange={(e) =>
                                setCommentText((prev) => ({
                                  ...prev,
                                  [p.id_post]: e.target.value,
                                }))
                              }
                              placeholder="Tulis tanggapan atau balasan..."
                              className="w-full pl-8 pr-3 py-2 text-xs bg-rose-50/40 focus:bg-white border border-purple-200/80 rounded-xl focus:outline-none focus:ring-2 focus:ring-fuchsia-400 text-slate-900"
                            />
                          </div>
                          <button
                            type="submit"
                            disabled={
                              busyAction === `comment-${p.id_post}` ||
                              !(commentText[p.id_post] || '').trim()
                            }
                            className="pgx-btn-send px-3.5 py-2 text-xs font-semibold bg-gradient-to-r from-purple-900 via-fuchsia-800 to-indigo-900 hover:from-purple-800 hover:to-indigo-800 disabled:opacity-50 text-white rounded-xl inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0"
                          >
                            <Send className="pgx-send-icon w-3.5 h-3.5" />
                            <span>Kirim</span>
                          </button>
                        </form>
                      </div>
                    </div>
                  </article>
                );
              })}
            </div>
          )}
        </section>
      </div>
    </div>
  );
};
