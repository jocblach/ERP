<?php
require_once __DIR__ . '/db.php';
init_db();

// helpers
function addOneMonth($dateStr) {
    $d = new DateTime($dateStr);
    $d->modify('+1 month');
    return $d->format('Y-m-d');
}

function daysLeft($endDate) {
    $today = new DateTime();
    $end = new DateTime($endDate . ' 23:59:59');
    $diff = $end->diff($today);
    $days = (int)ceil((($end->getTimestamp() - $today->getTimestamp()) / (60*60*24)));
    return $days;
}

// Routing simple por parámetro action
$action = $_REQUEST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $dni = trim($_POST['dni'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $visits = intval($_POST['visits'] ?? 0);
        $startDate = $_POST['startDate'] ?? date('Y-m-d');
        if (!$name || !$dni || !$phone || !$startDate) {
            header('Location: index.php?error=missing');
            exit;
        }
        $endDate = addOneMonth($startDate);
        addClient(['name'=>$name,'dni'=>$dni,'phone'=>$phone,'visits'=>$visits,'startDate'=>$startDate,'endDate'=>$endDate]);
        header('Location: index.php');
        exit;
    }
    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id) deleteClient($id);
        header('Location: index.php');
        exit;
    }
}

$clients = getClients();
// preparar array con daysLeft y status
foreach ($clients as &$c) {
    $c['daysLeft'] = daysLeft($c['endDate']);
    if ($c['daysLeft'] > 12) $c['status'] = 'green';
    else if ($c['daysLeft'] > 6) $c['status'] = 'yellow';
    else $c['status'] = 'red';
}
unset($c);

?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Simple ERP - PHP</title>
    <link rel="stylesheet" href="public/style.css">
</head>
<body>
<div class="container">
    <h1>Clientes</h1>
    <div style="margin-bottom:12px">
        <a href="index.php?action=export_csv" class="btn">Exportar CSV</a>
        <a href="export_pdf.php" class="btn">Exportar PDF (imprimible)</a>
    </div>

    <button id="openAdd" class="btn primary">Agregar cliente</button>

    <table class="table">
        <thead><tr><th>#</th><th>Nombre</th><th>DNI</th><th>Teléfono</th><th>Visitas</th><th>Inicio</th><th>Fin</th><th>Días</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($clients as $i => $c): ?>
            <tr>
                <td><?= ($i+1) ?></td>
                <td><?= htmlspecialchars($c['name']) ?></td>
                <td><?= htmlspecialchars($c['dni']) ?></td>
                <td><?= htmlspecialchars($c['phone']) ?></td>
                <td><?= htmlspecialchars($c['visits']) ?></td>
                <td><?= htmlspecialchars($c['startDate']) ?></td>
                <td><?= htmlspecialchars($c['endDate']) ?></td>
                <td><?= htmlspecialchars($c['daysLeft']) ?>
                    <span class="dot <?= $c['status'] ?>"></span>
                </td>
                <td>
                    <form method="post" action="index.php?action=delete" onsubmit="return confirm('Eliminar cliente?')" style="display:inline">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button class="btn danger">X</button>
                    </form>
                    <a class="btn" href="https://api.whatsapp.com/send?phone=<?= urlencode($c['phone']) ?>&text=<?= urlencode('Hola '.$c['name'].' tu membresía vence el '.$c['endDate']) ?>" target="_blank">Enviar WSP</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- modal simple -->
    <div id="modal" class="modal" style="display:none">
        <div class="modal-content">
            <h3>Agregar cliente</h3>
            <form method="post" action="index.php?action=add">
                <label>Nombre<br><input name="name" required></label><br>
                <label>DNI<br><input name="dni" required></label><br>
                <label>Teléfono<br><input name="phone" required></label><br>
                <label>Visitas<br><input name="visits" type="number" value="0"></label><br>
                <label>Inicio<br><input name="startDate" type="date" value="<?= date('Y-m-d') ?>"></label><br>
                <div style="margin-top:8px">
                    <button class="btn primary">Agregar</button>
                    <button type="button" id="closeModal" class="btn">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

</div>
<script src="public/app.js"></script>
<script>
document.getElementById('openAdd').addEventListener('click', ()=> document.getElementById('modal').style.display='block');
document.getElementById('closeModal').addEventListener('click', ()=> document.getElementById('modal').style.display='none');
</script>
</body>
</html>
