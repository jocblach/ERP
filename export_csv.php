<?php
require_once __DIR__ . '/db.php';
init_db();
$clients = getClients();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="clientes_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['ID','Nombre','DNI','Teléfono','Visitas','Inicio','Fin','CreadoEn']);
foreach ($clients as $i => $c) {
    fputcsv($out, [ $i+1, $c['name'], $c['dni'], $c['phone'], $c['visits'], $c['startDate'], $c['endDate'], $c['createdAt'] ?? '' ]);
}
fclose($out);
exit;
