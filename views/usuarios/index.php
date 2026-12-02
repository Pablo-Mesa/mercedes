<?php
/**
 * views/usuarios/index.php
 * Vista pura de listado de usuarios. Se inyecta dentro del Layout Maestro.
 * Variable disponible: $usuarios
 */
?>

<div class="page-header page-header-actions">
    <div>
        <p>Administra las cuentas del sistema. Los cambios de estado son reversibles.</p>
    </div>
    <a href="<?= BASE_PATH ?>/usuarios/crear" class="btn btn-primary btn-nuevo">+ Nuevo usuario</a>
</div>

<div class="panel table-panel" tabindex="0" role="region" aria-label="Tabla de usuarios">
    <table class="data-table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Estado</th>
                <th class="text-center">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($usuarios)): ?>
                <tr>
                    <td colspan="7" class="empty-state">Todavía no hay usuarios registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge badge-role"><?= htmlspecialchars($u['role_name'] ?? '—') ?></span></td>
                        <!-- <td><?= htmlspecialchars($u['cargo_name'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($u['documento_tipo'] . ' ' . $u['documento_numero']) ?></td> -->
                        <td>
                            <?php if ((int)$u['is_active'] === 1): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-muted">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions-cell">
                            <a href="<?= BASE_PATH ?>/usuarios/editar?id=<?= (int)$u['id'] ?>" class="btn btn-small">Editar</a>
                            <form method="post" action="<?= BASE_PATH ?>/usuarios/estado" class="csrf-action-form">
                                <?= CsrfProtection::field() ?>
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-small <?= ((int)$u['is_active'] === 1) ? 'btn-danger-outline' : 'btn-success-outline' ?>">
                                    <?= ((int)$u['is_active'] === 1) ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
