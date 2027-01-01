<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/views/cbt2/shared_helpers.php';

function cbt2ApiResolveSiswaId(array $db, array $user, int $requestedId = 0): int
{
    $role = (string)($user['role'] ?? '');
    if ($role === 'siswa') {
        $stu = cbt2ResolveStudentRecord($db, $user);
        return $stu !== null ? (int)($stu['id_siswa'] ?? 0) : 0;
    }
    if ($requestedId > 0) {
        return $requestedId;
    }
    $first = $db['master_siswa'][0] ?? null;
    return is_array($first) ? (int)($first['id_siswa'] ?? 0) : 0;
}

function handleCbt2ExamApi(string $action, string $method): bool
{
    $examActions = ['cbt2_exam_start', 'cbt2_exam_answer', 'cbt2_exam_sleep', 'cbt2_exam_finish'];
    if (!in_array($action, $examActions, true) || $method !== 'POST') {
        return false;
    }

    $me = currentUser();
    if (!$me) {
        jsonResponse(['error' => 'Sesi login telah berakhir. Silakan masuk kembali.'], 401);
    }

    $role = (string)($me['role'] ?? '');
    $studentIdStr = trim((string)($me['studentId'] ?? ''));
    $isClassAccount = ($role === 'siswa' && $studentIdStr === '') || $role === 'sekretaris';
    if ($isClassAccount || trim((string)($_SERVER['HTTP_X_CBT2_CLASS_ACCOUNT'] ?? '')) === '1') {
        jsonResponse(['error' => 'Akun kelas dikunci dan tidak dapat mengikuti ujian. Silakan login menggunakan Akun Siswa pribadi.'], 403);
    }
    // Lepas session lock agar simpan jawaban/sleep/finish paralel tidak mengantre
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    $body = getJsonBody();
    $useMysqlFastPath = class_exists('Database')
        && !Database::isJsonMode()
        && in_array($action, ['cbt2_exam_start', 'cbt2_exam_answer', 'cbt2_exam_sleep', 'cbt2_exam_finish'], true);

    $db = $useMysqlFastPath ? [] : cbt2LoadDb();
    // Sinkronisasi master hanya saat memulai ujian pada mode JSON (bukan setiap request MySQL)
    if (!$useMysqlFastPath && $action === 'cbt2_exam_start' && class_exists('SchoolRepository')) {
        $mainState = SchoolRepository::getStateForMenu('ujian-cbt-2-dashboard');
        if (is_array($mainState)) {
            cbt2SyncFromMainState($db, $mainState);
        }
    }

    $castCbt2Row = static function (string $key, array $r): array {
        $schemas = function_exists('sksdCbt2TableSchemas') ? sksdCbt2TableSchemas() : [];
        $colMap = $schemas[$key] ?? [];
        if (!$colMap) {
            return $r;
        }
        $jsonCols = (function_exists('sksdCbt2JsonColumnMap') ? (sksdCbt2JsonColumnMap()[$key] ?? []) : []);
        $nullCols = (function_exists('sksdCbt2NullableColumns') ? (sksdCbt2NullableColumns()[$key] ?? []) : []);
        $item = [];
        foreach ($colMap as $col => $type) {
            $v = array_key_exists($col, $r) ? $r[$col] : null;
            if ($type === 'double') {
                if ($v === null || $v === '') {
                    $item[$col] = isset($nullCols[$col]) ? null : 0;
                } else {
                    $num = (float)$v;
                    $item[$col] = fmod($num, 1.0) === 0.0 ? (int)$num : $num;
                }
            } elseif (isset($jsonCols[$col])) {
                $decodedJson = is_string($v) && trim($v) !== '' ? json_decode($v, true) : null;
                $item[$col] = is_array($decodedJson) ? $decodedJson : [];
            } else {
                if ($v === null && isset($nullCols[$col])) {
                    $item[$col] = null;
                } else {
                    $item[$col] = $v === null ? '' : (string)$v;
                }
            }
        }
        return $item;
    };

    $queryCbt2Rows = static function (PDO $pdo, string $key, string $whereSql = '', array $params = []) use ($castCbt2Row): array {
        if (function_exists('sksdEnsureCbt2Tables')) {
            sksdEnsureCbt2Tables($pdo);
        }
        $tbl = 'cbt2_' . $key;
        $stmt = $pdo->prepare("SELECT * FROM `{$tbl}` {$whereSql}");
        $stmt->execute($params);
        $rows = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = $castCbt2Row($key, $r);
        }
        $stmt->closeCursor();
        return $rows;
    };

    $resolveMysqlSiswaId = static function (PDO $pdo) use ($role, $me, $body): int {
        if (function_exists('sksdEnsureCbt2Tables')) {
            sksdEnsureCbt2Tables($pdo);
        }
        if ($role === 'siswa') {
            $studentId = trim((string)($me['studentId'] ?? ''));
            if ($studentId !== '') {
                $st = $pdo->prepare('SELECT `id_siswa` FROM `cbt2_master_siswa` WHERE `uid` = ? LIMIT 1');
                $st->execute(['uid-main-' . $studentId]);
                $val = $st->fetchColumn();
                $st->closeCursor();
                if ($val !== false && (int)$val > 0) {
                    return (int)$val;
                }
            }
            $username = strtolower(trim((string)($me['username'] ?? '')));
            if ($username !== '') {
                $st = $pdo->prepare('SELECT `id_siswa` FROM `cbt2_master_siswa` WHERE LOWER(TRIM(`username`)) = ? OR LOWER(TRIM(`nis`)) = ? LIMIT 1');
                $st->execute([$username, $username]);
                $val = $st->fetchColumn();
                $st->closeCursor();
                if ($val !== false && (int)$val > 0) {
                    return (int)$val;
                }
            }
            return 0;
        }
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);
        if ($reqSiswaId > 0) {
            return $reqSiswaId;
        }
        $val = $pdo->query('SELECT `id_siswa` FROM `cbt2_master_siswa` LIMIT 1')->fetchColumn();
        return $val !== false ? (int)$val : 0;
    };

    $tabId = trim((string)($_SERVER['HTTP_X_CBT2_TAB_ID'] ?? ($body['tab_id'] ?? '')));
    $nowStr = date('Y-m-d H:i:s');
    $computeRemSec = static function (array $durRow, array $jadwalRow): int {
        $durMin = max(1, (int)($jadwalRow['durasi_ujian'] ?? 60));
        $totalSec = $durMin * 60;
        $mulaiStr = trim((string)($durRow['mulai'] ?? ''));
        if ($mulaiStr !== '') {
            $mulaiTs = strtotime($mulaiStr);
            if ($mulaiTs !== false) {
                return max(0, ($mulaiTs + $totalSec) - time());
            }
        }
        $lamaStr = trim((string)($durRow['lama_ujian'] ?? '00:00:00'));
        $parts = array_map('intval', explode(':', $lamaStr));
        $elapsed = count($parts) === 3 ? (($parts[0] * 3600) + ($parts[1] * 60) + $parts[2]) : 0;
        return max(0, $totalSec - $elapsed);
    };
    $computeServerLama = static function (array $durRow, string $fallback = '00:00:00'): string {
        $mulaiStr = trim((string)($durRow['mulai'] ?? ''));
        if ($mulaiStr !== '') {
            $mulaiTs = strtotime($mulaiStr);
            if ($mulaiTs !== false) {
                $el = max(0, time() - $mulaiTs);
                return sprintf('%02d:%02d:%02d', intdiv($el, 3600), intdiv($el % 3600, 60), $el % 60);
            }
        }
        return $fallback !== '' ? $fallback : '00:00:00';
    };
    $persistGuardHit = static function (array $guardHit): void {
        $records = is_array($guardHit['finished_records'] ?? null) ? $guardHit['finished_records'] : [];
        if (count($records) === 0 && is_array($guardHit['durasi'] ?? null)) {
            $records = [['durasi' => $guardHit['durasi'], 'nilai' => null, 'log' => null]];
        }
        if (count($records) === 0) {
            return;
        }
        if (class_exists('Database') && !Database::isJsonMode() && function_exists('sksdCbt2MysqlFinishExam')) {
            foreach ($records as $rec) {
                $dRow = is_array($rec['durasi'] ?? null) ? $rec['durasi'] : null;
                if ($dRow === null) {
                    continue;
                }
                sksdCbt2MysqlFinishExam(
                    (int)($dRow['id_siswa'] ?? 0),
                    (int)($dRow['id_jadwal'] ?? 0),
                    [
                        'selesai' => (string)($dRow['selesai'] ?? date('Y-m-d H:i:s')),
                        'auto_finish_reason' => (string)($dRow['auto_finish_reason'] ?? ($guardHit['reason'] ?? '')),
                        'lama_ujian' => (string)($dRow['lama_ujian'] ?? '00:00:00'),
                    ],
                    is_array($rec['nilai'] ?? null) ? $rec['nilai'] : null,
                    is_array($rec['log'] ?? null) ? $rec['log'] : null
                );
            }
            return;
        }
        sksdWithCbt2FileLock(cbt2StorePath(), static function () use ($records): bool {
            $freshDb = cbt2LoadDb();
            if (!is_array($freshDb['cbt_durasi_siswa'] ?? null)) {
                $freshDb['cbt_durasi_siswa'] = [];
            }
            if (!is_array($freshDb['log_ujian'] ?? null)) {
                $freshDb['log_ujian'] = [];
            }
            foreach ($records as $rec) {
                $dRow = is_array($rec['durasi'] ?? null) ? $rec['durasi'] : null;
                if ($dRow === null) {
                    continue;
                }
                $sid = (int)($dRow['id_siswa'] ?? 0);
                $jid = (int)($dRow['id_jadwal'] ?? 0);
                foreach ($freshDb['cbt_durasi_siswa'] as &$ld) {
                    if ((int)($ld['id_siswa'] ?? 0) === $sid && (int)($ld['id_jadwal'] ?? 0) === $jid) {
                        $ld['status'] = 2;
                        $ld['selesai'] = (string)($dRow['selesai'] ?? date('Y-m-d H:i:s'));
                        $ld['auto_finish_reason'] = (string)($dRow['auto_finish_reason'] ?? '');
                        $ld['exam_session_id'] = '';
                        $ld['hidden_since_ms'] = null;
                        break;
                    }
                }
                unset($ld);
                cbt2RecalculateExamScore($freshDb, $sid, $jid);
                if (is_array($rec['log'] ?? null)) {
                    $logItem = $rec['log'];
                    $logItem['id_log'] = cbt2NextId($freshDb['log_ujian'], 'id_log');
                    array_unshift($freshDb['log_ujian'], $logItem);
                }
            }
            if (count($freshDb['log_ujian']) > 500) {
                $freshDb['log_ujian'] = array_slice($freshDb['log_ujian'], 0, 500);
            }
            return cbt2SaveDb($freshDb);
        });
    };

    if ($action === 'cbt2_exam_start') {
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);
        $tokenInput = strtoupper(trim((string)($body['token'] ?? '')));

        $buildNewSoalSiswaRows = static function (array $bankSoals, array $jadwal, array $bank, int $idSiswa, int $idJadwal, string $nowStr): array {
            $activeSoals = array_values(array_filter(
                $bankSoals,
                static fn($s): bool => (int)($s['bank_id'] ?? 0) === (int)$bank['id_bank'] && (int)($s['tampilkan'] ?? 1) === 1
            ));
            $pickByType = static function (int $jenis, int $limit) use ($activeSoals, $jadwal): array {
                $list = array_values(array_filter($activeSoals, static fn($s): bool => (int)($s['jenis'] ?? 1) === $jenis));
                if ((int)($jadwal['acak_soal'] ?? 0) === 1 && count($list) > 1) {
                    shuffle($list);
                } else {
                    usort($list, static fn($a, $b): int => ((int)($a['nomor_soal'] ?? 0)) <=> ((int)($b['nomor_soal'] ?? 0)));
                }
                return $limit > 0 ? array_slice($list, 0, $limit) : $list;
            };

            $ordered = array_merge(
                $pickByType(1, (int)($bank['tampil_pg'] ?? 0)),
                $pickByType(2, (int)($bank['tampil_kompleks'] ?? 0)),
                $pickByType(3, (int)($bank['tampil_jodohkan'] ?? 0)),
                $pickByType(4, (int)($bank['tampil_isian'] ?? 0)),
                $pickByType(5, (int)($bank['tampil_esai'] ?? 0))
            );

            $opsiCount = (int)($bank['opsi'] ?? 4);
            $baseLetters = $opsiCount === 5 ? ['A', 'B', 'C', 'D', 'E'] : ($opsiCount === 3 ? ['A', 'B', 'C'] : ['A', 'B', 'C', 'D']);

            $rows = [];
            foreach ($ordered as $idx => $soal) {
                $letters = $baseLetters;
                $soalJenis = (int)($soal['jenis'] ?? 1);
                if ((int)($jadwal['acak_opsi'] ?? 0) === 1 && ($soalJenis === 1 || $soalJenis === 2)) {
                    shuffle($letters);
                }
                $rows[] = [
                    'id_soal_siswa' => $idSiswa . '-' . $idJadwal . '-' . (int)$soal['id_soal'],
                    'id_bank' => (int)$bank['id_bank'],
                    'id_jadwal' => $idJadwal,
                    'id_soal' => (int)$soal['id_soal'],
                    'id_siswa' => $idSiswa,
                    'jenis_soal' => (int)($soal['jenis'] ?? 1),
                    'no_soal_alias' => $idx + 1,
                    'opsi_alias_a' => $letters[0] ?? '',
                    'opsi_alias_b' => $letters[1] ?? '',
                    'opsi_alias_c' => $letters[2] ?? '',
                    'opsi_alias_d' => $letters[3] ?? '',
                    'opsi_alias_e' => $letters[4] ?? '',
                    'jawaban_alias' => '',
                    'jawaban_siswa' => '',
                    'jawaban_benar' => (string)($soal['jawaban'] ?? ''),
                    'point_essai' => 0,
                    'soal_end' => 0,
                    'point_soal' => '0',
                    'nilai_koreksi' => '0',
                    'nilai_otomatis' => 0,
                    'time_create' => $nowStr,
                ];
            }
            return $rows;
        };

        $soalMap = [];
        $soalSiswa = [];
        $durasi = [];
        $jadwal = null;
        $bank = null;

        if ($useMysqlFastPath) {
            $pdo = Database::getConnection();
            $idSiswa = $resolveMysqlSiswaId($pdo);
            if ($role === 'siswa' && $idSiswa <= 0) {
                $syncDb = cbt2LoadDb();
                if (class_exists('SchoolRepository')) {
                    $mainState = SchoolRepository::getStateForMenu('ujian-cbt-2-dashboard');
                    if (is_array($mainState)) {
                        cbt2SyncFromMainState($syncDb, $mainState);
                    }
                }
                $idSiswa = $resolveMysqlSiswaId($pdo);
            }
            if ($idSiswa <= 0) {
                jsonResponse(['error' => 'Data peserta ujian tidak ditemukan atau akun belum terhubung ke profil siswa.'], 403);
            }

            $jadwalRows = $queryCbt2Rows($pdo, 'cbt_jadwal', 'WHERE `id_jadwal` = ? LIMIT 1', [$idJadwal]);
            $jadwal = $jadwalRows[0] ?? null;
            if ($jadwal === null) {
                jsonResponse(['error' => 'Jadwal ujian tidak ditemukan.'], 404);
            }
            if ((int)($jadwal['status'] ?? 0) !== 1 && $role === 'siswa') {
                jsonResponse(['error' => 'Jadwal ujian sedang nonaktif dan tidak dapat diikuti siswa.'], 403);
            }

            $bankRows = $queryCbt2Rows($pdo, 'cbt_bank_soal', 'WHERE `id_bank` = ? LIMIT 1', [(int)($jadwal['id_bank'] ?? 0)]);
            $bank = $bankRows[0] ?? null;
            if ($bank === null) {
                jsonResponse(['error' => 'Bank soal ujian tidak ditemukan.'], 404);
            }

            if ($role === 'siswa') {
                $today = date('Y-m-d');
                $tglMulai = substr(trim((string)($jadwal['tgl_mulai'] ?? '')), 0, 10);
                $tglSelesai = substr(trim((string)($jadwal['tgl_selesai'] ?? '')), 0, 10);
                if ($tglMulai !== '' && $today < $tglMulai) {
                    jsonResponse(['error' => 'Jadwal ujian belum dibuka (mulai ' . cbt2FormatDateId($tglMulai) . ').'], 403);
                }
                if ($tglSelesai !== '' && $today > $tglSelesai) {
                    jsonResponse(['error' => 'Jadwal ujian telah berakhir pada ' . cbt2FormatDateId($tglSelesai) . '.'], 403);
                }
                $bankKelasRaw = $bank['bank_kelas'] ?? [];
                $allowedKelasIds = [];
                if (is_array($bankKelasRaw)) {
                    foreach ($bankKelasRaw as $bk) {
                        $kid = is_array($bk) ? (string)($bk['kelas_id'] ?? ($bk['id_kelas'] ?? '')) : (string)$bk;
                        $kid = trim($kid);
                        if ($kid !== '' && $kid !== '0' && strtoupper($kid) !== 'ALL') {
                            $allowedKelasIds[] = $kid;
                        }
                    }
                }
                if (count($allowedKelasIds) > 0) {
                    $ksStmt = $pdo->prepare("SELECT `id_kelas` FROM `cbt2_kelas_siswa` WHERE `id_siswa` = ? AND `id_kelas` <> '' LIMIT 1");
                    $ksStmt->execute([$idSiswa]);
                    $stuKelasVal = $ksStmt->fetchColumn();
                    $ksStmt->closeCursor();
                    $stuKelasId = $stuKelasVal !== false ? trim((string)$stuKelasVal) : '';
                    if ($stuKelasId !== '' && !in_array($stuKelasId, $allowedKelasIds, true)) {
                        jsonResponse(['error' => 'Ujian ini tidak dijadwalkan untuk kelas Anda.'], 403);
                    }
                }
                $ssStmt = $pdo->prepare('SELECT `sesi_id` FROM `cbt2_cbt_sesi_siswa` WHERE `siswa_id` = ? LIMIT 1');
                $ssStmt->execute([$idSiswa]);
                $sesiIdVal = $ssStmt->fetchColumn();
                $ssStmt->closeCursor();
                $sesiId = $sesiIdVal !== false ? (int)$sesiIdVal : 0;
                if ($sesiId > 0) {
                    $sesiRows = $queryCbt2Rows($pdo, 'cbt_sesi', 'WHERE `id_sesi` = ? LIMIT 1', [$sesiId]);
                    if (count($sesiRows) > 0) {
                        $sRow = $sesiRows[0];
                        $jm = trim((string)($sRow['waktu_mulai'] ?? ''));
                        $ja = trim((string)($sRow['waktu_akhir'] ?? ''));
                        $nowHm = date('H:i');
                        if ($jm !== '' && $ja !== '' && ($nowHm < substr($jm, 0, 5) || $nowHm > substr($ja, 0, 5))) {
                            jsonResponse(['error' => 'Ujian hanya dapat diakses pada waktu ' . ($sRow['nama_sesi'] ?? 'sesi Anda') . ' (' . substr($jm, 0, 5) . '–' . substr($ja, 0, 5) . ').'], 403);
                        }
                    }
                }
            }

            $rotatedToken = null;
            if ((int)($jadwal['token'] ?? 0) === 1) {
                $tokRows = $queryCbt2Rows($pdo, 'cbt_token', 'LIMIT 1');
                if (count($tokRows) === 0) {
                    cbt2LoadDb();
                    $tokRows = $queryCbt2Rows($pdo, 'cbt_token', 'LIMIT 1');
                }
                $tokRow = $tokRows[0] ?? null;
                $activeToken = strtoupper(trim((string)($tokRow['token'] ?? '')));
                if ($tokRow !== null && (int)($tokRow['auto'] ?? 0) === 1 && (int)($tokRow['jarak'] ?? 0) > 0) {
                    $intervalMinutes = (int)$tokRow['jarak'];
                    $nowMs = (int)round(microtime(true) * 1000);
                    $lastMs = (int)($tokRow['updated_ms'] ?? 0);
                    if ($lastMs <= 0 && !empty($tokRow['updated'])) {
                        $parsed = strtotime((string)$tokRow['updated']);
                        $lastMs = $parsed !== false ? $parsed * 1000 : 0;
                    }
                    if ($lastMs <= 0 || ($nowMs - $lastMs) >= ($intervalMinutes * 60000)) {
                        $activeToken = cbt2GenerateToken(6);
                        $rotatedToken = array_merge($tokRow, [
                            'token' => $activeToken,
                            'updated' => $nowStr,
                            'updated_ms' => $nowMs,
                        ]);
                    }
                }
                if ($tokenInput === '' || $tokenInput !== $activeToken) {
                    jsonResponse(['error' => 'Token ujian tidak valid. Periksa kembali token dari pengawas ujian.'], 400);
                }
            }

            if ($tabId !== '') {
                $activeDurs = $queryCbt2Rows($pdo, 'cbt_durasi_siswa', 'WHERE `id_siswa` = ? AND `status` = 1 AND `reset` = 0', [$idSiswa]);
                $needGuardCheck = false;
                $guardJadwalIds = [];
                foreach ($activeDurs as $ad) {
                    $exTab = trim((string)($ad['exam_session_id'] ?? ''));
                    if ($exTab !== '' && $exTab !== $tabId) {
                        $needGuardCheck = true;
                    }
                    $adJid = (int)($ad['id_jadwal'] ?? 0);
                    if ($adJid > 0) {
                        $guardJadwalIds[$adJid] = true;
                    }
                }
                if ($needGuardCheck && count($guardJadwalIds) > 0) {
                    $jPlace = implode(',', array_fill(0, count($guardJadwalIds), '?'));
                    $guardJadwals = $queryCbt2Rows($pdo, 'cbt_jadwal', "WHERE `id_jadwal` IN ({$jPlace})", array_keys($guardJadwalIds));
                    $guardBankIds = [];
                    foreach ($guardJadwals as $gj) {
                        $gb = (int)($gj['id_bank'] ?? 0);
                        if ($gb > 0) {
                            $guardBankIds[$gb] = true;
                        }
                    }
                    $guardBanks = [];
                    $guardSoals = [];
                    if (count($guardBankIds) > 0) {
                        $bPlace = implode(',', array_fill(0, count($guardBankIds), '?'));
                        $guardBanks = $queryCbt2Rows($pdo, 'cbt_bank_soal', "WHERE `id_bank` IN ({$bPlace})", array_keys($guardBankIds));
                        $guardSoals = $queryCbt2Rows($pdo, 'cbt_soal', "WHERE `bank_id` IN ({$bPlace})", array_keys($guardBankIds));
                    }
                    $miniDb = [
                        'cbt_jadwal' => $guardJadwals,
                        'cbt_bank_soal' => $guardBanks,
                        'cbt_durasi_siswa' => $activeDurs,
                        'cbt_soal_siswa' => $queryCbt2Rows($pdo, 'cbt_soal_siswa', 'WHERE `id_siswa` = ?', [$idSiswa]),
                        'cbt_soal' => $guardSoals,
                        'cbt_nilai' => $queryCbt2Rows($pdo, 'cbt_nilai', 'WHERE `id_siswa` = ?', [$idSiswa]),
                        'log_ujian' => [],
                    ];
                    $guardHit = cbt2EnforceExamGuards($miniDb, $idSiswa, $tabId, $idJadwal);
                    if ($guardHit !== null) {
                        $persistGuardHit($guardHit);
                        jsonResponse([
                            'error' => $guardHit['reason'],
                            'autoFinished' => true,
                            'durasi' => $guardHit['durasi'],
                        ], 409);
                    }
                }
            }

            $durRows = $queryCbt2Rows($pdo, 'cbt_durasi_siswa', 'WHERE `id_siswa` = ? AND `id_jadwal` = ? ORDER BY `id_durasi` ASC LIMIT 1', [$idSiswa, $idJadwal]);
            $existingDur = $durRows[0] ?? null;
            $isUlang = ((int)($jadwal['ulang'] ?? 0) === 1);
            if ($existingDur !== null && (int)($existingDur['status'] ?? 0) === 2 && !$isUlang) {
                $doneReason = trim((string)($existingDur['auto_finish_reason'] ?? ''));
                jsonResponse(['error' => $doneReason !== '' ? $doneReason : 'Anda sudah menyelesaikan ujian ini.'], 400);
            }

            $nextExamSessionId = ((int)($jadwal['reset_login'] ?? 0) === 1) ? $tabId : '';
            $isResettingOldAttempt = ($existingDur !== null && (int)($existingDur['status'] ?? 0) === 2 && $isUlang);
            if ($isResettingOldAttempt && function_exists('cbt2ArchiveDeleted')) {
                $oldSoalSiswa = $queryCbt2Rows($pdo, 'cbt_soal_siswa', 'WHERE `id_siswa` = ? AND `id_jadwal` = ?', [$idSiswa, $idJadwal]);
                cbt2ArchiveDeleted(
                    'CBT 2 - Ulang Ujian',
                    'Siswa #' . $idSiswa . ' (Jadwal #' . $idJadwal . ')',
                    count($oldSoalSiswa) . ' jawaban sebelumnya diarsipkan saat mengulang ujian',
                    ['cbt_durasi_siswa' => [$existingDur], 'cbt_soal_siswa' => $oldSoalSiswa],
                    'siswa'
                );
            }

            if ($existingDur === null || $isResettingOldAttempt) {
                $durasi = [
                    'id_durasi' => 0,
                    'id_siswa' => $idSiswa,
                    'id_jadwal' => $idJadwal,
                    'status' => 1,
                    'lama_ujian' => '00:00:00',
                    'mulai' => $nowStr,
                    'selesai' => '',
                    'reset' => 0,
                    'time_create' => $nowStr,
                    'exam_session_id' => $nextExamSessionId,
                    'hidden_since_ms' => null,
                    'auto_finish_reason' => '',
                ];
            } else {
                $durasi = $existingDur;
                if ((int)($durasi['status'] ?? 0) === 0) {
                    $durasi['status'] = 1;
                    if (trim((string)($durasi['mulai'] ?? '')) === '') {
                        $durasi['mulai'] = $nowStr;
                    }
                }
                $durasi['exam_session_id'] = $nextExamSessionId;
                $durasi['hidden_since_ms'] = null;
                $durasi['auto_finish_reason'] = '';
                $durasi['reset'] = 0;
            }

            $existingSoalSiswa = $isResettingOldAttempt
                ? []
                : $queryCbt2Rows($pdo, 'cbt_soal_siswa', 'WHERE `id_siswa` = ? AND `id_jadwal` = ? ORDER BY `no_soal_alias` ASC', [$idSiswa, $idJadwal]);

            $bankSoalsAll = $queryCbt2Rows($pdo, 'cbt_soal', 'WHERE `bank_id` = ?', [(int)$bank['id_bank']]);
            $soalMap = cbt2IndexBy($bankSoalsAll, 'id_soal');
            $newSoalSiswaRows = count($existingSoalSiswa) === 0
                ? $buildNewSoalSiswaRows($bankSoalsAll, $jadwal, $bank, $idSiswa, $idJadwal, $nowStr)
                : [];

            $startLogRow = [
                'id_log' => 0,
                'log_time' => $nowStr,
                'id_siswa' => $idSiswa,
                'id_jadwal' => $idJadwal,
                'log_type' => 1,
                'log_desc' => 'Memulai ujian ' . (string)($bank['bank_kode'] ?? ''),
                'address' => cbt2ClientIp(),
                'agent' => 'Browser',
                'device' => 'Web',
                'reset' => 0,
                'finish_time' => '',
            ];

            $soalSiswa = $existingSoalSiswa;
            try {
                $mysqlRes = sksdCbt2MysqlStartExam(
                    $idSiswa,
                    $idJadwal,
                    $isUlang,
                    $durasi,
                    $newSoalSiswaRows,
                    $startLogRow,
                    $rotatedToken
                );
                if (!empty($mysqlRes['alreadyFinished'])) {
                    $doneReason = trim((string)($mysqlRes['durasi']['auto_finish_reason'] ?? ''));
                    jsonResponse(['error' => $doneReason !== '' ? $doneReason : 'Anda sudah menyelesaikan ujian ini.'], 400);
                }
                if (is_array($mysqlRes['durasi'] ?? null)) {
                    $durasi = $mysqlRes['durasi'];
                }
                if (is_array($mysqlRes['soal_siswa'] ?? null)) {
                    $soalSiswa = $mysqlRes['soal_siswa'];
                }
            } catch (Throwable $e) {
                jsonResponse(['error' => 'Gagal menyimpan sesi ujian ke database server. Silakan coba lagi.'], 500);
            }
        } else {
            $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
            if ($idSiswa <= 0) {
                jsonResponse(['error' => 'Data peserta ujian tidak ditemukan atau akun belum terhubung ke profil siswa.'], 403);
            }

            foreach (($db['cbt_jadwal'] ?? []) as $j) {
                if ((int)($j['id_jadwal'] ?? 0) === $idJadwal) {
                    $jadwal = $j;
                    break;
                }
            }
            if ($jadwal === null) {
                jsonResponse(['error' => 'Jadwal ujian tidak ditemukan.'], 404);
            }
            if ((int)($jadwal['status'] ?? 0) !== 1 && $role === 'siswa') {
                jsonResponse(['error' => 'Jadwal ujian sedang nonaktif dan tidak dapat diikuti siswa.'], 403);
            }

            foreach (($db['cbt_bank_soal'] ?? []) as $b) {
                if ((int)($b['id_bank'] ?? 0) === (int)($jadwal['id_bank'] ?? 0)) {
                    $bank = $b;
                    break;
                }
            }
            if ($bank === null) {
                jsonResponse(['error' => 'Bank soal ujian tidak ditemukan.'], 404);
            }

            // Validasi jadwal tanggal, kelas, dan sesi di server untuk siswa
            if ($role === 'siswa') {
                $today = date('Y-m-d');
                $tglMulai = substr(trim((string)($jadwal['tgl_mulai'] ?? '')), 0, 10);
                $tglSelesai = substr(trim((string)($jadwal['tgl_selesai'] ?? '')), 0, 10);
                if ($tglMulai !== '' && $today < $tglMulai) {
                    jsonResponse(['error' => 'Jadwal ujian belum dibuka (mulai ' . cbt2FormatDateId($tglMulai) . ').'], 403);
                }
                if ($tglSelesai !== '' && $today > $tglSelesai) {
                    jsonResponse(['error' => 'Jadwal ujian telah berakhir pada ' . cbt2FormatDateId($tglSelesai) . '.'], 403);
                }
                $bankKelasRaw = $bank['bank_kelas'] ?? [];
                $allowedKelasIds = [];
                if (is_array($bankKelasRaw)) {
                    foreach ($bankKelasRaw as $bk) {
                        $kid = is_array($bk) ? (string)($bk['kelas_id'] ?? ($bk['id_kelas'] ?? '')) : (string)$bk;
                        $kid = trim($kid);
                        if ($kid !== '' && $kid !== '0' && strtoupper($kid) !== 'ALL') {
                            $allowedKelasIds[] = $kid;
                        }
                    }
                }
                if (count($allowedKelasIds) > 0) {
                    $stuKelasId = '';
                    foreach (($db['kelas_siswa'] ?? []) as $ks) {
                        if ((int)($ks['id_siswa'] ?? 0) === $idSiswa) {
                            $stuKelasId = trim((string)($ks['id_kelas'] ?? ''));
                            break;
                        }
                    }
                    if ($stuKelasId !== '' && !in_array($stuKelasId, $allowedKelasIds, true)) {
                        jsonResponse(['error' => 'Ujian ini tidak dijadwalkan untuk kelas Anda.'], 403);
                    }
                }
                foreach (($db['cbt_sesi_siswa'] ?? []) as $ssRow) {
                    if ((int)($ssRow['siswa_id'] ?? ($ssRow['id_siswa'] ?? 0)) === $idSiswa) {
                        $sesiId = (int)($ssRow['sesi_id'] ?? ($ssRow['id_sesi'] ?? 0));
                        if ($sesiId > 0) {
                            foreach (($db['cbt_sesi'] ?? []) as $sRow) {
                                if ((int)($sRow['id_sesi'] ?? 0) === $sesiId) {
                                    $jm = trim((string)($sRow['waktu_mulai'] ?? ''));
                                    $ja = trim((string)($sRow['waktu_akhir'] ?? ''));
                                    $nowHm = date('H:i');
                                    if ($jm !== '' && $ja !== '' && ($nowHm < substr($jm, 0, 5) || $nowHm > substr($ja, 0, 5))) {
                                        jsonResponse(['error' => 'Ujian hanya dapat diakses pada waktu ' . ($sRow['nama_sesi'] ?? 'sesi Anda') . ' (' . substr($jm, 0, 5) . '–' . substr($ja, 0, 5) . ').'], 403);
                                    }
                                    break;
                                }
                            }
                        }
                        break;
                    }
                }
            }

            $rotatedToken = null;
            if ((int)($jadwal['token'] ?? 0) === 1) {
                $tokenBefore = (string)($db['cbt_token']['token'] ?? '');
                $updatedBefore = (string)($db['cbt_token']['updated'] ?? '');
                cbt2MaybeRotateToken($db);
                $activeToken = strtoupper(trim((string)($db['cbt_token']['token'] ?? '')));
                if ($activeToken !== $tokenBefore || (string)($db['cbt_token']['updated'] ?? '') !== $updatedBefore) {
                    $rotatedToken = is_array($db['cbt_token'] ?? null) ? $db['cbt_token'] : null;
                }
                if ($tokenInput === '' || $tokenInput !== $activeToken) {
                    jsonResponse(['error' => 'Token ujian tidak valid. Periksa kembali token dari pengawas ujian.'], 400);
                }
            }

            $guardHit = cbt2EnforceExamGuards($db, $idSiswa, $tabId, $idJadwal);
            if ($guardHit !== null) {
                $persistGuardHit($guardHit);
                jsonResponse([
                    'error' => $guardHit['reason'],
                    'autoFinished' => true,
                    'durasi' => $guardHit['durasi'],
                ], 409);
            }

            if (!is_array($db['cbt_durasi_siswa'] ?? null)) {
                $db['cbt_durasi_siswa'] = [];
            }
            $durIdx = -1;
            foreach ($db['cbt_durasi_siswa'] as $i => $d) {
                if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                    $durIdx = (int)$i;
                    break;
                }
            }

            $isUlang = ((int)($jadwal['ulang'] ?? 0) === 1);
            if ($durIdx >= 0 && (int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) === 2 && !$isUlang) {
                $doneReason = trim((string)($db['cbt_durasi_siswa'][$durIdx]['auto_finish_reason'] ?? ''));
                jsonResponse(['error' => $doneReason !== '' ? $doneReason : 'Anda sudah menyelesaikan ujian ini.'], 400);
            }

            $nextExamSessionId = ((int)($jadwal['reset_login'] ?? 0) === 1) ? $tabId : '';
            $isResettingOldAttempt = ($durIdx >= 0 && (int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) === 2 && $isUlang);
            if ($isResettingOldAttempt) {
                $oldDurasi = array_values(array_filter(
                    $db['cbt_durasi_siswa'],
                    static fn($d): bool => (int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal
                ));
                $oldSoalSiswa = array_values(array_filter(
                    $db['cbt_soal_siswa'] ?? [],
                    static fn($s): bool => (int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal
                ));
                if ((count($oldDurasi) > 0 || count($oldSoalSiswa) > 0) && function_exists('cbt2ArchiveDeleted')) {
                    cbt2ArchiveDeleted(
                        'CBT 2 - Ulang Ujian',
                        'Siswa #' . $idSiswa . ' (Jadwal #' . $idJadwal . ')',
                        count($oldSoalSiswa) . ' jawaban sebelumnya diarsipkan saat mengulang ujian',
                        ['cbt_durasi_siswa' => $oldDurasi, 'cbt_soal_siswa' => $oldSoalSiswa],
                        'siswa'
                    );
                }
            }

            if ($durIdx < 0 || $isResettingOldAttempt) {
                $durasi = [
                    'id_durasi' => cbt2NextId($db['cbt_durasi_siswa'], 'id_durasi'),
                    'id_siswa' => $idSiswa,
                    'id_jadwal' => $idJadwal,
                    'status' => 1,
                    'lama_ujian' => '00:00:00',
                    'mulai' => $nowStr,
                    'selesai' => '',
                    'reset' => 0,
                    'time_create' => $nowStr,
                    'exam_session_id' => $nextExamSessionId,
                    'hidden_since_ms' => null,
                    'auto_finish_reason' => '',
                ];
            } else {
                $durasi = $db['cbt_durasi_siswa'][$durIdx];
                if ((int)($durasi['status'] ?? 0) === 0) {
                    $durasi['status'] = 1;
                    if (trim((string)($durasi['mulai'] ?? '')) === '') {
                        $durasi['mulai'] = $nowStr;
                    }
                }
                $durasi['exam_session_id'] = $nextExamSessionId;
                $durasi['hidden_since_ms'] = null;
                $durasi['auto_finish_reason'] = '';
                $durasi['reset'] = 0;
            }

            $existingSoalSiswa = $isResettingOldAttempt
                ? []
                : array_values(array_filter(
                    $db['cbt_soal_siswa'] ?? [],
                    static fn($s): bool => (int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal
                ));

            $newSoalSiswaRows = count($existingSoalSiswa) === 0
                ? $buildNewSoalSiswaRows($db['cbt_soal'] ?? [], $jadwal, $bank, $idSiswa, $idJadwal, $nowStr)
                : [];

            $startLogRow = [
                'id_log' => cbt2NextId($db['log_ujian'] ?? [], 'id_log'),
                'log_time' => $nowStr,
                'id_siswa' => $idSiswa,
                'id_jadwal' => $idJadwal,
                'log_type' => 1,
                'log_desc' => 'Memulai ujian ' . (string)($bank['bank_kode'] ?? ''),
                'address' => cbt2ClientIp(),
                'agent' => 'Browser',
                'device' => 'Web',
                'reset' => 0,
                'finish_time' => '',
            ];

            $lockedResult = sksdWithCbt2FileLock(
                cbt2StorePath(),
                static function () use (
                    $idSiswa,
                    $idJadwal,
                    $isUlang,
                    $nowStr,
                    $nextExamSessionId,
                    $durasi,
                    $newSoalSiswaRows,
                    $startLogRow,
                    $rotatedToken
                ): array {
                    $freshDb = cbt2LoadDb();
                    if (!is_array($freshDb['cbt_durasi_siswa'] ?? null)) {
                        $freshDb['cbt_durasi_siswa'] = [];
                    }
                    if (!is_array($freshDb['cbt_soal_siswa'] ?? null)) {
                        $freshDb['cbt_soal_siswa'] = [];
                    }
                    if (!is_array($freshDb['log_ujian'] ?? null)) {
                        $freshDb['log_ujian'] = [];
                    }

                    $fDurIdx = -1;
                    foreach ($freshDb['cbt_durasi_siswa'] as $i => $d) {
                        if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                            $fDurIdx = (int)$i;
                            break;
                        }
                    }

                    if ($fDurIdx >= 0 && (int)($freshDb['cbt_durasi_siswa'][$fDurIdx]['status'] ?? 0) === 2) {
                        if (!$isUlang) {
                            return ['ok' => true, 'alreadyFinished' => true, 'durasi' => $freshDb['cbt_durasi_siswa'][$fDurIdx], 'soal_siswa' => []];
                        }
                        $freshDb['cbt_durasi_siswa'] = array_values(array_filter(
                            $freshDb['cbt_durasi_siswa'],
                            static fn($d): bool => !((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal)
                        ));
                        $freshDb['cbt_soal_siswa'] = array_values(array_filter(
                            $freshDb['cbt_soal_siswa'],
                            static fn($s): bool => !((int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal)
                        ));
                        $fDurIdx = -1;
                    }

                    if ($fDurIdx < 0) {
                        $finalDurasi = $durasi;
                        $finalDurasi['id_durasi'] = cbt2NextId($freshDb['cbt_durasi_siswa'], 'id_durasi');
                        $freshDb['cbt_durasi_siswa'][] = $finalDurasi;
                    } else {
                        if ((int)($freshDb['cbt_durasi_siswa'][$fDurIdx]['status'] ?? 0) === 0) {
                            $freshDb['cbt_durasi_siswa'][$fDurIdx]['status'] = 1;
                            if (trim((string)($freshDb['cbt_durasi_siswa'][$fDurIdx]['mulai'] ?? '')) === '') {
                                $freshDb['cbt_durasi_siswa'][$fDurIdx]['mulai'] = $nowStr;
                            }
                        }
                        $freshDb['cbt_durasi_siswa'][$fDurIdx]['exam_session_id'] = $nextExamSessionId;
                        $freshDb['cbt_durasi_siswa'][$fDurIdx]['hidden_since_ms'] = null;
                        $freshDb['cbt_durasi_siswa'][$fDurIdx]['auto_finish_reason'] = '';
                        $freshDb['cbt_durasi_siswa'][$fDurIdx]['reset'] = 0;
                        $finalDurasi = $freshDb['cbt_durasi_siswa'][$fDurIdx];
                    }

                    $finalSoal = array_values(array_filter(
                        $freshDb['cbt_soal_siswa'],
                        static fn($s): bool => (int)($s['id_siswa'] ?? 0) === $idSiswa && (int)($s['id_jadwal'] ?? 0) === $idJadwal
                    ));
                    if (count($finalSoal) === 0 && count($newSoalSiswaRows) > 0) {
                        foreach ($newSoalSiswaRows as $ssItem) {
                            $freshDb['cbt_soal_siswa'][] = $ssItem;
                            $finalSoal[] = $ssItem;
                        }
                    }

                    if (is_array($rotatedToken)) {
                        $freshDb['cbt_token'] = $rotatedToken;
                    }
                    $startLogRow['id_log'] = cbt2NextId($freshDb['log_ujian'], 'id_log');
                    array_unshift($freshDb['log_ujian'], $startLogRow);
                    if (count($freshDb['log_ujian']) > 500) {
                        $freshDb['log_ujian'] = array_slice($freshDb['log_ujian'], 0, 500);
                    }
                    $saved = cbt2SaveDb($freshDb);
                    return ['ok' => $saved, 'alreadyFinished' => false, 'durasi' => $finalDurasi, 'soal_siswa' => $finalSoal];
                }
            );
            if (!empty($lockedResult['alreadyFinished'])) {
                $doneReason = trim((string)($lockedResult['durasi']['auto_finish_reason'] ?? ''));
                jsonResponse(['error' => $doneReason !== '' ? $doneReason : 'Anda sudah menyelesaikan ujian ini.'], 400);
            }
            if (empty($lockedResult['ok'])) {
                jsonResponse(['error' => 'Gagal menyimpan sesi ujian ke database server. Silakan coba lagi.'], 500);
            }
            $durasi = $lockedResult['durasi'];
            $soalSiswa = $lockedResult['soal_siswa'];
            $soalMap = cbt2IndexBy($db['cbt_soal'] ?? [], 'id_soal');
        }

        usort($soalSiswa, static fn($a, $b): int => ((int)($a['no_soal_alias'] ?? 0)) <=> ((int)($b['no_soal_alias'] ?? 0)));
        $items = [];
        foreach ($soalSiswa as $ss) {
            $s = $soalMap[(string)($ss['id_soal'] ?? '')] ?? [];
            $jodData = null;
            if ((int)($ss['jenis_soal'] ?? 1) === 3) {
                $decodedJod = json_decode((string)($s['jawaban'] ?? '{}'), true);
                if (is_array($decodedJod)) {
                    $kiri = is_array($decodedJod['kiri'] ?? null) ? array_values($decodedJod['kiri']) : [];
                    $kanan = is_array($decodedJod['kanan'] ?? null) ? array_values($decodedJod['kanan']) : [];
                    if ((empty($kiri) || empty($kanan)) && is_array($decodedJod['jawaban'] ?? null)) {
                        $kiri = array_map('strval', array_keys($decodedJod['jawaban']));
                        $kananSet = [];
                        foreach ($decodedJod['jawaban'] as $vals) {
                            if (!is_array($vals)) {
                                continue;
                            }
                            foreach ($vals as $v) {
                                $sv = (string)$v;
                                if (!in_array($sv, $kananSet, true)) {
                                    $kananSet[] = $sv;
                                }
                            }
                        }
                        sort($kananSet, SORT_STRING);
                        $kanan = $kananSet;
                    }
                    $jodData = [
                        'model' => (string)($decodedJod['model'] ?? '1'),
                        'type' => (string)($decodedJod['type'] ?? '2'),
                        'kiri' => $kiri,
                        'kanan' => $kanan,
                        'jawaban' => new stdClass(),
                    ];
                }
            }
            $items[] = [
                'id_soal_siswa' => (string)$ss['id_soal_siswa'],
                'id_soal' => (int)$ss['id_soal'],
                'jenis_soal' => (int)$ss['jenis_soal'],
                'no_soal_alias' => (int)$ss['no_soal_alias'],
                'opsi_alias_a' => (string)($ss['opsi_alias_a'] ?? 'A'),
                'opsi_alias_b' => (string)($ss['opsi_alias_b'] ?? 'B'),
                'opsi_alias_c' => (string)($ss['opsi_alias_c'] ?? 'C'),
                'opsi_alias_d' => (string)($ss['opsi_alias_d'] ?? 'D'),
                'opsi_alias_e' => (string)($ss['opsi_alias_e'] ?? ''),
                'jawaban_alias' => (string)($ss['jawaban_alias'] ?? ''),
                'jawaban_siswa' => (string)($ss['jawaban_siswa'] ?? ''),
                'soal_end' => (int)($ss['soal_end'] ?? 0),
                'soal_html' => (string)($s['soal'] ?? ''),
                'file' => !empty($s['file']) ? normalizeMediaUrl((string)$s['file']) : null,
                'opsi_a' => (string)($s['opsi_a'] ?? ''),
                'opsi_b' => (string)($s['opsi_b'] ?? ''),
                'opsi_c' => (string)($s['opsi_c'] ?? ''),
                'opsi_d' => (string)($s['opsi_d'] ?? ''),
                'opsi_e' => (string)($s['opsi_e'] ?? ''),
                'file_a' => !empty($s['file_a']) ? normalizeMediaUrl((string)$s['file_a']) : null,
                'file_b' => !empty($s['file_b']) ? normalizeMediaUrl((string)$s['file_b']) : null,
                'file_c' => !empty($s['file_c']) ? normalizeMediaUrl((string)$s['file_c']) : null,
                'file_d' => !empty($s['file_d']) ? normalizeMediaUrl((string)$s['file_d']) : null,
                'file_e' => !empty($s['file_e']) ? normalizeMediaUrl((string)$s['file_e']) : null,
                'jodohkan_data' => $jodData,
            ];
        }

        $jadwal['hp_sleep_2mnt'] = ((int)($jadwal['hp_sleep_2mnt'] ?? 0) === 1) ? 1 : 0;
        $serverRemSec = $computeRemSec($durasi, $jadwal);

        jsonResponse([
            'ok' => true,
            'durasi' => $durasi,
            'jadwal' => $jadwal,
            'bank' => $bank,
            'items' => $items,
            'remaining_sec' => $serverRemSec,
            'server_now_ms' => (int)round(microtime(true) * 1000),
        ]);
    }

    if ($action === 'cbt2_exam_answer') {
        $idSoalSiswa = trim((string)($body['id_soal_siswa'] ?? ''));
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);

        if ($useMysqlFastPath) {
            $pdo = Database::getConnection();
            $idSiswa = $resolveMysqlSiswaId($pdo);
            if ($role === 'siswa' && $idSiswa <= 0) {
                jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
            }

            if ($idSiswa > 0 && $tabId !== '') {
                $gStmt = $pdo->prepare(
                    "SELECT d.`exam_session_id`
                     FROM `cbt2_cbt_durasi_siswa` d
                     INNER JOIN `cbt2_cbt_jadwal` j ON j.`id_jadwal` = d.`id_jadwal`
                     WHERE d.`id_siswa` = ? AND d.`status` = 1 AND d.`reset` = 0 AND j.`reset_login` = 1"
                );
                $gStmt->execute([$idSiswa]);
                $hasMismatch = false;
                while ($gr = $gStmt->fetch(PDO::FETCH_ASSOC)) {
                    $existingTab = trim((string)($gr['exam_session_id'] ?? ''));
                    if ($existingTab !== '' && $existingTab !== $tabId) {
                        $hasMismatch = true;
                        break;
                    }
                }
                $gStmt->closeCursor();
                if ($hasMismatch) {
                    $fullDb = cbt2LoadDb();
                    $guardHit = cbt2EnforceExamGuards($fullDb, $idSiswa, $tabId, $idJadwal);
                    if ($guardHit !== null) {
                        $persistGuardHit($guardHit);
                        jsonResponse([
                            'error' => $guardHit['reason'],
                            'autoFinished' => true,
                            'durasi' => $guardHit['durasi'],
                        ], 409);
                    }
                }
            }

            $durCheck = null;
            $jadwalCheck = null;
            if ($idJadwal > 0) {
                $jRows = $queryCbt2Rows($pdo, 'cbt_jadwal', 'WHERE `id_jadwal` = ? LIMIT 1', [$idJadwal]);
                $jadwalCheck = $jRows[0] ?? null;
                if ($idSiswa > 0) {
                    $dRows = $queryCbt2Rows($pdo, 'cbt_durasi_siswa', 'WHERE `id_siswa` = ? AND `id_jadwal` = ? LIMIT 1', [$idSiswa, $idJadwal]);
                    $durCheck = $dRows[0] ?? null;
                }
            }
            if ($durCheck !== null && (int)($durCheck['status'] ?? 0) === 2) {
                jsonResponse(['error' => 'Ujian sudah selesai. Jawaban tidak dapat diubah.', 'autoFinished' => true], 409);
            }
            if ($role === 'siswa' && $durCheck !== null && $jadwalCheck !== null) {
                $mulaiTs = strtotime(trim((string)($durCheck['mulai'] ?? '')));
                $durSec = max(60, (int)($jadwalCheck['durasi_ujian'] ?? 60) * 60);
                if ($mulaiTs !== false && time() > ($mulaiTs + $durSec + 60)) {
                    jsonResponse(['error' => 'Waktu ujian telah habis. Jawaban ditolak oleh server.', 'autoFinished' => true], 409);
                }
            }

            $updateFields = ['time_create' => $nowStr];
            if (array_key_exists('jawaban_siswa', $body)) {
                $updateFields['jawaban_siswa'] = is_string($body['jawaban_siswa']) ? $body['jawaban_siswa'] : (string)json_encode($body['jawaban_siswa']);
            }
            if (array_key_exists('jawaban_alias', $body)) {
                $updateFields['jawaban_alias'] = (string)$body['jawaban_alias'];
            }
            if (array_key_exists('soal_end', $body)) {
                $updateFields['soal_end'] = (int)$body['soal_end'];
            }
            $serverLama = ($durCheck !== null) ? $computeServerLama($durCheck, trim((string)($body['lama_ujian'] ?? ''))) : trim((string)($body['lama_ujian'] ?? ''));

            $ssRows = $queryCbt2Rows($pdo, 'cbt_soal_siswa', 'WHERE `id_soal_siswa` = ? LIMIT 1', [$idSoalSiswa]);
            if (count($ssRows) === 0) {
                jsonResponse(['error' => 'Item soal peserta tidak ditemukan.'], 404);
            }
            $updatedSs = $ssRows[0];
            if ($role === 'siswa' && (int)($updatedSs['id_siswa'] ?? 0) !== $idSiswa) {
                jsonResponse(['error' => 'Tidak dapat mengubah jawaban peserta lain.'], 403);
            }
            foreach ($updateFields as $uk => $uv) {
                $updatedSs[$uk] = $uv;
            }
            sksdCbt2MysqlUpdateAnswer($idSoalSiswa, $idSiswa, $idJadwal, $updateFields, $serverLama);
            jsonResponse(['ok' => true, 'ss' => $updatedSs]);
        }

        $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
        if ($role === 'siswa' && $idSiswa <= 0) {
            jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
        }

        if ($idSiswa > 0) {
            $guardHit = cbt2EnforceExamGuards($db, $idSiswa, $tabId, $idJadwal);
            if ($guardHit !== null) {
                $persistGuardHit($guardHit);
                jsonResponse([
                    'error' => $guardHit['reason'],
                    'autoFinished' => true,
                    'durasi' => $guardHit['durasi'],
                ], 409);
            }
        }

        // Validasi status aktif & batas durasi server
        $durCheck = null;
        $jadwalCheck = null;
        foreach (($db['cbt_jadwal'] ?? []) as $jr) {
            if ((int)($jr['id_jadwal'] ?? 0) === $idJadwal) {
                $jadwalCheck = $jr;
                break;
            }
        }
        if ($idSiswa > 0 && $idJadwal > 0) {
            foreach (($db['cbt_durasi_siswa'] ?? []) as $dr) {
                if ((int)($dr['id_siswa'] ?? 0) === $idSiswa && (int)($dr['id_jadwal'] ?? 0) === $idJadwal) {
                    $durCheck = $dr;
                    break;
                }
            }
            if ($durCheck !== null && (int)($durCheck['status'] ?? 0) === 2) {
                jsonResponse(['error' => 'Ujian sudah selesai. Jawaban tidak dapat diubah.', 'autoFinished' => true], 409);
            }
            if ($role === 'siswa' && $durCheck !== null && $jadwalCheck !== null) {
                $mulaiTs = strtotime(trim((string)($durCheck['mulai'] ?? '')));
                $durSec = max(60, (int)($jadwalCheck['durasi_ujian'] ?? 60) * 60);
                if ($mulaiTs !== false && time() > ($mulaiTs + $durSec + 60)) {
                    jsonResponse(['error' => 'Waktu ujian telah habis. Jawaban ditolak oleh server.', 'autoFinished' => true], 409);
                }
            }
        }

        $updateFields = ['time_create' => $nowStr];
        if (array_key_exists('jawaban_siswa', $body)) {
            $updateFields['jawaban_siswa'] = is_string($body['jawaban_siswa']) ? $body['jawaban_siswa'] : (string)json_encode($body['jawaban_siswa']);
        }
        if (array_key_exists('jawaban_alias', $body)) {
            $updateFields['jawaban_alias'] = (string)$body['jawaban_alias'];
        }
        if (array_key_exists('soal_end', $body)) {
            $updateFields['soal_end'] = (int)$body['soal_end'];
        }
        $serverLama = ($durCheck !== null) ? $computeServerLama($durCheck, trim((string)($body['lama_ujian'] ?? ''))) : trim((string)($body['lama_ujian'] ?? ''));

        $updatedSs = null;
        foreach ($db['cbt_soal_siswa'] as &$ss) {
            if ((string)($ss['id_soal_siswa'] ?? '') === $idSoalSiswa) {
                if ($role === 'siswa' && (int)($ss['id_siswa'] ?? 0) !== $idSiswa) {
                    jsonResponse(['error' => 'Tidak dapat mengubah jawaban peserta lain.'], 403);
                }
                foreach ($updateFields as $uk => $uv) {
                    $ss[$uk] = $uv;
                }
                $updatedSs = $ss;
                break;
            }
        }
        unset($ss);
        if ($updatedSs === null) {
            jsonResponse(['error' => 'Item soal peserta tidak ditemukan.'], 404);
        }

        if (class_exists('Database') && !Database::isJsonMode() && function_exists('sksdCbt2MysqlUpdateAnswer')) {
            sksdCbt2MysqlUpdateAnswer($idSoalSiswa, $idSiswa, $idJadwal, $updateFields, $serverLama);
        } else {
            $saveOk = sksdWithCbt2FileLock(cbt2StorePath(), static function () use ($idSoalSiswa, $idSiswa, $idJadwal, $updateFields, $serverLama): bool {
                $freshDb = cbt2LoadDb();
                foreach ($freshDb['cbt_soal_siswa'] as &$lss) {
                    if ((string)($lss['id_soal_siswa'] ?? '') === $idSoalSiswa) {
                        foreach ($updateFields as $uk => $uv) {
                            $lss[$uk] = $uv;
                        }
                        break;
                    }
                }
                unset($lss);
                if ($serverLama !== '' && $idSiswa > 0 && $idJadwal > 0) {
                    foreach ($freshDb['cbt_durasi_siswa'] as &$ld) {
                        if ((int)($ld['id_siswa'] ?? 0) === $idSiswa && (int)($ld['id_jadwal'] ?? 0) === $idJadwal) {
                            $ld['lama_ujian'] = $serverLama;
                            break;
                        }
                    }
                    unset($ld);
                }
                return cbt2SaveDb($freshDb);
            });
            if (!$saveOk) {
                jsonResponse(['error' => 'Gagal menyimpan jawaban ke server.'], 500);
            }
        }
        jsonResponse(['ok' => true, 'ss' => $updatedSs]);
    }

    if ($action === 'cbt2_exam_sleep') {
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);

        if ($useMysqlFastPath) {
            $pdo = Database::getConnection();
            $idSiswa = $resolveMysqlSiswaId($pdo);
            if ($idSiswa <= 0) {
                jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
            }
            $durRows = $queryCbt2Rows($pdo, 'cbt_durasi_siswa', 'WHERE `id_siswa` = ? AND `id_jadwal` = ? LIMIT 1', [$idSiswa, $idJadwal]);
            $durRow = $durRows[0] ?? null;
            if ($durRow === null || (int)($durRow['status'] ?? 0) !== 1) {
                $curStatus = $durRow !== null ? (int)($durRow['status'] ?? 0) : 0;
                $curReason = $durRow !== null ? (string)($durRow['auto_finish_reason'] ?? '') : '';
                jsonResponse(['ok' => true, 'autoFinished' => $curStatus === 2, 'reason' => $curReason]);
            }
            $jRows = $queryCbt2Rows($pdo, 'cbt_jadwal', 'WHERE `id_jadwal` = ? LIMIT 1', [$idJadwal]);
            $sleepAllowed = isset($jRows[0]) && ((int)($jRows[0]['hp_sleep_2mnt'] ?? 0) === 1);
            $nextHiddenMs = $durRow['hidden_since_ms'] ?? null;
            if (!$sleepAllowed) {
                $nextHiddenMs = null;
            } else {
                $nowMs = (int)round(microtime(true) * 1000);
                $hiddenParam = $body['hidden_since_ms'] ?? null;
                if ($hiddenParam === null || $hiddenParam === '') {
                    $nextHiddenMs = null;
                } elseif (empty($nextHiddenMs)) {
                    $clientMs = is_numeric($hiddenParam) ? (int)$hiddenParam : $nowMs;
                    $nextHiddenMs = min($clientMs, $nowMs);
                }
            }
            sksdCbt2MysqlUpdateSleep($idSiswa, $idJadwal, $nextHiddenMs);
            jsonResponse(['ok' => true, 'autoFinished' => false, 'sleepModeDisabled' => !$sleepAllowed]);
        }

        $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
        if ($idSiswa <= 0) {
            jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
        }

        $durIdx = -1;
        foreach ($db['cbt_durasi_siswa'] as $i => $d) {
            if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                $durIdx = (int)$i;
                break;
            }
        }
        if ($durIdx < 0 || (int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) !== 1) {
            $curStatus = $durIdx >= 0 ? (int)($db['cbt_durasi_siswa'][$durIdx]['status'] ?? 0) : 0;
            $curReason = $durIdx >= 0 ? (string)($db['cbt_durasi_siswa'][$durIdx]['auto_finish_reason'] ?? '') : '';
            jsonResponse(['ok' => true, 'autoFinished' => $curStatus === 2, 'reason' => $curReason]);
        }

        $sleepAllowed = false;
        foreach (($db['cbt_jadwal'] ?? []) as $jRow) {
            if ((int)($jRow['id_jadwal'] ?? 0) === $idJadwal) {
                $sleepAllowed = ((int)($jRow['hp_sleep_2mnt'] ?? 0) === 1);
                break;
            }
        }
        $nextHiddenMs = $db['cbt_durasi_siswa'][$durIdx]['hidden_since_ms'] ?? null;
        if (!$sleepAllowed) {
            $nextHiddenMs = null;
        } else {
            $nowMs = (int)round(microtime(true) * 1000);
            $hiddenParam = $body['hidden_since_ms'] ?? null;
            if ($hiddenParam === null || $hiddenParam === '') {
                $nextHiddenMs = null;
            } elseif (empty($nextHiddenMs)) {
                $clientMs = is_numeric($hiddenParam) ? (int)$hiddenParam : $nowMs;
                $nextHiddenMs = min($clientMs, $nowMs);
            }
        }
        if (class_exists('Database') && !Database::isJsonMode() && function_exists('sksdCbt2MysqlUpdateSleep')) {
            sksdCbt2MysqlUpdateSleep($idSiswa, $idJadwal, $nextHiddenMs);
        } else {
            sksdWithCbt2FileLock(cbt2StorePath(), static function () use ($idSiswa, $idJadwal, $nextHiddenMs): bool {
                $freshDb = cbt2LoadDb();
                foreach ($freshDb['cbt_durasi_siswa'] as &$ld) {
                    if ((int)($ld['id_siswa'] ?? 0) === $idSiswa && (int)($ld['id_jadwal'] ?? 0) === $idJadwal) {
                        $ld['hidden_since_ms'] = $nextHiddenMs;
                        break;
                    }
                }
                unset($ld);
                return cbt2SaveDb($freshDb);
            });
        }
        jsonResponse(['ok' => true, 'autoFinished' => false, 'sleepModeDisabled' => !$sleepAllowed]);
    }

    if ($action === 'cbt2_exam_finish') {
        $idJadwal = (int)($body['id_jadwal'] ?? 0);
        $reqSiswaId = (int)($body['id_siswa'] ?? 0);
        $reason = substr(trim((string)($body['reason'] ?? '')), 0, 250);

        if ($useMysqlFastPath) {
            $pdo = Database::getConnection();
            $idSiswa = $resolveMysqlSiswaId($pdo);
            if ($idSiswa <= 0) {
                jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
            }

            $jRows = $queryCbt2Rows($pdo, 'cbt_jadwal', 'WHERE `id_jadwal` = ? LIMIT 1', [$idJadwal]);
            $jadwalRow = $jRows[0] ?? null;
            $showScore = $jadwalRow !== null && ((int)($jadwalRow['hasil_tampil'] ?? 0) === 1);

            $dRows = $queryCbt2Rows($pdo, 'cbt_durasi_siswa', 'WHERE `id_siswa` = ? AND `id_jadwal` = ? LIMIT 1', [$idSiswa, $idJadwal]);
            $durRes = $dRows[0] ?? null;
            $alreadyDone = $durRes !== null && ((int)($durRes['status'] ?? 0) === 2);
            if ($alreadyDone) {
                $nRows = $queryCbt2Rows($pdo, 'cbt_nilai', 'WHERE `id_siswa` = ? AND `id_jadwal` = ? LIMIT 1', [$idSiswa, $idJadwal]);
                $existingNilai = $nRows[0] ?? null;
                jsonResponse([
                    'ok' => true,
                    'alreadyFinished' => true,
                    'durasi' => $durRes,
                    'hasil_tampil' => $showScore ? 1 : 0,
                    'nilai' => ($role === 'siswa' && !$showScore) ? null : $existingNilai,
                    'total_nilai' => ($role === 'siswa' && !$showScore) ? null : (is_array($existingNilai) ? cbt2TotalScore($existingNilai) : 0),
                ]);
            }

            if ($durRes !== null) {
                $durRes['status'] = 2;
                $durRes['selesai'] = $nowStr;
                $durRes['exam_session_id'] = '';
                $durRes['hidden_since_ms'] = null;
                if ($reason !== '') {
                    $durRes['auto_finish_reason'] = $reason;
                }
                $durRes['lama_ujian'] = $computeServerLama($durRes, trim((string)($body['lama_ujian'] ?? '')));
            }

            $bankId = $jadwalRow !== null ? (int)($jadwalRow['id_bank'] ?? 0) : 0;
            $miniDb = [
                'cbt_jadwal' => $jadwalRow !== null ? [$jadwalRow] : [],
                'cbt_bank_soal' => $bankId > 0 ? $queryCbt2Rows($pdo, 'cbt_bank_soal', 'WHERE `id_bank` = ? LIMIT 1', [$bankId]) : [],
                'cbt_soal' => $bankId > 0 ? $queryCbt2Rows($pdo, 'cbt_soal', 'WHERE `bank_id` = ?', [$bankId]) : [],
                'cbt_soal_siswa' => $queryCbt2Rows($pdo, 'cbt_soal_siswa', 'WHERE `id_siswa` = ? AND `id_jadwal` = ?', [$idSiswa, $idJadwal]),
                'cbt_nilai' => $queryCbt2Rows($pdo, 'cbt_nilai', 'WHERE `id_siswa` = ? AND `id_jadwal` = ? LIMIT 1', [$idSiswa, $idJadwal]),
            ];
            $nilai = cbt2RecalculateExamScore($miniDb, $idSiswa, $idJadwal);
            $logRow = [
                'id_log' => 0,
                'log_time' => $nowStr,
                'id_siswa' => $idSiswa,
                'id_jadwal' => $idJadwal,
                'log_type' => 2,
                'log_desc' => $reason !== '' ? ('Ujian selesai otomatis: ' . $reason) : 'Menyelesaikan ujian',
                'address' => cbt2ClientIp(),
                'agent' => 'Browser',
                'device' => 'Web',
                'reset' => 0,
                'finish_time' => $nowStr,
            ];
            $okFinish = sksdCbt2MysqlFinishExam(
                $idSiswa,
                $idJadwal,
                [
                    'selesai' => $nowStr,
                    'auto_finish_reason' => (string)($durRes['auto_finish_reason'] ?? $reason),
                    'lama_ujian' => (string)($durRes['lama_ujian'] ?? '00:00:00'),
                ],
                is_array($nilai) ? $nilai : null,
                $logRow
            );
            if (!$okFinish) {
                jsonResponse(['error' => 'Gagal menyimpan hasil ujian ke server. Silakan coba lagi.'], 500);
            }
            jsonResponse([
                'ok' => true,
                'durasi' => $durRes,
                'hasil_tampil' => $showScore ? 1 : 0,
                'nilai' => ($role === 'siswa' && !$showScore) ? null : $nilai,
                'total_nilai' => ($role === 'siswa' && !$showScore) ? null : (is_array($nilai) ? cbt2TotalScore($nilai) : 0),
            ]);
        }

        $idSiswa = cbt2ApiResolveSiswaId($db, $me, $reqSiswaId);
        if ($idSiswa <= 0) {
            jsonResponse(['error' => 'Akses peserta ujian tidak valid.'], 403);
        }

        $showScore = false;
        foreach (($db['cbt_jadwal'] ?? []) as $jRow) {
            if ((int)($jRow['id_jadwal'] ?? 0) === $idJadwal) {
                $showScore = ((int)($jRow['hasil_tampil'] ?? 0) === 1);
                break;
            }
        }

        $durRes = null;
        $alreadyDone = false;
        foreach ($db['cbt_durasi_siswa'] as &$d) {
            if ((int)($d['id_siswa'] ?? 0) === $idSiswa && (int)($d['id_jadwal'] ?? 0) === $idJadwal) {
                if ((int)($d['status'] ?? 0) === 2) {
                    $alreadyDone = true;
                    $durRes = $d;
                    break;
                }
                $d['status'] = 2;
                $d['selesai'] = $nowStr;
                $d['exam_session_id'] = '';
                $d['hidden_since_ms'] = null;
                if ($reason !== '') {
                    $d['auto_finish_reason'] = $reason;
                }
                $d['lama_ujian'] = $computeServerLama($d, trim((string)($body['lama_ujian'] ?? '')));
                $durRes = $d;
                break;
            }
        }
        unset($d);

        if ($alreadyDone) {
            $existingNilai = null;
            foreach (($db['cbt_nilai'] ?? []) as $nr) {
                if ((int)($nr['id_siswa'] ?? 0) === $idSiswa && (int)($nr['id_jadwal'] ?? 0) === $idJadwal) {
                    $existingNilai = $nr;
                    break;
                }
            }
            jsonResponse([
                'ok' => true,
                'alreadyFinished' => true,
                'durasi' => $durRes,
                'hasil_tampil' => $showScore ? 1 : 0,
                'nilai' => ($role === 'siswa' && !$showScore) ? null : $existingNilai,
                'total_nilai' => ($role === 'siswa' && !$showScore) ? null : (is_array($existingNilai) ? cbt2TotalScore($existingNilai) : 0),
            ]);
        }

        $nilai = cbt2RecalculateExamScore($db, $idSiswa, $idJadwal);
        $logRow = [
            'id_log' => cbt2NextId($db['log_ujian'] ?? [], 'id_log'),
            'log_time' => $nowStr,
            'id_siswa' => $idSiswa,
            'id_jadwal' => $idJadwal,
            'log_type' => 2,
            'log_desc' => $reason !== '' ? ('Ujian selesai otomatis: ' . $reason) : 'Menyelesaikan ujian',
            'address' => cbt2ClientIp(),
            'agent' => 'Browser',
            'device' => 'Web',
            'reset' => 0,
            'finish_time' => $nowStr,
        ];

        if (class_exists('Database') && !Database::isJsonMode() && function_exists('sksdCbt2MysqlFinishExam')) {
            sksdCbt2MysqlFinishExam(
                $idSiswa,
                $idJadwal,
                [
                    'selesai' => $nowStr,
                    'auto_finish_reason' => (string)($durRes['auto_finish_reason'] ?? $reason),
                    'lama_ujian' => (string)($durRes['lama_ujian'] ?? '00:00:00'),
                ],
                is_array($nilai) ? $nilai : null,
                $logRow
            );
        } else {
            $saveOk = sksdWithCbt2FileLock(cbt2StorePath(), static function () use ($idSiswa, $idJadwal, $nowStr, $reason, $durRes, $logRow): bool {
                $freshDb = cbt2LoadDb();
                foreach ($freshDb['cbt_durasi_siswa'] as &$ld) {
                    if ((int)($ld['id_siswa'] ?? 0) === $idSiswa && (int)($ld['id_jadwal'] ?? 0) === $idJadwal) {
                        $ld['status'] = 2;
                        $ld['selesai'] = $nowStr;
                        $ld['exam_session_id'] = '';
                        $ld['hidden_since_ms'] = null;
                        if ($reason !== '') $ld['auto_finish_reason'] = $reason;
                        $ld['lama_ujian'] = (string)($durRes['lama_ujian'] ?? $ld['lama_ujian'] ?? '00:00:00');
                        break;
                    }
                }
                unset($ld);
                cbt2RecalculateExamScore($freshDb, $idSiswa, $idJadwal);
                if (!is_array($freshDb['log_ujian'] ?? null)) $freshDb['log_ujian'] = [];
                $logRow['id_log'] = cbt2NextId($freshDb['log_ujian'], 'id_log');
                array_unshift($freshDb['log_ujian'], $logRow);
                if (count($freshDb['log_ujian']) > 500) {
                    $freshDb['log_ujian'] = array_slice($freshDb['log_ujian'], 0, 500);
                }
                return cbt2SaveDb($freshDb);
            });
            if (!$saveOk) {
                jsonResponse(['error' => 'Gagal menyimpan hasil ujian ke server. Silakan coba lagi.'], 500);
            }
        }
        jsonResponse([
            'ok' => true,
            'durasi' => $durRes,
            'hasil_tampil' => $showScore ? 1 : 0,
            'nilai' => ($role === 'siswa' && !$showScore) ? null : $nilai,
            'total_nilai' => ($role === 'siswa' && !$showScore) ? null : (is_array($nilai) ? cbt2TotalScore($nilai) : 0),
        ]);
    }

    return true;
}
