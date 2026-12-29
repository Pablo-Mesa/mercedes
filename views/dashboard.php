<?php
/**
 * views/dashboard.php
 * Vista pura del Resumen Mensual. Se inyecta dentro de views/layouts/main.php.
 *
 * @var array $produccionesPorDia
 * @var array $totales
 * @var array $resumenMensual
 * @var array $grupos
 * @var int|null $grupoSeleccionado
 * @var array|null $puntoDeControl
 * @var bool $toolAsistenciasEnabled
 * @var int $anioActivo
 * @var int $puntoControlId
 * @var int $mesSeleccionado
 * @var int $mesMaximo
 * @var int $ultimoIdMes
 */

$produccionesPorDia = $produccionesPorDia ?? [];
$grupos             = $grupos ?? [];
$anioActivo         = (int) ($anioActivo ?? date('Y'));
$puntoControlId     = (int) ($puntoControlId ?? 0);
$mesSeleccionado    = (int) ($mesSeleccionado ?? date('n'));
$mesMaximo          = (int) ($mesMaximo ?? date('n'));
$grupoSeleccionado  = $grupoSeleccionado ?? null;

$meses = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];

$grupoData = null;
if ($grupoSeleccionado) {
    $filtrado = array_filter($grupos, static fn($g) => (int) $g['id_grupo'] === $grupoSeleccionado);
    $grupoData = reset($filtrado) ?: null;
}

$esMesActual = ($anioActivo === (int) date('Y') && $mesSeleccionado === (int) date('n'));
?>

