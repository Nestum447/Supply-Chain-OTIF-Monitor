<?php
require 'db.php';

$hoy = date('Y-m-d');
$rutasDisponibles = $pdo->query("SELECT DISTINCT ruta FROM despachos ORDER BY ruta ASC")->fetchAll(PDO::FETCH_COLUMN);
$rutaFiltro = $_GET['ruta'] ?? 'Todas';

if ($rutaFiltro !== 'Todas') {
    $stmt = $pdo->prepare("SELECT * FROM despachos WHERE ruta = ? ORDER BY fecha_prometida DESC, id DESC");
    $stmt->execute([$rutaFiltro]);
    $despachosRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $despachosRaw = $pdo->query("SELECT * FROM despachos ORDER BY fecha_prometida DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

$totalOrdenes = count($despachosRaw);
$valorTotalCarga = 0;
$evaluadosOtif = 0;
$cumplidosOtif = 0;
$countRetrasados = 0;

$porEstado = ['Entregado' => 0, 'En Tránsito' => 0, 'En Preparación' => 0, 'Retrasado' => 0];
$porFecha = [];
$porTransportista = [];

foreach ($despachosRaw as &$d) {
    $fProm = $d['fecha_prometida'];
    $fEnt = $d['fecha_entrega'];
    $estado = $d['estado'];
    $completo = intval($d['completo']) === 1;
    $valor = floatval($d['valor_carga']);
    $valorTotalCarga += $valor;

    $dtProm = new DateTime($fProm);
    $dtComp = !empty($fEnt) ? new DateTime($fEnt) : new DateTime($hoy);
    $diff = (int)$dtProm->diff($dtComp)->format('%r%a');

    if ($estado === 'Entregado') {
        $evaluadosOtif++;
        $esOtif = ($diff <= 0 && $completo);
        if ($esOtif) $cumplidosOtif++;
    } else {
        if ($diff > 0 || $estado === 'Retrasado') {
            $estado = 'Retrasado';
            $d['estado'] = 'Retrasado';
            $countRetrasados++;
            $evaluadosOtif++;
            $esOtif = false;
        } else {
            $esOtif = null;
        }
    }

    if (!isset($porEstado[$estado])) $porEstado[$estado] = 0;
    $porEstado[$estado]++;

    if (!isset($porFecha[$fProm])) $porFecha[$fProm] = 0;
    $porFecha[$fProm] += $valor;

    $tr = $d['transportista'];
    if (!isset($porTransportista[$tr])) {
        $porTransportista[$tr] = ['ordenes' => 0, 'valor' => 0, 'otif_ok' => 0, 'evaluados' => 0];
    }
    $porTransportista[$tr]['ordenes']++;
    $porTransportista[$tr]['valor'] += $valor;
    if ($esOtif !== null) {
        $porTransportista[$tr]['evaluados']++;
        if ($esOtif) $porTransportista[$tr]['otif_ok']++;
    }

    $d['es_otif'] = $esOtif;
    $d['dias_desviacion'] = $diff;
}
unset($d);

$otifGlobal = $evaluadosOtif > 0 ? ($cumplidosOtif / $evaluadosOtif) * 100 : 100;
$ticketCargaPromedio = $totalOrdenes > 0 ? ($valorTotalCarga / $totalOrdenes) : 0;

// Ordenar evolución por fecha ascendente
ksort($porFecha);
$labelsFecha = json_encode(array_keys($porFecha));
$dataFecha = json_encode(array_values($porFecha));

// Datos Donut por Estado
$labelsEstado = json_encode(array_keys($porEstado));
$dataEstado = json_encode(array_values($porEstado));

// Top 5 Despachos por Valor de Carga
$topDespachos = $despachosRaw;
usort($topDespachos, fn($a, $b) => $b['valor_carga'] <=> $a['valor_carga']);
$topDespachos = array_slice($topDespachos, 0, 5);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Torre de Control Logístico | Executive BI Analytics</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-body: #090d16;
            --bg-card: #111827;
            --bg-input: #0b101b;
            --border-card: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --primary: #3b82f6;
            --primary-hover: #2563eb;
            --cyan: #06b6d4;
            --emerald: #10b981;
            --amber: #f59e0b;
            --rose: #f43f5e;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: radial-gradient(circle at top right, #111c33 0%, var(--bg-body) 45%);
            color: var(--text-main);
            margin: 0;
            padding: 24px;
            min-height: 100vh;
        }
        .container { max-width: 1340px; margin: 0 auto; }

        /* Top Bar estilo Executive BI */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }
        .brand h1 {
            margin: 0;
            font-size: 1.65rem;
            font-weight: 800;
            background: linear-gradient(90deg, #f8fafc, #38bdf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .brand p { margin: 4px 0 0 0; color: var(--text-muted); font-size: 0.9rem; }

        .actions-bar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn {
            padding: 9px 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid var(--border-card);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
        }
        .btn-primary { background: var(--primary); color: #fff; border-color: var(--primary); }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-dark { background: var(--bg-card); color: var(--text-main); }
        .btn-dark:hover { border-color: #475569; background: #1e293b; }

        /* Filter Pills por Ruta */
        .filter-pills {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border-card);
        }
        .pill {
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--text-muted);
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            transition: all 0.15s ease;
        }
        .pill:hover { color: #fff; border-color: #475569; }
        .pill.active {
            background: rgba(59, 130, 246, 0.18);
            color: #60a5fa;
            border-color: var(--primary);
        }

        /* Panel colapsable Cargar CSV */
        .csv-drawer {
            background: var(--bg-card);
            border: 1px solid #2563eb66;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 22px;
            display: none;
        }
        .csv-drawer.open { display: block; }
        .csv-grid { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; margin-top: 10px; }

        /* 4 KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }
        .kpi-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 14px;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        .kpi-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--cyan));
        }
        .kpi-label { font-size: 0.8rem; color: var(--text-muted); font-weight: 600; display: flex; justify-content: space-between; }
        .kpi-val { font-size: 1.85rem; font-weight: 800; margin: 10px 0 6px 0; letter-spacing: -0.02em; }
        .kpi-foot { font-size: 0.78rem; color: var(--text-muted); display: flex; align-items: center; gap: 6px; }
        .dot-live { width: 8px; height: 8px; border-radius: 50%; background: var(--emerald); display: inline-block; box-shadow: 0 0 8px var(--emerald); }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 1.65fr 1fr;
            gap: 18px;
            margin-bottom: 22px;
        }
        @media (max-width: 960px) { .charts-grid { grid-template-columns: 1fr; } }

        /* Bottom Grid: Top 5 + Registro Manual + Tabla */
        .bottom-grid {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 18px;
        }
        @media (max-width: 1024px) { .bottom-grid { grid-template-columns: 1fr; } }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 14px;
            padding: 20px;
        }
        .card-title {
            font-size: 0.98rem;
            font-weight: 700;
            margin: 0 0 16px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Top 5 list */
        .top-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-card);
            font-size: 0.86rem;
        }
        .top-item:last-child { border-bottom: none; }
        .top-rank {
            width: 22px; height: 22px;
            border-radius: 6px;
            background: #1e293b;
            color: #38bdf8;
            font-size: 0.75rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
        }

        /* Forms */
        input, select {
            width: 100%;
            padding: 9px 11px;
            background: var(--bg-input);
            border: 1px solid var(--border-card);
            border-radius: 8px;
            color: var(--text-main);
            font-size: 0.85rem;
            margin-bottom: 9px;
        }
        input:focus, select:focus { outline: none; border-color: var(--primary); }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

        /* Table */
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th, td { padding: 11px 10px; text-align: left; border-bottom: 1px solid var(--border-card); }
        th { color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; }
        tr:hover td { background: rgba(30, 41, 59, 0.4); }
        .badge { padding: 3px 9px; border-radius: 999px; font-size: 0.73rem; font-weight: 700; }
        .b-ok { background: rgba(16, 185, 129, 0.15); color: #34d399; }
        .b-run { background: rgba(6, 182, 212, 0.15); color: #22d3ee; }
        .b-warn { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
        .b-err { background: rgba(244, 63, 94, 0.18); color: #fb7185; }
        .btn-del {
            background: transparent;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 0.9rem;
            padding: 2px 6px;
            border-radius: 4px;
        }
        .btn-del:hover { color: var(--rose); background: rgba(244, 63, 94, 0.12); }
    </style>
</head>
<body>
<div class="container">
    <!-- Top Header -->
    <div class="topbar">
        <div class="brand">
            <h1>🛰️ Torre de Control Logístico & BI</h1>
            <p>Panel interactivo de trazabilidad de despachos, valor de carga y cumplimiento OTIF</p>
        </div>
        <div class="actions-bar">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('csvDrawer').classList.toggle('open')">
                ⬆ Cargar CSV
            </button>
            <a href="acciones.php?accion=exportar_csv" class="btn btn-dark">⬇ Exportar</a>
            <form action="acciones.php" method="POST" style="margin:0;">
                <input type="hidden" name="accion" value="restaurar_ejemplo">
                <button type="submit" class="btn btn-dark">↻ Demo</button>
            </form>
        </div>
    </div>

    <!-- Drawer Carga CSV -->
    <div id="csvDrawer" class="csv-drawer">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <strong>📂 Importar manifiesto de despachos desde CSV</strong>
            <a href="ejemplo_despachos.csv" download style="color:#38bdf8; font-size:0.82rem; text-decoration:none;">Descargar plantilla CSV</a>
        </div>
        <p style="font-size:0.8rem; color:var(--text-muted); margin:6px 0 10px 0;">
            Columnas: <code>Orden_ID, Cliente, Ruta, Transportista, Fecha_Prometida, Fecha_Entrega, Estado, Completo(1/0), Valor_Carga</code>. Soporta <code>,</code> o <code>;</code>.
        </p>
        <form action="acciones.php" method="POST" enctype="multipart/form-data" class="csv-grid">
            <input type="hidden" name="accion" value="subir_csv">
            <input type="file" name="archivo_csv" accept=".csv" required style="width:auto; margin:0; flex:1; min-width:220px;">
            <label style="display:flex; align-items:center; gap:6px; font-size:0.82rem; color:var(--text-muted); cursor:pointer;">
                <input type="checkbox" name="reemplazar_datos" checked style="width:auto; margin:0;">
                Reemplazar datos anteriores
            </label>
            <button type="submit" class="btn btn-primary">Procesar y Graficar</button>
        </form>
    </div>

    <!-- Filter Pills por Ruta -->
    <div class="filter-pills">
        <a href="?ruta=Todas" class="pill <?= $rutaFiltro === 'Todas' ? 'active' : '' ?>">Todas las rutas</a>
        <?php foreach ($rutasDisponibles as $rt): ?>
            <a href="?ruta=<?= urlencode($rt) ?>" class="pill <?= $rutaFiltro === $rt ? 'active' : '' ?>">
                Ruta <?= htmlspecialchars($rt) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- 4 KPIs -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Cumplimiento OTIF Global</div>
            <div class="kpi-val" style="color: <?= $otifGlobal >= 85 ? 'var(--emerald)' : 'var(--amber)' ?>;">
                <?= number_format($otifGlobal, 1) ?>%
            </div>
            <div class="kpi-foot"><span class="dot-live"></span> SQLite Live • <?= $cumplidosOtif ?>/<?= $evaluadosOtif ?> cerradas</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-label">Valor Carga Movilizada</div>
            <div class="kpi-val">$<?= number_format($valorTotalCarga, 2) ?></div>
            <div class="kpi-foot">Promedio $<?= number_format($ticketCargaPromedio, 2) ?> por despacho</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-label">Órdenes Activas</div>
            <div class="kpi-val"><?= $totalOrdenes ?></div>
            <div class="kpi-foot"><?= $porEstado['En Tránsito'] ?? 0 ?> en ruta • <?= $porEstado['Entregado'] ?? 0 ?> entregadas</div>
        </div>

        <div class="kpi-card">
            <div class="kpi-label">Alertas de Retraso</div>
            <div class="kpi-val" style="color: <?= $countRetrasados > 0 ? 'var(--rose)' : 'var(--emerald)' ?>;">
                <?= $countRetrasados ?>
            </div>
            <div class="kpi-foot">Despachos fuera de fecha prometida</div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-grid">
        <div class="card">
            <h3 class="card-title">Evolución de Carga Movilizada por Fecha ($)</h3>
            <canvas id="lineChart" height="125"></canvas>
        </div>
        <div class="card">
            <h3 class="card-title">Distribución por Estado Operativo</h3>
            <canvas id="donutChart" height="185"></canvas>
        </div>
    </div>

    <!-- Bottom Grid -->
    <div class="bottom-grid">
        <!-- Columna Izquierda: Top 5 + Registro Manual -->
        <div style="display:flex; flex-direction:column; gap:18px;">
            <div class="card">
                <h3 class="card-title">🏆 Top 5 Despachos por Valor</h3>
                <?php foreach ($topDespachos as $idx => $td): ?>
                    <div class="top-item">
                        <div>
                            <span class="top-rank"><?= $idx + 1 ?></span>
                            <strong><?= htmlspecialchars($td['orden_id']) ?></strong>
                            <div style="font-size:0.76rem; color:var(--text-muted); margin-left:30px;">
                                <?= htmlspecialchars($td['cliente']) ?> (<?= htmlspecialchars($td['ruta']) ?>)
                            </div>
                        </div>
                        <div style="font-weight:700; color:#38bdf8;">$<?= number_format($td['valor_carga'], 0) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card">
                <h3 class="card-title">➕ Agregar Despacho Manual</h3>
                <form action="acciones.php" method="POST">
                    <input type="hidden" name="accion" value="agregar_manual">
                    <div class="row-2">
                        <input type="text" name="orden_id" placeholder="Orden (ORD-1015)" required>
                        <input type="text" name="ruta" placeholder="Ruta (Norte)" required>
                    </div>
                    <input type="text" name="cliente" placeholder="Cliente" required>
                    <input type="text" name="transportista" placeholder="Transportista" required>
                    <div class="row-2">
                        <input type="date" name="fecha_prometida" value="<?= $hoy ?>" required title="Fecha Prometida">
                        <input type="number" step="0.01" name="valor_carga" placeholder="Valor ($)" required>
                    </div>
                    <div class="row-2">
                        <select name="estado">
                            <option value="En Preparación">En Preparación</option>
                            <option value="En Tránsito">En Tránsito</option>
                            <option value="Entregado">Entregado</option>
                            <option value="Retrasado">Retrasado</option>
                        </select>
                        <select name="completo">
                            <option value="1">Completo (In-Full)</option>
                            <option value="0">Parcial</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Agregar Orden</button>
                </form>
            </div>
        </div>

        <!-- Columna Derecha: Tabla Operativa -->
        <div class="card">
            <h3 class="card-title">
                <span>Bitácora Operativa de Despachos</span>
                <span style="font-size:0.78rem; color:var(--text-muted); font-weight:500;">Mostrando <?= count($despachosRaw) ?> registros</span>
            </h3>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Orden / Cliente</th>
                            <th>Ruta</th>
                            <th>Transportista</th>
                            <th>Fecha Prom.</th>
                            <th>Valor</th>
                            <th>Estado</th>
                            <th>OTIF</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($despachosRaw as $d): 
                            $bClass = match($d['estado']) {
                                'Entregado' => 'b-ok',
                                'En Tránsito' => 'b-run',
                                'Retrasado' => 'b-err',
                                default => 'b-warn'
                            };
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($d['orden_id']) ?></strong>
                                <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($d['cliente']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($d['ruta']) ?></td>
                            <td><?= htmlspecialchars($d['transportista']) ?></td>
                            <td><?= htmlspecialchars($d['fecha_prometida']) ?></td>
                            <td style="font-weight:600;">$<?= number_format($d['valor_carga'], 2) ?></td>
                            <td><span class="badge <?= $bClass ?>"><?= htmlspecialchars($d['estado']) ?></span></td>
                            <td>
                                <?php if ($d['es_otif'] === true): ?>
                                    <span style="color:var(--emerald); font-weight:700;">✔</span>
                                <?php elseif ($d['es_otif'] === false): ?>
                                    <span style="color:var(--rose); font-weight:700;">✘</span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">•</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form action="acciones.php" method="POST" style="margin:0;">
                                    <input type="hidden" name="accion" value="eliminar_id">
                                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                    <button type="submit" class="btn-del" title="Eliminar registro">✕</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Line Area Chart: Evolución por Fecha
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: <?= $labelsFecha ?>,
        datasets: [{
            label: 'Valor de Carga ($)',
            data: <?= $dataFecha ?>,
            borderColor: '#38bdf8',
            backgroundColor: 'rgba(56, 189, 248, 0.14)',
            borderWidth: 2.5,
            fill: true,
            tension: 0.35,
            pointBackgroundColor: '#38bdf8',
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' } },
            y: { ticks: { color: '#94a3b8' }, grid: { color: '#1e293b' }, beginAtZero: true }
        }
    }
});

// Donut Chart: Participación por Estado
new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $labelsEstado ?>,
        datasets: [{
            data: <?= $dataEstado ?>,
            backgroundColor: ['#10b981', '#06b6d4', '#f59e0b', '#f43f5e'],
            borderColor: '#111827',
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        cutout: '68%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: { color: '#cbd5e1', padding: 14, usePointStyle: true }
            }
        }
    }
});
</script>
</body>
</html>
