<?php
/**
 * views/asistencias/index.php
 * Vista para admin/operaciones: lista de asistencias del día.
 */
$anioActivo     = (int)($anioActivo ?? date('Y'));
$puntoControlId = (int)($puntoControlId ?? 0);
$grupos         = $grupos ?? [];
$turnos         = $turnos ?? [];
$grupoId        = $grupoId ?? null;
$turnoId        = $turnoId ?? null;
$esOperaciones  = $esOperaciones ?? false;

$mapaGrupos = [];
foreach ($grupos as $g) {
    $mapaGrupos[(int)$g['id_grupo']] = $g['nombre'];
}
?>
<div class="page-header page-header-actions">
    <div>
        <p>Listado de llegadas y salidas de riders.</p>
    </div>
    <form method="GET" action="<?= BASE_PATH ?>/asistencias" class="filter-form">
        <label for="fecha">Fecha:</label>
        <input type="date"
               name="fecha"
               id="fecha"
               min="<?= $anioActivo ?>-01-01"
               max="<?= $anioActivo ?>-12-31"
               value="<?= htmlspecialchars($fecha ?? '') ?>"
               class="form-control">

        <?php if (!$esOperaciones): ?>
            <label for="grupo_id">Empresa:</label>
            <select name="grupo_id" id="grupo_id" class="form-control">
                <option value="">Todas</option>
                <?php foreach ($grupos as $g): ?>
                    <option value="<?= (int)$g['id_grupo'] ?>" <?= ($grupoId === (int)$g['id_grupo']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <label for="turno_id">Turno:</label>
        <select name="turno_id" id="turno_id" class="form-control">
            <option value="">Todos</option>
            <?php foreach ($turnos as $t): ?>
                <?php
                    if ((int)($t['is_active'] ?? 1) === 0) continue;
                    $tGrupoId = (int)($t['id_grupo'] ?? 0);
                    $nombreEmpresa = $mapaGrupos[$tGrupoId] ?? '';
                    $etiquetaTurno = $t['turno'] . ($nombreEmpresa !== '' ? " ({$nombreEmpresa})" : '');
                ?>
                <option value="<?= (int)$t['id'] ?>"
                        data-grupo-id="<?= $tGrupoId ?>"
                        <?= ($turnoId === (int)$t['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($etiquetaTurno) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">Filtrar</button>

        <?php if ((!$esOperaciones && $grupoId !== null) || $turnoId !== null): ?>
            <a href="<?= BASE_PATH ?>/asistencias?fecha=<?= urlencode($fecha ?? date('Y-m-d')) ?>" class="btn btn-secondary">
                Limpiar
            </a>
        <?php endif; ?>
    </form>
</div>

<div id="alerta-audio-bloqueado" 
     class="alert alert-warning py-2 px-3 mb-3" 
     style="display: none; cursor: pointer;"
     onclick="NotificadorAudio.bip()">
    🔇 <strong>Alerta sonora en pausa:</strong> Haz clic en cualquier parte de la pantalla para activar el sonido de nuevas llegadas.
</div>
<div class="panel table-panel">
    <div class="panel table-panel" tabindex="0" role="region" aria-label="Tabla de asistencias">
        <table 
            id="tabla-asistencias" 
            data-ultimo-id="<?= (int)($ultimoIdInicial ?? 0) ?>" 
            data-fecha="<?= htmlspecialchars($fecha ?? date('Y-m-d')) ?>"
            data-anio-activo="<?= $anioActivo ?>"
            data-punto-control-id="<?= $puntoControlId ?>"
            data-grupo-id="<?= (int)($grupoId ?? 0) ?>"
            data-turno-id="<?= (int)($turnoId ?? 0) ?>"
            data-stream-url="<?= BASE_PATH ?>/asistencias/stream" 
            class="data-table"
        >
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Punto de Control</th>                    
                    <th>Rider</th>
                    <th>Hora</th>                            
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody id="tbody-asistencias">
                <?php if (!empty($asistencias)): ?>
                    <?php foreach ($asistencias as $a): ?>                        
                        <tr id="asistencia-<?= (int)$a['id'] ?>">
                            <td><?= htmlspecialchars(isset($a['fecha']) && $a['fecha'] !== '' ? date('d-m-Y', strtotime($a['fecha'])) : '') ?></td>
                            <td>
                                <?= htmlspecialchars($a['punto_control_titulo'] ?? '') ?>
                                <br>
                                <small>
                                    <?= htmlspecialchars($a['grupo_nombre'] ?? '') ?>
                                </small>
                            </td>
                            <td><?= htmlspecialchars($a['rider_name'] ?? '') ?></td>
                            <td>                                
                                <?php if (($a['tipo'] ?? '') === 'entrada'): ?>
                                    <span class="badge badge-success">Entrada</span>
                                <?php elseif (($a['tipo'] ?? '') === 'salida'): ?>
                                    <span class="badge badge-info">Salida</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">N/D</span>
                                <?php endif; ?>
                                # <?= htmlspecialchars($a['hora'] ?? '') ?>
                                <br>    
                                <small>
                                    <?= htmlspecialchars($a['dispositivo'] ?? '') ?>                                
                                </small>    
                            </td>                            
                            <td><?= htmlspecialchars($a['observaciones'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr id="fila-sin-asistencias">
                        <td colspan="5" class="text-center text-muted">
                            No se encontraron asistencias para los filtros seleccionados.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="<?= BASE_PATH ?>/public/js/notificaciones-audio.js"></script>
<script src="<?= BASE_PATH ?>/public/js/asistencias-sse.js"></script>
