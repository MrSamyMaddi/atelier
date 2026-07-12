<?php
// public/employees/export.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { redirectTo('employees/list.php'); }

$stmt = $pdo->prepare('SELECT * FROM employees WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$employee = $stmt->fetch();
if (!$employee) { redirectTo('employees/list.php'); }

// Fetch assignments with intervention info
$sql = 'SELECT ia.*, i.id AS intervention_id, i.start_date, i.status, i.total AS intervention_total,
               COALESCE(cl.name, i.vehicle_client_name) AS client_name,
               COALESCE(v.plate, i.vehicle_plate) AS vehicle_label
        FROM intervention_assignments ia
        JOIN interventions i ON ia.intervention_id = i.id
        LEFT JOIN vehicles v ON i.vehicle_id = v.id
        LEFT JOIN clients cl ON v.client_id = cl.id
        WHERE ia.employee_id = ?
        ORDER BY i.start_date DESC, i.id DESC';
$aStmt = $pdo->prepare($sql);
$aStmt->execute([$id]);
$rows = $aStmt->fetchAll();

// Prepare CSV
$filename = 'employe_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $employee['name']) . '_assignments.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
// output BOM for Excel compatibility
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
// header
fputcsv($out, ['Intervention ID','Date','Client','Véhicule','Total intervention','Percent','Montant dû (DA)']);

$total_owed = 0.0;
foreach ($rows as $r) {
    $pct = (float)$r['percent'];
    $total = (float)($r['intervention_total'] ?? 0.0);
    $owed = ($pct/100.0) * $total;
    $total_owed += $owed;
    fputcsv($out, [
        $r['intervention_id'],
        $r['start_date'],
        $r['client_name'] ?? '',
        $r['vehicle_label'] ?? '',
        number_format($total, 2, '.', ''),
        number_format($pct, 2, '.', ''),
        number_format($owed, 2, '.', '')
    ]);
}
// summary row
fputcsv($out, []);
fputcsv($out, ['','','','','Total','','' . number_format($total_owed,2,'.','')]);
fclose($out);
exit;
?>