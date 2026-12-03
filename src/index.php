<?php
$host = getenv('DB_HOST');
$db   = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');

echo "<h1>Reto 2 DAW - Docker en OpenNebula</h1>";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color:green'>Conexion a MySQL correcta</p>";

    $pdo->exec("CREATE TABLE IF NOT EXISTS visitas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("INSERT INTO visitas () VALUES ()");
    $total = $pdo->query("SELECT COUNT(*) FROM visitas")->fetchColumn();
    echo "<p>Visitas registradas en la base de datos: <strong>$total</strong></p>";
} catch (PDOException $e) {
    echo "<p style='color:red'>Error de conexion: " . htmlspecialchars($e->getMessage()) . "</p>";
}