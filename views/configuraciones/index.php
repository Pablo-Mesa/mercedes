<?php
/**
 * views/configuraciones/index.php
 * Vista geográfica interactiva de Puntos de Control (Mapa Leaflet + Ficha de detalle).
 * Variable disponible: $puntos (array)
 */
$puntosJson = htmlspecialchars(
    json_encode($puntos ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
    ENT_QUOTES,
    'UTF-8'
);
$puntoTopbarId = class_exists('ContextoService') ? (int)ContextoService::getPuntoControlActivoId() : 0;
?>
<div class="page-header page-header-actions">
    <div>
        <p>Visualiza las bases operativas, su radio de cobertura y gestiona su estado.</p>
    </div>
    <a href="<?= BASE_PATH ?>/punto-control/crear" class="btn btn-primary">
        + Nuevo Punto de Control
    </a>
</div>

<?php if (!empty($puntos)): ?>
    <div id="puntosControlExplorer"
         class="panel"
         data-puntos="<?= $puntosJson ?>"
         data-punto-topbar-id="<?= $puntoTopbarId ?>">
        <div class="panel-body">
            <!-- Barra de acceso rápido por sede -->
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:14px;">
                <div id="puntosChipsBar" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                    <?php foreach ($puntos as $p): ?>
                        <?php $estaActivo = (int)($p['activo'] ?? 1) === 1; ?>
                        <button type="button"
                                class="btn btn-outline btn-small js-chip-punto"
                                data-id="<?= (int)$p['id'] ?>"
                                style="display:inline-flex; align-items:center; gap:6px;">
                            <span style="width:8px; height:8px; border-radius:50%; background:<?= $estaActivo ? '#16a34a' : '#dc2626' ?>;"></span>
                            <span><?= htmlspecialchars($p['titulo']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="btnEncuadrarTodos" class="btn btn-outline btn-small">
                    Ver todos en el mapa
                </button>
            </div>

            <!-- Distribución 2 columnas: Mapa (izq) + Tarjeta de detalle (der) -->
            <div class="row" style="align-items:stretch;">
                <div class="col" style="flex: 1 1 62%; min-width: 280px;">
                    <div id="mapPuntosControl" class="map" style="height: 430px; border-radius: 10px;"></div>
                    <small class="text-muted" style="display:block; margin-top:6px;">
                        Haz clic en un marcador o en un punto superior para ver su ficha completa y acciones.
                    </small>
                </div>

                <div class="col" style="flex: 1 1 34%; min-width: 260px;">
                    <div id="detallePuntoCard"
                         style="border:1px solid var(--color-border, #e2e8f0); border-radius:10px; padding:16px; height:100%; display:flex; flex-direction:column; justify-content:space-between; background:var(--color-surface, #fff);">
                        <div>
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; margin-bottom:12px;">
                                <h3 id="cardPuntoTitulo" style="margin:0; font-size:1.15rem;">—</h3>
                                <span id="cardPuntoEstado" class="badge badge-success">Activo</span>
                            </div>

                            <div style="display:flex; flex-direction:column; gap:10px; font-size:0.92rem;">
                                <div>
                                    <small style="color:var(--color-text-muted); display:block;">Barrio / Dirección</small>
                                    <strong id="cardPuntoBarrio">—</strong>
                                    <div id="cardPuntoDireccion" style="color:var(--color-text-muted);">—</div>
                                </div>

                                <div>
                                    <small style="color:var(--color-text-muted); display:block;">Contacto</small>
                                    <span id="cardPuntoContacto">—</span>
                                </div>

                                <div style="display:flex; gap:16px; flex-wrap:wrap;">
                                    <div>
                                        <small style="color:var(--color-text-muted); display:block;">Radio de geocerca</small>
                                        <span id="cardPuntoRadio" class="badge badge-role">100 m</span>
                                    </div>
                                    <div>
                                        <small style="color:var(--color-text-muted); display:block;">Coordenadas</small>
                                        <span id="cardPuntoCoords" style="font-family:'JetBrains Mono', monospace; font-size:12px;">—</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="actions-cell" style="margin-top:18px; padding-top:12px; border-top:1px solid var(--color-border, #e2e8f0); display:flex; gap:8px; justify-content:flex-end;">
                            <a id="cardBtnEditar" href="#" class="btn btn-outline btn-small">
                                Editar
                            </a>
                            <button type="button"
                                    id="cardBtnToggle"
                                    class="btn btn-small btn-danger js-toggle-punto"
                                    data-id="0"
                                    data-activo="0"
                                    data-titulo="">
                                Desactivar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="panel table-panel" tabindex="0">
        <div class="empty-state">
            <p>Aún no hay puntos de control registrados.</p>
            <a href="<?= BASE_PATH ?>/punto-control/crear" class="btn btn-primary mt-2">
                Crear primer Punto de Control
            </a>
        </div>
    </div>
<?php endif; ?>
