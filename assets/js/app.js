/**
 * Sistem Kelas Sekolah Digital — Client JS Helpers (PHP 8.0 Edition)
 */
window.SKSD = {
  _tokenKey: 'sksd_auth_token',

  getToken() {
    try {
      return window.sessionStorage.getItem(this._tokenKey) || '';
    } catch {
      return '';
    }
  },

  setToken(token) {
    try {
      if (token) {
        window.sessionStorage.setItem(this._tokenKey, String(token));
      }
    } catch {
      // ignore storage errors
    }
  },

  clearToken() {
    try {
      window.sessionStorage.removeItem(this._tokenKey);
    } catch {
      // ignore storage errors
    }
  },

  formatDateDmy(raw) {
    if (raw === null || raw === undefined) return '—';
    const s = String(raw).trim();
    if (!s || s === '—' || s === '-') return s || '—';
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (m) return `${m[3]}-${m[2]}-${m[1]}`;
    const d = new Date(s);
    if (!Number.isNaN(d.getTime())) {
      const dd = String(d.getDate()).padStart(2, '0');
      const mm = String(d.getMonth() + 1).padStart(2, '0');
      const yyyy = d.getFullYear();
      return `${dd}-${mm}-${yyyy}`;
    }
    return s;
  },

  formatDateTimeDmy(raw) {
    if (raw === null || raw === undefined) return '—';
    const s = String(raw).trim();
    if (!s || s === '—' || s === '-') return s || '—';
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
    if (m) {
      const dmy = `${m[3]}-${m[2]}-${m[1]}`;
      return m[4] && m[5] ? `${dmy} ${m[4]}:${m[5]}` : dmy;
    }
    const d = new Date(s);
    if (!Number.isNaN(d.getTime())) {
      const dd = String(d.getDate()).padStart(2, '0');
      const mm = String(d.getMonth() + 1).padStart(2, '0');
      const yyyy = d.getFullYear();
      const hh = String(d.getHours()).padStart(2, '0');
      const mi = String(d.getMinutes()).padStart(2, '0');
      return `${dd}-${mm}-${yyyy} ${hh}:${mi}`;
    }
    return s;
  },

  initAuthPersistence(hasCookie) {
    window.__SKSD_HAS_COOKIE = !!hasCookie;
    const url = new URL(window.location.href);
    const urlToken = url.searchParams.get('sksd_token');
    if (urlToken) {
      this.setToken(urlToken);
    }
    const token = this.getToken();

    if (hasCookie && urlToken) {
      url.searchParams.delete('sksd_token');
      window.history.replaceState({}, '', url.pathname + (url.search ? url.search : '') + url.hash);
    } else if (!hasCookie && token && !urlToken) {
      url.searchParams.set('sksd_token', token);
      window.history.replaceState({}, '', url.pathname + url.search + url.hash);
    }

    const ensureFormToken = (form) => {
      if (!form || hasCookie || !token) return;
      const m = (form.getAttribute('method') || 'get').toLowerCase();
      if (m !== 'get') return;
      let hidden = form.querySelector('input[name="sksd_token"]');
      if (!hidden) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'sksd_token';
        form.appendChild(hidden);
      }
      hidden.value = token;
    };

    if (!hasCookie && token) {
      document.querySelectorAll('form').forEach(ensureFormToken);
      const nativeSubmit = HTMLFormElement.prototype.submit;
      HTMLFormElement.prototype.submit = function patchedSubmit() {
        ensureFormToken(this);
        return nativeSubmit.call(this);
      };
      document.addEventListener('submit', (ev) => {
        ensureFormToken(ev.target);
      }, true);
    }

    document.addEventListener('click', (ev) => {
      const a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
      if (!a) return;
      const href = a.getAttribute('href') || '';
      if (href.includes('action=auth_logout')) {
        const sid = this.getPresenceSessionId();
        if (sid && !href.includes('sid=')) {
          const target = new URL(href, window.location.href);
          target.searchParams.set('sid', sid);
          a.setAttribute('href', target.pathname + target.search + target.hash);
        }
        this.clearToken();
        return;
      }
      if (!hasCookie && token && (href === 'index.php' || href.startsWith('index.php?'))) {
        const target = new URL(href, window.location.href);
        if (!target.searchParams.get('sksd_token')) {
          target.searchParams.set('sksd_token', token);
          a.setAttribute('href', target.pathname + target.search + target.hash);
        }
      }
    });
  },

  getPresenceSessionId() {
    const key = 'sksd_presence_sid';
    try {
      const existing = window.sessionStorage.getItem(key);
      if (existing && /^[A-Za-z0-9._-]{8,64}$/.test(existing)) {
        return existing;
      }
      const generated =
        typeof window.crypto !== 'undefined' && typeof window.crypto.randomUUID === 'function'
          ? 'sid-' + window.crypto.randomUUID()
          : 'sid-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
      window.sessionStorage.setItem(key, generated);
      return generated;
    } catch {
      return 'sid-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
    }
  },

  _emitPresence(summary) {
    if (!summary || typeof summary !== 'object') return;
    window.__SKSD_PRESENCE = summary;
    window.__SKSD_LAST_PRESENCE_AT = Date.now();
    try {
      window.dispatchEvent(new CustomEvent('sksd:presence-updated', { detail: summary }));
    } catch {
      // ignore CustomEvent errors
    }
  },

  async refreshPresence() {
    try {
      window.dispatchEvent(new CustomEvent('sksd:presence-loading', { detail: true }));
    } catch {
      // ignore
    }
    try {
      const data = await this.get('presence_list', { _t: String(Date.now()) });
      this._emitPresence(data);
      return data;
    } finally {
      try {
        window.dispatchEvent(new CustomEvent('sksd:presence-loading', { detail: false }));
      } catch {
        // ignore
      }
    }
  },

  async getPresenceHistory(dateStr) {
    const params = { _t: String(Date.now()) };
    if (dateStr) {
      params.date = String(dateStr);
    }
    return this.get('presence_history', params);
  },

  async deletePresenceHistory(dateStr, accountKey) {
    return this.post('presence_history_delete', {
      date: dateStr || '',
      accountKey: accountKey || '',
    });
  },

  initPresenceHeartbeat(activeMenuLabel) {
    const sid = this.getPresenceSessionId();
    const siteUrl = window.__SKSD_CANONICAL_URL || 'https://Sekolahku.nandaarikusuma.my.id/';
    const getPresenceMode = () => {
      const cu = (window.__SKSD_CURRENT_USER && typeof window.__SKSD_CURRENT_USER === 'object')
        ? window.__SKSD_CURRENT_USER
        : {};
      const activeMenu = String(cu.activeMenu || '');
      const isStudent = String(cu.role || '') === 'siswa';
      const isStudentExam = isStudent && activeMenu.startsWith('ujian-cbt');
      const isLiveMonitor = activeMenu === 'daftar-akun-aktif';
      const isDashboard = activeMenu === 'dashboard';
      return {
        compact: isStudentExam,
        isLiveMonitor,
        intervalMs: isStudentExam ? 30000 : (isLiveMonitor ? 5000 : (isDashboard ? 15000 : 20000)),
      };
    };
    let inFlight = false;
    let lastPushAt = 0;
    const scheduleNextInterval = () => {
      if (window.__SKSD_PRESENCE_TIMER) {
        window.clearInterval(window.__SKSD_PRESENCE_TIMER);
      }
      const mode = getPresenceMode();
      window.__SKSD_PRESENCE_TIMER = window.setInterval(() => push(true), mode.intervalMs);
    };
    const push = (fromInterval = false) => {
      if (inFlight) return Promise.resolve();
      const mode = getPresenceMode();
      if (fromInterval && typeof document !== 'undefined' && document.visibilityState === 'hidden' && !mode.compact && !mode.isLiveMonitor) {
        return Promise.resolve();
      }
      inFlight = true;
      lastPushAt = Date.now();
      let useCompact = mode.compact;
      if (!useCompact && window.__SKSD_PRESENCE_SSR_AT && (lastPushAt - window.__SKSD_PRESENCE_SSR_AT) < 5000) {
        useCompact = true;
        window.__SKSD_PRESENCE_SSR_AT = 0;
      }
      try {
        window.dispatchEvent(new CustomEvent('sksd:presence-loading', { detail: true }));
      } catch {
        // ignore
      }
      return this.post('presence_heartbeat', {
        sessionId: sid,
        activeMenuLabel: activeMenuLabel || '',
        sksd_token: this.getToken(),
        siteUrl,
        compact: useCompact ? 1 : 0,
      })
        .then((res) => {
          if (res && res.presence) {
            this._emitPresence(res.presence);
          } else if (!(res && res.compact)) {
            return this.refreshPresence().catch(() => {});
          }
        })
        .catch(() => (useCompact ? undefined : this.refreshPresence().catch(() => {})))
        .finally(() => {
          inFlight = false;
          try {
            window.dispatchEvent(new CustomEvent('sksd:presence-loading', { detail: false }));
          } catch {
            // ignore
          }
        });
    };
    this._triggerPresencePush = () => {
      scheduleNextInterval();
      return push(false);
    };
    push(false);
    scheduleNextInterval();

    if (!window.__SKSD_PRESENCE_LISTENERS_BOUND) {
      window.__SKSD_PRESENCE_LISTENERS_BOUND = true;
      const triggerThrottled = () => {
        if (Date.now() - lastPushAt < 3000) return;
        if (typeof this._triggerPresencePush === 'function') this._triggerPresencePush();
        else push(false);
      };
      document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
          triggerThrottled();
        }
      });
      window.addEventListener('focus', () => {
        triggerThrottled();
      });
      window.addEventListener('pagehide', () => {
        try {
          if (typeof navigator !== 'undefined' && typeof navigator.sendBeacon === 'function') {
            navigator.sendBeacon(
              'api.php?action=presence_leave',
              new Blob([JSON.stringify({ sessionId: sid })], { type: 'application/json' })
            );
          }
        } catch {
          // Abaikan kegagalan beacon
        }
      });
    }
  },

  triggerPresenceSync() {
    if (typeof this._triggerPresencePush === 'function') {
      return this._triggerPresencePush();
    }
    return this.refreshPresence();
  },

  async post(action, payload = {}) {
    const headers = { 'Content-Type': 'application/json' };
    const token = this.getToken();
    if (token) {
      headers['X-SKSD-Token'] = token;
    }
    const qs = new URLSearchParams({ action, _t: String(Date.now()) }).toString();
    const res = await fetch(`api.php?${qs}`, {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      headers,
      body: JSON.stringify(payload),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.error || `Permintaan gagal (${res.status})`);
    }
    return data;
  },

  async get(action, params = {}) {
    const headers = {};
    const token = this.getToken();
    if (token) {
      headers['X-SKSD-Token'] = token;
    }
    const qs = new URLSearchParams({ action, ...params }).toString();
    const res = await fetch(`api.php?${qs}`, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.error || `Permintaan gagal (${res.status})`);
    }
    return data;
  },

  exportCsv(filename, headers, rows) {
    const lines = [
      headers.map((h) => `"${String(h).replace(/"/g, '""')}"`).join(','),
      ...rows.map((r) => r.map((c) => `"${String(c ?? '').replace(/"/g, '""')}"`).join(',')),
    ];
    const blob = new Blob(["\uFEFF" + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  },

  exportExcel(filename, sheetName, headers, rows) {
    const escXml = (val) =>
      String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&apos;');
    const safeSheet = String(sheetName || 'Data').replace(/[:\\/?*[\]]/g, '').slice(0, 31) || 'Data';
    const headerRow = `<Row>${headers
      .map((h) => `<Cell ss:StyleID="hdr"><Data ss:Type="String">${escXml(h)}</Data></Cell>`)
      .join('')}</Row>`;
    const bodyRows = rows
      .map(
        (r) =>
          `<Row>${r
            .map((c) => {
              const isNum = typeof c === 'number' && Number.isFinite(c);
              return `<Cell><Data ss:Type="${isNum ? 'Number' : 'String'}">${escXml(c)}</Data></Cell>`;
            })
            .join('')}</Row>`
      )
      .join('');
    const xml =
      `<?xml version="1.0" encoding="UTF-8"?>` +
      `<?mso-application progid="Excel.Sheet"?>` +
      `<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">` +
      `<Styles><Style ss:ID="hdr"><Font ss:Bold="1"/><Interior ss:Color="#EEF2FF" ss:Pattern="Solid"/></Style></Styles>` +
      `<Worksheet ss:Name="${escXml(safeSheet)}"><Table>${headerRow}${bodyRows}</Table></Worksheet>` +
      `</Workbook>`;
    const blob = new Blob([xml], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  },

  parseCsvText(text) {
    const lines = text.split(/\r?\n/).filter((l) => l.trim() !== '');
    return lines.map((line) => {
      const cells = [];
      let cur = '';
      let inQuotes = false;
      const sep = line.includes(';') && !line.includes(',') ? ';' : ',';
      for (let i = 0; i < line.length; i++) {
        const ch = line[i];
        if (ch === '"') {
          if (inQuotes && line[i + 1] === '"') {
            cur += '"';
            i++;
          } else {
            inQuotes = !inQuotes;
          }
        } else if (ch === sep && !inQuotes) {
          cells.push(cur.trim());
          cur = '';
        } else {
          cur += ch;
        }
      }
      cells.push(cur.trim());
      return cells;
    });
  },

  async readAndResizeImage(file, { maxWidth = 1280, maxHeight = 960, preserveAlpha = false } = {}) {
    const dataUrl = await new Promise((resolve, reject) => {
      const r = new FileReader();
      r.onload = () => resolve(String(r.result || ''));
      r.onerror = () => reject(new Error('Gagal membaca berkas gambar.'));
      r.readAsDataURL(file);
    });
    return await new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => {
        const ratio = Math.min(maxWidth / img.width, maxHeight / img.height, 1);
        const w = Math.max(1, Math.round(img.width * ratio));
        const h = Math.max(1, Math.round(img.height * ratio));
        const renderScaled = (scale, forceJpeg = false) => {
          const sw = Math.max(1, Math.round(w * scale));
          const sh = Math.max(1, Math.round(h * scale));
          const canvas = document.createElement('canvas');
          canvas.width = sw;
          canvas.height = sh;
          const ctx = canvas.getContext('2d');
          if (!ctx) return dataUrl;
          if (forceJpeg) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, sw, sh);
          } else {
            ctx.clearRect(0, 0, sw, sh);
          }
          ctx.drawImage(img, 0, 0, sw, sh);
          const mime = !forceJpeg && preserveAlpha ? 'image/png' : 'image/jpeg';
          return canvas.toDataURL(mime, !forceJpeg && preserveAlpha ? undefined : 0.86);
        };
        let resultUrl = renderScaled(1, false);
        if (preserveAlpha && resultUrl.length > 1.5 * 1024 * 1024) {
          resultUrl = renderScaled(0.75, false);
        }
        if (preserveAlpha && resultUrl.length > 1.5 * 1024 * 1024) {
          resultUrl = renderScaled(0.85, true);
        }
        resolve(resultUrl);
      };
      img.onerror = () => reject(new Error('Format gambar tidak valid atau rusak.'));
      img.src = dataUrl;
    });
  },

  reloadWithMenu(menu, extraParams = {}) {
    const params = new URLSearchParams({ menu, ...extraParams });
    const token = this.getToken();
    if (!window.__SKSD_HAS_COOKIE && token && !params.get('sksd_token')) {
      params.set('sksd_token', token);
    }
    window.location.href = `index.php?${params.toString()}`;
  },

  toast(message, tone = 'success', durationMs = 3600) {
    const host = document.getElementById('sksd-toast-container');
    if (!host) return;
    const toneStyles = {
      success: 'bg-emerald-50 border-emerald-200 text-emerald-800',
      error: 'bg-rose-50 border-rose-200 text-rose-800',
      info: 'bg-indigo-50 border-indigo-200 text-indigo-800',
      warning: 'bg-amber-50 border-amber-200 text-amber-800',
    };
    const cls = toneStyles[tone] || toneStyles.info;
    const el = document.createElement('div');
    el.className = `pointer-events-auto border rounded-xl px-4 py-3 text-xs font-semibold shadow-lg transition-all duration-200 flex items-center justify-between gap-3 ${cls}`;
    const span = document.createElement('span');
    span.textContent = String(message || '');
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'opacity-60 hover:opacity-100 text-sm leading-none px-1 cursor-pointer';
    closeBtn.innerHTML = '&times;';
    closeBtn.onclick = () => el.remove();
    el.appendChild(span);
    el.appendChild(closeBtn);
    host.appendChild(el);
    if (durationMs > 0) {
      setTimeout(() => {
        if (el.parentNode) el.remove();
      }, durationMs);
    }
  },

  confirmModal({
    title = 'Konfirmasi Tindakan',
    message = '',
    messageHtml = '',
    confirmText = 'Ya, Lanjutkan',
    cancelText = 'Batal',
    danger = true,
    onConfirm = null,
  } = {}) {
    const modal = document.getElementById('sksd-confirm-modal');
    if (!modal) {
      if (typeof onConfirm === 'function') onConfirm();
      return;
    }
    const bar = document.getElementById('sksd-confirm-bar');
    const iconWrap = document.getElementById('sksd-confirm-icon-wrap');
    const titleEl = document.getElementById('sksd-confirm-title');
    const bodyEl = document.getElementById('sksd-confirm-body');
    const okBtn = document.getElementById('sksd-confirm-ok');
    const cancelBtn = document.getElementById('sksd-confirm-cancel');

    titleEl.textContent = title;
    if (messageHtml) {
      bodyEl.innerHTML = messageHtml;
    } else {
      bodyEl.textContent = message;
    }
    okBtn.textContent = confirmText;
    cancelBtn.textContent = cancelText;

    if (danger) {
      bar.className = 'h-1.5 bg-gradient-to-r from-rose-500 to-orange-500';
      iconWrap.className = 'w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0';
      okBtn.className = 'px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-xs cursor-pointer disabled:opacity-50';
    } else {
      bar.className = 'h-1.5 bg-gradient-to-r from-indigo-500 to-emerald-500';
      iconWrap.className = 'w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0';
      okBtn.className = 'px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs cursor-pointer disabled:opacity-50';
    }

    const close = () => {
      modal.classList.add('hidden');
      okBtn.disabled = false;
      okBtn.onclick = null;
      cancelBtn.onclick = null;
      modal.onclick = null;
    };

    cancelBtn.onclick = close;
    modal.onclick = (ev) => {
      if (ev.target === modal && !okBtn.disabled) close();
    };
    okBtn.onclick = async () => {
      if (typeof onConfirm !== 'function') {
        close();
        return;
      }
      okBtn.disabled = true;
      okBtn.textContent = 'Memproses...';
      try {
        await onConfirm();
        close();
      } catch (err) {
        okBtn.disabled = false;
        okBtn.textContent = confirmText;
        this.toast(err instanceof Error ? err.message : 'Gagal memproses tindakan.', 'error');
      }
    };

    modal.classList.remove('hidden');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  },

  exportExcelXlsx(filename, sheetName, headers, rows, colWidths = []) {
    if (window.XLSX) {
      const safeName = String(sheetName || 'Data').replace(/[:\\/?*[\]]/g, '').slice(0, 31) || 'Data';
      const aoa = [headers, ...rows];
      const ws = window.XLSX.utils.aoa_to_sheet(aoa);
      if (Array.isArray(colWidths) && colWidths.length > 0) {
        ws['!cols'] = colWidths.map((wch) => ({ wch }));
      }
      const wb = window.XLSX.utils.book_new();
      window.XLSX.utils.book_append_sheet(wb, ws, safeName);
      window.XLSX.writeFile(wb, filename);
      return;
    }
    this.exportExcel(filename.replace(/\.xlsx$/i, '.xls'), sheetName, headers, rows);
  },

  async readSpreadsheetRows(file) {
    const name = String(file && file.name ? file.name : '').toLowerCase();
    if (window.XLSX && (name.endsWith('.xlsx') || name.endsWith('.xls'))) {
      const buf = await file.arrayBuffer();
      const wb = window.XLSX.read(buf, { type: 'array' });
      const firstSheet = wb.SheetNames[0];
      if (!firstSheet) return [];
      const ws = wb.Sheets[firstSheet];
      return window.XLSX.utils.sheet_to_json(ws, { header: 1, raw: true });
    }
    const text = await file.text();
    return this.parseCsvText(text);
  },
  isAdminUser() {
    const u = window.__SKSD_CURRENT_USER;
    return Boolean(u && String(u.role || '').trim().toLowerCase() === 'admin');
  },
  initAdminDeleteLock() {
    if (this.isAdminUser()) return;
    if (this.__deleteLockInitialized) return;
    this.__deleteLockInitialized = true;

    const LOCK_TITLE = 'Terkunci — hanya akun Administrator yang dapat menghapus';
    const isDeleteButton = (el) => {
      if (!el || el.tagName !== 'BUTTON') return false;
      if (el.getAttribute('data-delete-lock-skip') === '1') return false;
      const id = String(el.id || '').toLowerCase();
      const onclick = String(el.getAttribute('onclick') || '');
      const title = String(el.getAttribute('title') || '');
      const aria = String(el.getAttribute('aria-label') || '');
      const text = String(el.textContent || '').trim();
      const meta = `${title} ${aria} ${text}`.toLowerCase();
      const cls = String(el.className || '');

      // Exclude non-destructive UI controls (filters, search clear, cancel/close, local preview reset)
      if (/hapus\s*(semua\s*)?filter|hapus\s*pencarian|hapus\s*kata\s*kunci|clear.*search|reset.*filter|clear.*filter|tutup|batal/i.test(meta)) return false;
      if (/toggledeleteall\w*\(\s*false\s*\)|closedelete|cancel|close/i.test(onclick)) return false;
      if (/^(batal|tutup|reset|kembali|simpan|pilih)$/i.test(text.trim())) return false;
      if (/clear(?:daily|monthly|yearly|follow)?search|reset(?:list|abs|full|mbolos|filter)/i.test(onclick)) return false;

      // Form submit inside a delete/clear/reset cbt2_action form
      const form = el.closest('form');
      if (form) {
        const actInput = form.querySelector('input[name="cbt2_action"]');
        if (actInput && /^(delete_|clear_|reset_)/i.test(String(actInput.value || ''))) {
          if (el.type === 'submit' || !el.type) return true;
        }
      }

      if (/cbt2-[a-z-]*del-trigger/i.test(cls)) return true;
      if (el.hasAttribute('data-del-game') || el.hasAttribute('data-del-soal')) return true;
      if (/(delete|del-all|btn-confirm-.*delete)/i.test(id)) return true;
      if (/(deleteall|delete[a-z]+byid|confirmdelete|executedelete|handledelete|toggledeleteall\w*\(\s*true\s*\)|open.*deletemodal|clear_?peserta|clear_?running|clear_?game_?history|reset_?peserta)/i.test(onclick)) return true;
      if (/\b(hapus\s+semua|hapus\s+data|hapus\s+riwayat|hapus\s+kelas|hapus\s+siswa|hapus\s+nilai|hapus\s+paket|hapus\s+soal|hapus\s+jadwal|hapus\s+jurnal|hapus\s+tautan|hapus\s+akun|hapus\s+file|hapus\s+aturan|hapus\s+catatan|hapus\s+curhat|hapus\s+permainan|hapus\s+pengumuman|hapus\s+tanggapan|hapus\s+mapel|hapus\s+mata\s+pelajaran|hapus\s+rekap|hapus\s+ruang|hapus\s+sesi|hapus\s+jenis|hapus\s+materi|hapus\s+tugas|hapus\s+tabel|kosongkan\s+sesi|kosongkan\s+semua|kosongkan\s+tabel|kosongkan|ya,\s*hapus)\b/i.test(meta)) return true;
      if (el.querySelector('[data-lucide="trash-2"], svg.lucide-trash-2')) return true;
      return false;
    };

    const lockBtn = (btn) => {
      if (btn.getAttribute('data-delete-locked') === '1') return;
      btn.setAttribute('data-delete-locked', '1');
      btn.setAttribute('aria-disabled', 'true');
      btn.setAttribute('title', LOCK_TITLE);
      btn.disabled = true;
      btn.classList.remove(
        'text-rose-500', 'text-rose-600', 'text-rose-700', 'text-rose-800',
        'text-red-600', 'text-red-700', 'text-white',
        'bg-rose-50', 'bg-rose-50/70', 'bg-rose-50/80', 'bg-rose-100', 'bg-rose-500', 'bg-rose-500/80', 'bg-rose-500/85', 'bg-rose-500/90', 'bg-rose-600', 'bg-red-600',
        'border-rose-100', 'border-rose-200', 'border-rose-200/80', 'border-rose-300/40', 'border-red-200',
        'hover:bg-rose-50', 'hover:bg-rose-100', 'hover:bg-rose-500', 'hover:bg-rose-600', 'hover:bg-rose-700', 'hover:bg-red-50',
        'hover:text-rose-600', 'hover:text-rose-700', 'hover:text-rose-800', 'hover:text-white',
        'bg-gradient-to-r', 'from-rose-500', 'from-rose-50', 'to-red-600', 'to-pink-600', 'to-pink-50',
        'cursor-pointer'
      );
      btn.classList.add('bg-slate-100', 'text-slate-400', 'border', 'border-slate-200', 'cursor-not-allowed', 'opacity-80');

      const trashIcon = btn.querySelector('[data-lucide="trash-2"], svg.lucide-trash-2');
      if (trashIcon) {
        const iconCls = (trashIcon.getAttribute('class') || 'w-3.5 h-3.5')
          .replace(/\btext-(rose|red)-\d+\b/g, 'text-slate-400');
        const lockEl = document.createElement('i');
        lockEl.setAttribute('data-lucide', 'lock');
        lockEl.setAttribute('class', iconCls.includes('text-') ? iconCls : `${iconCls} text-slate-400`);
        trashIcon.replaceWith(lockEl);
        return true;
      }
      return false;
    };

    const scanAndLock = (root) => {
      if (!root || typeof root.querySelectorAll !== 'function') return;
      let iconsSwapped = false;
      const buttons = root.querySelectorAll('button');
      for (let i = 0; i < buttons.length; i++) {
        if (isDeleteButton(buttons[i])) {
          if (lockBtn(buttons[i])) iconsSwapped = true;
        }
      }
      if (iconsSwapped && window.lucide && typeof window.lucide.createIcons === 'function') {
        try { window.lucide.createIcons(); } catch (e) {}
      }
    };

    document.addEventListener('click', (e) => {
      if (this.isAdminUser()) return;
      const target = e.target && typeof e.target.closest === 'function' ? e.target.closest('button') : null;
      if (target && (target.getAttribute('data-delete-locked') === '1' || isDeleteButton(target))) {
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
        lockBtn(target);
        if (typeof this.toast === 'function') {
          this.toast(LOCK_TITLE, 'error');
        }
      }
    }, true);

    document.addEventListener('submit', (e) => {
      if (this.isAdminUser()) return;
      const form = e.target;
      if (!form || typeof form.querySelector !== 'function') return;
      const actInput = form.querySelector('input[name="cbt2_action"]');
      if (actInput && /^(delete_|clear_|reset_)/i.test(String(actInput.value || ''))) {
        e.preventDefault();
        e.stopPropagation();
        if (typeof this.toast === 'function') {
          this.toast(LOCK_TITLE, 'error');
        }
      }
    }, true);

    scanAndLock(document);
    if (document.body && typeof MutationObserver !== 'undefined') {
      let pending = false;
      const observer = new MutationObserver(() => {
        if (pending) return;
        pending = true;
        window.requestAnimationFrame(() => {
          pending = false;
          scanAndLock(document.body);
        });
      });
      observer.observe(document.body, { childList: true, subtree: true });
    }
  },

  initDateInputsDDMMYYYY() {
    const formatIsoToDmy = (iso) => {
      const m = String(iso || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
      return m ? `${m[3]}-${m[2]}-${m[1]}` : '';
    };

    const enhance = (input) => {
      if (!input || input.dataset.sksdDateDmy === '1') return;
      if (input.closest('[data-date-format="DD-MM-YYYY"]')) return;
      input.dataset.sksdDateDmy = '1';
      input.setAttribute('lang', 'id-ID');
      input.setAttribute('data-date-format', 'DD-MM-YYYY');

      const parent = input.parentNode;
      if (!parent) return;

      const wrap = document.createElement('span');
      wrap.className = 'relative inline-flex items-center align-middle max-w-full min-w-[140px]';
      wrap.setAttribute('data-date-format', 'DD-MM-YYYY');
      if (input.classList.contains('w-full')) {
        wrap.classList.add('w-full');
      }

      const display = document.createElement('span');
      display.setAttribute('aria-hidden', 'true');
      display.className = input.className + ' pr-8 inline-flex items-center min-h-[1.75rem] min-w-[140px] select-none pointer-events-none font-mono tabular-nums whitespace-nowrap overflow-hidden';

      const textSpan = document.createElement('span');
      textSpan.className = 'truncate';
      display.appendChild(textSpan);

      const icon = document.createElement('span');
      icon.setAttribute('aria-hidden', 'true');
      icon.className = 'absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400 inline-flex items-center';
      icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>';

      const syncLabel = () => {
        const formatted = formatIsoToDmy(input.value);
        if (formatted) {
          textSpan.textContent = formatted;
          textSpan.classList.remove('text-slate-400');
        } else {
          textSpan.textContent = 'DD-MM-YYYY';
          textSpan.classList.add('text-slate-400');
        }
      };

      parent.insertBefore(wrap, input);
      wrap.appendChild(input);
      wrap.appendChild(display);
      wrap.appendChild(icon);

      input.className = 'peer absolute inset-0 w-full h-full opacity-0 cursor-pointer disabled:cursor-not-allowed z-10';
      input.title = input.title || 'Klik untuk memilih tanggal (DD-MM-YYYY)';

      input.addEventListener('change', syncLabel);
      input.addEventListener('input', syncLabel);
      input.addEventListener('click', () => {
        if (input.disabled || input.readOnly) return;
        try {
          if (typeof input.showPicker === 'function') input.showPicker();
        } catch (e) {}
      });

      const nativeDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
      if (nativeDesc && nativeDesc.set && nativeDesc.get) {
        Object.defineProperty(input, 'value', {
          configurable: true,
          get() {
            return nativeDesc.get.call(this);
          },
          set(val) {
            nativeDesc.set.call(this, val);
            syncLabel();
          },
        });
      }

      syncLabel();
    };

    const scan = (root) => {
      if (!root || !root.querySelectorAll) return;
      root.querySelectorAll('input[type="date"]').forEach(enhance);
    };

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => scan(document));
    } else {
      scan(document);
    }

    if (document.body && typeof MutationObserver !== 'undefined') {
      let pending = false;
      const obs = new MutationObserver(() => {
        if (pending) return;
        pending = true;
        window.requestAnimationFrame(() => {
          pending = false;
          scan(document.body);
        });
      });
      obs.observe(document.body, { childList: true, subtree: true });
    }
  },
};
