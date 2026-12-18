<?php
/**
 * views/configuraciones/puntodecontrol.php
 * Formulario de Creación / Edición de Punto de Control.
 * Variables disponibles: $punto (array), $esNuevo (bool)
 */
$esNuevo = !empty($esNuevo);
$disabledAttr = $esNuevo ? '' : 'disabled';
$estaActivo = (int)($punto['activo'] ?? 1) === 1;
?>
<div class="page-header page-header-actions">
    <div>
        <p>
            <?= $esNuevo
                ? 'Registra una nueva ubicación física y su radio de cobertura.'
                : 'Define el lugar físico y geocerca del punto de control seleccionado.' ?>
        </p>
    </div>
    <div style="display:flex; gap:8px; align-items:center;">
        <a href="<?= BASE_PATH ?>/punto-control" class="btn btn-outline">
            ← Volver al listado
        </a>
        <?php if (!$esNuevo): ?>
            <button type="button" id="btnEditar" class="btn btn-primary">Editar</button>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <form id="formPuntoControl" class="form-grid" data-es-nuevo="<?= $esNuevo ? '1' : '0' ?>">
            <?= CsrfProtection::field() ?>
            <input type="hidden" id="punto_id" name="id" value="<?= (int)($punto['id'] ?? 0) ?>">

            <!-- Fila 1: campos + mapa y radio -->
            <div class="row">
                <!-- Columna izquierda: campos -->
                <div class="col">
                    <div class="form-group">
                        <label for="titulo">Título *</label>
                        <input type="text" id="titulo" name="titulo" required
                               placeholder="Ej. Casa Matriz / Sucursal Centro"
                               value="<?= htmlspecialchars($punto['titulo'] ?? '') ?>" <?= $disabledAttr ?>>
                    </div>
                    <div class="form-group">
                        <label for="barrio">Barrio *</label>
                        <input type="text" id="barrio" name="barrio" required
                               placeholder="Ej. Barrio Centro"
                               value="<?= htmlspecialchars($punto['barrio'] ?? '') ?>" <?= $disabledAttr ?>>
                    </div>
                    <div class="form-group">
                        <label for="direccion">Dirección *</label>
                        <input type="text" id="direccion" name="direccion" required
                               placeholder="Ej. Av. España 123"
                               value="<?= htmlspecialchars($punto['direccion'] ?? '') ?>" <?= $disabledAttr ?>>
                    </div>
                    <div class="form-group">
                        <label for="contacto">Contacto</label>
                        <input type="text" id="contacto" name="contacto"
                               placeholder="Ej. 0981-123456"
                               value="<?= htmlspecialchars($punto['contacto'] ?? '') ?>" <?= $disabledAttr ?>>
                    </div>
                    <div class="form-group">
                        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" id="activo" name="activo" value="1"
                                   <?= $estaActivo ? 'checked' : '' ?> <?= $disabledAttr ?>>
                            <span>Punto de control activo (disponible para asignar a empresas)</span>
                        </label>
                    </div>
                </div>

                <!-- Columna derecha: mapa + radio -->
                <div class="col">
                    <div id="map" class="map"></div>
                    <small class="text-muted" style="display:block; margin-top:6px;">
                        Arrastra el marcador azul o haz clic en el mapa para fijar la ubicación exacta.
                    </small>
                    <input type="hidden" id="latitud" name="latitud" value="<?= htmlspecialchars((string)($punto['latitud'] ?? '')) ?>">
                    <input type="hidden" id="longitud" name="longitud" value="<?= htmlspecialchars((string)($punto['longitud'] ?? '')) ?>">

                    <div class="form-group mt-2">
                        <label for="radio">Radio de cobertura</label>
                        <select id="radio" name="radio" <?= $disabledAttr ?>>
                            <option value="50"  <?= ((int)($punto['radio_metros'] ?? 0) === 50  ? 'selected' : '') ?>>50 m</option>
                            <option value="100" <?= ((int)($punto['radio_metros'] ?? 0) === 100 ? 'selected' : '') ?>>100 m</option>
                            <option value="200" <?= ((int)($punto['radio_metros'] ?? 0) === 200 ? 'selected' : '') ?>>200 m</option>
                            <option value="300" <?= ((int)($punto['radio_metros'] ?? 0) === 300 ? 'selected' : '') ?>>300 m</option>
                            <option value="500" <?= ((int)($punto['radio_metros'] ?? 0) === 500 ? 'selected' : '') ?>>500 m</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Fila 2: metadatos + botón guardar -->
            <div class="row mt-3">
                <div class="col">
                    <?php if (!$esNuevo && !empty($punto['fecha_creacion'])): ?>
                        <?php
                            $fechaObj = new DateTime($punto['fecha_creacion']);
                            $fecha = $fechaObj->format('d-m-Y');
                            $hora  = $fechaObj->format('H:i:s');

                            $fechaObjAct = new DateTime($punto['fecha_actualizacion']);
                            $fechaAct = $fechaObjAct->format('d-m-Y');
                            $horaAct  = $fechaObjAct->format('H:i:s');
                        ?>
                        <div class="meta-box">
                            <p>📅 Fecha creación: <span><?= $fecha ?></span> # ⏰ Hora creación: <span><?= $hora ?></span></p>
                            <p>📅 Última actualización: <span><?= $fechaAct ?></span> # ⏰ Hora actualización: <span><?= $horaAct ?></span></p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col text-right">
                    <button type="submit" id="btnGuardar" class="btn btn-success" <?= $disabledAttr ?>>
                        <?= $esNuevo ? 'Crear Punto de Control' : 'Guardar cambios' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
