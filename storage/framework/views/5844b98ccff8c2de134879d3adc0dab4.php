<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendapatan SAP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-card { border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .filter-section { background: white; padding: 15px; border-radius: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .table-container { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        
        /* Global Loading Animation */
        .global-loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(3px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease-in;
        }
        .global-loading-content {
            background: white;
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideIn 0.4s ease-out;
            max-width: 300px;
        }
        .global-loading-spinner {
            width: 60px;
            height: 60px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        .global-loading-text {
            color: #333;
            font-weight: 500;
            font-size: 16px;
            margin: 0;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideIn {
            from { transform: translateY(-30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Global Loading Overlay -->
    <div id="globalLoading" class="global-loading-overlay">
        <div class="global-loading-content">
            <div class="global-loading-spinner"></div>
            <p class="global-loading-text" id="loadingText">Memproses data...</p>
        </div>
    </div>

    <nav class="navbar navbar-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-cash-stack"></i> Pendapatan SAP</span>
            <div>
                <a href="<?php echo e(route('monitoring.nota')); ?>" class="btn btn-light btn-sm me-2">
                    <i class="bi bi-file-earmark-text"></i> Monitoring Nota
                </a>
                <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-light btn-sm">
                    <i class="bi bi-graph-up-arrow"></i> Dashboard LHGK
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <?php if(session('missingTable') || isset($missingTable) && $missingTable): ?>
            <div class="alert alert-danger">
                <strong>Kesalahan:</strong> Tabel <code>pendapatan_sap</code> tidak ditemukan pada koneksi <code>dashboard_phinnisi</code>.
                <?php if(session('missingTableError')): ?>
                    <div class="mt-2"><small class="text-muted"><?php echo e(session('missingTableError')); ?></small></div>
                <?php elseif(isset($missingTableError)): ?>
                    <div class="mt-2"><small class="text-muted"><?php echo e($missingTableError); ?></small></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="filter-section">
            <form method="GET" action="<?php echo e(route('pendapatan.sap')); ?>" class="row align-items-center">
                <div class="col-md-2">
                    <label class="form-label"><i class="bi bi-funnel"></i> Filter:</label>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-building"></i> Cabang:</label>
                    <select name="cabang" class="form-select filter-input">
                        <option value="all" <?php echo e($selectedCabang == 'all' ? 'selected' : ''); ?>>Semua Cabang</option>
                        <?php $__currentLoopData = $allBranches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($branch); ?>" <?php echo e($selectedCabang == $branch ? 'selected' : ''); ?>><?php echo e(Str::limit($branch, 80)); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-calendar-range"></i> Periode:</label>
                    <div class="d-flex">
                        <select name="periode" class="form-select filter-input">
                            <option value="all" <?php echo e($selectedPeriode == 'all' ? 'selected' : ''); ?>>Semua Periode</option>
                            <?php $__currentLoopData = $periods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($p); ?>" <?php echo e($selectedPeriode == $p ? 'selected' : ''); ?>><?php echo e($p); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <button type="button" class="btn btn-primary ms-2" onclick="showGlobalLoading(); this.closest('form').submit();">Apply</button>
                    </div>
                </div>
                <div class="col-md-2">
                    <?php if($selectedPeriode != 'all' || $selectedCabang != 'all'): ?>
                        <a href="<?php echo e(route('pendapatan.sap')); ?>" class="btn btn-outline-secondary mt-4"><i class="bi bi-x-circle"></i> Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="row mb-4">
            <?php if($selectedPeriode == 'all' && $selectedCabang == 'all'): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle fs-1"></i>
                        <h5 class="mt-3">Silakan pilih filter Cabang atau Periode untuk melihat data Pendapatan SAP</h5>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-md-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <h3 class="text-primary"><?php echo e(number_format($totalNota)); ?></h3>
                            <p class="mb-0"><i class="bi bi-file-earmark-text"></i> Total Nota (distinct No Faktur)</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card stat-card">
                        <div class="card-body text-center">
                            <h3 class="text-success">Rp <?php echo e(number_format($pendapatanPandu, 0, ',', '.')); ?></h3>
                            <p class="mb-0"><i class="bi bi-cash-coin"></i> Pendapatan Pandu (GL 4010200000 / 4110200000)</p>
                            <small class="text-muted">Mengabaikan baris dengan cust_no kosong</small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="table-container">
            <h5><i class="bi bi-info-circle"></i> Catatan</h5>
            <p class="text-muted">Halaman ini mengambil data dari koneksi <strong>dashboard_phinnisi</strong> tabel <strong>pendapatan_sap</strong>. Filter Cabang mengacu pada tabel <strong>profit_center</strong>. Jika struktur tabel berbeda, beberapa nilai mungkin kosong.</p>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    
    <script>
        // Global Loading Functions
        function showGlobalLoading(message = 'Memproses data...') {
            const overlay = document.getElementById('globalLoading');
            const text = document.getElementById('loadingText');
            if (overlay) {
                if (text) text.textContent = message;
                overlay.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }
        
        function hideGlobalLoading() {
            const overlay = document.getElementById('globalLoading');
            if (overlay) {
                overlay.style.display = 'none';
                document.body.style.overflow = '';
            }
        }
        
        // Auto-show loading for form submissions
        document.addEventListener('DOMContentLoaded', function() {
            // Handle form submissions with loading
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function() {
                    showGlobalLoading('Memproses permintaan...');
                });
            });
            
            // Handle select onchange submissions
            const selects = document.querySelectorAll('select[onchange*="submit"]');
            selects.forEach(select => {
                select.addEventListener('change', function() {
                    showGlobalLoading('Memuat data...');
                });
            });
        });
    </script>
</body>
</html><?php /**PATH /Users/irwan/Downloads/project ai/lhgk/resources/views/pendapatan-sap.blade.php ENDPATH**/ ?>