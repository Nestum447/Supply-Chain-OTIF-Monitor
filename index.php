<?php
require 'db.php';

$despachosRaw = $pdo->query("SELECT * FROM despachos ORDER BY fecha_prometida ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$hoy = date('Y-m-d');

$totalOrdenes = count($despachosRaw);
$countPrep = 0;
$countTransito = 0;
$countEntregado = 0;
$countRetrasado = 0;

$evaluadosOtif = 0;
$cumplidosOtif = 0;
$porTransportista = [];

foreach ($despachosRaw as &$d) {
    $fProm = $d['fecha_prometida'];
    $fEnt = $d['fecha_entrega'];
    $estado = $d['estado'];
    $completo = intval($d['completo']) === 1;

    // Calcular días de atraso o holgura
    $dtProm = new DateTime($fProm);
    $dtComp = !empty($fEnt) ? new DateTime($fEnt) : new DateTime($hoy);
    $diff = (int)$dtProm->diff($dtComp)->format('%r%a'); // positivo = días de atraso

    if ($estado === 'Entregado') {
        $countEntregado++;
        $evaluadosOtif++;
        $esOtif = ($diff <= 0 && $completo);
        if ($esOtif) $cumplidosOtif++;
    } else {
        if ($diff > 0 || $estado === 'Retrasado') {
            $estado = 'Retrasado';
            $d['estado'] = 'Retrasado';
            $countRetrasado++;
            $evaluadosOtif++;
            $esOtif = false;
        } elseif ($estado === 'En Tránsito') {
            $countTransito++;
            $esOtif = null;
        } else {
            $countPrep++;
            $esOtif = null;
        }
    }

    $d['dias_desviacion'] = $diff;
    $d['es_otif'] = $esOtif;

    // Agrupar métricas por transportista
    $tr = $d['transportista'];
    if (!isset($porTransportista[$tr])) {
        $porTransportista[$tr] = ['total' => 0, 'otif_ok' => 0, 'evaluados' => 0, 'retrasados' => 0];
    }
    $porTransportista[$tr]['total']++;
    if ($esOtif !== null) {
        $porTransportista[$tr]['evaluados']++;
        if ($esOtif) $porTransportista[$tr]['otif_ok']++;
    }
    if ($d['estado'] === 'Retrasado') {
        $porTransportista[$tr]['retrasados']++;
    }
}
unset($d);

$otifGlobal = $evaluadosOtif > 0 ? ($cumplidosOtif / $evaluadosOtif) * 100 : 100;

// Preparar datos para Chart.js
$labelsTransp = [];
$dataOtifTransp = [];
$dataTotalTransp = [];
foreach ($porTransportista as $tr => $m) {
    $labelsTransp[] = $tr;
    $pct = $m['evaluados'] > 0 ? round(($m['otif_ok'] / $m['evaluados']) * 100, 1) : 100;
    $dataOtifTransp[] = $pct;
    $dataTotalTransp[] = $m['total'];
}

$filtroEstado = $_GET['estado'] ?? 'Todos';
$filtroTransp = $_GET['transportista'] ?? 'Todos';

$despachosFiltrados = array_filter($despachosRaw, function ($d) use ($filtroEstado, $filtroTransp) {
    if ($filtroEstado !== 'Todos' && $d['estado'] !== $filtroEstado) return false;
    if ($filtroTransp !== 'Todos' && $d['transportista'] !== $filtroTransp) return false;
    return true;
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Torre de Control Logístico | Supply Chain & OTIF</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --bg-dark: #0b1120;
            --card-dark: #111827;
            --card-border: #1f2937;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent-blue: #38bdf8;
            --accent-green: #22c55e;
            --accent-yellow: #eab308;
            --accent-red: #ef4444;
        }
        body { font-family: system-ui, -apple-system, sans-serif; background: var(--bg-dark); color: var(--text-main); margin: 0; padding: 22px; }
        .container { max-width: 1300px; margin: 0 auto; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 22px; border-bottom: 1px solid var(--card-border); padding-bottom: 16px; }
        h1 { margin: 0; font-size: 1.55rem; letter-spacing: -0.02em; display: flex; align-items: center; gap: 10px; }
        .live-badge { background: rgba(34, 197, 94, 0.15); color: var(--accent-green); border: 1px solid rgba(34, 197, 94, 0.4); font-size: 0.72rem; padding: 3px 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.06em; }
        .subtitle { color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.9rem; }

        /* Pipeline Visual */
        .pipeline { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 22px; }
        .pipe-step { background: var(--card-dark); border: 1px solid var(--card-border); border-radius: 12px; padding: 16px; text-decoration: none; color: inherit; position: relative; transition: transform 0.15s ease, border-color 0.15s ease; }
        .pipe-step:hover { transform: translateY(-2px); border-color: var(--accent-blue); }
        .pipe-step.active { border-color: var(--accent-blue); box-shadow: 0 0 0 1px var(--accent-blue); }
        .pipe-label { font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.05em; }
        .pipe-num { font-size: 1.9rem; font-weight: 800; margin-top: 6px; }
        .pipe-sub { font-size: 0.78rem; color: var(--text-muted); margin-top: 4px; }

        .grid-main { display: grid; grid-template-columns: 1.4fr 1fr; gap: 20px; margin-bottom: 22px; }
        @media (max-width: 960px) { .grid-main { grid-template-columns: 1fr; } }
        .card { background: var(--card-dark); border: 1px solid var(--card-border); border-radius: 12px; padding: 20px; }
        .card h3 { margin-top: 0; font-size: 1rem; color: #e2e8f0; border-bottom: 1px solid var(--card-border); padding-bottom: 10px; }

        /* Forms */
        label { display: block; font-size: 0.8rem; color: var(--text-muted); font-weight: 600; margin-bottom: 4px; margin-top: 8px; }
        input, select, button, .btn-link { width: 100%; padding: 8px 10px; background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-radius: 6px; box-sizing: border-box; font-size: 0.86rem; text-decoration: none; display: inline-block; text-align: center; }
        input:focus, select:focus { outline: none; border-color: var(--accent-blue); }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        button, .btn-primary { background: #0284c7; color: #fff; border: none; font-weight: 600; cursor: pointer; margin-top: 10px; }
        button:hover, .btn-primary:hover { background: #0369a1; }
        .btn-outline { background: transparent; color: #cbd5e1; border: 1px solid #334155; font-weight: 600; }
        .btn-outline:hover { background: #1e293b; }
        .btn-success { background: #15803d; color: #fff; border: none; font-weight: 600; }
        .btn-success:hover { background: #166534; }
        .btn-danger { background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 600; }
        .btn-danger:hover { background: rgba(239, 68, 68, 0.25); }

        /* Table */
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 0.86rem; }
        th, td { padding: 11px 10px; text-align: left; border-bottom: 1px solid var(--card-border); }
        th { color: var(--text-muted); font-weight: 700; font-size: 0.78rem; text-transform: uppercase; background: rgba(15, 23, 42, 0.6); }
        tr:hover td { background: rgba(30, 41, 59, 0.45); }
        .badge { padding: 4px 9px; border-radius: 999px; font-size: 0.74rem; font-weight: 700; display: inline-block; }
        .st-entregado { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
        .st-transito { background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); }
        .st-prep { background: rgba(148, 163, 184, 0.15); color: #cbd5e1; border: 1px solid rgba(148, 163, 184, 0.3); }
        .st-retrasado { background: rgba(239, 68, 68, 0.18); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); }
        .toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header-bar">
        <div>
            <h1>Torre de Control Logístico <span class="live-badge">Supply Chain Monitor</span></h1>
            <p class="subtitle">Trazabilidad de despachos en tránsito, alertas de retraso y cumplimiento OTIF por transportista</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="acciones.php?accion=exportar_csv" class="btn-link btn-success" style="width:auto;">⬇ Exportar Reporte OTIF (.CSV)</a>
            <form action="acciones.php" method="POST" style="margin:0;">
                <input type="hidden" name="accion" value="restaurar_ejemplo">
                <button type="submit" class="btn-outline" style="margin:0; width:auto;">Restaurar Demo</button>
            </form>
            <form action="acciones.php" method="POST" style="margin:0;">
                <input type="hidden" name="accion" value="limpiar">
                <button type="submit" class="btn-danger" style="margin:0; width:auto;">Vaciar</button>
            </form>
        </div>
    </div>

    <!-- Pipeline Ejecutivo / KPIs -->
    <div class="pipeline">
        <a href="index.php" class="pipe-step <?= $filtroEstado === 'Todos' ? 'active' : '' ?>">
            <div class="pipe-label">Indicador OTIF Global</div>
            <div class="pipe-num" style="color: <?= $otifGlobal >= 90 ? 'var(--accent-green)' : ($otifGlobal >= 75 ? 'var(--accent-yellow)' : 'var(--accent-red)') ?>;">
                <?= number_format($otifGlobal, 1) ?>%
            </div>
            <div class="pipe-sub"><?= $cumplidosOtif ?> de <?= $evaluadosOtif ?> órdenes cerradas/vencidas</div>
        </a>

        <a href="?estado=En+Preparación" class="pipe-step <?= $filtroEstado === 'En Preparación' ? 'active' : '' ?>">
            <div class="pipe-label">1. En Preparación</div>
            <div class="pipe-num" style="color: #cbd5e1;"><?= $countPrep ?></div>
            <div class="pipe-sub">Picking y alistamiento en bodega</div>
        </a>

        <a href="?estado=En+Tránsito" class="pipe-step <?= $filtroEstado === 'En Tránsito' ? 'active' : '' ?>">
            <div class="pipe-label">2. En Tránsito</div>
            <div class="pipe-num" style="color: var(--accent-blue);"><?= $countTransito ?></div>
            <div class="pipe-sub">Unidades en ruta dentro de SLA</div>
        </a>

        <a href="?estado=Entregado" class="pipe-step <?= $filtroEstado === 'Entregado' ? 'active' : '' ?>">
            <div class="pipe-label">3. Entregados</div>
            <div class="pipe-num" style="color: var(--accent-green);"><?= $countEntregado ?></div>
            <div class="pipe-sub">Recepción confirmada en destino</div>
        </a>

        <a href="?estado=Retrasado" class="pipe-step <?= $filtroEstado === 'Retrasado' ? 'active' : '' ?>">
            <div class="pipe-label">⚠ Alertas de Retraso</div>
            <div class="pipe-num" style="color: var(--accent-red);"><?= $countRetrasado ?></div>
            <div class="pipe-sub">Superaron fecha prometida</div>
        </a>
    </div>

    <!-- Gráfico y Carga -->
    <div class="grid-main">
        <div class="card">
            <h3>Desempeño OTIF (%) y Volumen por Transportista</h3>
            <canvas id="chartTransportistas" height="145"></canvas>
        </div>

        <div class="card">
            <h3>Ingesta de Órdenes y Despachos</h3>
            <form action="acciones.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="subir_csv">
                <label>Cargar manifiesto desde CSV</label>
                <input type="file" name="archivo_csv" accept=".csv" required>
                <button type="submit">Importar CSV</button>
            </form>
            <p style="font-size:0.75rem; color:var(--text-muted); margin-top:6px;">
                Columnas: <code>Orden_ID, Cliente, Ruta, Transportista, Fecha_Prometida, Fecha_Entrega, Estado, Completo(1/0)</code><br>
                <a href="ejemplo_despachos.csv" download style="color:var(--accent-blue);">Descargar CSV de ejemplo</a>
            </p>

            <hr style="border:0; border-top:1px solid var(--card-border); margin:12px 0;">

            <form action="acciones.php" method="POST">
                <input type="hidden" name="accion" value="agregar_manual">
                <div class="row-2" style="margin-bottom:6px;">
                    <input type="text" name="orden_id" placeholder="Orden (ej. ORD-1011)" required>
                    <input type="text" name="cliente" placeholder="Cliente" required>
                </div>
                <div class="row-2" style="margin-bottom:6px;">
                    <input type="text" name="ruta" placeholder="Ruta (ej. Ruta Norte)" required>
                    <input type="text" name="transportista" placeholder="Transportista" required>
                </div>
                <div class="row-2" style="margin-bottom:6px;">
                    <div>
                        <label style="margin-top:0;">Fecha Prometida</label>
                        <input type="date" name="fecha_prometida" required>
                    </div>
                    <div>
                        <label style="margin-top:0;">Fecha Entrega (Opcional)</label>
                        <input type="date" name="fecha_entrega">
                    </div>
                </div>
                <div class="row-2">
                    <select name="estado">
                        <option value="En Preparación">En Preparación</option>
                        <option value="En Tránsito">En Tránsito</option>
                        <option value="Entregado">Entregado</option>
                        <option value="Retrasado">Retrasado</option>
                    </select>
                    <select name="completo">
                        <option value="1">Pedido Completo (In-Full)</option>
                        <option value="0">Entrega Parcial</option>
                    </select>
                </div>
                <button type="submit" class="btn-outline">Registrar Despacho</button>
            </form>
        </div>
    </div>

    <!-- Tabla Operativa -->
    <div class="card">
        <div class="toolbar">
            <h3 style="border:none; margin:0; padding:0;">Bitácora de Despachos (<?= count($despachosFiltrados) ?>)</h3>
            <form method="GET" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <select name="estado" onchange="this.form.submit()" style="width:auto;">
                    <option value="Todos">Estado: Todos</option>
                    <?php foreach (['En Preparación', 'En Tránsito', 'Entregado', 'Retrasado'] as $st): ?>
                        <option value="<?= $st ?>" <?= $filtroEstado === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="transportista" onchange="this.form.submit()" style="width:auto;">
                    <option value="Todos">Transportista: Todos</option>
                    <?php foreach (array_keys($porTransportista) as $tr): ?>
                        <option value="<?= htmlspecialchars($tr) ?>" <?= $filtroTransp === $tr ? 'selected' : '' ?>><?= htmlspecialchars($tr) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($filtroEstado !== 'Todos' || $filtroTransp !== 'Todos'): ?>
                    <a href="index.php" style="color:var(--accent-blue); font-size:0.84rem; text-decoration:none;">Limpiar filtros</a>
                <?php endif; ?>
            </form>
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Orden</th>
                        <th>Cliente</th>
                        <th>Ruta</th>
                        <th>Transportista</th>
                        <th>Prometida</th>
                        <th>Entrega Real</th>
                        <th>Desviación</th>
                        <th>Estado</th>
                        <th>OTIF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($despachosFiltrados)): ?>
                        <tr><td colspan="9" style="text-align:center; color:var(--text-muted);">No hay despachos que coincidan con los filtros.</td></tr>
                    <?php else: ?>
                        <?php foreach ($despachosFiltrados as $d): 
                            $badgeClass = match($d['estado']) {
                                'Entregado' => 'st-entregado',
                                'En Tránsito' => 'st-transito',
                                'Retrasado' => 'st-retrasado',
                                default => 'st-prep'
                            };
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($d['orden_id']) ?></strong></td>
                            <td><?= htmlspecialchars($d['cliente']) ?></td>
                            <td><?= htmlspecialchars($d['ruta']) ?></td>
                            <td><?= htmlspecialchars($d['transportista']) ?></td>
                            <td><?= htmlspecialchars($d['fecha_prometida']) ?></td>
                            <td><?= $d['fecha_entrega'] ? htmlspecialchars($d['fecha_entrega']) : '<span style="color:var(--text-muted);">Pendiente</span>' ?></td>
                            <td>
                                <?php if ($d['dias_desviacion'] > 0): ?>
                                    <span style="color:var(--accent-red); font-weight:700;">+<?= $d['dias_desviacion'] ?>d atraso</span>
                                <?php elseif ($d['dias_desviacion'] < 0 && !empty($d['fecha_entrega'])): ?>
                                    <span style="color:var(--accent-green);"><?= abs($d['dias_desviacion']) ?>d antes</span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">En fecha</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($d['estado']) ?></span></td>
                            <td>
                                <?php if ($d['es_otif'] === true): ?>
                                    <span style="color:var(--accent-green); font-weight:700;">✔ Cumple</span>
                                <?php elseif ($d['es_otif'] === false): ?>
                                    <span style="color:var(--accent-red); font-weight:700;">✘ Falla</span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">En curso</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('chartTransportistas').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labelsTransp) ?>,
        datasets: [
            {
                label: 'Cumplimiento OTIF (%)',
                data: <?= json_encode($dataOtifTransp) ?>,
                backgroundColor: '#38bdf8',
                borderRadius: 5,
                yAxisID: 'y'
            },
            {
                label: 'Total Órdenes Asignadas',
                data: <?= json_encode($dataTotalTransp) ?>,
                backgroundColor: '#334155',
                borderRadius: 5,
                yAxisID: 'y1'
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { labels: { color: '#cbd5e1' } }
        },
        scales: {
            x: { ticks: { color: '#94a3b8' }, grid: { color: '#1f2937' } },
            y: {
                type: 'linear',
                position: 'left',
                min: 0,
                max: 100,
                ticks: { color: '#38bdf8' },
                grid: { color: '#1f2937' }
            },
            y1: {
                type: 'linear',
                position: 'right',
                beginAtZero: true,
                ticks: { color: '#94a3b8', stepSize: 1 },
                grid: { drawOnChartArea: false }
            }
        }
    }
});
</script>
</body>
</html>
