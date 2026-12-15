<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\RegionalController;
use App\Http\Controllers\TrafikController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\SarprasController;
use App\Http\Controllers\AnperController;
use App\Http\Controllers\SapController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\GpsController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\SummaryTundaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\LoginLogController;
use App\Models\Lhgk;

// Landing page / Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Fitur landing page & login DINONAKTIFKAN SEMENTARA.
// Untuk mengaktifkan kembali: bungkus semua route di bawah ini dengan
// Route::middleware(['auth', 'role.access'])->group(function () { ... });

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard-operasional', [DashboardController::class, 'operasional'])->name('dashboard.operasional');
Route::get('/dashboard-operasional/export', [DashboardController::class, 'exportOperasional'])->name('dashboard.operasional.export');
Route::get('/analisis-kelelahan', [DashboardController::class, 'analisisKelelahan'])->name('analisis.kelelahan');
Route::post('/upload-csv', [DashboardController::class, 'uploadCsv'])->name('upload.csv');
Route::get('/export-departure-delay', [DashboardController::class, 'exportDepartureDelay'])->name('export.departure.delay');
Route::get('/export-status-nota', [DashboardController::class, 'exportStatusNota'])->name('export.status.nota');
Route::get('/export-waiting-time', [DashboardController::class, 'exportWaitingTime'])->name('export.waiting.time');
Route::get('/export-durasi-pemanduan-0', [DashboardController::class, 'exportDurasiPemanduan0'])->name('export.durasi.pemanduan.0');
Route::get('/export-anomali', [DashboardController::class, 'exportAnomali'])->name('export.anomali');
Route::get('/export-mismatch', [DashboardController::class, 'exportMismatch'])->name('export.mismatch');
Route::get('/export-pandu-set-not-realization', [DashboardController::class, 'exportPanduSetNotRealization'])->name('export.pandu.set.not.realization');
Route::get('/export-siklus-pelayanan', [DashboardController::class, 'exportSiklusPelayanan'])->name('export.siklus.pelayanan');
Route::get('/export-deploy-vs-realisasi', [DashboardController::class, 'exportDeployVsRealisasi'])->name('export.deploy.vs.realisasi');
Route::get('/export-pendapatan-dermaga', [DashboardController::class, 'exportPendapatanDermaga'])->name('export.pendapatan.dermaga');
Route::get('/export-pendapatan-dermaga-summary', [DashboardController::class, 'exportPendapatanDermagaSummary'])->name('export.pendapatan.dermaga.summary');
Route::get('/export-non-pelayanan-tunda', [DashboardController::class, 'exportNonPelayananTunda'])->name('export.non.pelayanan.tunda');
Route::get('/export-backdate', [DashboardController::class, 'exportBackdate'])->name('export.backdate');
Route::get('/export-realisasi-web', [DashboardController::class, 'exportRealisasiWeb'])->name('export.realisasi.web');

// Monitoring Nota routes
Route::get('/monitoring-nota', [NotaController::class, 'index'])->name('monitoring.nota');
Route::post('/upload-nota-csv', [NotaController::class, 'uploadCsv'])->name('upload.nota.csv');
Route::post('/upload-tunda-csv', [NotaController::class, 'uploadTundaCsv'])->name('upload.tunda.csv');
Route::get('/get-nota-batal-data', [NotaController::class, 'getNotaBatalData'])->name('get.nota.batal.data');
Route::get('/export-nota-batal', [NotaController::class, 'exportNotaBatal'])->name('export.nota.batal');
Route::get('/export-top-shipping-agent', [NotaController::class, 'exportTopShippingAgents'])->name('export.top.shipping.agent');
Route::get('/export-pemanduan-lokasi-summary', [NotaController::class, 'exportPemanduanLokasiSummary'])->name('export.pemanduan.lokasi.summary');
Route::get('/export-tunda-lokasi-summary', [NotaController::class, 'exportTundaLokasiSummary'])->name('export.tunda.lokasi.summary');
Route::get('/get-pnbp-data', [NotaController::class, 'getPnbpData'])->name('get.pnbp.data');
Route::get('/export-pnbp', [NotaController::class, 'exportPnbp'])->name('export.pnbp');
Route::get('/gps', [GpsController::class, 'index'])->name('gps');
Route::get('/export-gps', [GpsController::class, 'exportGrid'])->name('export.gps');

