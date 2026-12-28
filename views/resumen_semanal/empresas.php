<link rel="stylesheet" href="<?= BASE_PATH ?>/public/css/resumen_semanal.css?v=2">

<?php
$anioActivo     = (int) ($anioActivo ?? ($rango['anio_iso'] ?? date('Y')));
$puntoControlId = (int) ($puntoControlId ?? 0);
$minSemana      = $rango['min_semana_iso'] ?? sprintf('%04d-W01', $anioActivo);
$maxSemana      = $rango['max_semana_iso'] ?? sprintf('%04d-W53', $anioActivo);
?>

<div id="resumen-semanal-root"
     data-vista="empresas"
     data-anio-activo="<?= $anioActivo ?>"
     data-punto-control-id="<?= $puntoControlId ?>"
     data-semana-actual="<?= htmlspecialchars($rango['semana_iso']) ?>">

    <div class="rs-header">
        <div>
            <p class="rs-period">
                Período semanal: <strong>Lunes <?= htmlspecialchars($rango['inicio_legible']) ?></strong> al
                <strong>Domingo <?= htmlspecialchars($rango['fin_legible']) ?></strong>
            </p>
        </div>

        <div class="rs-nav-actions">
            <a href="<?= BASE_PATH ?>/resumen-semanal/empresas?fecha=<?= urlencode($rango['semana_anterior']) ?><?= $grupoId ? '&grupo=' . $grupoId : '' ?>"
               class="btn btn-outline btn-small">
                ← Semana Anterior
            </a>
            <a href="<?= BASE_PATH ?>/resumen-semanal/empresas?fecha=<?= urlencode($rango['semana_siguiente']) ?><?= $grupoId ? '&grupo=' . $grupoId : '' ?>"
               class="btn btn-outline btn-small">
                Semana Siguiente →
            </a>
            <a href="<?= BASE_PATH ?>/resumen-semanal/riders?fecha=<?= urlencode($rango['fecha_inicio']) ?><?= $grupoId ? '&grupo=' . $grupoId : '' ?>"
               class="btn btn-primary btn-small">
                🛵 Ver Liquidación Riders
            </a>
        </div>
    </div>

    <!-- Panel de Filtros -->
    <div class="panel mb-2">
        <form method="GET"
              action="<?= BASE_PATH ?>/resumen-semanal/empresas"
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
            <a href="<?= BASE_PATH ?>/resumen-semanal/empresas" class="btn btn-outline">
                <?= ($anioActivo === (int) date('Y')) ? 'Semana Actual' : 'Inicio Ejercicio' ?>
            </a>
        </form>
    </div>
</div>

<!-- Tarjetas KPI -->
<div class="rs-kpi-grid">
    <div class="stat-card">
        <div class="stat-icon">🏢</div>
        <div class="stat-info">
            <span class="stat-value"><?= (int) $totales['empresas'] ?></span>
            <span class="stat-label">Empresas con Actividad</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">📦</div>
        <div class="stat-info">
            <span class="stat-value"><?= number_format($totales['servicios'], 0, ',', '.') ?></span>
            <span class="stat-label">Servicios Semanales</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <span class="stat-value rs-monto-ok">Gs. <?= number_format($totales['monto'], 0, ',', '.') ?></span>
            <span class="stat-label">Total General a Facturar</span>
        </div>
    </div>
</div>

<!-- Tabla Desglosada por Empresa y Día -->
<div class="panel">
    <h3>Desglose Semanal por Empresa (Lunes a Domingo)</h3>
    <div class="rs-table-wrap">
        <table class="rs-table">
            <thead>
                <tr>
                    <th class="rs-text-left">Empresa / Grupo</th>
                    <th class="rs-text-center">Riders</th>
                    <th class="rs-text-center">Lun</th>
                    <th class="rs-text-center">Mar</th>
                    <th class="rs-text-center">Mié</th>
                    <th class="rs-text-center">Jue</th>
                    <th class="rs-text-center">Vie</th>
                    <th class="rs-text-center">Sáb</th>
                    <th class="rs-text-center">Dom</th>
                    <th class="rs-text-center">Total Serv.</th>
                    <th class="rs-text-right">Monto a Abonar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($empresas)): ?>
                    <tr>
                        <td colspan="11" class="empty-state">
                            No se registraron servicios en la semana seleccionada.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($empresas as $emp): ?>
                        <tr>
                            <td class="rs-text-left">
                                <div class="col-empresa">
                                    <img src="<?= BASE_PATH ?>/public/uploads/grupos/<?= htmlspecialchars($emp['grupo_icono']) ?>"
                                         alt="<?= htmlspecialchars($emp['grupo_nombre']) ?>">
                                    <strong><?= htmlspecialchars($emp['grupo_nombre']) ?></strong>
                                </div>
                            </td>
                            <td class="rs-text-center">
                                <span class="badge badge-info"><?= $emp['riders_activos'] ?></span>
                            </td>
                            <td class="rs-text-center"><?= $emp['lunes'] ?></td>
                            <td class="rs-text-center"><?= $emp['martes'] ?></td>
                            <td class="rs-text-center"><?= $emp['miercoles'] ?></td>
                            <td class="rs-text-center"><?= $emp['jueves'] ?></td>
                            <td class="rs-text-center"><?= $emp['viernes'] ?></td>
                            <td class="rs-text-center"><?= $emp['sabado'] ?></td>
                            <td class="rs-text-center"><?= $emp['domingo'] ?></td>
                            <td class="rs-text-center">
                                <strong><?= number_format($emp['total_servicios'], 0, ',', '.') ?></strong>
                            </td>
                            <td class="rs-text-right rs-monto-ok">
                                Gs. <?= number_format($emp['total_abonar'], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($empresas)): ?>
                <tfoot>
                    <tr>
                        <td colspan="2" class="rs-text-left">TOTALES SEMANALES</td>
                        <td class="rs-text-center"><?= $totales['lunes'] ?></td>
                        <td class="rs-text-center"><?= $totales['martes'] ?></td>
                        <td class="rs-text-center"><?= $totales['miercoles'] ?></td>
                        <td class="rs-text-center"><?= $totales['jueves'] ?></td>
                        <td class="rs-text-center"><?= $totales['viernes'] ?></td>
                        <td class="rs-text-center"><?= $totales['sabado'] ?></td>
                        <td class="rs-text-center"><?= $totales['domingo'] ?></td>
                        <td class="rs-text-center"><?= number_format($totales['servicios'], 0, ',', '.') ?></td>
                        <td class="rs-text-right rs-monto-ok">
                            Gs. <?= number_format($totales['monto'], 0, ',', '.') ?>
                        </td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
