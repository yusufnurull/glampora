<?php
/**
 * API STATISTIK DASHBOARD — Penanggung jawab: BACKEND 1 (staff/admin)
 *
 * GET api/statistik.php?periode=bulanan|mingguan|harian
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$method = api_mulai(['GET']);
api_butuh_role(['ADMIN', 'STAFF']);

$periode_query = filter_input(INPUT_GET, 'periode', FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR);
$periode_default = $periode_query === null ? 'bulanan' : (is_string($periode_query) ? $periode_query : '');
$periode = input_teks('periode', $periode_default);
if (!in_array($periode, ['bulanan', 'mingguan', 'harian'], true)) {
    json_error('Periode statistik tidak valid.', 422, [
        'periode' => 'Pilih bulanan, mingguan, atau harian.',
    ]);
}

$status_aktif = ['CONFIRMED', 'CHECKED_IN', 'COMPLETED'];
$placeholder_status = implode(', ', array_fill(0, count($status_aktif), '?'));
$jumlah = fn(string $sql): int => (int) (db_satu($conn, $sql)['n'] ?? 0);

$ringkasan = [
    'booking_hari_ini' => $jumlah(
        "SELECT COUNT(*) AS n FROM bookings
         WHERE check_in = CURDATE() AND status IN ('CONFIRMED', 'CHECKED_IN')"
    ),
    'tamu_menginap' => $jumlah(
        "SELECT COALESCE(SUM(jumlah_unit), 0) AS n FROM bookings
         WHERE check_in <= CURDATE() AND check_out > CURDATE()
           AND status IN ('CONFIRMED', 'CHECKED_IN')"
    ),
    'pembatalan_menunggu' => $jumlah(
        "SELECT COUNT(*) AS n FROM cancellations WHERE status = 'PENDING'"
    ),
    'pendapatan_bulan_ini' => $jumlah(
        "SELECT
            (SELECT COALESCE(SUM(jumlah), 0) FROM payments
             WHERE status IN ('PAID', 'REFUNDED')
               AND DATE_FORMAT(paid_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m'))
          - (SELECT COALESCE(SUM(jumlah_refund), 0) FROM cancellations
             WHERE status = 'APPROVED'
               AND DATE_FORMAT(diproses_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')) AS n"
    ),
    'pendapatan_total' => $jumlah(
        "SELECT
            (SELECT COALESCE(SUM(jumlah), 0) FROM payments WHERE status IN ('PAID', 'REFUNDED'))
          - (SELECT COALESCE(SUM(jumlah_refund), 0) FROM cancellations WHERE status = 'APPROVED') AS n"
    ),
];

$bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

switch ($periode) {
    case 'harian':
        $format_sql = '%Y-%m-%d';
        $kunci = [];
        for ($i = 13; $i >= 0; $i--) {
            $tanggal = strtotime("-$i day");
            $kunci[date('Y-m-d', $tanggal)] = date('j', $tanggal) . ' ' . $bulan[(int) date('n', $tanggal)];
        }
        $mulai = date('Y-m-d', strtotime('-13 day'));
        break;

    case 'mingguan':
        $format_sql = '%x-W%v';
        $kunci = [];
        for ($i = 7; $i >= 0; $i--) {
            $senin = strtotime("monday this week -$i week");
            $kunci[date('o-\WW', $senin)] = date('j', $senin) . ' ' . $bulan[(int) date('n', $senin)];
        }
        $mulai = date('Y-m-d', strtotime('monday this week -7 week'));
        break;

    default:
        $periode = 'bulanan';
        $format_sql = '%Y-%m';
        $kunci = [];
        for ($i = 5; $i >= 0; $i--) {
            $tanggal = strtotime(date('Y-m-01') . " -$i month");
            $kunci[date('Y-m', $tanggal)] = $bulan[(int) date('n', $tanggal)] . ' ' . date('Y', $tanggal);
        }
        $mulai = date('Y-m-01', strtotime(date('Y-m-01') . ' -5 month'));
}

$penyewaan = db_semua(
    $conn,
    "SELECT DATE_FORMAT(check_in, ?) AS k, COUNT(*) AS n
     FROM bookings
     WHERE check_in >= ? AND check_in <= CURDATE() + INTERVAL 1 YEAR
       AND status IN ($placeholder_status)
     GROUP BY k",
    str_repeat('s', 2 + count($status_aktif)),
    array_merge([$format_sql, $mulai], $status_aktif)
);
$pembatalan = db_semua(
    $conn,
    "SELECT DATE_FORMAT(created_at, ?) AS k, COUNT(*) AS n
     FROM cancellations
     WHERE created_at >= ?
     GROUP BY k",
    'ss',
    [$format_sql, $mulai]
);

$peta_penyewaan = array_column($penyewaan, 'n', 'k');
$peta_pembatalan = array_column($pembatalan, 'n', 'k');
$grafik = ['periode' => $periode, 'label' => [], 'penyewaan' => [], 'pembatalan' => []];
foreach ($kunci as $kunci_tanggal => $label) {
    $grafik['label'][] = $label;
    $grafik['penyewaan'][] = (int) ($peta_penyewaan[$kunci_tanggal] ?? 0);
    $grafik['pembatalan'][] = (int) ($peta_pembatalan[$kunci_tanggal] ?? 0);
}

$awal = date('Y-m-d', strtotime('-29 day'));
$akhir = date('Y-m-d', strtotime('+1 day'));
$jumlah_hari = 30;
$okupansi = [];

foreach (db_semua(
    $conn,
    'SELECT id, nama, total_stok FROM room_types WHERE is_active = 1 ORDER BY nama'
) as $kamar) {
    $booking = db_semua(
        $conn,
        "SELECT check_in, check_out, jumlah_unit FROM bookings
         WHERE room_type_id = ? AND status IN ($placeholder_status)
           AND check_in < ? AND check_out > ?",
        'iss' . str_repeat('s', count($status_aktif)),
        array_merge([$kamar['id']], $status_aktif, [$akhir, $awal])
    );

    $malam_terpakai = 0;
    foreach ($booking as $baris) {
        $mulai_irisan = max(strtotime($baris['check_in']), strtotime($awal));
        $akhir_irisan = min(strtotime($baris['check_out']), strtotime($akhir));
        $malam = (int) round(($akhir_irisan - $mulai_irisan) / 86400);
        $malam_terpakai += $malam * (int) $baris['jumlah_unit'];
    }

    $kapasitas_malam = (int) $kamar['total_stok'] * $jumlah_hari;
    $okupansi[] = [
        'kamar' => $kamar['nama'],
        'malam_terpakai' => $malam_terpakai,
        'kapasitas_malam' => $kapasitas_malam,
        'persen' => $kapasitas_malam ? round($malam_terpakai / $kapasitas_malam * 100, 1) : 0,
    ];
}

json_ok([
    'ringkasan' => $ringkasan,
    'grafik' => $grafik,
    'okupansi' => $okupansi,
]);