// Ship Contribution Analytics
Route::get('/contribution', [ContributionController::class, 'index'])->name('contribution');
Route::get('/export-contribution', [ContributionController::class, 'export'])->name('export.contribution');

// Summary Tunda
Route::get('/summary-tunda', [SummaryTundaController::class, 'index'])->name('summary.tunda');
Route::get('/export-summary-tunda', [SummaryTundaController::class, 'export'])->name('export.summary.tunda');

// User Management & Login Log (Super Admin only)
Route::get('/admin/users', [UserManagementController::class, 'index'])->name('admin.users.index');
Route::get('/admin/users/create', [UserManagementController::class, 'create'])->name('admin.users.create');
Route::post('/admin/users', [UserManagementController::class, 'store'])->name('admin.users.store');
Route::get('/admin/users/{user}/edit', [UserManagementController::class, 'edit'])->name('admin.users.edit');
Route::put('/admin/users/{user}', [UserManagementController::class, 'update'])->name('admin.users.update');
Route::delete('/admin/users/{user}', [UserManagementController::class, 'destroy'])->name('admin.users.destroy');
Route::get('/admin/login-logs', [LoginLogController::class, 'index'])->name('admin.login.logs');

// Pendapatan SAP
Route::get('/pendapatan-sap', [NotaController::class, 'pendapatanSap'])->name('pendapatan.sap');

// Data SAP ZFI039
Route::get('/sap', [SapController::class, 'index'])->name('sap');

// Regional Revenue routes
Route::get('/regional-revenue', [RegionalController::class, 'index'])->name('regional.revenue');
Route::get('/regional-detail', [RegionalController::class, 'detail'])->name('regional.detail');
Route::get('/regional-detail/export-excel', [RegionalController::class, 'exportExcel'])->name('regional.detail.export');
Route::get('/regional-sharing', [RegionalController::class, 'sharing'])->name('regional.sharing');
Route::get('/regional-sharing/detail', [RegionalController::class, 'sharingDetail'])->name('regional.sharing.detail');
Route::get('/regional-sharing/export', [RegionalController::class, 'exportSharingExcel'])->name('regional.sharing.export');

// Trafik (dashboard_phinnisi.trafik)
Route::get('/trafik', [TrafikController::class, 'index'])->name('trafik');

// Summary
Route::get('/summary', [SummaryController::class, 'index'])->name('summary');
Route::get('/summary-lhgk', [SummaryController::class, 'summaryLhgk'])->name('summary.lhgk');
Route::get('/sarpras', [SarprasController::class, 'index'])->name('sarpras');

// Pendapatan Per Anak Perusahaan
Route::get('/anper', [AnperController::class, 'index'])->name('anper');

// Visitor Monitoring routes
Route::get('/visitors', [VisitorController::class, 'index'])->name('visitors');
Route::get('/visitors/export', [VisitorController::class, 'export'])->name('visitors.export');
Route::get('/api/visitors/stats', [VisitorController::class, 'getStats'])->name('visitors.api.stats');
Route::post('/api/visitors/location', [VisitorController::class, 'storeLocation'])->name('visitors.api.location');

