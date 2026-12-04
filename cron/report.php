<?php
/**
 * SENTRA SAGARA KLIMA — Laporan mingguan otomatis (Fase 8 — step 82).
 * Penjualan 7 hari, produk terlaris, stok kritis, pesanan belum diproses
 * → email (notify_email) + WA gateway + arsip data/reports/ (retensi 12).
 *
 * Menjalankan:
 *   CLI (cPanel cron):  30 7 * * 1  php /home/USER/public_html/cron/report.php
 *   HTTP:               https://domainmu.com/cron/report.php?token=<Pengaturan → backup_token>
 */
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$cli = PHP_SAPI === 'cli';
if (!$cli) {
    $tok = setting('backup_token');
    if ($tok === '' || !hash_equals($tok, (string)($_GET['token'] ?? ''))) {
        http_response_code(403);
        exit('Forbidden');
    }
}

$pdo = db();
$since = date('Y-m-d', strtotime('-7 days'));
$week = date('o-\WW');

$orders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE created_at >= '$since'")->fetchColumn();
$rev = (int)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE created_at >= '$since' AND status != 'batal'")->fetchColumn();
$byStatus = $pdo->query("SELECT status, COUNT(*) AS n FROM orders WHERE created_at >= '$since' GROUP BY status ORDER BY n DESC")->fetchAll(PDO::FETCH_ASSOC);
$top = $pdo->query("SELECT i.name, SUM(i.qty) AS q, SUM(i.qty * i.price) AS v FROM order_items i JOIN orders o ON o.id = i.order_id
    WHERE o.created_at >= '$since' GROUP BY i.name ORDER BY q DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$crit = $pdo->query('SELECT name, stock FROM products WHERE stock IS NOT NULL AND stock <= CASE WHEN reorder_point IS NOT NULL AND reorder_point > 0 THEN reorder_point ELSE 5 END
    AND published = 1 ORDER BY stock ASC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
$newOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'baru'")->fetchColumn();

$report = "📊 LAPORAN MINGGUAN — " . setting('site_name') . "\nPeriode: $since s/d hari ini ($week)\n\n";
$report .= "PESANAN: $orders baru · revenue " . money($rev) . " · belum diproses: $newOrders\n";
foreach ($byStatus as $s) $report .= "  - {$s['status']}: {$s['n']}\n";
$report .= "\n🏆 PRODUK TERLARIS (7 hari):\n";
if ($top) foreach ($top as $t) $report .= sprintf("  - %s — %d terjual (%s)\n", $t['name'], (int)$t['q'], money((int)$t['v']));
else $report .= "  - (belum ada penjualan minggu ini)\n";
$report .= "\n⚠️ STOK KRITIS:\n";
if ($crit) foreach ($crit as $c) $report .= "  - {$c['name']} — sisa {$c['stock']}\n";
else $report .= "  - aman, tidak ada di bawah reorder point\n";

/* Arsip (retensi 12 minggu) */
$dir = SSK_ROOT . '/data/reports';
if (!is_dir($dir)) mkdir($dir, 0775, true);
file_put_contents("$dir/weekly-$week.txt", $report);
$files = glob("$dir/weekly-*.txt");
sort($files);
while (count($files) > 12) @unlink(array_shift($files));

/* Kirim: email + WA gateway */
$sent = [];
if (setting('notify_email')) $sent[] = send_mail(setting('notify_email'), '[Laporan mingguan] ' . setting('site_name') . " — $week", $report) ? 'email' : 'email GAGAL';
if (setting('wa_gateway_url') && setting('wa_number')) {
    $wa = "📊 Laporan mingguan $week\n" . "Pesanan: $orders · Revenue: " . money($rev) . " · Belum diproses: $newOrders\n";
    foreach (array_slice($top, 0, 3) as $t) $wa .= "🏆 {$t['name']} ({$t['q']})\n";
    if ($crit) $wa .= "⚠️ Stok kritis: " . count($crit) . " produk — cek admin!";
    $sent[] = wa_gateway_send(setting('wa_number'), $wa) ? 'WA' : 'WA GAGAL';
}
audit_log('report', 'site', null, "mingguan $week — kirim: " . implode(',', $sent ?: ['tidak ada channel']));
echo ($cli ? '' : '<pre>') . e($report) . "\nTerkirim: " . implode(', ', $sent ?: ['tidak ada channel diatur (isi notify_email / WA gateway)']) . ($cli ? PHP_EOL : '</pre>');
