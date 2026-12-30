<?php
// config/verif-client.php — klien API internal verif.almutqon v1 (Fase 2)
// Konfigurasi dari .env: VERIF_API_URL + VERIF_API_TOKEN (JAGA RAHASIA).
// Prinsip: gagal API TIDAK PERNAH fatal — alur LUNAS di sisi almutqon tetap jalan.

require_once __DIR__ . '/runtime.php';
require_once __DIR__ . '/autoload.php';

use Almutqon\Integration\VerifClient;
use Almutqon\Integration\VerifOutbox;

// Fungsi di bawah adalah pembungkus tipis atas Almutqon\Integration\VerifClient
// (src/Integration/VerifClient.php), dipertahankan agar pemanggil lama tidak berubah.

function verif_url_lokal(string $url): bool
{
    return VerifClient::isLocalUrl($url);
}

function verif_config(): array
{
    return VerifClient::fromEnv()->config();
}

// Panggil API v1. $pdfPath opsional (path file lokal untuk field `pdf`/`avatar`).
// $endpoint: 'dokumen' (struk) atau 'staf' (personel).
// Return: ['ok'=>bool, 'skipped'=>bool, 'http'=>int, 'data'=>array|null, 'error'=>string]
function verif_api(string $action, array $fields, ?string $filePath = null, string $endpoint = 'dokumen', string $fileField = 'pdf'): array
{
    return VerifClient::fromEnv()->call($action, $fields, $filePath, $endpoint, $fileField);
}

// Rekam status sinkronisasi verifikasi di pendaftar (pending/synced/failed).
// Dipakai reconciliation (tools/impor-verif.php) + diagnostik admin.
function verif_tanda_status(PDO $pdo, int $pendaftarId, string $status, string $error = ''): void
{
    if ($error !== '') {
        $error = function_exists('mb_substr') ? mb_substr($error, 0, 500) : substr($error, 0, 500);
    }
    $stmt = $pdo->prepare(
        "UPDATE pendaftar
         SET verif_status = ?,
             verif_last_error = ?,
             verif_attempts = COALESCE(verif_attempts, 0) + 1,
             verif_synced_at = CASE WHEN ? = 1 THEN NOW() ELSE verif_synced_at END
         WHERE id = ?"
    );
    $stmt->execute([$status, $error, ($status === 'synced') ? 1 : 0, $pendaftarId]);
}