// Sync Phinnisi routes (manual trigger)
Route::get('/sync-phinnisi-pandu', function() {
    try {
        Artisan::call('phinnisi:sync-pandu');
        $output = Artisan::output();
        return response()->json([
            'success' => true,
            'message' => 'Pandu sync completed',
            'output' => $output
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});

Route::get('/sync-phinnisi-tunda', function() {
    try {
        Artisan::call('phinnisi:sync-tunda');
        $output = Artisan::output();
        return response()->json([
            'success' => true,
            'message' => 'Tunda sync completed',
            'output' => $output
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});

// Debug route untuk cek periode regional
Route::get('/debug-regional-periods', function() {
    try {
        // Method 1: Current logic
        $periods1 = DB::table('pandu_prod')
            ->selectRaw('DATE_FORMAT(STR_TO_DATE(BILLING_DATE, \'%d-%m-%Y\'), \'%m-%Y\') as periode')
            ->whereNotNull('BILLING_DATE')
            ->where('BILLING_DATE', '!=', '')
            ->groupBy('periode')
            ->orderByRaw('STR_TO_DATE(CONCAT(\'01-\', periode), \'%d-%m-%Y\') DESC')
            ->pluck('periode');
        
        // Get sample data with BILLING_DATE
        $samples = DB::table('pandu_prod')
            ->select('BILLING_DATE', 'NAME_BRANCH', 'BILLING')
            ->whereNotNull('BILLING_DATE')
            ->where('BILLING_DATE', '!=', '')
            ->limit(20)
            ->get();
        
        // Check for invalid dates
        $invalidDates = DB::table('pandu_prod')
            ->select('BILLING_DATE', DB::raw('COUNT(*) as count'))
            ->whereNotNull('BILLING_DATE')
            ->where('BILLING_DATE', '!=', '')
            ->whereRaw('STR_TO_DATE(BILLING_DATE, \'%d-%m-%Y\') IS NULL')
            ->groupBy('BILLING_DATE')
            ->limit(10)
            ->get();
        
        return response()->json([
            'success' => true,
            'periods_count' => $periods1->count(),
            'periods' => $periods1,
            'sample_data' => $samples,
            'invalid_dates' => $invalidDates,
            'date_format_explanation' => 'Expected format: DD-MM-YYYY (e.g., 23-01-2026)'
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

// Debug route untuk cek data periode
Route::get('/debug-periods', function() {
    $data = Lhgk::select('PERIODE', 'NM_BRANCH', 'NM_PERS_PANDU', 'PILOT_DEPLOY')
        ->whereNotNull('PERIODE')
        ->get();
    
    return response()->json([
        'total_records' => $data->count(),
        'samples' => $data->take(20),
        'unique_periods' => Lhgk::select('PERIODE')->whereNotNull('PERIODE')->groupBy('PERIODE')->pluck('PERIODE')->sort()->values(),
        'unique_branches' => Lhgk::select('NM_BRANCH')->whereNotNull('NM_BRANCH')->groupBy('NM_BRANCH')->pluck('NM_BRANCH')->sort()->values()
    ]);
});

// Route untuk clear semua data (gunakan dengan hati-hati!)
// Dinonaktifkan: lihat permintaan non-aktifkan tombol Clear Data di section upload CSV.
Route::get('/clear-data', function() {
    return redirect('/')->with('error', 'Fitur Clear Data sedang dinonaktifkan.');
})->name('clear.data');

// Route untuk clear data corrupt (NM_BRANCH yang panjangnya lebih dari 100 karakter)
Route::get('/clear-corrupt-data', function() {
    $deleted = DB::table('lhgk')
        ->whereRaw('LENGTH(NM_BRANCH) > 100')
        ->delete();
    return redirect('/')->with('success', "Berhasil menghapus {$deleted} data corrupt");
})->name('clear.corrupt');

// Route untuk check struktur tabel pandu_prod
Route::get('/check-pandu-prod', function() {
    try {
        $columns = DB::select("SHOW COLUMNS FROM pandu_prod");
        
        $columnList = [];
        foreach ($columns as $column) {
            $columnList[] = [
                'Field' => $column->Field,
                'Type' => $column->Type,
                'Null' => $column->Null,
                'Key' => $column->Key
            ];
        }
        
        // Sample data
        $sample = DB::table('pandu_prod')->limit(3)->get();
        
        return response()->json([
            'success' => true,
            'total_columns' => count($columns),
            'columns' => $columnList,
            'sample_data' => $sample,
            'total_rows' => DB::table('pandu_prod')->count()
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});

// Route untuk cek logic total transaksi
Route::get('/check-total-transaksi', function() {
    try {
        $selectedBranch = request()->get('branch', 'REGIONAL 1 TEMBILAHAN');
        $selectedPeriode = request()->get('periode', 'all');
        
        // Method 1: Current logic (distinct count)
        $method1 = DB::table('pandu_prod')
            ->select('BILLING')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(BILLING_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->distinct()
            ->count('BILLING');
        
        // Method 2: Count distinct in query
        $method2 = DB::table('pandu_prod')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(BILLING_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->selectRaw('COUNT(DISTINCT BILLING) as total')
            ->first();
        
        // Get total rows (with duplicates)
        $totalRows = DB::table('pandu_prod')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(BILLING_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->count();
        
        // Get sample duplicate BILLINGs
        $duplicates = DB::select("
            SELECT BILLING, COUNT(*) as count, 
                   GROUP_CONCAT(DISTINCT NAME_BRANCH) as branches,
                   GROUP_CONCAT(DISTINCT BILLING_DATE) as dates
            FROM pandu_prod 
            WHERE 1=1
            " . ($selectedBranch != 'all' ? "AND NAME_BRANCH = '{$selectedBranch}'" : "") . "
            " . ($selectedPeriode != 'all' ? "AND DATE_FORMAT(STR_TO_DATE(BILLING_DATE, '%d-%m-%Y'), '%m-%Y') = '{$selectedPeriode}'" : "") . "
            GROUP BY BILLING
            HAVING count > 1
            LIMIT 10
        ");
        
        return response()->json([
            'success' => true,
            'filter' => [
                'branch' => $selectedBranch,
                'periode' => $selectedPeriode
            ],
            'results' => [
                'method_1_distinct_count' => $method1,
                'method_2_count_distinct' => $method2->total,
                'total_rows_with_duplicates' => $totalRows,
                'difference' => $totalRows - $method1
            ],
            'sample_duplicates' => $duplicates,
            'conclusion' => [
                'unique_billing' => $method1,
                'duplicate_entries' => $totalRows - $method1,
                'is_correct' => $method1 == $method2->total ? 'Yes' : 'No'
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

// Route untuk cek struktur tunda_prod
Route::get('/check-tunda-structure', function() {
    try {
        // Check tunda_prod columns
        $columns = DB::select("SHOW COLUMNS FROM tunda_prod");
        
        // Sample tunda data
        $samples = DB::table('tunda_prod')
            ->limit(10)
            ->get();
        
        $html = '<h2>Columns in tunda_prod table:</h2><ul>';
        foreach ($columns as $column) {
            $html .= '<li><strong>' . $column->Field . '</strong> (' . $column->Type . ')</li>';
        }
        $html .= '</ul>';
        
        $html .= '<h2>Sample data (first 10 rows):</h2><pre>';
        $html .= print_r($samples, true);
        $html .= '</pre>';
        
        return $html;
    } catch (\Exception $e) {
        return '<h2>Error:</h2><pre>' . $e->getMessage() . '</pre>';
    }
});

// Route untuk debug pendapatan pandu dan cek struktur tunda
Route::get('/debug-pendapatan', function() {
    try {
        $selectedBranch = request()->get('branch', 'REGIONAL 1 TEMBILAHAN');
        $selectedPeriode = request()->get('periode', 'all');
        
        // Get all branches
        $branches = DB::table('pandu_prod')
            ->select('NAME_BRANCH')
            ->whereNotNull('NAME_BRANCH')
            ->where('NAME_BRANCH', '!=', '')
            ->groupBy('NAME_BRANCH')
            ->orderBy('NAME_BRANCH')
            ->pluck('NAME_BRANCH');
        
        // Query with filters
        $query = DB::table('pandu_prod')
            ->where('NAME_BRANCH', $selectedBranch);
        
        if ($selectedPeriode != 'all') {
            $query->whereRaw('DATE_FORMAT(STR_TO_DATE(BILLING_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
        }
        
        $count = $query->count();
        $totalRevenue = $query->sum('REVENUE');
        
        // Sample data
        $samples = DB::table('pandu_prod')
            ->where('NAME_BRANCH', $selectedBranch)
            ->limit(5)
            ->get(['BILLING', 'BILLING_DATE', 'VESSEL_NAME', 'REVENUE', 'NAME_BRANCH']);
        
        // Check tunda_prod columns
        $tundaColumns = DB::select("SHOW COLUMNS FROM tunda_prod");
        
        // Sample tunda data
        $tundaSamples = DB::table('tunda_prod')
            ->limit(5)
            ->get();
        
        return response()->json([
            'success' => true,
            'filter' => [
                'branch' => $selectedBranch,
                'periode' => $selectedPeriode
            ],
            'available_branches' => $branches,
            'results' => [
                'count' => $count,
                'total_revenue' => $totalRevenue,
                'formatted' => 'Rp ' . number_format($totalRevenue, 0, ',', '.')
            ],
            'sample_data' => $samples,
            'tunda_columns' => $tundaColumns,
            'tunda_sample_data' => $tundaSamples
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

// Route untuk fix table structure
Route::get('/fix-table', function() {
    try {
        // Check and add missing columns
        if (!Schema::hasColumn('lhgk', 'mulai_pelaksanaan')) {
            DB::statement('ALTER TABLE lhgk ADD COLUMN mulai_pelaksanaan VARCHAR(255) NULL AFTER PILOT_DEPLOY');
        }
        if (!Schema::hasColumn('lhgk', 'selesai_pelaksanaan')) {
            DB::statement('ALTER TABLE lhgk ADD COLUMN selesai_pelaksanaan VARCHAR(255) NULL AFTER mulai_pelaksanaan');
        }
        if (!Schema::hasColumn('lhgk', 'TGL_PMT')) {
            DB::statement('ALTER TABLE lhgk ADD COLUMN TGL_PMT VARCHAR(255) NULL AFTER PERIODE');
        }
        if (!Schema::hasColumn('lhgk', 'JAM_PMT')) {
            DB::statement('ALTER TABLE lhgk ADD COLUMN JAM_PMT VARCHAR(255) NULL AFTER TGL_PMT');
        }
        if (!Schema::hasColumn('lhgk', 'PNK')) {
            DB::statement('ALTER TABLE lhgk ADD COLUMN PNK VARCHAR(255) NULL AFTER JAM_PMT');
        }
        
        // Change NM_BRANCH to TEXT type to handle long values
        DB::statement('ALTER TABLE lhgk MODIFY COLUMN NM_BRANCH TEXT NULL');
        
        // Get column list
        $columns = Schema::getColumnListing('lhgk');
        
        return response()->json([
            'success' => true,
            'message' => 'Table structure fixed',
            'columns' => $columns
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});

// Debug route untuk pendapatan_sap detection
Route::get('/debug-pendapatan-sap', function() {
    $cabang = request()->get('cabang', 'all');
    try {
        $conn = DB::connection('dashboard_phinnisi');
        $cols = $conn->select("SHOW COLUMNS FROM pendapatan_sap");
        $fields = array_map(function($c){ return $c->Field; }, $cols);

        $tanggalNotaCol = null;
        foreach ($fields as $f) {
            $normalized = strtolower(str_replace([' ', '_'], '', $f));
            if (in_array($normalized, ['tanggalnota', 'tglnota', 'tanggalket', 'tanggaldok', 'tanggal', 'tanggaldokumen', 'invoicedate', 'invoice_date'])) {
                $tanggalNotaCol = $f;
                break;
            }
        }

        $sapProfitCenterCol = null;
        foreach ($fields as $f) {
            if (strtolower(str_replace([' ', '_'], '', $f)) === 'profitcenter' || strtolower($f) === 'profit_center') {
                $sapProfitCenterCol = $f;
                break;
            }
        }

        // periods overall
        $periods = [];
        if ($tanggalNotaCol) {
            $periods = $conn->table('pendapatan_sap')
                ->selectRaw("DATE_FORMAT(STR_TO_DATE({$tanggalNotaCol}, '%d-%m-%Y'), '%m-%Y') as periode")
                ->whereNotNull($tanggalNotaCol)
                ->where($tanggalNotaCol, '!=', '')
                ->groupBy('periode')
                ->orderByRaw("STR_TO_DATE(CONCAT('01-', periode), '%d-%m-%Y') DESC")
                ->pluck('periode')
                ->toArray();
        }

        $periodsForCabang = [];
        if ($cabang !== 'all') {
            if ($tanggalNotaCol) {
                $q = $conn->table('pendapatan_sap');
                if ($sapProfitCenterCol) {
                    $q->join('profit_center as pc', "pendapatan_sap.{$sapProfitCenterCol}", '=', 'pc.profit_center')
                      ->where('pc.name_branch', $cabang);
                } else {
                    $q->where(function($qq) use ($cabang) {
                        $qq->where('NAME_BRANCH', $cabang)
                           ->orWhere('name_branch', $cabang)
                           ->orWhere('CABANG', $cabang)
                           ->orWhere('PROFIT_CENTER', $cabang);
                    });
                }
                $periodsForCabang = $q->selectRaw("DATE_FORMAT(STR_TO_DATE({$tanggalNotaCol}, '%d-%m-%Y'), '%m-%Y') as periode")
                    ->whereNotNull($tanggalNotaCol)
                    ->where($tanggalNotaCol, '!=', '')
                    ->groupBy('periode')
                    ->orderByRaw("STR_TO_DATE(CONCAT('01-', periode), '%d-%m-%Y') DESC")
                    ->pluck('periode')
                    ->toArray();
            }
        }

        // sample profit_center mapping
        $pcSample = [];
        try {
            $pcSample = $conn->table('profit_center')->select('profit_center', 'name_branch')->limit(10)->get();
        } catch (\Exception $e) {
            $pcSample = [];
        }

        return response()->json([
            'success' => true,
            'tanggalNotaCol' => $tanggalNotaCol,
            'sapProfitCenterCol' => $sapProfitCenterCol,
            'periods_overall_count' => count($periods),
            'periods_overall' => $periods,
            'periods_for_cabang_count' => count($periodsForCabang),
            'periods_for_cabang' => $periodsForCabang,
            'profit_center_sample' => $pcSample
        ]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()]);
    }
});

// Route untuk run migration (create pandu table)
Route::get('/run-migration', function() {
    try {
        // Check existing columns first
        $columns = Schema::getColumnListing('pandu_prod');
        
        // Define required columns
        $requiredColumns = [
            'NM_PERS_PANDU' => 'VARCHAR(255) NULL',
            'NM_BRANCH' => 'TEXT NULL',
            'PENDAPATAN_PANDU' => 'DECIMAL(15, 2) NULL',
            'PENDAPATAN_TUNDA' => 'DECIMAL(15, 2) NULL',
            'NM_KAPAL' => 'VARCHAR(255) NULL',
            'JN_KAPAL' => 'VARCHAR(255) NULL',
            'KP_GRT' => 'DECIMAL(15, 2) NULL',
            'PILOT_DEPLOY' => 'VARCHAR(255) NULL',
            'mulai_pelaksanaan' => 'VARCHAR(255) NULL',
            'selesai_pelaksanaan' => 'VARCHAR(255) NULL',
            'REALISAS_PILOT_VIA' => 'VARCHAR(255) NULL',
            'PERIODE' => 'VARCHAR(255) NULL',
            'TGL_PMT' => 'VARCHAR(255) NULL',
            'JAM_PMT' => 'VARCHAR(255) NULL',
            'PNK' => 'VARCHAR(255) NULL',
            'NO_NOTA' => 'VARCHAR(255) NULL',
            'TGL_NOTA' => 'DATE NULL',
            'STATUS_NOTA' => 'VARCHAR(255) NULL',
            'KETERANGAN' => 'TEXT NULL'
        ];
        
        $added = [];
        $afterColumn = 'id';
        
        foreach ($requiredColumns as $columnName => $columnType) {
            if (!in_array($columnName, $columns)) {
                DB::statement("ALTER TABLE pandu_prod ADD COLUMN $columnName $columnType AFTER $afterColumn");
                $added[] = $columnName;
            }
            $afterColumn = $columnName;
        }
        
        return response()->json([
            'success' => true,
            'message' => count($added) > 0 ? 'Added ' . count($added) . ' columns' : 'All columns exist',
            'added_columns' => $added,
            'existing_columns' => $columns
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});
