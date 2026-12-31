<?php
$dbFile = __DIR__ . '/torre_control_bi.sqlite';
$esNueva = !file_exists($dbFile);

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE TABLE IF NOT EXISTS despachos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        orden_id TEXT NOT NULL,
        cliente TEXT NOT NULL,
        ruta TEXT NOT NULL,
        transportista TEXT NOT NULL,
        fecha_prometida TEXT NOT NULL,
        fecha_entrega TEXT NOT NULL,
        estado TEXT NOT NULL,
        completo INTEGER NOT NULL,
        valor_carga REAL NOT NULL DEFAULT 0
    )");

    if ($esNueva) {
        $datosEjemplo = [
            ['ORD-1001', 'Grupo Industrial Alfa', 'Norte', 'TransCargo Express', '2026-12-24', '2026-12-24', 'Entregado', 1, 4850.00],
            ['ORD-1002', 'Distribuidora Pacífico', 'Occidente', 'Logística del Sur', '2026-12-25', '2026-12-26', 'Entregado', 1, 3200.00],
            ['ORD-1003', 'Comercializadora Centro', 'Oriente', 'TransCargo Express', '2026-12-26', '2026-12-26', 'Entregado', 0, 2750.00],
            ['ORD-1004', 'Almacenes Modernos S.A.', 'Central', 'Rápidos Logísticos', '2026-12-27', '', 'Retrasado', 1, 5100.00],
            ['ORD-1005', 'Constructora del Valle', 'Norte', 'Logística del Sur', '2026-12-30', '', 'En Tránsito', 1, 6400.00],
            ['ORD-1006', 'Supermercados Unidos', 'Occidente', 'TransCargo Express', '2026-12-31', '', 'En Tránsito', 1, 3950.00],
            ['ORD-1007', 'Ferretería Global', 'Oriente', 'Rápidos Logísticos', '2026-12-25', '', 'Retrasado', 1, 1890.00],
            ['ORD-1008', 'Industrias Textiles S.A.', 'Central', 'TransCargo Express', '2027-01-02', '', 'En Preparación', 1, 4120.00],
            ['ORD-1009', 'Agroservicios del Litoral', 'Sur', 'Logística del Sur', '2026-12-28', '2026-12-28', 'Entregado', 1, 2980.00],
            ['ORD-1010', 'Corporación Química', 'Norte', 'Rápidos Logísticos', '2026-12-29', '2026-12-30', 'Entregado', 1, 5600.00]
        ];

        $stmt = $pdo->prepare("INSERT INTO despachos (orden_id, cliente, ruta, transportista, fecha_prometida, fecha_entrega, estado, completo, valor_carga) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($datosEjemplo as $fila) {
            $stmt->execute($fila);
        }
    }
} catch (PDOException $e) {
    die("Error de conexión SQLite: " . $e->getMessage());
}
