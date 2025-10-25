<?php
// Genera una página imprimible que el usuario puede guardar como PDF desde el navegador
require_once __DIR__ . '/db.php';
init_db();
$clients = getClients();
foreach ($clients as &$c) {
    $end = new DateTime($c['endDate']);
    $today = new DateTime();
    $c['daysLeft'] = (int)ceil(($end->getTimestamp() - $today->getTimestamp()) / (60*60*24));
    if ($c['daysLeft'] > 12) $c['status']='green';
    else if ($c['daysLeft'] > 6) $c['status']='yellow';
    else $c['status']='red';
}
unset($c);
$now = new DateTime();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reporte imprimible - Clientes</title>
  <link rel="stylesheet" href="public/style.css">
  <style>
    @media print { .no-print{ display:none } }
    .report-header{ display:flex; justify-content:space-between; align-items:center }
    .legend { margin:8px 0 }
    .dot.inline{ display:inline-block; width:12px; height:12px; border-radius:50%; margin-right:6px; vertical-align:middle }
  </style>
</head>
<body>
  <div class="container">
    <div class="report-header">
      <h2>Reporte de Clientes - Tablero</h2>
      <div>Fecha: <?= $now->format('d/m/Y H:i') ?></div>
    </div>
    <div class="legend">
      <span class="dot inline" style="background:#28a745"></span> >12 días
      <span style="margin-left:12px" class="dot inline" style="background:#ffc107"></span> 7-12 días
      <span style="margin-left:12px" class="dot inline" style="background:#dc3545"></span> ≤6 días
    </div>

    <table class="table">
      <thead><tr><th>#</th><th>Nombre</th><th>DNI</th><th>Tel</th><th>Inicio</th><th>Fin</th><th>Días</th></tr></thead>
      <tbody>
      <?php foreach ($clients as $i => $c): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= htmlspecialchars($c['name']) ?></td>
          <td><?= htmlspecialchars($c['dni']) ?></td>
          <td><?= htmlspecialchars($c['phone']) ?></td>
          <td><?= htmlspecialchars($c['startDate']) ?></td>
          <td><?= htmlspecialchars($c['endDate']) ?></td>
          <td><?= $c['daysLeft'] ?> <span class="dot <?= $c['status'] ?>"></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <div style="margin-top:12px" class="no-print">
      <button onclick="window.print()" class="btn">Imprimir / Guardar como PDF</button>
      <a href="index.php" class="btn">Volver</a>
    </div>
  </div>
</body>
</html>
