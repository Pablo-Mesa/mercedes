<?php
/**
 * views/configuraciones/index.php
 * Listado de Puntos de Control registrados usando las clases nativas de public/css/style.css.
 * Variable disponible: $puntos (array)
 */
?>
<div class="page-header page-header-actions">
    <div>
        <p>Administra las bases operativas y geocercas desde donde los riders marcan su asistencia.</p>
    </div>
    <a href="<?= BASE_PATH ?>/punto-control/crear" class="btn btn-primary">
        + Nuevo Punto de Control
    </a>
</div>

<div class="panel table-panel" tabindex="0">
    <?php if (!empty($puntos)): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Barrio / Dirección</th>
                    <th>Contacto</th>
                    <th>Radio</th>
                    <th>Coordenadas</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($puntos as $p): ?>
                    <?php $estaActivo = (int)($p['activo'] ?? 1) === 1; ?>
                    <tr style="<?= $estaActivo ? '' : 'opacity: 0.65;' ?>">
                        <td>
                            <strong><?= htmlspecialchars($p['titulo']) ?></strong>
                        </td>
                        <td>
                            <div><?= htmlspecialchars($p['barrio']) ?></div>
                            <small style="color: var(--color-text-muted); font-weight: 500;">
                                <?= htmlspecialchars($p['direccion']) ?>
                            </small>
                        </td>
                        <td>
                            <?= !empty($p['contacto'])
                                ? htmlspecialchars($p['contacto'])
                                : '<span style="color: var(--color-text-muted);">—</span>' ?>
                        </td>
                        <td>
                            <span class="badge badge-role"><?= (int)$p['radio_metros'] ?> m</span>
                        </td>
                        <td>
                            <span style="font-family: 'JetBrains Mono', monospace; font-size: 12px; color: var(--color-text-muted);">
                                <?= number_format((float)$p['latitud'], 5) ?>, <?= number_format((float)$p['longitud'], 5) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($estaActivo): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions-cell" style="justify-content: center;">
                                <a href="<?= BASE_PATH ?>/punto-control/editar?id=<?= (int)$p['id'] ?>"
                                   class="btn btn-outline btn-small">
                                    Editar
                                </a>
                                <button type="button"
                                        class="btn btn-small <?= $estaActivo ? 'btn-danger' : 'btn-success' ?> js-toggle-punto"
                                        data-id="<?= (int)$p['id'] ?>"
                                        data-activo="<?= $estaActivo ? '0' : '1' ?>"
                                        data-titulo="<?= htmlspecialchars($p['titulo']) ?>">
                                    <?= $estaActivo ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <p>Aún no hay puntos de control registrados.</p>
            <a href="<?= BASE_PATH ?>/punto-control/crear" class="btn btn-primary mt-2">
                Crear primer Punto de Control
            </a>
        </div>
    <?php endif; ?>
</div>
