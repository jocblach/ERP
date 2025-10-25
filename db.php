<?php
require_once __DIR__ . '/config.php';

function getPDO() {
    if (DB_TYPE === 'mysql') {
        $dsn = 'mysql:host=' . MYSQL_HOST . ';dbname=' . MYSQL_DATABASE . ';charset=utf8mb4';
        $pdo = new PDO($dsn, MYSQL_USER, MYSQL_PASSWORD, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    }

    // sqlite
    $file = SQLITE_FILE;
    // crear archivo si no existe
    if (!file_exists($file)) {
        touch($file);
    }
    $dsn = 'sqlite:' . $file;
    $pdo = new PDO($dsn, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function init_db() {
    $pdo = getPDO();
    $sql = "CREATE TABLE IF NOT EXISTS clients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        dni TEXT NOT NULL,
        phone TEXT NOT NULL,
        visits INTEGER DEFAULT 0,
        startDate TEXT NOT NULL,
        endDate TEXT NOT NULL,
        createdAt TEXT DEFAULT (datetime('now','localtime'))
    );";
    // Si es MySQL, ajustar tipo de id
    if (DB_TYPE === 'mysql') {
        $sql = "CREATE TABLE IF NOT EXISTS clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            dni VARCHAR(100) NOT NULL,
            phone VARCHAR(100) NOT NULL,
            visits INT DEFAULT 0,
            startDate DATE NOT NULL,
            endDate DATE NOT NULL,
            createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) CHARACTER SET utf8mb4";
    }
    $pdo->exec($sql);
}

function addClient($data) {
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO clients (name,dni,phone,visits,startDate,endDate) VALUES (:name,:dni,:phone,:visits,:startDate,:endDate)');
    $stmt->execute([
        ':name' => $data['name'],
        ':dni' => $data['dni'],
        ':phone' => $data['phone'],
        ':visits' => intval($data['visits'] ?? 0),
        ':startDate' => $data['startDate'],
        ':endDate' => $data['endDate']
    ]);
    return $pdo->lastInsertId();
}

function getClients() {
    $pdo = getPDO();
    $stmt = $pdo->query('SELECT * FROM clients ORDER BY id ASC');
    return $stmt->fetchAll();
}

function getClientById($id) {
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

function deleteClient($id) {
    $pdo = getPDO();
    $stmt = $pdo->prepare('DELETE FROM clients WHERE id = :id');
    return $stmt->execute([':id' => $id]);
}

function getExpiringClients($days = 3) {
    $pdo = getPDO();
    // calcular fecha límite
    $limit = (new DateTime())->modify("+{$days} days")->format('Y-m-d');
    $today = (new DateTime())->format('Y-m-d');
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE endDate BETWEEN :today AND :limit');
    $stmt->execute([':today' => $today, ':limit' => $limit]);
    return $stmt->fetchAll();
}

?>
