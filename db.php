<?php
$dbFile = __DIR__ . '/torre_control.sqlite';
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
        completo INTEGER NOT NULL
    )");

    if ($esNueva) {
        $datosEjemplo = [
            ['ORD-1001', 'Grupo Industrial Alfa', 'Ruta Norte - San Salvador', 'TransCargo Express', '2026-12-26', '2026-12-26', 'Entregado', 1],
            ['ORD-1002', 'Distribuidora Pacífico', 'Ruta Occidente - Sonsonate', 'Logística del Sur', '2026-12-27', '2026-12-28', 'Entregado', 1],
            ['ORD-1003', 'Comercializadora Centro', 'Ruta Oriente - San Miguel', 'TransCargo Express', '2026-12-28', '2026-12-28', 'Entregado', 0],
            ['ORD-1004', 'Almacenes Modernos S.A.', 'Ruta Central - Santa Tecla', 'Rápidos Logísticos', '2026-12-29', '', 'Retrasado', 1],
            ['ORD-1005', 'Constructora del Valle', 'Ruta Norte - Chalatenango', 'Logística del Sur', '2026-12-30', '', 'En Tránsito', 1],
            ['ORD-1006', 'Supermercados Unidos', 'Ruta Occidente - Santa Ana', 'TransCargo Express', '2026-12-31', '', 'En Tránsito', 1],
            ['ORD-1007', 'Ferretería Global', 'Ruta Oriente - Usulután', 'Rápidos Logísticos', '2026-12-25', '', 'Retrasado', 1],
            ['ORD-1008', 'Industrias Textiles S.A.', 'Ruta Central - Soyapango', 'TransCargo Express', '2027-01-02', '', 'En Preparación', 1],
            ['ORD-1009', 'Agroservicios del Litoral', 'Ruta Sur - La Libertad', 'Logística del Sur', '2026-12-29', '2026-12-29', 'Entregado', 1],
            ['ORD-1010', 'Corporación Química', 'Ruta Norte - Apopa', 'Rápidos Logísticos', '2026-12-28', '2026-12-30', 'Entregado', 1]
        ];

        $stmt = $pdo->prepare("INSERT INTO despachos (orden_id, cliente, ruta, transportista, fecha_prometida, fecha_entrega, estado, completo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($datosEjemplo as $fila) {
            $stmt->execute($fila);
        }
    }
} catch (PDOException $e) {
    die("Error de conexión SQLite: " . $e->getMessage());
}
