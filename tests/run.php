<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

putenv('APP_ENV=testing');
date_default_timezone_set('Asia/Jakarta');

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/service.php';

function check(bool $ok, string $name): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL: $name\n");
        exit(1);
    }

    echo "PASS: $name\n";
}

check(
    q('SELECT DATABASE()')->fetchColumn() === 'db_pengaduan_masyarakat_test',
    'Database pengujian terisolasi'
);

$valid = [
    'nama_pelapor' => 'Pelapor Uji',
    'nik' => '',
    'nomor_telepon' => '081234567890',
    'email' => '',
    'kategori_id' => '1',
    'judul' => 'Data dummy pengujian lampu jalan',
    'isi_pengaduan' => 'Data dummy: lampu jalan tidak menyala dan perlu pemeriksaan petugas.',
    'lokasi_kejadian' => 'Jalan Pengujian',
    'tanggal_kejadian' => date('Y-m-d')
];

check(
    complaint_errors($valid) === [],
    'Identitas opsional diterima'
);

$invalidInputs = [
    'nama_pelapor' => '',
    'judul' => '',
    'isi_pengaduan' => '',
    'nomor_telepon' => 'abc',
    'email' => 'bukan-email',
    'nik' => '123',
    'tanggal_kejadian' => '2099-01-01'
];

foreach ($invalidInputs as $k => $v) {
    $invalid = $valid;
    $invalid[$k] = $v;

    check(
        complaint_errors($invalid) !== [],
        "Menolak input invalid $k"
    );
}

$ticket = submit_complaint($valid);
$r = report_by_ticket($ticket);

check(
    $r !== null,
    'Pengaduan baru tersimpan dan dibaca dari database'
);

$id = (int) $r['id'];

check(
    list_reports(['q' => $ticket])['count'] === 1,
    'Pencarian tiket menemukan satu laporan'
);
check(
    list_reports([
        'q' => $ticket,
        'kategori' => '1'
    ])['count'] === 1,
    'Filter kategori menemukan laporan yang sesuai'
);

check(
    list_reports([
        'q' => $ticket,
        'status' => 'Menunggu'
    ])['count'] === 1,
    'Filter status menemukan laporan yang sesuai'
);

$paginationTest = list_reports([
    'q' => $ticket,
    'halaman' => 999
]);

check(
    $paginationTest['page'] === 1 &&
    $paginationTest['pages'] === 1,
    'Pagination membatasi nomor halaman melebihi jumlah halaman'
);

$public = public_report($r);

check(
    !isset(
        $public['nama_pelapor'],
        $public['nomor_telepon'],
        $public['email'],
        $public['nik'],
        $public['lampiran']
    ),
    'Proyeksi detail publik menghapus identitas'
);

update_status($id, 1, 'Diproses', 'Petugas memeriksa lokasi.', true);

check(
    report_by_ticket($ticket)['status'] === 'Diproses',
    'Menunggu menjadi Diproses tersimpan'
);

update_status($id, 1, 'Selesai', 'Petugas sudah memperbaiki lampu.', true);

check(
    report_by_ticket($ticket)['status'] === 'Selesai',
    'Diproses menjadi Selesai tersimpan'
);

try {
    update_status($id, 1, 'Menunggu', '', true);
    check(false, 'Koreksi tanpa alasan harus ditolak');
} catch (InvalidArgumentException $e) {
    check(
        report_by_ticket($ticket)['status'] === 'Selesai',
        'Koreksi Selesai ke Menunggu tanpa alasan ditolak'
    );
}

update_status(
    $id,
    1,
    'Menunggu',
    'Koreksi: ditemukan lampu tambahan rusak.',
    true
);

check(
    report_by_ticket($ticket)['status'] === 'Menunggu',
    'Koreksi dengan alasan tersimpan'
);

check(
    (int) q(
        'SELECT COUNT(*) FROM riwayat_status WHERE pengaduan_id=?',
        [$id]
    )->fetchColumn() === 4,
    'Empat riwayat tidak hilang setelah koreksi'
);

update_status(
    $id,
    1,
    'Diproses',
    'Catatan internal rahasia pengujian.',
    false
);

check(
    (int) q(
        'SELECT COUNT(*) FROM tindak_lanjut
         WHERE pengaduan_id=?
         AND tampil_ke_pelapor=1
         AND catatan=?',
        [$id, 'Catatan internal rahasia pengujian.']
    )->fetchColumn() === 0,
    'Catatan internal tidak masuk tindak lanjut publik'
);

check(
    !str_contains(
        (string) q(
            'SELECT alasan_perubahan
             FROM riwayat_status
             WHERE pengaduan_id=?
             ORDER BY id DESC LIMIT 1',
            [$id]
        )->fetchColumn(),
        'rahasia'
    ),
    'Catatan internal tidak masuk riwayat publik'
);

try {
    update_status($id, 999999, 'Selesai', 'Akses admin palsu.', true);
    check(false, 'Akun tidak sah harus ditolak');
} catch (InvalidArgumentException $e) {
    check(true, 'Admin tidak sah ditolak sebelum perubahan');
}

check(
    validate_transition('Menunggu', 'Selesai', 'Catatan penyelesaian') !== null,
    'Tidak boleh langsung Menunggu ke Selesai'
);

check(
    validate_transition('Selesai', 'Menunggu', '') !== null,
    'Alasan koreksi wajib'
);

check(
    password_verify(
        'DemoPengaduan!2026',
        (string) q('SELECT password FROM users WHERE id=1')->fetchColumn()
    ),
    'Password demo di-hash PHP'
);

q('DELETE FROM tindak_lanjut WHERE pengaduan_id=?', [$id]);
q('DELETE FROM riwayat_status WHERE pengaduan_id=?', [$id]);
q('DELETE FROM pengaduan WHERE id=?', [$id]);

echo "\nSemua pengujian berhasil. Data pengujian dibersihkan dari database testing.\n";
