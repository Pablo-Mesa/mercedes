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
?>

<!-- barra superior horizontal -->
<div class="row-bar dashboard-topbar-bar"
     id="sse-dashboard-root"
     data-anio="<?= $anioActivo ?>"
     data-mes="<?= $mesSeleccionado ?>"
     data-punto-control-id="<?= $puntoControlId ?>"
     data-grupo-id="<?= $grupoSeleccionado !== null ? (int) $grupoSeleccionado : '' ?>"
     data-ultimo-id="<?= (int) ($ultimoIdMes ?? 0) ?>"
     data-stream-url="<?= BASE_PATH ?>/dashboard/stream">

  <!-- titulo punto de control -->
  <?php if (!empty($toolAsistenciasEnabled)): ?>
    <p class="p-p0 row-left">
      <span class="font-basic" style="display:inline-flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <span class="img-nav-icon"><?= render_icon('puntodecontrol', 'nav-icon') ?></span>
        <span>Punto de control:</span>
        <span class="badge-filtro">
          <?= htmlspecialchars($puntoDeControl['titulo'] ?? 'No asignado') ?>
        </span>
      </span>
    </p>
  <?php endif; ?>

  <!-- formulario (mes/empresa) -->
  <form method="get"
        action="<?= BASE_PATH ?>/dashboard"
        class="mes-selector row-right"
        onsubmit="if(!this.grupo_id.value){this.grupo_id.disabled=true;}">
    <!-- lista meses -->
    <label for="mes">
      <span class="img-nav-icon"><?= render_icon('calendario', 'nav-icon') ?></span>
      <span>Mes:</span>
    </label>
    <select name="mes" id="mes" onchange="this.form.submit()" class="select-grupo">
        <?php for ($m = 1; $m <= $mesMaximo; $m++): ?>
            <option value="<?= $m ?>" <?= ($m === $mesSeleccionado) ? 'selected' : '' ?>>
                <?= $meses[$m] ?>
            </option>
        <?php endfor; ?>
    </select>

    <!-- lista de empresas -->
    <label for="grupo_id">
      <span class="img-nav-icon"><?= render_icon('empresas', 'nav-icon') ?></span>
      <span>Empresa:</span>
    </label>
    <select name="grupo_id" id="grupo_id" onchange="this.form.submit()" class="select-grupo">
      <option value="">Todas</option>
      <?php foreach ($grupos as $g): ?>
          <option value="<?= (int) $g['id_grupo'] ?>"
            <?= ($grupoSeleccionado === (int) $g['id_grupo']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($g['nombre']) ?>
          </option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<!-- Tabla diaria -->
<div class="tabla-wrapper">
  <table class="tabla-dashboard">
    <thead>
      <tr>
        <th><span class="img-nav-icon"><?= render_icon('empresas', 'nav-icon') ?></span></th>
        <th><span class="img-nav-icon"><?= render_icon('calendario', 'nav-icon') ?></span></th>
        <th><span class="img-nav-icon"><?= render_icon('riders', 'nav-icon') ?></span></th>
        <th><span class="img-nav-icon"><?= render_icon('tarifas', 'nav-icon') ?></span></th>
      </tr>
      <tr>
        <th>Empresa</th>
        <th>Día</th>
        <th>Deliverys activos</th>
        <th>Total costo</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($produccionesPorDia)): ?>
        <tr>
          <td colspan="4" style="text-align:center; padding:18px; color: var(--color-text-muted);">
            No se registraron servicios en <?= htmlspecialchars($meses[$mesSeleccionado] ?? '') ?> <?= $anioActivo ?> para este punto de control.
          </td>
        </tr>
      <?php else: ?>
        <?php foreach ($produccionesPorDia as $dia): ?>
          <tr>
            <td>
              <img src="<?= BASE_PATH ?>/public/uploads/grupos/<?= htmlspecialchars($dia['grupo_icono'] ?: 'default.png') ?>"
                   alt="icono grupo" style="height:20px;vertical-align:middle;margin-right:5px;">
              <?= htmlspecialchars($dia['grupo_nombre']) ?>
            </td>
            <td><?= date('d/m/Y', strtotime($dia['dia'])) ?></td>
            <td><?= (int) $dia['deliverys_activos'] ?></td>
            <td>Gs. <?= number_format((float) $dia['total_costo'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
    <tfoot>
      <tr>
        <td colspan="2"><strong>Totales</strong></td>
        <td><?= (int) ($totales['deliverys_activos'] ?? 0) ?></td>
        <td>Gs. <?= number_format((float) ($totales['total_costo'] ?? 0), 0, ',', '.') ?></td>
      </tr>
    </tfoot>
  </table>
</div>

<!-- Resumen mensual -->
<div class="resumen-produccion">
    <!-- Badge de grupo con icono -->
    <p>
      <span class="img-nav-icon"><?= render_icon('empresas', 'nav-icon') ?></span> Empresa:
      <?php if ($grupoSeleccionado): ?>
        <?php
          $grupoData = array_filter($grupos, static fn($g) => (int) $g['id_grupo'] === $grupoSeleccionado);
          $grupoData = reset($grupoData);
        ?>
        <?php if ($grupoData): ?>
          <span class="badge-filtro">
            <img src="<?= BASE_PATH ?>/public/uploads/grupos/<?= htmlspecialchars($grupoData['icono'] ?: 'default.png') ?>"
                 alt="icono grupo" class="badge-icon">
            <?= htmlspecialchars($grupoData['nombre']) ?>
          </span>
        <?php else: ?>
          Todas las empresas
        <?php endif; ?>
      <?php else: ?>
        Todas las empresas
      <?php endif; ?>
    </p>
    <p><span class="img-nav-icon"><?= render_icon('riders', 'nav-icon') ?></span> Deliverys activos en el mes: <?= (int) ($resumenMensual['deliverys_activos_mes'] ?? 0) ?></p>
    <p><span class="img-nav-icon"><?= render_icon('envios', 'nav-icon') ?></span> Total envíos en el mes: <?= (int) ($resumenMensual['total_envios_mes'] ?? 0) ?></p>
    <p><span class="img-nav-icon"><?= render_icon('tarifas', 'nav-icon') ?></span> Costo total del mes: Gs. <?= number_format((float) ($resumenMensual['total_costo_mes'] ?? 0), 0, ',', '.') ?></p>
</div>

<script src="<?= BASE_PATH ?>/public/js/notificaciones-audio.js"></script>
<script src="<?= BASE_PATH ?>/public/js/dashboard-sse.js?v=2"></script>
