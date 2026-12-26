<div class="page-header page-header-actions">
    <h2><?= isset($turno) ? 'Editar Turno' : 'Nuevo Turno' ?></h2>
</div>

<div class="panel form-panel-medium" data-grupo-punto-id="<?= (int)($grupo['id_punto_control'] ?? 0) ?>" >
    <form action="<?= isset($turno) ? BASE_PATH . '/turnos/update' : BASE_PATH . '/turnos/store' ?>" method="post" enctype="multipart/form-data">
        <?= CsrfProtection::field() ?>
        <?php if (isset($turno)): ?>
            <input type="hidden" name="id" value="<?= (int)$turno['id'] ?>">
            <!-- Agregado: Conserva la ruta del icono actual si no se sube uno nuevo al editar -->
            <input type="hidden" name="url_icono" value="<?= htmlspecialchars($turno['url_icono'] ?? '') ?>">
        <?php endif; ?>
        <input type="hidden" name="id_grupo" value="<?= isset($turno) ? (int)$turno['id_grupo'] : (int)($_GET['id_grupo'] ?? 0) ?>">

        <div class="form-group">
            <label for="turno">Nombre del Turno</label>
            <input type="text" name="turno" id="turno" class="form-control"
                   value="<?= htmlspecialchars($turno['turno'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="hora_inicio">Hora Inicio</label>
            <input type="time" name="hora_inicio" id="hora_inicio" class="form-control"
                   value="<?= htmlspecialchars($turno['hora_inicio'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="minutos_anticipacion">Anticipación permitida para llegada (minutos)</label>
            <select name="minutos_anticipacion" id="minutos_anticipacion" class="form-control" required>
                <?php 
                $opciones_minutos = [5,10,15,30];
                $valor_actual = isset($turno['minutos_anticipacion']) ? (int)$turno['minutos_anticipacion'] : 15;
                
                foreach ($opciones_minutos as $min): 
                ?>
                    <option value="<?= $min ?>" <?= $valor_actual === $min ? 'selected' : '' ?>>
                        <?= $min ?> minutos antes
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="hora_fin">Hora Fin</label>
            <input type="time" name="hora_fin" id="hora_fin" class="form-control"
                   value="<?= htmlspecialchars($turno['hora_fin'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="icono">Icono del Turno</label>
            <input type="file" name="icono" id="icono" class="form-control" accept="image/*" data-max-size="2" <?= !isset($turno) ? 'required' : '' ?>>
            
            <!-- Contenedor limpio para el mensaje de error -->
            <small class="text-danger file-error-msg" style="display: none; margin-top: 5px; font-weight: 500;"></small>

            <?php if (!empty($turno['url_icono'])): ?>
                <p style="margin-top: 10px;">Icono actual:</p>
                <img src="<?= htmlspecialchars($turno['url_icono']) ?>" alt="Icono turno" class="avatar-sm">
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="<?= BASE_PATH ?>/turnos?id=<?= isset($turno) ? $turno['id_grupo'] : (int)($_GET['id_grupo'] ?? 0) ?>" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>
