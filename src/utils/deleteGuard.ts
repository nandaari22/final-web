import type { UserRole } from '../types.ts';

export const ADMIN_DELETE_LOCK_TITLE =
  'Terkunci — hanya akun Administrator yang dapat menghapus';

export const LOCKED_DELETE_BUTTON_CLASS =
  'bg-slate-100 text-slate-400 border-slate-200 hover:bg-slate-100 hover:text-slate-400 cursor-not-allowed opacity-80';

export const LOCKED_DELETE_ICON_BUTTON_CLASS =
  'bg-slate-100 text-slate-400 border border-slate-200 hover:bg-slate-100 hover:text-slate-400 cursor-not-allowed opacity-80';

export function isAdminRole(role?: UserRole | string | null): boolean {
  return String(role || '').trim().toLowerCase() === 'admin';
}

export function isCurrentActorAdmin(): boolean {
  try {
    const raw = typeof window !== 'undefined' ? window.localStorage.getItem('ruangkelas_user') : null;
    if (!raw) return false;
    const parsed = JSON.parse(raw) as { role?: string };
    return isAdminRole(parsed?.role);
  } catch {
    return false;
  }
}
