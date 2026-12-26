<div id="turnosGeneralContainer">
    <?php if (empty($grupos)): ?>
        <div class="alert alert-info">
            No hay empresas registradas en este Punto de Control.
        </div>
    <?php else: ?>
        <?php foreach ($grupos as $g): ?>
            <div class="panel mb-1">
                <div class="panel-header d-flex align-bottom" style="justify-content: space-between; align-items: center;">
                    <div class="d-flex align-bottom" style="align-items: center;">
                        <?php if (!empty($g['icono'])): ?>
                            <img src="<?= BASE_PATH ?>/public/uploads/grupos/<?= htmlspecialchars($g['icono']) ?>"
                                 alt="Icono grupo" class="avatar-sm mr-2">
                        <?php endif; ?>
                        <h3 style="margin: 0;"><?= htmlspecialchars($g['nombre']) ?></h3>
                    </div>
                    <div>
                        <?= ((int)($g['activo'] ?? 1) === 1)
                            ? '<span class="badge badge-success">Activo</span>'
                            : '<span class="badge badge-danger">Inactivo</span>' ?>
                    </div>
                </div>

                <?php if (!empty($turnosPorGrupo[$g['id_grupo']])): ?>
                    <div class="panel table-panel" tabindex="0" role="region" aria-label="Tabla de turnos del grupo">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Turno</th>
                                    <th>Hora Inicio</th>
                                    <th>Hora Fin</th>
                                    <th>Icono</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($turnosPorGrupo[$g['id_grupo']] as $t): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($t['turno']) ?></td>
                                        <td><?= htmlspecialchars($t['hora_inicio']) ?></td>
                                        <td><?= htmlspecialchars($t['hora_fin']) ?></td>
                                        <td>
                                            <?php if (!empty($t['url_icono'])): ?>
                                                <img src="<?= htmlspecialchars($t['url_icono']) ?>" alt="Icono turno" class="avatar-sm">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= ((int)($t['is_active'] ?? 1) === 1)
                                                ? '<span class="badge badge-success">Activo</span>'
                                                : '<span class="badge badge-danger">Inactivo</span>' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        Este grupo no tiene turnos registrados.
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