<!-- Contenedor raíz SSE y Contexto Global -->
<div id="sse-dashboard-root"
     data-anio="<?= $anioActivo ?>"
     data-mes="<?= $mesSeleccionado ?>"
     data-punto-control-id="<?= $puntoControlId ?>"
     data-grupo-id="<?= $grupoSeleccionado !== null ? (int) $grupoSeleccionado : '' ?>"
     data-ultimo-id="<?= (int) ($ultimoIdMes ?? 0) ?>"
     data-stream-url="<?= BASE_PATH ?>/dashboard/stream">

    <!-- Cabecera de período y contexto -->
    <div class="rs-header">
        <div>
            <p class="rs-period">
                Período mensual: <strong><?= htmlspecialchars($meses[$mesSeleccionado] ?? '') ?> <?= $anioActivo ?></strong>
                <?php if (!empty($toolAsistenciasEnabled)): ?>
                    &bull; Punto de control:
                    <span class="badge-filtro">
                        <?= htmlspecialchars($puntoDeControl['titulo'] ?? 'No asignado') ?>
                    </span>
                <?php endif; ?>
            </p>
        </div>

        <div class="rs-nav-actions">
            <a href="<?= BASE_PATH ?>/resumen-semanal/empresas" class="btn btn-outline btn-small">
                🏢 Resumen Empresas
            </a>
            <a href="<?= BASE_PATH ?>/resumen-semanal/riders" class="btn btn-primary btn-small">
                🛵 Liquidación Riders
            </a>
        </div>
    </div>

    <!-- Panel de Filtros (estilo unificado con Resumen Semanal) -->
    <div class="panel mb-2">
        <form method="get"
              action="<?= BASE_PATH ?>/dashboard"
              class="filter-form"
              onsubmit="if(!this.grupo_id.value){this.grupo_id.disabled=true;}">

            <label for="mes">Mes:</label>
            <select name="mes" id="mes" onchange="this.form.submit()" class="form-control">
                <?php for ($m = 1; $m <= $mesMaximo; $m++): ?>
                    <option value="<?= $m ?>" <?= ($m === $mesSeleccionado) ? 'selected' : '' ?>>
                        <?= $meses[$m] ?>
                    </option>
                <?php endfor; ?>
            </select>

            <label for="grupo_id">Empresa:</label>
            <select name="grupo_id" id="grupo_id" onchange="this.form.submit()" class="form-control">
                <option value="">Todas las empresas</option>
                <?php foreach ($grupos as $g): ?>
                    <option value="<?= (int) $g['id_grupo'] ?>"
                        <?= ($grupoSeleccionado === (int) $g['id_grupo']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if (!$esMesActual || $grupoSeleccionado !== null): ?>
                <a href="<?= BASE_PATH ?>/dashboard" class="btn btn-outline">
                    <?= ($anioActivo === (int) date('Y')) ? 'Mes Actual' : 'Restablecer' ?>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tarjetas KPI del Resumen Mensual (1 sola fila en escritorio) -->
    <div class="rs-kpi-grid rs-kpi-4">
        <div class="stat-card">
            <div class="stat-icon">
                <?php if ($grupoData): ?>
                    <img src="<?= BASE_PATH ?>/public/uploads/grupos/<?= htmlspecialchars($grupoData['icono'] ?: 'default.png') ?>"
                         alt="<?= htmlspecialchars($grupoData['nombre']) ?>"
                         style="width: 24px; height: 24px; object-fit: cover; border-radius: 4px;">
                <?php else: ?>
                    🏢
                <?php endif; ?>
            </div>
            <div class="stat-info">
                <span class="stat-value">
                    <?= $grupoData ? htmlspecialchars($grupoData['nombre']) : 'Todas' ?>
                </span>
                <span class="stat-label">Empresa Filtrada</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🛵</div>
            <div class="stat-info">
                <span class="stat-value">
                    <?= number_format((int) ($resumenMensual['deliverys_activos_mes'] ?? 0), 0, ',', '.') ?>
                </span>
                <span class="stat-label">Deliverys Activos en el Mes</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-info">
                <span class="stat-value">
                    <?= number_format((int) ($resumenMensual['total_envios_mes'] ?? 0), 0, ',', '.') ?>
                </span>
                <span class="stat-label">Total Envíos en el Mes</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <span class="stat-value rs-monto-ok">
                    Gs. <?= number_format((float) ($resumenMensual['total_costo_mes'] ?? 0), 0, ',', '.') ?>
                </span>
                <span class="stat-label">Costo Total del Mes</span>
            </div>
        </div>
    </div>

    <!-- Tabla diaria normalizada -->
    <div class="panel">
        <h3 style="margin-bottom: 12px;">
            Desglose Diario de Producción (<?= htmlspecialchars($meses[$mesSeleccionado] ?? '') ?> <?= $anioActivo ?>)
        </h3>

        <div class="rs-table-wrap">
            <table class="rs-table" style="min-width: 580px;">
                <thead>
                    <tr>
                        <th class="rs-text-left">Empresa</th>
                        <th class="rs-text-center">Día</th>
                        <th class="rs-text-center">Deliverys Activos</th>
                        <th class="rs-text-right">Total Costo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produccionesPorDia)): ?>
                        <tr>
                            <td colspan="4" class="rs-text-center" style="padding: 24px; color: var(--color-text-muted);">
                                No se registraron servicios en <?= htmlspecialchars($meses[$mesSeleccionado] ?? '') ?> <?= $anioActivo ?> para este punto de control.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produccionesPorDia as $dia): ?>
                            <tr>
                                <td class="rs-text-left">
                                    <div class="col-empresa">
                                        <img src="<?= BASE_PATH ?>/public/uploads/grupos/<?= htmlspecialchars($dia['grupo_icono'] ?: 'default.png') ?>"
                                             alt="<?= htmlspecialchars($dia['grupo_nombre']) ?>">
                                        <span><?= htmlspecialchars($dia['grupo_nombre']) ?></span>
                                    </div>
                                </td>
                                <td class="rs-text-center"><?= date('d/m/Y', strtotime($dia['dia'])) ?></td>
                                <td class="rs-text-center">
                                    <span class="badge-total"><?= (int) $dia['deliverys_activos'] ?></span>
                                </td>
                                <td class="rs-text-right rs-monto-ok">
                                    Gs. <?= number_format((float) $dia['total_costo'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <?php if (!empty($produccionesPorDia)): ?>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="rs-text-left">TOTALES DEL PERÍODO</td>
                            <td class="rs-text-center"><?= (int) ($totales['deliverys_activos'] ?? 0) ?></td>
                            <td class="rs-text-right rs-monto-ok">
                                Gs. <?= number_format((float) ($totales['total_costo'] ?? 0), 0, ',', '.') ?>
                            </td>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<script src="<?= BASE_PATH ?>/public/js/notificaciones-audio.js"></script>
<script src="<?= BASE_PATH ?>/public/js/dashboard-sse.js?v=2"></script>
