<link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/resumen_semanal.css?v=3">

<?php
$anioActivo     = (int) ($anioActivo ?? ($rango['anio_iso'] ?? date('Y')));
$puntoControlId = (int) ($puntoControlId ?? 0);
$minSemana      = $rango['min_semana_iso'] ?? sprintf('%04d-W01', $anioActivo);
$maxSemana      = $rango['max_semana_iso'] ?? sprintf('%04d-W53', $anioActivo);
?>

<div id="resumen-semanal-root"
     data-vista="riders"
     data-anio-activo="<?= $anioActivo ?>"
     data-punto-control-id="<?= $puntoControlId ?>"
     data-semana-actual="<?= htmlspecialchars($rango['semana_iso']) ?>">

    <div class="rs-header">
        <div>
            <p class="rs-period">
                Período semanal: <strong>Lunes <?= htmlspecialchars($rango['inicio_legible']) ?></strong> al
                <strong>Domingo <?= htmlspecialchars($rango['fin_legible']) ?></strong>
                &bull; Retención aplicada: <span class="badge badge-danger"><?= (int) $porcentajeComision ?>%</span>
            </p>
        </div>

        <div class="rs-nav-actions">
            <a href="<?= BASE_PATH ?>/resumen-semanal/riders?fecha=<?= urlencode($rango['semana_anterior']) ?><?= $grupoId ? '&grupo=' . $grupoId : '' ?>"
               class="btn btn-outline btn-small">
                ← Semana Anterior
            </a>
            <a href="<?= BASE_PATH ?>/resumen-semanal/riders?fecha=<?= urlencode($rango['semana_siguiente']) ?><?= $grupoId ? '&grupo=' . $grupoId : '' ?>"
               class="btn btn-outline btn-small">
                Semana Siguiente →
            </a>
            <a href="<?= BASE_PATH ?>/resumen-semanal/empresas?fecha=<?= urlencode($rango['fecha_inicio']) ?><?= $grupoId ? '&grupo=' . $grupoId : '' ?>"
               class="btn btn-primary btn-small">
                🏢 Ver Resumen Empresas
            </a>
        </div>
    </div>

    <!-- Panel de Filtros -->
    <div class="panel mb-2">
        <form method="GET"
              action="<?= BASE_PATH ?>/resumen-semanal/riders"
              class="filter-form"
              onsubmit="if(!this.grupo.value){this.grupo.disabled=true;}">
            <label for="semana">Semana:</label>
            <input type="week"
                   id="semana"
                   name="semana"
                   class="form-control"
                   min="<?= htmlspecialchars($minSemana) ?>"
                   max="<?= htmlspecialchars($maxSemana) ?>"
                   value="<?= htmlspecialchars($rango['semana_iso']) ?>">

            <label for="grupo">Empresa:</label>
            <select id="grupo" name="grupo" class="form-control">
                <option value="">Todas las empresas</option>
                <?php foreach ($grupos as $g): ?>
                    <option value="<?= (int) $g['id_grupo'] ?>"
                        <?= ($grupoId === (int) $g['id_grupo']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
            <a href="<?= BASE_PATH ?>/resumen-semanal/riders" class="btn btn-outline">
                <?= ($anioActivo === (int) date('Y')) ? 'Semana Actual' : 'Inicio Ejercicio' ?>
            </a>
        </form>
    </div>
</div>

<!-- Tarjetas KPI -->
<div class="rs-kpi-grid">
    <div class="stat-card">
        <div class="stat-icon">🛵</div>
        <div class="stat-info">
            <span class="stat-value"><?= (int) $totales['riders'] ?> riders &bull; <?= number_format($totales['servicios'], 0, ',', '.') ?> envíos</span>
            <span class="stat-label">Actividad Semanal</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
            <span class="stat-value">Gs. <?= number_format($totales['total_bruto'], 0, ',', '.') ?></span>
            <span class="stat-label">Producción Bruta (100%)</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">📉</div>
        <div class="stat-info">
            <span class="stat-value rs-monto-desc">- Gs. <?= number_format($totales['total_descuento'], 0, ',', '.') ?></span>
            <span class="stat-label">Retención (<?= (int) $porcentajeComision ?>%)</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">💵</div>
        <div class="stat-info">
            <span class="stat-value rs-monto-ok">Gs. <?= number_format($totales['total_neto'], 0, ',', '.') ?></span>
            <span class="stat-label">Neto a Pagar (<?= 100 - (int) $porcentajeComision ?>%)</span>
        </div>
    </div>
</div>
<!-- Tabla Detallada por Rider y Empresa -->
<div class="panel">
    <h3>Detalle de Liquidación por Rider y Empresa</h3>
    <div class="rs-table-wrap">
        <table class="rs-table">
            <thead>
                <tr>
                    <th class="rs-text-left">Rider</th>
                    <th class="rs-text-left">Empresa / Grupo</th>
                    <th class="rs-text-center">Servicios</th>
                    <th class="rs-text-right">Bruto (100%)</th>
                    <th class="rs-text-right">Retención (<?= (int) $porcentajeComision ?>%)</th>
                    <th class="rs-text-right">Neto a Pagar (<?= 100 - (int) $porcentajeComision ?>%)</th>
                    <th class="rs-text-center">Detalle Diario</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riders)): ?>
                    <tr>
                        <td colspan="7" class="empty-state">
                            No se registraron entregas para liquidar en la semana seleccionada.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riders as $rider): ?>
                        <?php $cantidadEmpresas = count($rider['empresas']); ?>
                        <?php foreach ($rider['empresas'] as $idx => $emp): ?>
                            <?php
                                $payloadEmpresa = htmlspecialchars(
                                    json_encode([
                                        'rider_id' => (int) $rider['rider_id'],
                                        'grupo_id' => (int) $emp['id_grupo'],
                                        'rider'    => $rider['rider_nombre'],
                                        'empresa'  => $emp['grupo_nombre'],
                                        'dias'     => $emp['dias'],
                                        'totales'  => [
                                            'servicios' => $emp['servicios'],
                                            'bruto'     => $emp['bruto'],
                                            'descuento' => $emp['descuento'],
                                            'neto'      => $emp['neto'],
                                        ],
                                    ], JSON_UNESCAPED_UNICODE),
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?>
                            <tr>
                                <?php if ($idx === 0): ?>
                                    <td rowspan="<?= $cantidadEmpresas + ($cantidadEmpresas > 1 ? 1 : 0) ?>"
                                        class="rs-text-left rs-rider-cell">
                                        <div class="rs-avatar-row">
                                            <img src="<?= BASE_PATH ?>/public/uploads/riders/<?= htmlspecialchars($rider['rider_foto']) ?>"
                                                 alt="<?= htmlspecialchars($rider['rider_nombre']) ?>"
                                                 class="avatar-sm">
                                            <span><?= htmlspecialchars($rider['rider_nombre']) ?></span>
                                        </div>
                                    </td>
                                <?php endif; ?>

                                <td class="rs-text-left">
                                    <div class="col-empresa">
                                        <img src="<?= BASE_PATH ?>/public/uploads/grupos/<?= htmlspecialchars($emp['grupo_icono']) ?>"
                                             alt="<?= htmlspecialchars($emp['grupo_nombre']) ?>">
                                        <span><?= htmlspecialchars($emp['grupo_nombre']) ?></span>
                                    </div>
                                </td>
                                <td class="rs-text-center"><?= number_format($emp['servicios'], 0, ',', '.') ?></td>
                                <td class="rs-text-right">Gs. <?= number_format($emp['bruto'], 0, ',', '.') ?></td>
                                <td class="rs-text-right rs-monto-desc">- Gs. <?= number_format($emp['descuento'], 0, ',', '.') ?></td>
                                <td class="rs-text-right rs-monto-ok">Gs. <?= number_format($emp['neto'], 0, ',', '.') ?></td>
                                <td class="rs-text-center">
                                    <button type="button"
                                            class="btn btn-outline btn-small js-btn-detalle-diario"
                                            data-detalle="<?= $payloadEmpresa ?>">
                                        📅 Lun–Dom
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if ($cantidadEmpresas > 1): ?>
                            <?php
                                $payloadConsolidado = htmlspecialchars(
                                    json_encode([
                                        'rider_id' => (int) $rider['rider_id'],
                                        'grupo_id' => (int) ($grupoId ?? 0),
                                        'rider'    => $rider['rider_nombre'],
                                        'empresa'  => 'Consolidado (Todas las empresas)',
                                        'dias'     => $rider['dias_totales'],
                                        'totales'  => [
                                            'servicios' => $rider['total_servicios'],
                                            'bruto'     => $rider['total_bruto'],
                                            'descuento' => $rider['total_descuento'],
                                            'neto'      => $rider['total_neto'],
                                        ],
                                    ], JSON_UNESCAPED_UNICODE),
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                            ?>
                            <tr class="rs-subtotal-row">
                                <td class="rs-text-right">SUBTOTAL <?= htmlspecialchars(strtoupper($rider['rider_nombre'])) ?></td>
                                <td class="rs-text-center"><?= number_format($rider['total_servicios'], 0, ',', '.') ?></td>
                                <td class="rs-text-right">Gs. <?= number_format($rider['total_bruto'], 0, ',', '.') ?></td>
                                <td class="rs-text-right rs-monto-desc">- Gs. <?= number_format($rider['total_descuento'], 0, ',', '.') ?></td>
                                <td class="rs-text-right rs-monto-ok">Gs. <?= number_format($rider['total_neto'], 0, ',', '.') ?></td>
                                <td class="rs-text-center">
                                    <button type="button"
                                            class="btn btn-primary btn-small js-btn-detalle-diario"
                                            data-detalle="<?= $payloadConsolidado ?>">
                                        📊 Consolidado
                                    </button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($riders)): ?>
                <tfoot>
                    <tr>
                        <td colspan="2" class="rs-text-left">TOTAL GENERAL LIQUIDACIÓN SEMANAL</td>
                        <td class="rs-text-center"><?= number_format($totales['servicios'], 0, ',', '.') ?></td>
                        <td class="rs-text-right">Gs. <?= number_format($totales['total_bruto'], 0, ',', '.') ?></td>
                        <td class="rs-text-right rs-monto-desc">- Gs. <?= number_format($totales['total_descuento'], 0, ',', '.') ?></td>
                        <td class="rs-text-right rs-monto-ok">Gs. <?= number_format($totales['total_neto'], 0, ',', '.') ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<!-- Modal de Producción Diaria (2 Niveles: Lun-Dom -> Lista puntual del día) -->
<div id="modalDetalleDiarioRider"
     class="modal"
     data-rango-semana="<?= htmlspecialchars($rango['inicio_legible'] . ' al ' . $rango['fin_legible']) ?>">
    <div class="modal-content" style="max-width: 860px; width: 96%;">
        <div class="modal-header">
            <div style="display:flex; align-items:center; gap:10px;">
                <button type="button" id="btnVolverResumenDias" class="btn btn-outline btn-small hidden">
                    ← Volver a Lun–Dom
                </button>
                <h3 id="modalDetalleTitulo" class="modal-title" style="border:none; padding:0;">
                    📅 Producción Diaria (Lun–Dom)
                </h3>
            </div>
            <span id="cerrarModalDetalleDiario" class="cerrar">&times;</span>
        </div>

        <p id="modalDetalleSubtitulo" class="rs-period" style="margin-bottom: 12px;"></p>

        <!-- NIVEL 1: Resumen Lunes a Domingo -->
        <div id="vistaNivel1Dias" class="rs-table-wrap">
            <table class="rs-table" style="min-width: 600px; margin-top: 0;">
                <thead>
                    <tr>
                        <th class="rs-text-left">Día</th>
                        <th class="rs-text-center">Fecha</th>
                        <th class="rs-text-center">Servicios</th>
                        <th class="rs-text-right">Bruto (100%)</th>
                        <th class="rs-text-right">Retención (<?= (int) $porcentajeComision ?>%)</th>
                        <th class="rs-text-right">Neto (<?= 100 - (int) $porcentajeComision ?>%)</th>
                        <th class="rs-text-center">Acción</th>
                    </tr>
                </thead>
                <tbody id="modalDetalleBody"></tbody>
                <tfoot id="modalDetalleFoot"></tfoot>
            </table>
        </div>

        <!-- NIVEL 2: Detalle puntual de los servicios de un día -->
        <div id="vistaNivel2Servicios" class="rs-table-wrap hidden">
            <table class="rs-table" style="min-width: 680px; margin-top: 0;">
                <thead>
                    <tr>
                        <th class="rs-text-center">#</th>
                        <th class="rs-text-center">Hora</th>
                        <th class="rs-text-left">Empresa / Turno</th>
                        <th class="rs-text-center">Acción</th>
                        <th class="rs-text-right">Factura</th>
                        <th class="rs-text-center">Rendición</th>
                        <th class="rs-text-right">Bruto</th>
                        <th class="rs-text-right">Neto (<?= 100 - (int) $porcentajeComision ?>%)</th>
                    </tr>
                </thead>
                <tbody id="modalServiciosDiaBody"></tbody>
                <tfoot id="modalServiciosDiaFoot"></tfoot>
            </table>
        </div>
    </div>
</div>
