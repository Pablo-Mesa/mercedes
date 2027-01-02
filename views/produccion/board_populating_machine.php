<?php
$fechaMaquina     = $fechaMaquina ?? date('Y-m-d');
$resultadoMaquina = $resultadoMaquina ?? null;
$errorMaquina     = $errorMaquina ?? null;
$esAdmin          = (bool) ($esAdmin ?? false);
$puntoControlId   = (int) ($puntoControlId ?? 0);
$cantidadRiders   = (int) ($cantidadRiders ?? 4);
?>

<section class="content-wrap" aria-labelledby="board-populating-title">
  <div class="rs-header">
    <div>
      <h1 id="board-populating-title" style="margin:0;">Máquina Pobladora Integral</h1>
      <p class="rs-period">
        Generador de datos de prueba en cascada para SolverApp
        (Contraseña riders: <strong>Solver1234*</strong>)
      </p>
    </div>
  </div>

  <?php if ($errorMaquina !== null): ?>
    <div role="alert" class="panel mb-2" style="border-left: 4px solid #dc2626; background: #fef2f2;">
      <strong>No se completó el poblado.</strong>
      <p style="margin: 6px 0 0;"><?= htmlspecialchars($errorMaquina, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
  <?php elseif (is_array($resultadoMaquina)): ?>
    <div role="status" class="panel mb-2" style="border-left: 4px solid #16a34a; background: #f0fdf4;">
      <strong>Operación completada correctamente.</strong>
      <ul style="margin: 8px 0 0 18px; line-height: 1.6;">
        <?php if (!empty($resultadoMaquina['punto_control'])): ?>
          <li>Punto de control: <strong><?= htmlspecialchars($resultadoMaquina['punto_control']['titulo'], ENT_QUOTES, 'UTF-8') ?></strong> (ID #<?= (int) $resultadoMaquina['punto_control']['id'] ?>)</li>
        <?php endif; ?>
        <?php if (isset($resultadoMaquina['grupos_creados'])): ?>
          <li>Empresas creadas: <strong><?= (int) $resultadoMaquina['grupos_creados'] ?></strong> | Turnos: <strong><?= (int) ($resultadoMaquina['turnos_creados'] ?? 0) ?></strong> | Tarifarios: <strong><?= (int) ($resultadoMaquina['tarifarios_creados'] ?? 0) ?></strong> (<?= (int) ($resultadoMaquina['detalles_tarifa'] ?? 0) ?> rangos)</li>
        <?php endif; ?>
        <?php if (isset($resultadoMaquina['riders_creados'])): ?>
          <li>Riders creados y activados: <strong><?= (int) $resultadoMaquina['riders_creados'] ?></strong> (Contraseña: <code><?= htmlspecialchars($resultadoMaquina['password_riders'] ?? 'Solver1234*', ENT_QUOTES, 'UTF-8') ?></code>)</li>
        <?php endif; ?>
        <?php if (isset($resultadoMaquina['asistencias_creadas'])): ?>
          <li>Llegadas (<code>entrada</code>) registradas: <strong><?= (int) $resultadoMaquina['asistencias_creadas'] ?></strong></li>
        <?php endif; ?>
        <?php if (isset($resultadoMaquina['registros_creados']) && (int) $resultadoMaquina['registros_creados'] > 0): ?>
          <li>Producción generada: <strong><?= (int) $resultadoMaquina['registros_creados'] ?></strong> registros para <strong><?= (int) $resultadoMaquina['riders_procesados'] ?></strong> riders</li>
        <?php endif; ?>
      </ul>

      <?php if (!empty($resultadoMaquina['riders_lista'])): ?>
        <div class="rs-table-wrap" style="margin-top: 12px;">
          <table class="rs-table" style="min-width: 460px;">
            <thead>
              <tr>
                <th class="rs-text-left">ID</th>
                <th class="rs-text-left">Rider</th>
                <th class="rs-text-left">Email (Login Web/APK)</th>
                <th class="rs-text-center">CI</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($resultadoMaquina['riders_lista'] as $r): ?>
                <tr>
                  <td class="rs-text-left">#<?= (int) $r['id'] ?></td>
                  <td class="rs-text-left"><?= htmlspecialchars($r['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="rs-text-left"><code><?= htmlspecialchars($r['email'], ENT_QUOTES, 'UTF-8') ?></code></td>
                  <td class="rs-text-center"><?= htmlspecialchars($r['ci'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if ($esAdmin): ?>
    <!-- MODO 1: POBLADO INTEGRAL EN CASCADA -->
    <div class="panel mb-2">
      <h2 style="margin-top:0; font-size: 1.15rem;">1. Poblado Integral en Cascada (Sistema Completo)</h2>
      <p style="color: var(--color-text-muted); margin-bottom: 12px;">
        Crea automáticamente un nuevo <strong>Punto de Control</strong>, <strong>2 Empresas</strong>, <strong>6 Turnos</strong>, <strong>2 Tarifarios activos</strong>, <strong>Riders activos</strong>, <strong>Llegadas</strong> y (opcionalmente) <strong>Producción</strong> en la fecha elegida.
      </p>

      <form method="post" action="<?= BASE_PATH ?>/produccion/board-populating-machine" class="filter-form">
        <?= CsrfProtection::field() ?>
        <input type="hidden" name="modo" value="completo">

        <label for="fecha-completo">Fecha operativa:</label>
        <input type="date" id="fecha-completo" name="fecha" class="form-control"
               value="<?= htmlspecialchars($fechaMaquina, ENT_QUOTES, 'UTF-8') ?>" required>

        <label for="cantidad-riders-completo">Riders a crear:</label>
        <input type="number" id="cantidad-riders-completo" name="cantidad_riders" class="form-control"
               min="1" max="20" value="<?= $cantidadRiders ?>" style="width: 90px;" required>

        <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
          <input type="checkbox" name="incluir_produccion" value="1" checked>
          Incluir producción del día
        </label>

        <button class="btn btn-primary" type="submit">Ejecutar Poblado Completo</button>
      </form>
    </div>
  <?php endif; ?>

  <!-- MODO 2: POBLADO SELECTIVO SOBRE EL CONTEXTO ACTIVO -->
  <div class="panel">
    <h2 style="margin-top:0; font-size: 1.15rem;">
      2. Poblado Selectivo (Punto de Control Activo: #<?= $puntoControlId > 0 ? $puntoControlId : 'Sin seleccionar' ?>)
    </h2>
    <p style="color: var(--color-text-muted); margin-bottom: 14px;">
      Ejecuta pasos individuales sobre el Punto de Control activo seleccionado en la barra superior.
    </p>

    <form method="post" action="<?= BASE_PATH ?>/produccion/board-populating-machine" class="filter-form" style="flex-wrap: wrap; gap: 10px;">
      <?= CsrfProtection::field() ?>

      <label for="fecha-selectivo">Fecha:</label>
      <input type="date" id="fecha-selectivo" name="fecha" class="form-control"
             value="<?= htmlspecialchars($fechaMaquina, ENT_QUOTES, 'UTF-8') ?>" required>

      <?php if ($esAdmin): ?>
        <label for="cantidad-riders-sel">Cant. Riders:</label>
        <input type="number" id="cantidad-riders-sel" name="cantidad_riders" class="form-control"
               min="1" max="20" value="<?= $cantidadRiders ?>" style="width: 85px;">

        <button class="btn btn-outline" type="submit" name="modo" value="estructura">
          + Empresas, Turnos y Tarifas
        </button>

        <button class="btn btn-outline" type="submit" name="modo" value="riders">
          + Crear y Activar Riders
        </button>
      <?php endif; ?>

      <button class="btn btn-outline" type="submit" name="modo" value="llegadas">
        + Registrar Llegadas
      </button>

      <button class="btn btn-warning" type="submit" name="modo" value="produccion">
        + Poblar Producción
      </button>
    </form>
  </div>
</section>
