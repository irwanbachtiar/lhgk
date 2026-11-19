<?php if(auth()->user()?->isSuperAdmin()): ?>
    <a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-light btn-sm me-2">
        <i class="bi bi-people-fill"></i> Kelola User
    </a>
    <a href="<?php echo e(route('admin.login.logs')); ?>" class="btn btn-light btn-sm me-2">
        <i class="bi bi-clock-history"></i> Log Login
    </a>
<?php endif; ?>
<span class="text-white small me-2">
    <i class="bi bi-person-circle"></i> <?php echo e(auth()->user()?->name); ?>

    <span class="badge bg-light text-dark"><?php echo e(auth()->user()?->roleLabel()); ?></span>
</span>
<form method="POST" action="<?php echo e(route('logout')); ?>" class="d-inline">
    <?php echo csrf_field(); ?>
    <button type="submit" class="btn btn-outline-light btn-sm">
        <i class="bi bi-box-arrow-right"></i> Logout
    </button>
</form>
<?php /**PATH /Users/irwan/Downloads/project ai/lhgk/resources/views/partials/user-menu-inline.blade.php ENDPATH**/ ?>