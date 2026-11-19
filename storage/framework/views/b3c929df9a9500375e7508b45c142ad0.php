<nav class="navbar navbar-dark mb-4">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1"><i class="bi <?php echo e($icon ?? 'bi-speedometer2'); ?>"></i> <?php echo e($title ?? ''); ?></span>
        <div class="d-flex align-items-center gap-2">
            <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-light btn-sm">
                <i class="bi bi-graph-up-arrow"></i> Dashboard LHGK
            </a>
            <?php if(auth()->user()?->isSuperAdmin()): ?>
                <a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-light btn-sm">
                    <i class="bi bi-people-fill"></i> Kelola User
                </a>
                <a href="<?php echo e(route('admin.login.logs')); ?>" class="btn btn-light btn-sm">
                    <i class="bi bi-clock-history"></i> Log Login
                </a>
            <?php endif; ?>
            <span class="text-white small">
                <i class="bi bi-person-circle"></i> <?php echo e(auth()->user()?->name); ?>

                <span class="badge bg-light text-dark ms-1"><?php echo e(auth()->user()?->roleLabel()); ?></span>
            </span>
            <form method="POST" action="<?php echo e(route('logout')); ?>" class="d-inline">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </button>
            </form>
        </div>
    </div>
</nav>
<?php /**PATH /Users/irwan/Downloads/project ai/lhgk/resources/views/partials/user-menu.blade.php ENDPATH**/ ?>