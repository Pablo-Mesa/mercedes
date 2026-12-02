<?php
/**
 * views/riders/index.php
 * Vista pura de listado de riders. Se inyecta dentro del Layout Maestro.
 * Variable disponible: $riders
 */ 
?>
<div class="page-header page-header-actions">
    <div>
        <p>Administra los riders del sistema. Los cambios en su estado son reversibles.</p>
    </div>
    <a href="<?= BASE_PATH ?>/riders/crear" class="btn btn-primary btn-nuevo">+ Nuevo rider</a>
</div>

<section class="panel table-panel" aria-label="Tabla de riders">
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Teléfono</th>
                <th>Foto de perfil</th>
                <th>Estado</th>
                <th>Activacion</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($riders)): ?>
                <?php foreach ($riders as $r): ?>
                    <tr>
                        <td><?= (int)$r['id']; ?></td>
                        <td><?= htmlspecialchars($r['name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($r['phone'] ?? ''); ?></td>
                        <td>
                            <img src="<?= BASE_PATH ?>/public/uploads/riders/<?= !empty($r['foto_perfil'])
                                ? htmlspecialchars($r['foto_perfil']) 
                                : 'default.png' ?>" 
                                alt="Foto de <?= htmlspecialchars($r['name']); ?>" 
                                class="avatar-sm">
                        </td>
                        <td>
                            <?php if ((int)$r['is_active'] === 1): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($r['activated_at'])): ?>
                                <span class="badge badge-success">
                                    Activado
                                </span>
                            <?php else: ?>
                                <form method="post" action="<?= BASE_PATH ?>/riders/sendActivation" target="_blank" class="csrf-action-form">
                                    <?= CsrfProtection::field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-small btn-info-outline">Activar por WhatsApp</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= BASE_PATH ?>/riders/editar?id=<?= (int)$r['id'] ?>" class="btn btn-small">Editar</a>
                            <form method="post" action="<?= BASE_PATH ?>/riders/toggleStatus" class="csrf-action-form">
                                <?= CsrfProtection::field() ?>
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="btn btn-small <?= ((int)$r['is_active'] === 1) ? 'btn-danger-outline' : 'btn-success-outline' ?>">
                                    <?= ((int)$r['is_active'] === 1) ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center">No se encontraron registros.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