// Daftarkan struk LUNAS sebagai dokumen terverifikasi + simpan rujukan ke pendaftar.
// $row = baris pendaftar (wajib: id, no_invoice, nama, tanggal_bayar). $pdfBytes = isi PDF struk
// (tanpa QR) — dipakai sebagai fallback bila PDF ber-QR gagal dibuat.
//
// Urutan (agar PDF arsip di verif.almutqon BER-QR, sama dengan struk unduhan/email):
//   1) create dokumen TANPA pdf → dapat token + verify_url
//   2) generate ulang PDF struk dengan QR (berisi verify_url)
//   3) replace_pdf: unggah PDF ber-QR (fallback: unggah $pdfBytes apa adanya)
// Semua langkah pasca-create best-effort: kegagalan unggah tak membatalkan pendaftaran.
// Return: ['ok'=>bool, 'skipped'=>bool, 'code'=>string, 'url'=>string, 'error'=>string]
function verif_register_doc(PDO $pdo, int $pendaftarId, array $row, string $adminNama, string $pdfBytes, ?callable $api = null): array
{
    $api ??= 'verif_api';
    $noInvoice = (string) ($row['no_invoice'] ?? '');
    if ($noInvoice === '') {
        return ['ok' => false, 'skipped' => true, 'code' => '', 'url' => '', 'error' => 'tanpa invoice'];
    }
    $label = match ($row['program'] ?? '') {
        'offline' => 'Offline ' . ($row['metode'] ?? ''),
        'online' => 'Online ' . ($row['metode'] ?? ''),
        'dauroh' => 'Dauroh ' . ($row['metode'] ?? ''),
        default => 'Kursus',
    };
    $tglBayar = !empty($row['tanggal_bayar']) ? date('Y-m-d', strtotime($row['tanggal_bayar'])) : date('Y-m-d');
    $fields = [
        'no_surat' => $noInvoice,
        'jenis' => 'invoice',
        'perihal' => 'Struk pembayaran kursus ' . trim($label),
        'penerima' => (string) ($row['nama'] ?? ''),
        'tanggal_dokumen' => $tglBayar,
        'jabatan_ttd' => 'Bagian Keuangan',
        'penandatangan' => $adminNama !== '' ? $adminNama : 'Admin Almutqon',
    ];

    // 1) Buat dokumen TANPA pdf — URL verifikasi baru diketahui setelah create.
    $res = $api('create', $fields);

    if (!$res['ok']) {
        if (!$res['skipped']) {
            verif_tanda_status($pdo, $pendaftarId, 'failed', $res['error']);
            VerifOutbox::enqueue($pdo, 'doc_register', $pendaftarId);
        }
        return ['ok' => false, 'skipped' => $res['skipped'], 'code' => '', 'url' => '', 'error' => $res['error']];
    }
    $data = is_array($res['data']) ? $res['data'] : [];
    $verifUrl = (string) ($data['verify_url'] ?? '');
    $verifCode = (string) ($data['code_6digit'] ?? '');
    $token = (string) ($data['token'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/i', $token) || !preg_match('/^[A-Z0-9]{6}$/i', $verifCode)
        || !filter_var($verifUrl, FILTER_VALIDATE_URL)
        || !in_array(parse_url($verifUrl, PHP_URL_SCHEME), ['https', 'http'], true)
        || ($data['status'] ?? '') !== 'active') {
        $error = 'Respons create tidak lengkap atau dokumen tidak aktif';
        verif_tanda_status($pdo, $pendaftarId, 'failed', $error);
        VerifOutbox::enqueue($pdo, 'doc_register', $pendaftarId);
        return ['ok' => false, 'skipped' => false, 'code' => '', 'url' => '', 'error' => $error];
    }
    $stmt = $pdo->prepare('UPDATE pendaftar SET verif_token = ?, verif_code = ?, verif_url = ? WHERE id = ?');
    $stmt->execute([(string) ($data['token'] ?? ''), $verifCode, $verifUrl, $pendaftarId]);

    // 2) + 3) Generate PDF ber-QR lalu unggah (best-effort; fallback $pdfBytes apa adanya).
    $upload = $pdfBytes;
    if ($verifUrl !== '') {
        try {
            require_once __DIR__ . '/pdf.php';
            require_once __DIR__ . '/pembayaran.php';
            $upload = (new StrukPdf())->struk($row, pembayaran_info(), $adminNama, ['url' => $verifUrl, 'code' => $verifCode]);
        } catch (\Throwable $t) {
            error_log('[verif-api] gagal membuat PDF ber-QR: ' . $t->getMessage());
            $upload = $pdfBytes;
        }
    }
    $replaced = verif_replace_pdf($token, $upload, $api);
    if (!$replaced['ok']) {
        verif_tanda_status($pdo, $pendaftarId, 'failed', $replaced['error']);
        VerifOutbox::enqueue($pdo, 'doc_register', $pendaftarId);
        return ['ok' => false, 'skipped' => false, 'code' => '', 'url' => '', 'error' => $replaced['error']];
    }
    verif_tanda_status($pdo, $pendaftarId, 'synced');

    return ['ok' => true, 'skipped' => false, 'code' => $verifCode, 'url' => $verifUrl, 'error' => ''];
}

// Ganti PDF dokumen di verif.almutqon via aksi replace_pdf (best-effort).
// Return: ['ok'=>bool, 'error'=>string]
function verif_replace_pdf(string $token, string $pdfBytes, ?callable $api = null): array
{
    $api ??= 'verif_api';
    $tmp = tempnam(sys_get_temp_dir(), 'amqstruk');
    if ($tmp === false) return ['ok' => false, 'error' => 'gagal menyiapkan PDF'];
    $tmpPdf = $tmp . '.pdf';
    if (!@rename($tmp, $tmpPdf) || file_put_contents($tmpPdf, $pdfBytes) === false) {
        @unlink($tmp);
        @unlink($tmpPdf);
        error_log('[verif-api] gagal menyiapkan PDF sementara');
        return ['ok' => false, 'error' => 'gagal menyiapkan PDF'];
    }
    try {
        $res = $api('replace_pdf', ['token' => $token], $tmpPdf);
    } finally {
        @unlink($tmpPdf);
    }
    if (!$res['ok']) {
        error_log('[verif-api] replace_pdf gagal: ' . $res['error']);
        return ['ok' => false, 'error' => $res['error']];
    }
    return ['ok' => true, 'error' => ''];
}

// Cerminkan personel (baris users ber-peran pengajar) ke staff verif (best-effort).
// $mode: 'upsert' (tambah/ubah) atau 'toggle' (aktif/nonaktif) atau 'lepas' (hapus user:
// nonaktifkan pasangan + putuskan tautan). Peran direktur SENGAJA dilewati
// (hanya manual di dashboard verif, menjaga proteksi direktur-terakhir).
// Return: ['ok'=>bool, 'skipped'=>bool, 'error'=>string]
function verif_sync_pengajar(PDO $pdo, array $user, string $mode): array
{
    $res = verif_sync_pengajar_now($pdo, $user, $mode);
    if (!$res['ok'] && !$res['skipped']) {
        // Salinan baris disimpan untuk mode 'lepas', karena baris user sudah dihapus.
        $snapshot = array_intersect_key($user, array_flip(['id', 'staff_id', 'id_pengajar', 'peran', 'name', 'email', 'aktif']));
        VerifOutbox::enqueue($pdo, 'staff_sync', (int) ($user['id'] ?? 0), ['mode' => $mode, 'user' => $snapshot]);
    }
    return $res;
}

function verif_sync_pengajar_now(PDO $pdo, array $user, string $mode): array
{
    $nip = trim((string) ($user['staff_id'] ?? $user['id_pengajar'] ?? ''));
    if ($nip === '') {
        return ['ok' => false, 'skipped' => true, 'error' => 'tanpa Staff ID'];
    }
    if (($user['peran'] ?? '') === 'direktur') {
        if ($mode !== 'upsert') {
            error_log('[verif-api] skip perubahan direktur selain migrasi ID: ' . $nip);
            return ['ok' => false, 'skipped' => true, 'error' => 'proteksi direktur'];
        }
        $res = verif_api('rename_id', [
            'nip' => $nip,
            'legacy_nip' => (string) ($user['id_pengajar'] ?? ''),
            'almutqon_user_id' => (int) ($user['id'] ?? 0),
        ], null, 'staf');
        if ($res['ok'] && is_array($res['data']) && isset($res['data']['id'])) {
            $pdo->prepare('UPDATE users SET verif_staff_id = ? WHERE id = ?')
                ->execute([(int) $res['data']['id'], (int) ($user['id'] ?? 0)]);
        }
        return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
    }
    if ($mode === 'upsert') {
        require_once __DIR__ . '/pengajar.php';
        $res = verif_api('upsert', [
            'nip' => $nip,
            'nama_lengkap' => (string) ($user['name'] ?? ''),
            'jabatan' => peran_label((string) ($user['peran'] ?? '')),
            'email' => (string) ($user['email'] ?? ''),
            'role' => peran_to_verif_role((string) ($user['peran'] ?? '')),
            'is_active' => ((int) ($user['aktif'] ?? 1) === 1) ? 1 : 0,
            'almutqon_user_id' => (int) ($user['id'] ?? 0),
            'legacy_nip' => (string) ($user['id_pengajar'] ?? ''),
        ], null, 'staf');
        if ($res['ok'] && is_array($res['data']) && isset($res['data']['id'])) {
            $stmt = $pdo->prepare('UPDATE users SET verif_staff_id = ? WHERE id = ?');
            $stmt->execute([(int) $res['data']['id'], (int) ($user['id'] ?? 0)]);
        }
        return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
    }
    if ($mode === 'toggle') {
        $res = verif_api('toggle', [
            'nip' => $nip,
            'is_active' => ((int) ($user['aktif'] ?? 1) === 1) ? 1 : 0,
            'almutqon_user_id' => (int) ($user['id'] ?? 0),
            'legacy_nip' => (string) ($user['id_pengajar'] ?? ''),
        ], null, 'staf');
        return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
    }
    if ($mode === 'lepas') {
        $res = verif_api('toggle', [
            'nip' => $nip,
            'is_active' => 0,
            'hapus_tautan' => 1,
            'almutqon_user_id' => (int) ($user['id'] ?? 0),
            'legacy_nip' => (string) ($user['id_pengajar'] ?? ''),
        ], null, 'staf');
        return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
    }
    return ['ok' => false, 'skipped' => true, 'error' => 'mode tak dikenal'];
}

// Sinkronkan email akun pengajar ke baris staff verifikasi, termasuk direktur.
function verif_sync_email(PDO $pdo, array $user): array
{
    $nip = trim((string) ($user['staff_id'] ?? $user['id_pengajar'] ?? ''));
    $email = trim((string) ($user['email'] ?? ''));
    if ($nip === '' || $email === '') {
        return ['ok' => false, 'skipped' => true, 'error' => 'identitas staf atau email kosong'];
    }
    $res = verif_api('update_email', [
        'nip' => $nip,
        'email' => $email,
        'almutqon_user_id' => (int) ($user['id'] ?? 0),
    ], null, 'staf');
    return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
}

// Sinkronkan nama, email, dan avatar pengajar ke dashboard verifikasi.
function verif_sync_profile(PDO $pdo, array $user, ?string $avatarPath = null): array
{
    $nip = trim((string) ($user['staff_id'] ?? $user['id_pengajar'] ?? ''));
    if ($nip === '') {
        return ['ok' => false, 'skipped' => true, 'error' => 'identitas staf kosong'];
    }
    $res = verif_api('update_profile', [
        'nip' => $nip,
        'nama_lengkap' => (string) ($user['name'] ?? ''),
        'email' => (string) ($user['email'] ?? ''),
        'almutqon_user_id' => (int) ($user['id'] ?? 0),
    ], $avatarPath, 'staf', 'avatar');
    return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
}

// Sinkronkan hash password pengajar tanpa mengirim password plaintext.
function verif_sync_password(PDO $pdo, array $user, string $passwordHash): array
{
    $nip = trim((string) ($user['staff_id'] ?? $user['id_pengajar'] ?? ''));
    if ($nip === '' || $passwordHash === '' || password_get_info($passwordHash)['algo'] === 0) {
        return ['ok' => false, 'skipped' => true, 'error' => 'identitas staf atau hash password tidak valid'];
    }
    $res = verif_api('update_password', [
        'nip' => $nip,
        'password_hash' => $passwordHash,
        'almutqon_user_id' => (int) ($user['id'] ?? 0),
    ], null, 'staf');
    return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
}
// Cabut dokumen verifikasi milik pendaftar (dipakai saat batal_lunas).
// Rujukan lokal (token/url) SENGAJA dipertahankan: struk tetap menaut ke halaman
// verifikasi yang jujur menampilkan status "dicabut".
// Return: ['ok'=>bool, 'skipped'=>bool, 'error'=>string]
function verif_revoke_doc(PDO $pdo, int $pendaftarId): array
{
    $stmt = $pdo->prepare('SELECT no_invoice FROM pendaftar WHERE id = ?');
    $stmt->execute([$pendaftarId]);
    $noInvoice = (string) ($stmt->fetchColumn() ?: '');
    if ($noInvoice === '') {
        return ['ok' => false, 'skipped' => true, 'error' => 'tanpa invoice'];
    }
    $res = verif_api('revoke', ['no_surat' => $noInvoice]);
    if (!$res['ok'] && !$res['skipped']) {
        VerifOutbox::enqueue($pdo, 'doc_revoke', $pendaftarId);
    }
    return ['ok' => $res['ok'], 'skipped' => $res['skipped'], 'error' => $res['error']];
}
