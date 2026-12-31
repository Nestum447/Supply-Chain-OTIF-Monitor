<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'subir_csv' && isset($_FILES['archivo_csv']) && $_FILES['archivo_csv']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['archivo_csv']['tmp_name'];
        $reemplazar = isset($_POST['reemplazar_datos']);

        if (($handle = fopen($tmpName, 'r')) !== false) {
            $primeraLinea = fgets($handle);
            $delimitador = (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) ? ';' : ',';
            rewind($handle);

            fgetcsv($handle, 1000, $delimitador);

            if ($reemplazar) {
                $pdo->exec("DELETE FROM despachos");
            }

            $stmt = $pdo->prepare("INSERT INTO despachos (orden_id, cliente, ruta, transportista, fecha_prometida, fecha_entrega, estado, completo, valor_carga) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $pdo->beginTransaction();

            while (($data = fgetcsv($handle, 1000, $delimitador)) !== false) {
                if (count($data) >= 7 && !empty(trim($data[0]))) {
                    $ordenId = trim($data[0]);
                    $cliente = trim($data[1]);
                    $ruta = trim($data[2]);
                    $transp = trim($data[3]);
                    $fProm = trim($data[4]);
                    $fEnt = trim($data[5]);
                    $estado = trim($data[6]);
                    $completo = isset($data[7]) ? (intval($data[7]) === 1 || strtolower(trim($data[7])) === 'si' ? 1 : 0) : 1;
                    $valor = isset($data[8]) ? floatval(str_replace(['$', ','], '', $data[8])) : 1500.00;

                    $stmt->execute([$ordenId, $cliente, $ruta, $transp, $fProm, $fEnt, $estado, $completo, $valor]);
                }
            }
            $pdo->commit();
            fclose($handle);
        }
    }

    if ($accion === 'agregar_manual') {
        $ordenId = trim($_POST['orden_id'] ?? '');
        $cliente = trim($_POST['cliente'] ?? '');
        $ruta = trim($_POST['ruta'] ?? '');
        $transp = trim($_POST['transportista'] ?? '');
        $fProm = trim($_POST['fecha_prometida'] ?? '');
        $fEnt = trim($_POST['fecha_entrega'] ?? '');
        $estado = trim($_POST['estado'] ?? 'En Preparación');
        $completo = intval($_POST['completo'] ?? 1);
        $valor = floatval($_POST['valor_carga'] ?? 0);

        if ($ordenId && $cliente && $transp && $fProm) {
            $stmt = $pdo->prepare("INSERT INTO despachos (orden_id, cliente, ruta, transportista, fecha_prometida, fecha_entrega, estado, completo, valor_carga) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$ordenId, $cliente, $ruta, $transp, $fProm, $fEnt, $estado, $completo, $valor]);
        }
    }

    if ($accion === 'eliminar_id') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM despachos WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    if ($accion === 'restaurar_ejemplo') {
        $pdo->exec("DELETE FROM despachos");
        @unlink(__DIR__ . '/torre_control_bi.sqlite');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['accion'] ?? '') === 'exportar_csv') {
    $rows = $pdo->query("SELECT * FROM despachos ORDER BY fecha_prometida DESC")->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=torre_control_bi_export.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Orden_ID', 'Cliente', 'Ruta', 'Transportista', 'Fecha_Prometida', 'Fecha_Entrega', 'Estado', 'Completo', 'Valor_Carga', 'Cumple_OTIF']);

    $hoy = date('Y-m-d');
    foreach ($rows as $r) {
        $ref = !empty($r['fecha_entrega']) ? $r['fecha_entrega'] : $hoy;
        $aTiempo = ($ref <= $r['fecha_prometida']);
        $otif = ($r['estado'] === 'Entregado' && $aTiempo && intval($r['completo']) === 1) ? 'SI' : 'NO';
        fputcsv($out, [
            $r['orden_id'],
            $r['cliente'],
            $r['ruta'],
            $r['transportista'],
            $r['fecha_prometida'],
            $r['fecha_entrega'] ?: 'Pendiente',
            $r['estado'],
            intval($r['completo']) === 1 ? 'SI' : 'NO',
            $r['valor_carga'],
            $otif
        ]);
    }
    fclose($out);
    exit;
}

header("Location: index.php");
exit;
