<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Lhgk;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        $regionalGroups = $this->restrictRegionalGroups($request, $this->getRegionalGroups());
        // initialize variables to ensure view always receives defined values
        $statistics = collect();
        $chartData = collect();
        $topPilot = null;
        $shipStatsByGT = collect();
        $realisasiPandu = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
        $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
        $totalTundaDistinct = 0;
        $totalOverall = [
            'total_nota' => 0,
            'total_pandu' => 0,
            'total_pendapatan_pandu' => 0,
            'total_pendapatan_tunda' => 0,
            'total_transaksi' => 0,
            'transaksi_wt_di_atas_30' => 0,
            'rata_rata_wt' => 0,
            'max_wt' => 0,
            'nota_batal' => 0,
            'menunggu_nota' => 0,
            'belum_verifikasi' => 0,
            'kecepatan_terbit_nota' => 0
        ];

        try {
            $allBranches = Lhgk::select('NM_BRANCH')
                ->whereNotNull('NM_BRANCH')
                ->where('NM_BRANCH', '!=', '')
                ->groupBy('NM_BRANCH')
                ->orderBy('NM_BRANCH')
                ->pluck('NM_BRANCH')
                ->toArray();
        } catch (\Exception $e) {
            $allBranches = [];
        }

        try {
            $periods = Lhgk::select('PERIODE')
                ->whereNotNull('PERIODE')
                ->where('PERIODE', '!=', '')
                ->groupBy('PERIODE')
                ->orderByRaw("STR_TO_DATE(CONCAT('01-', PERIODE), '%d-%m-%Y') DESC")
                ->pluck('PERIODE');
        } catch (\Exception $e) {
            $periods = collect();
        }

        // Initialize statistics - show individual pilot cards like in production
        $statistics = collect();
        
        // Build statistics based on filter selection
        if ($selectedPeriode != 'all' && $selectedBranch != 'all') {
            // When filters are selected, calculate individual pilot statistics like in production
            $baseQuery = Lhgk::where('PERIODE', $selectedPeriode)->where('NM_BRANCH', $selectedBranch);
            
            // Build individual pilot statistics (like in production)
            $statistics = Lhgk::select('NM_PERS_PANDU', 'NM_BRANCH')
                ->selectRaw('COUNT(*) as total_produksi')
                ->selectRaw('COUNT(*) as total_transaksi')
                ->selectRaw('SUM(PENDAPATAN_PANDU) as total_pendapatan_pandu')
                ->selectRaw('SUM(PENDAPATAN_TUNDA) as total_pendapatan_tunda')
                ->selectRaw('SUM(PENDAPATAN_PANDU + PENDAPATAN_TUNDA) as total_pendapatan')
                ->selectRaw('AVG(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) as rata_rata_wt')
                ->selectRaw('SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = "WEB" THEN 1 ELSE 0 END) as via_web')
                ->selectRaw('SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = "MOBILE" THEN 1 ELSE 0 END) as via_mobile')
                ->selectRaw('SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = "PARTIAL" THEN 1 ELSE 0 END) as via_partial')
                ->selectRaw('SUM(NULLIF(CAST(KP_GRT AS DECIMAL(12,2)), 0)) as total_grt')
                ->selectRaw('AVG(NULLIF(CAST(KP_GRT AS DECIMAL(12,2)), 0)) as avg_grt')
                ->selectRaw('SUM(CASE WHEN (CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) > 0.5 THEN 1 ELSE 0 END) as transaksi_wt_di_atas_30')
                ->whereNotNull('NM_PERS_PANDU')
                ->where('NM_PERS_PANDU', '!=', '')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->groupBy('NM_PERS_PANDU', 'NM_BRANCH')
                ->orderBy('total_produksi', 'desc')
                ->get();

            // Add ship types data to each pilot
            foreach ($statistics as $stat) {
                $stat->ship_types = Lhgk::select('JN_KAPAL')
                    ->selectRaw('COUNT(*) as jumlah')
                    ->where('NM_PERS_PANDU', $stat->NM_PERS_PANDU)
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->whereNotNull('JN_KAPAL')
                    ->where('JN_KAPAL', '!=', '')
                    ->groupBy('JN_KAPAL')
                    ->orderBy('jumlah', 'desc')
                    ->get();
            }
            
            // Build chart data (separate from statistics cards)
            $chartData = Lhgk::select('NM_PERS_PANDU', 'NM_BRANCH')
                ->selectRaw('COUNT(*) as total_transaksi')
                ->selectRaw('SUM(PENDAPATAN_PANDU) as total_pendapatan_pandu')
                ->selectRaw('SUM(PENDAPATAN_TUNDA) as total_pendapatan_tunda')
                ->selectRaw('AVG(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) as rata_rata_wt')
                ->selectRaw('AVG(NULLIF(CAST(KP_GRT AS DECIMAL(12,2)), 0)) as total_grt')
                ->selectRaw('SUM(CASE WHEN (CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) > 0.5 THEN 1 ELSE 0 END) as transaksi_wt_di_atas_30')
                ->whereNotNull('NM_PERS_PANDU')
                ->where('NM_PERS_PANDU', '!=', '')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->groupBy('NM_PERS_PANDU', 'NM_BRANCH')
                ->orderBy('total_transaksi', 'desc')
                ->limit(10) // Limit to top 10 pilots for better chart readability
                ->get();
            
            // Calculate total nota from pandu_prod table (similar to exportOperasional)
            $totalNota = 0;
            try {
                $totalNota = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->select('INVOICE')
                    ->where('BILLING', 'NOT LIKE', '%HIS%')
                    ->where('INVOICE', 'NOT LIKE', '%INV%')
                    ->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode])
                    ->where('NAME_BRANCH', $selectedBranch)
                    ->distinct()
                    ->count('INVOICE');
            } catch (\Exception $e) {
                $totalNota = 0;
            }
            
            // Hitung kecepatan terbit nota (rata-rata selisih hari antara BILL_DATE dan SELESAI_PELAKSANAAN untuk GERAKAN='DEPARTURE')
            $kecepatanTerbitNota = 0;
            try {
                $kecepatanTerbitNota = (clone $baseQuery)
                    ->whereRaw("GERAKAN = 'DEPARTURE'")
                    ->whereNotNull('BILL_DATE')
                    ->whereNotNull('SELESAI_PELAKSANAAN')
                    ->where('BILL_DATE', '!=', '')
                    ->where('SELESAI_PELAKSANAAN', '!=', '')
                    ->selectRaw('AVG(DATEDIFF(STR_TO_DATE(BILL_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y"))) as avg_days')
                    ->value('avg_days') ?? 0;
            } catch (\Exception $e) {
                $kecepatanTerbitNota = 0;
            }
            
            $totalOverall = [
                'total_nota' => $totalNota,
                'total_pandu' => (clone $baseQuery)->distinct('NM_PERS_PANDU')->count('NM_PERS_PANDU'),
                'total_pendapatan_pandu' => (clone $baseQuery)->sum('PENDAPATAN_PANDU') ?? 0,
                'total_pendapatan_tunda' => (clone $baseQuery)->sum('PENDAPATAN_TUNDA') ?? 0,
                'total_transaksi' => (clone $baseQuery)->count(),
                'transaksi_wt_di_atas_30' => (clone $baseQuery)->whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")->count(),
                'rata_rata_wt' => (clone $baseQuery)->selectRaw("AVG(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) as avg_wt")->value('avg_wt') ?? 0,
                'max_wt' => (clone $baseQuery)->selectRaw("MAX(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) as max_wt")->value('max_wt') ?? 0,
                'nota_batal' => (clone $baseQuery)->where('STATUS_NOTA', 'batal')->count(),
                'menunggu_nota' => (clone $baseQuery)->where('STATUS_NOTA', 'menunggu nota')->count(),
                'belum_verifikasi' => (clone $baseQuery)->where('STATUS_NOTA', 'belum verifikasi')->count(),
                'kecepatan_terbit_nota' => round($kecepatanTerbitNota, 1)
            ];
        } else {
            // When no filters selected, show empty statistics
            $statistics = collect(); // Empty collection for pilot cards
            $chartData = collect(); // Empty collection for charts
            $topPilot = null;
            $shipStatsByGT = collect();
            $realisasiPandu = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
            $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
            $totalTundaDistinct = 0;
            $totalOverall = [
                'total_nota' => 0,
                'total_pandu' => 0,
                'total_pendapatan_pandu' => 0,
                'total_pendapatan_tunda' => 0,
                'total_transaksi' => 0,
                'transaksi_wt_di_atas_30' => 0,
                'rata_rata_wt' => 0,
                'max_wt' => 0,
                'nota_batal' => 0,
                'menunggu_nota' => 0,
                'belum_verifikasi' => 0,
                'kecepatan_terbit_nota' => 0
            ];
        }
        // Initialize other required variables for the view
        if ($selectedPeriode != 'all' && $selectedBranch != 'all') {
            // Get top pilot dengan produksi tertinggi
            $topPilot = Lhgk::select('NM_PERS_PANDU', 'NM_BRANCH')
                ->selectRaw('COUNT(*) as total_produksi')
                ->selectRaw('SUM(PENDAPATAN_PANDU) as total_pendapatan_pandu')
                ->selectRaw('SUM(PENDAPATAN_TUNDA) as total_pendapatan_tunda')
                ->selectRaw('SUM(PENDAPATAN_PANDU + PENDAPATAN_TUNDA) as total_pendapatan')
                ->selectRaw('AVG(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) as rata_rata_wt')
                ->whereNotNull('NM_PERS_PANDU')
                ->where('NM_PERS_PANDU', '!=', '')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->groupBy('NM_PERS_PANDU', 'NM_BRANCH')
                ->orderBy('total_produksi', 'desc')
                ->first();

            // Get statistics by RANGE_GT and JENIS_KAPAL_DARI_BENDERA
            $shipStatsByGT = Lhgk::select('RANGE_GT', 'JENIS_KAPAL_DARI_BENDERA')
                ->selectRaw('COUNT(*) as total_transaksi')
                ->selectRaw('SUM(COALESCE(TOTAL_PENDAPATAN_PANDU_CLEAN, 0)) as total_pendapatan_pandu')
                ->selectRaw('SUM(COALESCE(TOTAL_PENDAPATAN_TUNDA_CLEAN, 0)) as total_pendapatan_tunda')
                ->selectRaw('SUM(COALESCE(TOTAL_PENDAPATAN_PANDU_CLEAN, 0) + COALESCE(TOTAL_PENDAPATAN_TUNDA_CLEAN, 0)) as total_pendapatan')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->whereNotNull('RANGE_GT')
                ->whereNotNull('JENIS_KAPAL_DARI_BENDERA')
                ->where('RANGE_GT', '!=', '')
                ->where('JENIS_KAPAL_DARI_BENDERA', '!=', '')
                ->groupBy('RANGE_GT', 'JENIS_KAPAL_DARI_BENDERA')
                ->orderByRaw("FIELD(RANGE_GT, '0-3500 GT', '3501-8000 GT', '8001-14000 GT', '14001-18000 GT', '18001-26000 GT', '26001-40000 GT', '40001-75000 GT', '>75000 GT')")
                ->orderBy('JENIS_KAPAL_DARI_BENDERA')
                ->get();

            // Realisasi counts
            $realisasiPandu = Lhgk::where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->selectRaw("SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'WEB' THEN 1 ELSE 0 END) as web, SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'MOBILE' THEN 1 ELSE 0 END) as mobile, SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'PARTIAL' THEN 1 ELSE 0 END) as partial")
                ->first();
            
            // Realisasi Tunda - count per-tug columns if present (REALISAS_TUG1_VIA..REALISAS_TUG4_VIA)
            try {
                $schema = DB::connection('dashboard_phinnisi')->getSchemaBuilder();
                $hasTugCols = $schema->hasColumn('lhgk', 'realisas_tug1_via') || $schema->hasColumn('lhgk', 'realisas_tug2_via') || $schema->hasColumn('lhgk', 'realisas_tug3_via') || $schema->hasColumn('lhgk', 'realisas_tug4_via');

                // Use tug columns if present; do NOT fallback to REALISAS_PILOT_VIA
                if ($hasTugCols) {
                    // Count each column occurrence separately (rows may have multiple tugs)
                    $realisasiTunda = Lhgk::where('PERIODE', $selectedPeriode)
                        ->where('NM_BRANCH', $selectedBranch)
                        ->selectRaw(
                            "(
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug1_via,'')) = 'WEB' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug2_via,'')) = 'WEB' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug3_via,'')) = 'WEB' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug4_via,'')) = 'WEB' THEN 1 ELSE 0 END)
                            ) as web,
                            (
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug1_via,'')) = 'MOBILE' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug2_via,'')) = 'MOBILE' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug3_via,'')) = 'MOBILE' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug4_via,'')) = 'MOBILE' THEN 1 ELSE 0 END)
                            ) as mobile,
                            (
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug1_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug2_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug3_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END) +
                                SUM(CASE WHEN UPPER(COALESCE(realisas_tug4_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END)
                            ) as partial"
                        )
                        ->first();
                } else {
                    // Columns not present — return zeros to reflect requested source
                    $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
                }
            } catch (\Exception $e) {
                $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
            }
            
            // Count distinct tunda kapal
            try {
                $tundaResult = DB::connection('dashboard_phinnisi')->selectOne(
                    "SELECT COUNT(DISTINCT nm) as total FROM (
                        SELECT NM_KAPAL_1 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_1 IS NOT NULL AND NM_KAPAL_1 != ''
                        UNION ALL
                        SELECT NM_KAPAL_2 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_2 IS NOT NULL AND NM_KAPAL_2 != ''
                        UNION ALL
                        SELECT NM_KAPAL_3 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_3 IS NOT NULL AND NM_KAPAL_3 != ''
                    ) t",
                    [$selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch]
                );
                $totalTundaDistinct = $tundaResult->total ?? 0;
            } catch (\Exception $e) {
                $realisasiPandu = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
                $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
                $totalTundaDistinct = 0;
            }
        } else {
            // Default values when no filters selected
            $topPilot = null;
            $shipStatsByGT = collect();
            $realisasiPandu = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
            $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
            $totalTundaDistinct = 0;
        }
        
        // Calculate counts for optional sections when filters are selected
        if ($selectedPeriode != 'all' && $selectedBranch != 'all') {
            // Get request parameters for showing data
            $showDeparture = $request->get('show_departure', 0);
            $showStatusNota = $request->get('show_status_nota', 0);
            $showWaitingTime = $request->get('show_waiting_time', 0);
            $showPkkManual = $request->get('show_pkk_manual', 0);
            $showBackdate = $request->get('show_backdate', 0);
            $showRealisasiWeb = $request->get('show_realisasi_web', 0);
            $showAnomali = $request->get('show_anomali', 0);
            $showDurasiPemanduan0 = $request->get('show_durasi_pemanduan_0', 0);
            $showMismatch = $request->get('show_mismatch', 0);
            $showPanduSetNotRealization = $request->get('show_pandu_set_not_realization', 0);
            $showSiklusPelayanan = $request->get('show_siklus_pelayanan', 0);
            $showDeployVsRealisasi = $request->get('show_deploy_vs_realisasi', 0);
            $showPendapatanDermaga = $request->get('show_pendapatan_dermaga', 0);
            $showNonPelayananTunda = $request->get('show_non_pelayanan_tunda', 0);
            $showPendapatanDermagaSummary = $request->get('show_pendapatan_dermaga_summary', 0);
            $filterStatusNota = $request->get('filter_status_nota', 'all');
            
            // Count queries for section visibility
            $departureDelayCount = Lhgk::whereRaw("GERAKAN = 'DEPARTURE'")
                ->whereNotNull('INVOICE_DATE')
                ->whereNotNull('SELESAI_PELAKSANAAN')
                ->where('INVOICE_DATE', '!=', '')
                ->where('SELESAI_PELAKSANAAN', '!=', '')
                ->whereRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) > 2')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();

            // Build status nota filter array
            $statusNotaFilter = [];
            if ($filterStatusNota == 'all') {
                $statusNotaFilter = ['menunggu nota', 'belum verifikasi'];
            } else {
                $statusNotaFilter = [$filterStatusNota];
            }

            // Dihitung per NO_UKK + PPKB_CODE (bukan per baris gerakan) agar
            // konsisten dengan grid Data Status Nota yang sudah di-group.
            $statusNotaCount = Lhgk::whereIn('STATUS_NOTA', $statusNotaFilter)
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->selectRaw('COUNT(DISTINCT NO_UKK, PPKB_CODE) as cnt')
                ->value('cnt');

            $waitingTimeCount = Lhgk::whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();

            // Backdate PPKB/Realisasi: mulai_pelaksanaan earlier than ppkb_submit date
            $backdateSql = "
                STR_TO_DATE(SUBSTRING(MULAI_PELAKSANAAN, 1, 10), '%d-%m-%Y') <
                STR_TO_DATE(
                    CONCAT(
                        SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 1), '-',
                        CASE SUBSTRING_INDEX(SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 2), ' ', -1)
                            WHEN 'Januari'   THEN '01' WHEN 'Februari'  THEN '02'
                            WHEN 'Maret'     THEN '03' WHEN 'April'     THEN '04'
                            WHEN 'Mei'       THEN '05' WHEN 'Juni'      THEN '06'
                            WHEN 'Juli'      THEN '07' WHEN 'Agustus'   THEN '08'
                            WHEN 'September' THEN '09' WHEN 'Oktober'   THEN '10'
                            WHEN 'November'  THEN '11' WHEN 'Desember'  THEN '12'
                            ELSE '00' END,
                        '-', SUBSTRING_INDEX(PPKB_SUBMIT, ' ', -1)
                    ), '%d-%m-%Y')
            ";
            $backdateCount = Lhgk::whereNotNull('MULAI_PELAKSANAAN')
                ->where('MULAI_PELAKSANAAN', '!=', '')
                ->whereNotNull('PPKB_SUBMIT')
                ->where('PPKB_SUBMIT', '!=', '')
                ->whereRaw($backdateSql)
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();

            // Total PPKB pada periode & cabang terpilih, untuk pembanding persentase backdate
            $totalPpkbCount = Lhgk::where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();
            $backdatePercentage = $totalPpkbCount > 0 ? round(($backdateCount / $totalPpkbCount) * 100, 2) : 0;

            // Realisasi Web: REALISAS_PILOT_VIA = 'WEB'
            $realisasiWebCount = Lhgk::whereRaw("UPPER(REALISAS_PILOT_VIA) = 'WEB'")
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();

            // Load actual data only if requested
            $departureDelayData = null;
            if ($showDeparture && $departureDelayCount > 0) {
                $departureDelayData = Lhgk::select(
                        'NO_UKK',
                        'BILL_DATE',
                        'NM_KAPAL',
                        'NM_PERS_PANDU',
                        'NM_BRANCH',
                        'GERAKAN',
                        'SELESAI_PELAKSANAAN',
                        'INVOICE_DATE',
                        'PENDAPATAN_PANDU',
                        'PENDAPATAN_TUNDA'
                    )
                    ->selectRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) as selisih_hari')
                    ->selectRaw('DATEDIFF(STR_TO_DATE(BILL_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) as selisih_billing')
                    ->selectRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(BILL_DATE, "%d-%m-%Y")) as selisih_billing_to_invoice')
                    ->whereRaw("GERAKAN = 'DEPARTURE'")
                    ->whereNotNull('INVOICE_DATE')
                    ->whereNotNull('SELESAI_PELAKSANAAN')
                    ->where('INVOICE_DATE', '!=', '')
                    ->where('SELESAI_PELAKSANAAN', '!=', '')
                    ->whereRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) > 2')
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->orderByRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) DESC')
                    ->paginate(10)
                    ->appends(request()->query());
            }

            $statusNotaData = null;
            if ($showStatusNota && $statusNotaCount > 0) {
                // Satu NO_UKK + PPKB_CODE bisa punya beberapa baris gerakan
                // (ARRIVE/SHIFTING/DEPARTURE), jadi di-group agar grid hanya
                // menampilkan satu baris per NO_UKK + PPKB_CODE (no duplicate).
                $statusNotaData = Lhgk::select('NO_UKK', 'PPKB_CODE')
                    ->selectRaw('MAX(NM_KAPAL) as NM_KAPAL')
                    ->selectRaw('MAX(PELAYARAN) as PELAYARAN')
                    ->selectRaw('MAX(NM_PERS_PANDU) as NM_PERS_PANDU')
                    ->selectRaw("DATE_FORMAT(MIN(STR_TO_DATE(MULAI_PELAKSANAAN, '%d-%m-%Y %H:%i')), '%d-%m-%Y %H:%i') as MULAI_PELAKSANAAN")
                    ->selectRaw("DATE_FORMAT(MAX(STR_TO_DATE(SELESAI_PELAKSANAAN, '%d-%m-%Y %H:%i')), '%d-%m-%Y %H:%i') as SELESAI_PELAKSANAAN")
                    ->selectRaw('COALESCE(SUM(PENDAPATAN_PANDU), 0) as PENDAPATAN_PANDU')
                    ->selectRaw('COALESCE(SUM(PENDAPATAN_TUNDA), 0) as PENDAPATAN_TUNDA')
                    ->selectRaw('MAX(STATUS_NOTA) as STATUS_NOTA')
                    ->selectRaw(
                        "DATEDIFF(LAST_DAY(STR_TO_DATE(CONCAT('01-', ?), '%d-%m-%Y')), MAX(STR_TO_DATE(SELESAI_PELAKSANAAN, '%d-%m-%Y %H:%i'))) as SELISIH_HARI",
                        [$selectedPeriode]
                    )
                    ->whereIn('STATUS_NOTA', $statusNotaFilter)
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->groupBy('NO_UKK', 'PPKB_CODE')
                    ->orderByRaw("MIN(STR_TO_DATE(MULAI_PELAKSANAAN, '%d-%m-%Y %H:%i')) desc")
                    ->paginate(10)
                    ->appends(request()->query());
            }

            // PKK Manual: NO_PKK_INAPORTNET kosong/null (belum diisi via Inaportnet)
            // ATAU terisi tapi tidak berformat standar "PKK...." -> kemungkinan diinput manual
            $pkkManualFilter = function ($query) {
                return $query->where(function ($q) {
                    $q->whereNull('NO_PKK_INAPORTNET')
                        ->orWhere('NO_PKK_INAPORTNET', '')
                        ->orWhereRaw("NO_PKK_INAPORTNET NOT LIKE 'PKK%'");
                });
            };

            $pkkManualCount = $pkkManualFilter(Lhgk::query())
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();

            // Load PKK manual data only if requested
            $pkkManualData = null;
            if ($showPkkManual && $pkkManualCount > 0) {
                $pkkManualData = $pkkManualFilter(Lhgk::select(
                        'NO_UKK',
                        'NM_KAPAL',
                        'JN_KAPAL',
                        'NM_PERS_PANDU',
                        'GERAKAN',
                        'MULAI_PELAKSANAAN',
                        'SELESAI_PELAKSANAAN',
                        'NO_PKK_INAPORTNET',
                        'NO_PKK',
                        'PENDAPATAN_PANDU',
                        'PENDAPATAN_TUNDA'
                    ))
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->orderBy('MULAI_PELAKSANAAN', 'desc')
                    ->paginate(10)
                    ->appends(request()->query());
            }

            $backdateData = null;
            if ($showBackdate && $backdateCount > 0) {
                $backdateData = Lhgk::select(
                        'PPKB_CODE',
                        'PPKB_SUBMIT',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'TGL_JAM_TIBA',
                        'NM_KAPAL',
                        'JN_KAPAL',
                        'TGL_TIBA',
                        'JAM_TIBA',
                        'TGL_PMT',
                        'JAM_PMT',
                        'MULAI_PELAKSANAAN',
                        'SELESAI_PELAKSANAAN',
                        'CREATED_BY',
                        'PILOT_DEPLOY_BY'
                    )
                    ->selectRaw("DATEDIFF(
                        STR_TO_DATE(CONCAT(
                            SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 1), '-',
                            CASE SUBSTRING_INDEX(SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 2), ' ', -1)
                                WHEN 'Januari'   THEN '01' WHEN 'Februari'  THEN '02'
                                WHEN 'Maret'     THEN '03' WHEN 'April'     THEN '04'
                                WHEN 'Mei'       THEN '05' WHEN 'Juni'      THEN '06'
                                WHEN 'Juli'      THEN '07' WHEN 'Agustus'   THEN '08'
                                WHEN 'September' THEN '09' WHEN 'Oktober'   THEN '10'
                                WHEN 'November'  THEN '11' WHEN 'Desember'  THEN '12'
                                ELSE '00' END,
                            '-', SUBSTRING_INDEX(PPKB_SUBMIT, ' ', -1)
                        ), '%d-%m-%Y'),
                        STR_TO_DATE(SUBSTRING(MULAI_PELAKSANAAN, 1, 10), '%d-%m-%Y')
                    ) as selisih_backdate")
                    ->whereNotNull('MULAI_PELAKSANAAN')
                    ->where('MULAI_PELAKSANAAN', '!=', '')
                    ->whereNotNull('PPKB_SUBMIT')
                    ->where('PPKB_SUBMIT', '!=', '')
                    ->whereRaw($backdateSql)
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->orderBy('MULAI_PELAKSANAAN', 'desc')
                    ->paginate(15)
                    ->appends(request()->query());
            }

            // Anomali: untuk NO_UKK yang sama (lebih dari 1 baris), jika hanya tepat 1 baris
            // yang memiliki nilai MULAI_TUNDA. Jika hanya ada 1 baris total = normal.
            $anomaliSql = "
                NO_UKK IN (
                    SELECT NO_UKK
                    FROM lhgk
                    WHERE PERIODE   = ?
                    AND   NM_BRANCH = ?
                    AND   GERAKAN  IN ('ARRIVE', 'DEPARTURE', 'SHIFTING')
                    GROUP BY NO_UKK
                    HAVING
                        COUNT(*) > 1
                        AND SUM(CASE WHEN MULAI_TUNDA IS NOT NULL AND MULAI_TUNDA != '' THEN 1 ELSE 0 END) = 1
                )
            ";
            $anomaliCount = Lhgk::whereRaw($anomaliSql, [$selectedPeriode, $selectedBranch])
                ->whereIn('GERAKAN', ['ARRIVE', 'DEPARTURE', 'SHIFTING'])
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();

            $waitingTimeData = null;
            if ($showWaitingTime && $waitingTimeCount > 0) {
                $waitingTimeData = Lhgk::select(
                        'PPKB_CODE',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'NM_KAPAL',
                        'NM_PERS_PANDU',
                        'TGL_TIBA',
                        'JAM_TIBA',
                        'TGL_PMT',
                        'JAM_PMT',
                        'PNK',
                        'KB',
                        'MULAI_PELAKSANAAN',
                        'SELESAI_PELAKSANAAN',
                        'WT',
                        'PANDU_DARI',
                        'PANDU_KE'
                    )
                    ->selectRaw('(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) as wt_decimal')
                    ->whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->orderByRaw('(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) DESC')
                    ->paginate(10)
                    ->appends(request()->query());
            }

            $anomaliData = null;
            if ($showAnomali && $anomaliCount > 0) {
                $anomaliData = Lhgk::select(
                        'PPKB_CODE',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'NM_KAPAL',
                        'KP_GRT',
                        'KP_LOA',
                        'NM_PERS_PANDU',
                        'MULAI_PELAKSANAAN',
                        'PANDU_DARI',
                        'PANDU_KE',
                        'GERAKAN',
                        'NO_PKK_INAPORTNET',
                        'MULAI_TUNDA',
                        'PENDAPATAN_TUNDA'
                    )
                    ->whereRaw($anomaliSql, [$selectedPeriode, $selectedBranch])
                    ->whereIn('GERAKAN', ['ARRIVE', 'DEPARTURE', 'SHIFTING'])
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->orderBy('NO_UKK')
                    ->orderBy('MULAI_PELAKSANAAN')
                    ->paginate(15)
                    ->appends(request()->query());
            }

            // Durasi Pemanduan 0 (PND = '00 : 00' atau PND IS NULL)
            $durasiPemanduan0Count = Lhgk::where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->whereRaw("(PND = '00 : 00' OR PND IS NULL OR PND = '' OR PND = '0')")
                ->count();

            $durasiPemanduan0Data = null;
            if ($showDurasiPemanduan0 && $durasiPemanduan0Count > 0) {
                $durasiPemanduan0Data = Lhgk::select(
                        'PPKB_CODE',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'NM_KAPAL',
                        'NM_PERS_PANDU',
                        'TGL_TIBA',
                        'JAM_TIBA',
                        'TGL_PMT',
                        'JAM_PMT',
                        'PNK',
                        'KB',
                        'MULAI_PELAKSANAAN',
                        'SELESAI_PELAKSANAAN',
                        'PND',
                        'PANDU_DARI',
                        'PANDU_KE'
                    )
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->whereRaw("(PND = '00 : 00' OR PND IS NULL OR PND = '' OR PND = '0')")
                    ->orderBy('PPKB_CODE')
                    ->paginate(10)
                    ->appends(request()->query());
            }

            // Mismatch: no_pkk yang tidak memiliki movement_type 'masuk' DAN 'keluar' sekaligus
            $mismatchSubquery = "no_pkk IN (
                SELECT no_pkk FROM pilot_production
                WHERE DATE_FORMAT(STR_TO_DATE(invoice_date, '%d-%m-%Y'), '%m-%Y') = ?
                AND name_branch = ?
                AND no_pkk IS NOT NULL AND no_pkk != ''
                GROUP BY no_pkk
                HAVING SUM(CASE WHEN LOWER(movement_type) = 'masuk' THEN 1 ELSE 0 END) = 0
                    OR SUM(CASE WHEN LOWER(movement_type) = 'keluar' THEN 1 ELSE 0 END) = 0
            )";
            $mismatchCount = 0;
            $mismatchDebugError = null;
            $mismatchColumns = [];
            try {
                $mismatchColumns = DB::connection('dashboard_phinnisi')->getSchemaBuilder()->getColumnListing('pilot_production');
            } catch (\Exception $e) {
                $mismatchDebugError = 'Gagal baca kolom: ' . $e->getMessage();
            }
            try {
                $mismatchCount = DB::connection('dashboard_phinnisi')->table('pilot_production')
                    ->whereRaw("DATE_FORMAT(STR_TO_DATE(invoice_date, '%d-%m-%Y'), '%m-%Y') = ?", [$selectedPeriode])
                    ->where('name_branch', $selectedBranch)
                    ->whereRaw($mismatchSubquery, [$selectedPeriode, $selectedBranch])
                    ->count();
            } catch (\Exception $e) {
                $mismatchDebugError = $e->getMessage();
            }

            // Cari nama kolom no_pkk_inaportnet yang sebenarnya
            $mismatchPkkInaportnetCol = null;
            foreach ($mismatchColumns as $col) {
                if (stripos($col, 'pkk') !== false && stripos($col, 'ina') !== false) {
                    $mismatchPkkInaportnetCol = $col;
                    break;
                }
            }

            $mismatchData = null;
            if ($showMismatch && $mismatchCount > 0) {
                try {
                    $selectCols = ['pilot', 'work_order', 'vessel', 'flag', 'location', 'movement_type', 'no_pkk', 'ppkb_code', 'name_branch', 'delegation'];
                    if ($mismatchPkkInaportnetCol) {
                        $aliasCol = DB::raw("`{$mismatchPkkInaportnetCol}` as no_pkk_inaportnet");
                        array_splice($selectCols, 7, 0, [$aliasCol]);
                    }
                    $mismatchData = DB::connection('dashboard_phinnisi')->table('pilot_production')
                        ->select($selectCols)
                        ->whereRaw("DATE_FORMAT(STR_TO_DATE(invoice_date, '%d-%m-%Y'), '%m-%Y') = ?", [$selectedPeriode])
                        ->where('name_branch', $selectedBranch)
                        ->whereRaw($mismatchSubquery, [$selectedPeriode, $selectedBranch])
                        ->orderBy('no_pkk')
                        ->orderBy('movement_type')
                        ->paginate(15)
                        ->appends(request()->query());
                } catch (\Exception $e) {
                    $mismatchDebugError = $e->getMessage();
                    $mismatchData = null;
                }
            }

            $panduSetNotRealizationCount = 0;
            $panduSetNotRealizationData = null;
            try {
                $panduSetNotRealizationCount = Lhgk::where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->whereRaw("(PENDAPATAN_PANDU IS NULL OR PENDAPATAN_PANDU = '' OR CAST(REPLACE(PENDAPATAN_PANDU, ',', '') AS DECIMAL(15,2)) = 0)")
                    ->whereRaw("LOWER(TRIM(STATUS_NOTA)) = 'terbit nota'")
                    ->whereRaw("(JN_KAPAL IS NULL OR UPPER(TRIM(JN_KAPAL)) != 'ABRI')")
                    ->count();
            } catch (\Exception $e) {
                $panduSetNotRealizationCount = 0;
            }

            if ($showPanduSetNotRealization && $panduSetNotRealizationCount > 0) {
                try {
                    $panduSetNotRealizationData = Lhgk::select(
                            'NO_UKK',
                            'NO_BKT_PANDU',
                            'NM_KAPAL',
                            'JN_KAPAL',
                            'KP_GRT',
                            'NM_PERS_PANDU',
                            'MULAI_PELAKSANAAN',
                            'SELESAI_PELAKSANAAN',
                            'PANDU_DARI',
                            'PANDU_KE',
                            'PENDAPATAN_PANDU',
                            'NO_PKK_INAPORTNET',
                            'REALISAS_PILOT_VIA',
                            'CREATED_BY'
                        )
                        ->where('PERIODE', $selectedPeriode)
                        ->where('NM_BRANCH', $selectedBranch)
                        ->whereRaw("(PENDAPATAN_PANDU IS NULL OR PENDAPATAN_PANDU = '' OR CAST(REPLACE(PENDAPATAN_PANDU, ',', '') AS DECIMAL(15,2)) = 0)")
                        ->whereRaw("LOWER(TRIM(STATUS_NOTA)) = 'terbit nota'")
                        ->whereRaw("(JN_KAPAL IS NULL OR UPPER(TRIM(JN_KAPAL)) != 'ABRI')")
                        ->orderBy('NO_UKK')
                        ->paginate(15)
                        ->appends(request()->query());
                } catch (\Exception $e) {
                    $panduSetNotRealizationData = null;
                }
            }

            $realisasiWebData = null;
            if ($showRealisasiWeb && $realisasiWebCount > 0) {
                $realisasiWebData = Lhgk::select(
                        'PPKB_CODE',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'NM_KAPAL',
                        'NM_PERS_PANDU',
                        'PPKB_SUBMIT',
                        'MULAI_PELAKSANAAN',
                        'PANDU_DARI',
                        'PANDU_KE',
                        'REALISAS_PILOT_VIA',
                        'CREATED_BY'
                    )
                    ->whereRaw("UPPER(REALISAS_PILOT_VIA) = 'WEB'")
                    ->where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->orderBy('PPKB_CODE')
                    ->paginate(15)
                    ->appends(request()->query());
            }

            // Siklus Pelayanan: dalam satu NO_UKK, urutan pergerakan pandu (PPKB_KE)
            // harus berantai -> PANDU_KE baris sebelumnya harus sama dengan
            // PANDU_DARI baris berikutnya. Kalau satu NO_UKK punya baris yang tidak
            // nyambung, tampilkan SELURUH baris NO_UKK itu (bukan hanya baris yang putus)
            // supaya rangkaian pandu dari awal sampai akhir kelihatan utuh.
            $siklusPelayananCount = DB::query()
                ->fromSub($this->siklusPelayananAffectedUkkQuery($selectedPeriode, $selectedBranch), 'x')
                ->count();

            $siklusPelayananData = null;
            if ($showSiklusPelayanan && $siklusPelayananCount > 0) {
                $siklusPelayananData = $this->siklusPelayananDataQuery($selectedPeriode, $selectedBranch)
                    ->paginate(30)
                    ->appends(request()->query());
            }

            // Deploy vs Realisasi: PILOT_DEPLOY seharusnya tercatat lebih awal dari
            // MULAI_PELAKSANAAN (pandu di-deploy dulu baru pekerjaan dimulai).
            // Dianggap anomali kalau PILOT_DEPLOY lebih telat dari MULAI_PELAKSANAAN.
            $deployVsRealisasiCount = $this->deployVsRealisasiBaseQuery($selectedPeriode, $selectedBranch)->count();

            $deployVsRealisasiData = null;
            if ($showDeployVsRealisasi && $deployVsRealisasiCount > 0) {
                $deployVsRealisasiData = $this->deployVsRealisasiBaseQuery($selectedPeriode, $selectedBranch)
                    ->select(
                        'PPKB_CODE',
                        'PPKB_SUBMIT',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'NM_KAPAL',
                        'JN_KAPAL',
                        'KP_GRT',
                        'KP_LOA',
                        'NM_PERS_PANDU',
                        'MULAI_PELAKSANAAN',
                        'SELESAI_PELAKSANAAN',
                        'PANDU_DARI',
                        'PANDU_KE',
                        'NO_PKK_INAPORTNET',
                        'PILOT_DEPLOY',
                        'REALISAS_PILOT_VIA'
                    )
                    ->selectRaw($this->deployVsRealisasiSelisihExpr())
                    ->orderBy('MULAI_PELAKSANAAN', 'desc')
                    ->paginate(15)
                    ->appends(request()->query());
            }

            // Pendapatan Pandu & Tunda per Dermaga: REDE_TYPE TUKS/UMUM,
            // nama lokasi dermaga diambil dari PANDU_DARI/PANDU_KE yang bukan
            // istilah umum (LAUT/REDE/LABUH).
            $pendapatanDermagaCount = $this->pendapatanDermagaBaseQuery($selectedPeriode, $selectedBranch)->count();

            $pendapatanDermagaData = null;
            if ($showPendapatanDermaga && $pendapatanDermagaCount > 0) {
                $pendapatanDermagaData = $this->pendapatanDermagaBaseQuery($selectedPeriode, $selectedBranch)
                    ->select(
                        'PPKB_CODE',
                        'PERIODE',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'NM_KAPAL',
                        'JN_KAPAL',
                        'KP_GRT',
                        'KP_LOA',
                        'KD_BENDERA',
                        'PANDU_DARI',
                        'PANDU_KE',
                        'REDE_TYPE',
                        'NM_AGEN',
                        'PENDAPATAN_PANDU',
                        'PENDAPATAN_TUNDA',
                        'ZONE',
                        'DELEGATION'
                    )
                    ->selectRaw("({$this->dermagaNamaLokasiExpr()}) as NAMA_LOKASI")
                    ->orderBy('NAMA_LOKASI')
                    ->orderBy('REDE_TYPE')
                    ->orderBy('PPKB_CODE')
                    ->paginate(30)
                    ->appends(request()->query());
            }

            // Ringkasan Pendapatan per Dermaga: total pendapatan pandu & tunda
            // dikelompokkan berdasarkan Nama Lokasi dan Rede Type.
            $pendapatanDermagaSummary = $this->pendapatanDermagaSummaryQuery($selectedPeriode, $selectedBranch)->get();

            // Non Pelayanan Tunda: kapal besar (LOA >= 70) tanpa realisasi tunda
            // (MULAI_TUNDA kosong), dengan pergerakan yang bukan sepenuhnya
            // laut/rede (minimal salah satu dari PANDU_DARI/PANDU_KE adalah
            // lokasi dermaga nyata), sehingga seharusnya ada pelayanan tunda.
            $nonPelayananTundaCount = $this->nonPelayananTundaBaseQuery($selectedPeriode, $selectedBranch)->count();

            $nonPelayananTundaData = null;
            if ($showNonPelayananTunda && $nonPelayananTundaCount > 0) {
                $nonPelayananTundaData = $this->nonPelayananTundaBaseQuery($selectedPeriode, $selectedBranch)
                    ->select(
                        'PPKB_CODE',
                        'NO_UKK',
                        'NO_BKT_PANDU',
                        'NM_KAPAL',
                        'JN_KAPAL',
                        'KP_LOA',
                        'PANDU_DARI',
                        'PANDU_KE',
                        'REDE_TYPE',
                        'MULAI_TUNDA',
                        'STATUS_NOTA'
                    )
                    ->orderBy('PPKB_CODE')
                    ->paginate(15, ['*'], 'non_pelayanan_tunda_page')
                    ->appends(request()->query());
            }
        } else {
            $showDeparture = false;
            $departureDelayCount = 0;
            $departureDelayData = null;
            $showStatusNota = false;
            $statusNotaCount = 0;
            $statusNotaData = null;
            $filterStatusNota = 'all';
            $showWaitingTime = false;
            $waitingTimeCount = 0;
            $waitingTimeData = null;
            $showPkkManual = false;
            $pkkManualCount = 0;
            $pkkManualData = null;
            $showBackdate = false;
            $backdateCount = 0;
            $backdateData = null;
            $totalPpkbCount = 0;
            $backdatePercentage = 0;
            $showRealisasiWeb = false;
            $realisasiWebCount = 0;
            $realisasiWebData = null;
            $showAnomali = false;
            $anomaliCount = 0;
            $anomaliData = null;
            $showDurasiPemanduan0 = false;
            $durasiPemanduan0Count = 0;
            $durasiPemanduan0Data = null;
            $showMismatch = false;
            $mismatchCount = 0;
            $mismatchData = null;
            $mismatchDebugError = null;
            $mismatchColumns = [];
            $mismatchPkkInaportnetCol = null;
            $showPanduSetNotRealization = false;
            $panduSetNotRealizationCount = 0;
            $panduSetNotRealizationData = null;
            $showSiklusPelayanan = false;
            $siklusPelayananCount = 0;
            $siklusPelayananData = null;
            $showDeployVsRealisasi = false;
            $deployVsRealisasiCount = 0;
            $deployVsRealisasiData = null;
            $showPendapatanDermaga = false;
            $pendapatanDermagaCount = 0;
            $pendapatanDermagaData = null;
            $pendapatanDermagaSummary = collect();
            $showNonPelayananTunda = false;
            $nonPelayananTundaCount = 0;
            $nonPelayananTundaData = null;
            $showPendapatanDermagaSummary = false;
        }

        // Show main dashboard view with filters, but without data until filters are selected
        return view('dashboard', compact('statistics', 'chartData', 'totalOverall', 'periods', 'selectedPeriode', 'regionalGroups', 'allBranches', 'selectedBranch', 'topPilot', 'shipStatsByGT', 'showDeparture', 'departureDelayCount', 'departureDelayData', 'showStatusNota', 'statusNotaCount', 'statusNotaData', 'filterStatusNota', 'showWaitingTime', 'waitingTimeCount', 'waitingTimeData', 'showPkkManual', 'pkkManualCount', 'pkkManualData', 'showBackdate', 'backdateCount', 'backdateData', 'totalPpkbCount', 'backdatePercentage', 'showRealisasiWeb', 'realisasiWebCount', 'realisasiWebData', 'realisasiPandu', 'realisasiTunda', 'totalTundaDistinct', 'showAnomali', 'anomaliCount', 'anomaliData', 'showDurasiPemanduan0', 'durasiPemanduan0Count', 'durasiPemanduan0Data', 'showMismatch', 'mismatchCount', 'mismatchData', 'mismatchDebugError', 'mismatchColumns', 'mismatchPkkInaportnetCol', 'showPanduSetNotRealization', 'panduSetNotRealizationCount', 'panduSetNotRealizationData', 'showSiklusPelayanan', 'siklusPelayananCount', 'siklusPelayananData', 'showDeployVsRealisasi', 'deployVsRealisasiCount', 'deployVsRealisasiData', 'showPendapatanDermaga', 'pendapatanDermagaCount', 'pendapatanDermagaData', 'pendapatanDermagaSummary', 'showNonPelayananTunda', 'nonPelayananTundaCount', 'nonPelayananTundaData', 'showPendapatanDermagaSummary'));
    }

    /**
     * Query dasar: setiap baris lhgk (per NO_UKK, diurutkan PPKB_KE) beserta
     * PANDU_KE dari baris sebelumnya (PREV_PANDU_KE) untuk NO_UKK yang sama.
     */
    private function siklusPelayananSequenceQuery($periode, $branch)
    {
        return DB::table('lhgk')
            ->select('PPKB_CODE', 'NO_UKK', 'NM_KAPAL', 'PPKB_KE', 'MULAI_PELAKSANAAN', 'SELESAI_PELAKSANAAN', 'PANDU_DARI', 'PANDU_KE')
            ->selectRaw('LAG(PANDU_KE) OVER (PARTITION BY NO_UKK ORDER BY PPKB_KE) as PREV_PANDU_KE')
            ->where('PERIODE', $periode)
            ->where('NM_BRANCH', $branch)
            ->whereNotNull('PPKB_KE')
            ->whereNotNull('NO_UKK')
            ->where('NO_UKK', '!=', '');
    }

    /**
     * NO_UKK yang punya minimal satu baris siklus pelayanan yang terputus
     * (PANDU_DARI baris ini tidak sama dengan PANDU_KE baris sebelumnya).
     */
    private function siklusPelayananAffectedUkkQuery($periode, $branch)
    {
        return DB::query()
            ->fromSub($this->siklusPelayananSequenceQuery($periode, $branch), 't')
            ->whereNotNull('PREV_PANDU_KE')
            ->whereRaw('UPPER(TRIM(PREV_PANDU_KE)) <> UPPER(TRIM(PANDU_DARI))')
            ->select('NO_UKK')
            ->distinct();
    }

    /**
     * Seluruh baris (semua PPKB_KE) milik NO_UKK yang terdeteksi bermasalah,
     * diurutkan berdasarkan NO_UKK lalu PPKB_KE, dengan flag IS_MISMATCH
     * untuk menandai baris yang jadi titik putusnya.
     */
    private function siklusPelayananDataQuery($periode, $branch)
    {
        return DB::query()
            ->fromSub($this->siklusPelayananSequenceQuery($periode, $branch), 't')
            ->select('t.*')
            ->selectRaw('CASE WHEN PREV_PANDU_KE IS NOT NULL AND UPPER(TRIM(PREV_PANDU_KE)) <> UPPER(TRIM(PANDU_DARI)) THEN 1 ELSE 0 END as IS_MISMATCH')
            ->whereIn('NO_UKK', $this->siklusPelayananAffectedUkkQuery($periode, $branch))
            ->orderBy('NO_UKK')
            ->orderBy('PPKB_KE');
    }

    /**
     * Deploy vs Realisasi: baris dianggap anomali kalau PILOT_DEPLOY tercatat
     * lebih telat (>) dari MULAI_PELAKSANAAN -- idealnya pandu di-deploy
     * terlebih dahulu sebelum pekerjaan pemanduan dimulai.
     */
    private function deployVsRealisasiBaseQuery($periode, $branch)
    {
        return Lhgk::whereNotNull('PILOT_DEPLOY')
            ->where('PILOT_DEPLOY', '!=', '')
            ->whereNotNull('MULAI_PELAKSANAAN')
            ->where('MULAI_PELAKSANAAN', '!=', '')
            ->whereRaw("STR_TO_DATE(PILOT_DEPLOY, '%d-%m-%Y %H:%i') > STR_TO_DATE(MULAI_PELAKSANAAN, '%d-%m-%Y %H:%i')")
            ->where('PERIODE', $periode)
            ->where('NM_BRANCH', $branch);
    }

    /**
     * Ekspresi SQL selisih (dalam menit) antara PILOT_DEPLOY dan MULAI_PELAKSANAAN,
     * dipakai untuk kolom "Selisih" di tabel maupun export Deploy vs Realisasi.
     */
    private function deployVsRealisasiSelisihExpr()
    {
        return "TIMESTAMPDIFF(MINUTE, STR_TO_DATE(MULAI_PELAKSANAAN, '%d-%m-%Y %H:%i'), STR_TO_DATE(PILOT_DEPLOY, '%d-%m-%Y %H:%i')) as SELISIH_MENIT";
    }

    /**
     * Format selisih menit jadi string "Xj Ym" / "Ym" yang gampang dibaca.
     */
    private function formatSelisihMenit($menit)
    {
        if ($menit === null) {
            return '-';
        }
        $menit = (int) $menit;
        $jam = intdiv($menit, 60);
        $sisaMenit = $menit % 60;
        return $jam > 0 ? "{$jam}j {$sisaMenit}m" : "{$sisaMenit}m";
    }

    /**
     * Ekspresi SQL untuk menentukan nama lokasi dermaga dari PANDU_DARI/PANDU_KE:
     * ambil salah satu yang bukan istilah umum (LAUT, REDE, LABUH). Dipakai
     * untuk menyaring baris "Pendapatan per Dermaga" supaya hanya baris yang
     * benar-benar menyebut sebuah dermaga yang ditampilkan.
     */
    private function dermagaNamaLokasiExpr()
    {
        return "CASE
            WHEN PANDU_DARI NOT LIKE '%LAUT%' AND PANDU_DARI NOT LIKE '%REDE%' AND PANDU_DARI NOT LIKE '%LABUH%' THEN PANDU_DARI
            WHEN PANDU_KE NOT LIKE '%LAUT%' AND PANDU_KE NOT LIKE '%REDE%' AND PANDU_KE NOT LIKE '%LABUH%' THEN PANDU_KE
            ELSE NULL
        END";
    }

    /**
     * Pendapatan Pandu & Tunda per Dermaga: dikelompokkan berdasarkan REDE_TYPE
     * (TUKS/UMUM), hanya baris yang PANDU_DARI/PANDU_KE-nya menyebut dermaga
     * nyata (bukan LAUT/REDE/LABUH saja).
     */
    private function pendapatanDermagaBaseQuery($periode, $branch)
    {
        return Lhgk::whereIn('REDE_TYPE', ['TUKS', 'UMUM'])
            ->whereRaw("({$this->dermagaNamaLokasiExpr()}) IS NOT NULL")
            ->where('PERIODE', $periode)
            ->where('NM_BRANCH', $branch);
    }

    /**
     * Ringkasan pendapatan pandu & tunda per Nama Lokasi + Rede Type,
     * dipakai bersama oleh section ringkasan di dashboard dan export Excel-nya.
     */
    private function pendapatanDermagaSummaryQuery($periode, $branch)
    {
        return $this->pendapatanDermagaBaseQuery($periode, $branch)
            ->selectRaw("({$this->dermagaNamaLokasiExpr()}) as NAMA_LOKASI")
            ->addSelect('REDE_TYPE')
            ->selectRaw('COUNT(*) as TOTAL_TRANSAKSI')
            ->selectRaw('SUM(PENDAPATAN_PANDU) as TOTAL_PENDAPATAN_PANDU')
            ->selectRaw('SUM(PENDAPATAN_TUNDA) as TOTAL_PENDAPATAN_TUNDA')
            ->groupBy(DB::raw($this->dermagaNamaLokasiExpr()))
            ->groupBy('REDE_TYPE')
            ->orderBy('NAMA_LOKASI')
            ->orderBy('REDE_TYPE');
    }

    /**
     * Non Pelayanan Tunda: kapal dengan LOA >= 70 yang tidak memiliki
     * realisasi tunda (MULAI_TUNDA kosong/null), dan pergerakannya bukan
     * sepenuhnya laut/rede/labuh (minimal salah satu dari PANDU_DARI/PANDU_KE
     * adalah lokasi dermaga nyata), sehingga seharusnya ada pelayanan tunda.
     */
    private function nonPelayananTundaBaseQuery($periode, $branch)
    {
        return Lhgk::where('KP_LOA', '>=', 70)
            ->whereRaw("(MULAI_TUNDA IS NULL OR MULAI_TUNDA = '')")
            ->whereRaw("NOT ( (PANDU_DARI LIKE '%LAUT%' OR PANDU_DARI LIKE '%REDE%' OR PANDU_DARI LIKE '%LABUH%') AND (PANDU_KE LIKE '%LAUT%' OR PANDU_KE LIKE '%REDE%' OR PANDU_KE LIKE '%LABUH%') )")
            ->where('PERIODE', $periode)
            ->where('NM_BRANCH', $branch);
    }

    private function getRegionalGroups()
    {
        return [
            'WILAYAH 1' => [
                'REGIONAL 1 BELAWAN',
                'REGIONAL 1 BATAM',
                'REGIONAL 1 PANGKALAN SUSU',
                'REGIONAL 1 TEMBILAHAN',
                'REGIONAL 1 TANJUNG BALAI KARIMUN',
                'REGIONAL 1 PEKANBARU',
                'REGIONAL 1 SUNGAI PAKNING',
                'REGIONAL 1 LHOKSEUMAWE',
                'REGIONAL 1 MALAHAYATI',
                'REGIONAL 1 SIBOLGA',
                'REGIONAL 1 TANJUNG PINANG',
                'REGIONAL 1 DUMAI',
                'REGIONAL 1 SELAT MALAKA',
                'REGIONAL 1 KUALA TANJUNG',
                'REGIONAL 1 BENGKALIS',
                'REGIONAL 1 TANJUNG BALAI ASAHAN',
                'REGIONAL 1 SELAT PANJANG',
                'REGIONAL 1 KUALA CINAKU',
                'REGIONAL 1 GUNUNGSITOLI'
            ],
            'WILAYAH 2' => [
                'REGIONAL 2 BANTEN',
                'REGIONAL 2 CIREBON',
                'REGIONAL 2 TELUK BAYUR',
                'REGIONAL 2 PALEMBANG',
                'REGIONAL 2 JAMBI',
                'REGIONAL 2 TANJUNG PRIOK',
                'REGIONAL 2 TANJUNG PANDAN',
                'REGIONAL 2 PANGKAL BALAM',
                'REGIONAL 2 PONTIANAK',
                'REGIONAL 2 PANJANG',
                'REGIONAL 2 BENGKULU',
                'REGIONAL 2 SUNDA KELAPA'
            ],
            'WILAYAH 3' => [
                'REGIONAL 3 BATANG',
                'REGIONAL 3 BENOA',
                'REGIONAL 3 SAMPIT',
                'REGIONAL 3 BANJARMASIN',
                'REGIONAL 3 KUMAI',
                'REGIONAL 3 TANJUNG INTAN',
                'REGIONAL 3 CELUKAN BAWANG',
                'REGIONAL 3 BUNATI & SATUI',
                'REGIONAL 3 BATULICIN',
                'REGIONAL 3 KOTABARU',
                'REGIONAL 3 MEKARPUTIH',
                'REGIONAL 3 LEMBAR',
                'REGIONAL 3 TENAU KUPANG',
                'REGIONAL 3 TANJUNG WANGI',
                'REGIONAL 3 TANJUNG PERAK',
                'REGIONAL 3 TANJUNG EMAS',
                'REGIONAL 3 BIMA',
                'REGIONAL 3 BADAS',
                'REGIONAL 3 PULANG PISAU',
                'REGIONAL 3 PROBOLINGGO',
                'REGIONAL 3 LABUAN BAJO',
                'REGIONAL 3 KALABAHI',
                'REGIONAL 3 TEGAL',
                'REGIONAL 3 ENDE',
                'REGIONAL 3 MAUMERE',
                'REGIONAL 3 WAINGAPU',
                'REGIONAL 3 KALIANGET'
            ],
            'WILAYAH 4' => [
                'REGIONAL 4 AMAMAPARE',
                'REGIONAL 4 TANJUNG SANTAN',
                'REGIONAL 4 SANGKULIRANG',
                'REGIONAL 4 SANGATTA',
                'REGIONAL 4 BONTANG',
                'REGIONAL 4 UNIT INDOMINCO',
                'REGIONAL 4 BIAK',
                'REGIONAL 4 LUWUK',
                'REGIONAL 4 TANAH GROGOT',
                'REGIONAL 4 AMURANG',
                'REGIONAL 4 TANJUNG REDEB',
                'REGIONAL 4 BALIKPAPAN',
                'REGIONAL 4 MANOKWARI',
                'REGIONAL 4 TERNATE',
                'REGIONAL 4 FAKFAK',
                'REGIONAL 4 TOLITOLI',
                'REGIONAL 4 SORONG',
                'REGIONAL 4 JAYAPURA',
                'REGIONAL 4 GORONTALO',
                'REGIONAL 4 PAREPARE',
                'REGIONAL 4 AMBON',
                'REGIONAL 4 MERAUKE',
                'REGIONAL 4 PANTOLOAN',
                'REGIONAL 4 BITUNG',
                'REGIONAL 4 NUNUKAN',
                'REGIONAL 4 TARAKAN',
                'REGIONAL 4 SAMARINDA',
                'REGIONAL 4 KENDARI',
                'REGIONAL 4 MAKASSAR',
                'REGIONAL 4 BULA',
                'REGIONAL 4 MANADO',
                'REGIONAL 4 SAUMLAKI'
            ],
            'JAI' => [
                'JAI AREA IV STS MUSI',
                'JAI BAYAH',
                'JAI LAIWUI',
                'REGIONAL 4 NUSANTARA REGAS',
                'JAI PATIMBAN',
                'KANCI I',
                'KANCI II'
            ]
        ];
    }

    // Users with role reg1-4 may only ever see their own wilayah's branches and
    // can never fall back to "all" (which would leak every other region's data).
    private function resolveSelectedBranch(Request $request, $default = 'all')
    {
        $selectedBranch = $request->get('cabang', $default);

        $user = $request->user();
        if ($user && $user->isRegional()) {
            $allowed = $user->allowedBranches() ?? [];
            if ($selectedBranch === null || $selectedBranch === 'all' || ! in_array($selectedBranch, $allowed, true)) {
                $selectedBranch = $allowed[0] ?? 'all';
            }
        }

        return $selectedBranch;
    }

    private function restrictRegionalGroups(Request $request, array $regionalGroups): array
    {
        $user = $request->user();
        if ($user && $user->isRegional()) {
            $wilayah = $user->wilayah();

            return isset($regionalGroups[$wilayah]) ? [$wilayah => $regionalGroups[$wilayah]] : [];
        }

        return $regionalGroups;
    }

    public function operasional(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $request->get('cabang', 'all');

        $regionalGroups = $this->getRegionalGroups();

        $allBranches = Lhgk::select('NM_BRANCH')
            ->whereNotNull('NM_BRANCH')
            ->where('NM_BRANCH', '!=', '')
            ->groupBy('NM_BRANCH')
            ->orderBy('NM_BRANCH')
            ->pluck('NM_BRANCH')
            ->toArray();

        $periods = Lhgk::select('PERIODE')
            ->whereNotNull('PERIODE')
            ->where('PERIODE', '!=', '')
            ->groupBy('PERIODE')
            ->orderByRaw("STR_TO_DATE(CONCAT('01-', PERIODE), '%d-%m-%Y') DESC")
            ->pluck('PERIODE');

        // If filters not selected, show empty state
        if ($selectedPeriode == 'all' || $selectedBranch == 'all') {
            $stats = [];
            $tundaDistinct = 0;
            $transaksiByShip = collect();
            return view('dashboard-operasional', compact('stats', 'tundaDistinct', 'transaksiByShip', 'periods', 'selectedPeriode', 'regionalGroups', 'allBranches', 'selectedBranch'));
        }

        // Base query with filters
        $baseQuery = Lhgk::where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch);

        // jumlah pandu (distinct NM_PERS_PANDU)
        $totalPandu = (clone $baseQuery)->distinct('NM_PERS_PANDU')->count('NM_PERS_PANDU');

        // jumlah kapal tunda: count distinct names across NM_KAPAL_1/2/3
        try {
            $tundaResult = DB::connection('dashboard_phinnisi')->selectOne(
                "SELECT COUNT(DISTINCT nm) as total FROM (
                    SELECT NM_KAPAL_1 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_1 IS NOT NULL AND NM_KAPAL_1 != ''
                    UNION ALL
                    SELECT NM_KAPAL_2 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_2 IS NOT NULL AND NM_KAPAL_2 != ''
                    UNION ALL
                    SELECT NM_KAPAL_3 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_3 IS NOT NULL AND NM_KAPAL_3 != ''
                ) t",
                [$selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch]
            );
            $tundaDistinct = $tundaResult->total ?? 0;
        } catch (\Exception $e) {
            $tundaDistinct = 0;
        }

        // jumlah transaksi berdasarkan kelompok pelayaran (Dalam Negeri / Luar Negeri) lalu jenis kapal, serta rata-rata GT
        $pelayaranCase = "CASE WHEN LOWER(PELAYARAN) LIKE '%luar%' THEN 'Luar Negeri' ELSE 'Dalam Negeri' END";

        // compute averages ignoring zero values using NULLIF; convert lama_tunda from HH:MM to decimal hours and capture counts of non-zero values for weighting
        $transaksiByShip = (clone $baseQuery)
            ->selectRaw("{$pelayaranCase} as pelayaran_group, JN_KAPAL, COUNT(*) as jumlah,
                AVG(NULLIF(
                    CASE
                        WHEN lama_tunda LIKE '%:%' THEN (CAST(SUBSTRING_INDEX(REPLACE(lama_tunda,' ',''), ':', 1) AS DECIMAL(12,2)) + (CAST(SUBSTRING_INDEX(REPLACE(lama_tunda,' ',''), ':', -1) AS DECIMAL(12,2)) / 60.0))
                        WHEN lama_tunda REGEXP '^[0-9]+(\\.[0-9]+)?$' THEN CAST(lama_tunda AS DECIMAL(12,2))
                        ELSE NULL
                    END
                , 0)) as avg_lama_tunda,
                SUM(CASE WHEN NULLIF(
                    CASE
                        WHEN lama_tunda LIKE '%:%' THEN (CAST(SUBSTRING_INDEX(REPLACE(lama_tunda,' ',''), ':', 1) AS DECIMAL(12,2)) + (CAST(SUBSTRING_INDEX(REPLACE(lama_tunda,' ',''), ':', -1) AS DECIMAL(12,2)) / 60.0))
                        WHEN lama_tunda REGEXP '^[0-9]+(\\.[0-9]+)?$' THEN CAST(lama_tunda AS DECIMAL(12,2))
                        ELSE NULL
                    END
                , 0) IS NOT NULL THEN 1 ELSE 0 END) as cnt_lama,
                AVG(NULLIF(CAST(KP_GRT AS DECIMAL(12,2)), 0)) as avg_grt,
                SUM(CASE WHEN NULLIF(CAST(KP_GRT AS DECIMAL(12,2)), 0) IS NOT NULL THEN 1 ELSE 0 END) as cnt_grt,
                AVG(NULLIF(CAST(TRT AS DECIMAL(12,2)), 0)) as avg_trt,
                SUM(CASE WHEN NULLIF(CAST(TRT AS DECIMAL(12,2)), 0) IS NOT NULL THEN 1 ELSE 0 END) as cnt_trt,
                AVG(NULLIF(CAST(AT_Jam AS DECIMAL(12,2)), 0)) as avg_at,
                SUM(CASE WHEN NULLIF(CAST(AT_Jam AS DECIMAL(12,2)), 0) IS NOT NULL THEN 1 ELSE 0 END) as cnt_at")
            ->whereNotNull('JN_KAPAL')
            ->where('JN_KAPAL', '!=', '')
            ->groupBy(DB::raw($pelayaranCase), 'JN_KAPAL')
            ->orderByRaw("{$pelayaranCase} ASC")
            ->orderBy('jumlah', 'desc')
            ->get();

        $stats = [
            'total_pandu' => $totalPandu,
            'total_tunda_kapal' => $tundaDistinct,
            'total_transaksi' => (clone $baseQuery)->count()
        ];

        // counts of REALISAS_PILOT_VIA (web, mobile, partial) from lhgk
        $viaCounts = (clone $baseQuery)
            ->selectRaw("SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'WEB' THEN 1 ELSE 0 END) as web")
            ->selectRaw("SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'MOBILE' THEN 1 ELSE 0 END) as mobile")
            ->selectRaw("SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'PARTIAL' THEN 1 ELSE 0 END) as partial")
            ->first();

        // daftar nama pandu (distinct)
        $pilotList = (clone $baseQuery)
            ->whereNotNull('NM_PERS_PANDU')
            ->where('NM_PERS_PANDU', '!=', '')
            ->groupBy('NM_PERS_PANDU')
            ->orderBy('NM_PERS_PANDU')
            ->pluck('NM_PERS_PANDU')
            ->toArray();

        // daftar nama tunda (distinct across NM_KAPAL_1/2/3)
        try {
            $tundaRows = DB::connection('dashboard_phinnisi')->select(
                "SELECT DISTINCT nm FROM (
                    SELECT NM_KAPAL_1 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_1 IS NOT NULL AND NM_KAPAL_1 != ''
                    UNION ALL
                    SELECT NM_KAPAL_2 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_2 IS NOT NULL AND NM_KAPAL_2 != ''
                    UNION ALL
                    SELECT NM_KAPAL_3 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_3 IS NOT NULL AND NM_KAPAL_3 != ''
                ) t ORDER BY nm",
                [$selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch]
            );
            $tundaList = array_map(function($r) { return $r->nm ?? null; }, $tundaRows);
        } catch (\Exception $e) {
            $tundaList = [];
        }

        return view('dashboard-operasional', compact('stats', 'tundaDistinct', 'transaksiByShip', 'periods', 'selectedPeriode', 'regionalGroups', 'allBranches', 'selectedBranch', 'pilotList', 'tundaList', 'viaCounts'));
    }

    public function exportOperasional(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch = $request->get('cabang');

        // Validate required parameters
        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        // Base query with filters
        $baseQuery = Lhgk::where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch);

        // Hitung kecepatan terbit nota (rata-rata selisih hari antara BILL_DATE dan SELESAI_PELAKSANAAN untuk GERAKAN='DEPARTURE')
        $kecepatanTerbitNota = (clone $baseQuery)
            ->whereRaw("GERAKAN = 'DEPARTURE'")
            ->whereNotNull('BILL_DATE')
            ->whereNotNull('SELESAI_PELAKSANAAN')
            ->where('BILL_DATE', '!=', '')
            ->where('SELESAI_PELAKSANAAN', '!=', '')
            ->selectRaw('AVG(DATEDIFF(STR_TO_DATE(BILL_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y"))) as avg_days')
            ->value('avg_days') ?? 0;

        // Realisasi counts for Pemanduan (PENDAPATAN_PANDU) and Penundaan (PENDAPATAN_TUNDA)
        try {
            // Count REALISAS_PILOT_VIA values for the selected periode/branch
            // (do not filter by PENDAPATAN_PANDU so all rows count)
            $realisasiPandu = Lhgk::where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->selectRaw("SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'WEB' THEN 1 ELSE 0 END) as web, SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'MOBILE' THEN 1 ELSE 0 END) as mobile, SUM(CASE WHEN UPPER(REALISAS_PILOT_VIA) = 'PARTIAL' THEN 1 ELSE 0 END) as partial")
                ->first();
        } catch (\Exception $e) {
            $realisasiPandu = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
        }

        try {
            // Prefer counting per-tug columns if present (REALISASI_TUG1_VIA..REALISASI_TUG4_VIA)
            $schema = DB::connection('dashboard_phinnisi')->getSchemaBuilder();
            $hasTugCols = $schema->hasColumn('lhgk', 'realisas_tug1_via') || $schema->hasColumn('lhgk', 'realisas_tug2_via') || $schema->hasColumn('lhgk', 'realisas_tug3_via') || $schema->hasColumn('lhgk', 'realisas_tug4_via');

            // Use tug columns if present; do NOT fallback to REALISAS_PILOT_VIA
            if ($hasTugCols) {
                // Count each column occurrence separately (rows may have multiple tugs)
                $realisasiTunda = Lhgk::where('PERIODE', $selectedPeriode)
                    ->where('NM_BRANCH', $selectedBranch)
                    ->selectRaw(
                        "(
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug1_via,'')) = 'WEB' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug2_via,'')) = 'WEB' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug3_via,'')) = 'WEB' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug4_via,'')) = 'WEB' THEN 1 ELSE 0 END)
                        ) as web,
                        (
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug1_via,'')) = 'MOBILE' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug2_via,'')) = 'MOBILE' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug3_via,'')) = 'MOBILE' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug4_via,'')) = 'MOBILE' THEN 1 ELSE 0 END)
                        ) as mobile,
                        (
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug1_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug2_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug3_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END) +
                            SUM(CASE WHEN UPPER(COALESCE(realisas_tug4_via,'')) = 'PARTIAL' THEN 1 ELSE 0 END)
                        ) as partial"
                    )
                    ->first();
            } else {
                // Columns not present — return zeros to reflect requested source
                $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
            }
        } catch (\Exception $e) {
            $realisasiTunda = (object)['web' => 0, 'mobile' => 0, 'partial' => 0];
        }

        // Hitung total nota dari pandu_prod (sama seperti di monitoring nota)
        $totalNota = DB::connection('dashboard_phinnisi')->table('pandu_prod')
            ->select('INVOICE')
            ->where('BILLING', 'NOT LIKE', '%HIS%')
            ->where('INVOICE', 'NOT LIKE', '%INV%')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->distinct()
            ->count('INVOICE');

        // Hitung total dengan memastikan filter periode diterapkan
        // WT format: "HH : MM" (string), need to convert to decimal hours
        $totalOverall = [
            'total_nota' => $totalNota,
            'total_pandu' => (clone $baseQuery)->distinct('NM_PERS_PANDU')->count('NM_PERS_PANDU'),
            'total_pendapatan_pandu' => (clone $baseQuery)->sum('PENDAPATAN_PANDU'),
            'total_pendapatan_tunda' => (clone $baseQuery)->sum('PENDAPATAN_TUNDA'),
            'total_transaksi' => (clone $baseQuery)->count(),
            'transaksi_wt_di_atas_30' => (clone $baseQuery)
                ->whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")
                ->count(),
            'rata_rata_wt' => (clone $baseQuery)
                ->selectRaw("AVG(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) as avg_wt")
                ->value('avg_wt'),
            'max_wt' => (clone $baseQuery)
                ->selectRaw("MAX(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) as max_wt")
                ->value('max_wt'),
            'nota_batal' => (clone $baseQuery)->where('STATUS_NOTA', 'batal')->count(),
            'menunggu_nota' => (clone $baseQuery)->where('STATUS_NOTA', 'menunggu nota')->count(),
            'belum_verifikasi' => (clone $baseQuery)->where('STATUS_NOTA', 'belum verifikasi')->count(),
            'kecepatan_terbit_nota' => round($kecepatanTerbitNota, 1)
        ];

        // Count distinct tunda kapal across NM_KAPAL_1/2/3 (ignore duplicates)
        try {
            $tundaResult = DB::connection('dashboard_phinnisi')->selectOne(
                "SELECT COUNT(DISTINCT nm) as total FROM (
                    SELECT NM_KAPAL_1 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_1 IS NOT NULL AND NM_KAPAL_1 != ''
                    UNION ALL
                    SELECT NM_KAPAL_2 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_2 IS NOT NULL AND NM_KAPAL_2 != ''
                    UNION ALL
                    SELECT NM_KAPAL_3 as nm FROM lhgk WHERE PERIODE = ? AND NM_BRANCH = ? AND NM_KAPAL_3 IS NOT NULL AND NM_KAPAL_3 != ''
                ) t",
                [$selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch, $selectedPeriode, $selectedBranch]
            );
            $totalTundaDistinct = $tundaResult->total ?? 0;
        } catch (\Exception $e) {
            $totalTundaDistinct = 0;
        }

        // Get top pilot dengan produksi tertinggi
        $topPilotQuery = Lhgk::select('NM_PERS_PANDU', 'NM_BRANCH')
            ->selectRaw('COUNT(*) as total_produksi')
            ->selectRaw('SUM(PENDAPATAN_PANDU) as total_pendapatan_pandu')
            ->selectRaw('SUM(PENDAPATAN_TUNDA) as total_pendapatan_tunda')
            ->selectRaw('SUM(PENDAPATAN_PANDU + PENDAPATAN_TUNDA) as total_pendapatan')
            ->selectRaw('AVG(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) as rata_rata_wt')
            ->whereNotNull('NM_PERS_PANDU')
            ->where('NM_PERS_PANDU', '!=', '')
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch);

        $topPilot = $topPilotQuery->groupBy('NM_PERS_PANDU', 'NM_BRANCH')
            ->orderBy('total_produksi', 'desc')
            ->first();

        // Get statistics by RANGE_GT and JENIS_KAPAL_DARI_BENDERA
        $shipStatsByGT = Lhgk::select('RANGE_GT', 'JENIS_KAPAL_DARI_BENDERA')
            ->selectRaw('COUNT(*) as total_transaksi')
            ->selectRaw('SUM(COALESCE(TOTAL_PENDAPATAN_PANDU_CLEAN, 0)) as total_pendapatan_pandu')
            ->selectRaw('SUM(COALESCE(TOTAL_PENDAPATAN_TUNDA_CLEAN, 0)) as total_pendapatan_tunda')
            ->selectRaw('SUM(COALESCE(TOTAL_PENDAPATAN_PANDU_CLEAN, 0) + COALESCE(TOTAL_PENDAPATAN_TUNDA_CLEAN, 0)) as total_pendapatan')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->where('PERIODE', $selectedPeriode);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NM_BRANCH', $selectedBranch);
            })
            ->whereNotNull('RANGE_GT')
            ->whereNotNull('JENIS_KAPAL_DARI_BENDERA')
            ->where('RANGE_GT', '!=', '')
            ->where('JENIS_KAPAL_DARI_BENDERA', '!=', '')
            ->groupBy('RANGE_GT', 'JENIS_KAPAL_DARI_BENDERA')
            ->orderByRaw("FIELD(RANGE_GT, '0-3500 GT', '3501-8000 GT', '8001-14000 GT', '14001-18000 GT', '18001-26000 GT', '26001-40000 GT', '40001-75000 GT', '>75000 GT')")
            ->orderBy('JENIS_KAPAL_DARI_BENDERA')
            ->get();

        // Check if user wants to see departure delay data
        $showDeparture = $request->get('show_departure', 0);
        
        // Get count of departure delay data (lightweight query with limit for display)
        if ($showDeparture) {
            // When showing data, get exact count
            $departureDelayCount = Lhgk::whereRaw("GERAKAN = 'DEPARTURE'")
                ->whereNotNull('INVOICE_DATE')
                ->whereNotNull('SELESAI_PELAKSANAAN')
                ->where('INVOICE_DATE', '!=', '')
                ->where('SELESAI_PELAKSANAAN', '!=', '')
                ->whereRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) > 2')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();
        } else {
            // When not showing, just check if any exists (faster)
            $departureDelayCount = Lhgk::whereRaw("GERAKAN = 'DEPARTURE'")
                ->whereNotNull('INVOICE_DATE')
                ->whereNotNull('SELESAI_PELAKSANAAN')
                ->where('INVOICE_DATE', '!=', '')
                ->where('SELESAI_PELAKSANAAN', '!=', '')
                ->whereRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) > 2')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->limit(1)
                ->count();
        }

        // Check if user wants to see status nota data
        $showStatusNota = $request->get('show_status_nota', 0);
        $filterStatusNota = $request->get('filter_status_nota', 'all'); // all, menunggu nota, belum verifikasi
        
        // Build status nota filter array
        $statusNotaFilter = [];
        if ($filterStatusNota == 'all') {
            $statusNotaFilter = ['menunggu nota', 'belum verifikasi'];
        } else {
            $statusNotaFilter = [$filterStatusNota];
        }
        
        // Get count of status nota data
        if ($showStatusNota) {
            $statusNotaCount = Lhgk::whereIn('STATUS_NOTA', $statusNotaFilter)
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();
        } else {
            $statusNotaCount = Lhgk::whereIn('STATUS_NOTA', $statusNotaFilter)
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->limit(1)
                ->count();
        }

        // Load actual departure delay data only if requested
        $departureDelayData = null;
        if ($showDeparture && $departureDelayCount > 0) {
            $departureDelayData = Lhgk::select(
                    'NO_UKK',
                    'NM_KAPAL',
                    'NM_PERS_PANDU',
                    'NM_BRANCH',
                    'GERAKAN',
                    'SELESAI_PELAKSANAAN',
                    'INVOICE_DATE',
                    'PENDAPATAN_PANDU',
                    'PENDAPATAN_TUNDA'
                )
                ->selectRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) as selisih_hari')
                ->whereRaw("GERAKAN = 'DEPARTURE'")
                ->whereNotNull('INVOICE_DATE')
                ->whereNotNull('SELESAI_PELAKSANAAN')
                ->where('INVOICE_DATE', '!=', '')
                ->where('SELESAI_PELAKSANAAN', '!=', '')
                ->whereRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) > 2')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->orderByRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) DESC')
                ->paginate(10)
                ->appends(['periode' => $selectedPeriode, 'cabang' => $selectedBranch, 'show_departure' => 1]);
        }

        // Load actual status nota data only if requested
        $statusNotaData = null;
        if ($showStatusNota && $statusNotaCount > 0) {
            $statusNotaData = Lhgk::select(
                    'NO_UKK',
                    'NM_KAPAL',
                    'PELAYARAN',
                    'NM_PERS_PANDU',
                    'MULAI_PELAKSANAAN',
                    'SELESAI_PELAKSANAAN',
                    'PENDAPATAN_PANDU',
                    'PENDAPATAN_TUNDA',
                    'STATUS_NOTA'
                )
                // selisih hari: difference between selesai pelaksanaan and last day of PERIODE
                ->selectRaw("DATEDIFF(LAST_DAY(STR_TO_DATE(CONCAT('01-', PERIODE), '%d-%m-%Y')), STR_TO_DATE(SELESAI_PELAKSANAAN, '%d-%m-%Y')) as SELISIH_HARI")
                ->whereIn('STATUS_NOTA', $statusNotaFilter)
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->orderBy('MULAI_PELAKSANAAN', 'desc')
                ->paginate(10)
                ->appends(['periode' => $selectedPeriode, 'cabang' => $selectedBranch, 'show_status_nota' => 1, 'filter_status_nota' => $filterStatusNota]);
        }

        // Check if user wants to see waiting time data
        $showWaitingTime = $request->get('show_waiting_time', 0);
        
        // Get count of waiting time data (WT > 00:30)
        if ($showWaitingTime) {
            $waitingTimeCount = Lhgk::whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->count();
        } else {
            $waitingTimeCount = Lhgk::whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->limit(1)
                ->count();
        }

        // Load actual waiting time data only if requested
        $waitingTimeData = null;
        if ($showWaitingTime && $waitingTimeCount > 0) {
            $waitingTimeData = Lhgk::select(
                    'PPKB_CODE',
                    'NO_UKK',
                    'NO_BKT_PANDU',
                    'NM_KAPAL',
                    'NM_PERS_PANDU',
                    'TGL_TIBA',
                    'JAM_TIBA',
                    'TGL_PMT',
                    'JAM_PMT',
                    'PNK',
                    'KB',
                    'MULAI_PELAKSANAAN',
                    'SELESAI_PELAKSANAAN',
                    'WT',
                    'PANDU_DARI',
                    'PANDU_KE'
                )
                ->selectRaw('(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) as wt_decimal')
                ->whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->orderByRaw('(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) DESC')
                ->paginate(10)
                ->appends(['periode' => $selectedPeriode, 'cabang' => $selectedBranch, 'show_waiting_time' => 1]);
        }

        $viewData = compact('statistics', 'totalOverall', 'periods', 'selectedPeriode', 'regionalGroups', 'allBranches', 'selectedBranch', 'topPilot', 'shipStatsByGT', 'showDeparture', 'departureDelayCount', 'departureDelayData', 'showStatusNota', 'statusNotaCount', 'statusNotaData', 'filterStatusNota', 'showWaitingTime', 'waitingTimeCount', 'waitingTimeData', 'realisasiPandu', 'realisasiTunda', 'totalTundaDistinct');

        // Server-side PDF export (requires barryvdh/laravel-dompdf installed)
        if ($request->get('export') === 'pdf') {
            try {
                $filename = 'Dashboard_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.pdf';
                $pdf = Pdf::loadView('dashboard', $viewData)->setPaper('a4', 'landscape');
                return $pdf->download($filename);
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Gagal membuat PDF: ' . $e->getMessage());
            }
        }

        return view('dashboard', $viewData);
    }

    public function exportDepartureDelay(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        // Get all departure delay data for export
        $departureDelayData = Lhgk::select(
                'NO_UKK',
                'BILL_DATE',
                'NM_KAPAL',
                'NM_PERS_PANDU',
                'NM_BRANCH',
                'GERAKAN',
                'SELESAI_PELAKSANAAN',
                'INVOICE_DATE',
                'PENDAPATAN_PANDU',
                'PENDAPATAN_TUNDA'
            )
            ->selectRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) as selisih_hari')
            ->selectRaw('DATEDIFF(STR_TO_DATE(BILL_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) as selisih_billing')
            ->selectRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(BILL_DATE, "%d-%m-%Y")) as selisih_billing_to_invoice')
            ->whereRaw("GERAKAN = 'DEPARTURE'")
            ->whereNotNull('INVOICE_DATE')
            ->whereNotNull('SELESAI_PELAKSANAAN')
            ->where('INVOICE_DATE', '!=', '')
            ->where('SELESAI_PELAKSANAAN', '!=', '')
            ->whereRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) > 2')
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch)
            ->orderByRaw('DATEDIFF(STR_TO_DATE(INVOICE_DATE, "%d-%m-%Y"), STR_TO_DATE(SELESAI_PELAKSANAAN, "%d-%m-%Y")) DESC')
            ->get();

        if ($departureDelayData->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data keterlambatan invoice untuk periode dan cabang yang dipilih');
        }

        // Generate CSV file
        $filename = 'Keterlambatan_Invoice_Departure_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() use ($departureDelayData) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($file, [
                'No',
                'No. UKK',
                'Nama Kapal',
                'Nama Pandu',
                'Cabang',
                'Gerakan',
                'Selesai Pelaksanaan',
                'Tanggal Billing',
                'Selisih (Hari)',
                'Tanggal Invoice',
                'Billing to Invoice',
                'Total (Hari)',
                'Pendapatan Pandu',
                'Pendapatan Tunda',
                'Total Pendapatan'
            ]);

            // Data
            $no = 1;
            foreach ($departureDelayData as $data) {
                fputcsv($file, [
                    $no++,
                    $data->NO_UKK,
                    $data->NM_KAPAL,
                    $data->NM_PERS_PANDU,
                    $data->NM_BRANCH,
                    strtoupper($data->GERAKAN),
                    $data->SELESAI_PELAKSANAAN,
                    $data->BILL_DATE ?? '-',
                    ($data->selisih_billing !== null ? $data->selisih_billing . ' hari' : '-'),
                    $data->INVOICE_DATE,
                    ($data->selisih_billing_to_invoice !== null ? $data->selisih_billing_to_invoice . ' hari' : '-'),
                    $data->selisih_hari . ' hari',
                    number_format($data->PENDAPATAN_PANDU, 0, ',', '.'),
                    number_format($data->PENDAPATAN_TUNDA, 0, ',', '.'),
                    number_format($data->PENDAPATAN_PANDU + $data->PENDAPATAN_TUNDA, 0, ',', '.')
                ]);
            }

            // Summary
            fputcsv($file, []);
            fputcsv($file, [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'TOTAL:',
                number_format($departureDelayData->sum('PENDAPATAN_PANDU'), 0, ',', '.'),
                number_format($departureDelayData->sum('PENDAPATAN_TUNDA'), 0, ',', '.'),
                number_format($departureDelayData->sum('PENDAPATAN_PANDU') + $departureDelayData->sum('PENDAPATAN_TUNDA'), 0, ',', '.')
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function sarpras(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $request->get('cabang', 'all');

        $regionalGroups = $this->getRegionalGroups();

        $allBranches = Lhgk::select('NM_BRANCH')
            ->whereNotNull('NM_BRANCH')
            ->where('NM_BRANCH', '!=', '')
            ->groupBy('NM_BRANCH')
            ->orderBy('NM_BRANCH')
            ->pluck('NM_BRANCH')
            ->toArray();

        $periods = Lhgk::select('PERIODE')
            ->whereNotNull('PERIODE')
            ->where('PERIODE', '!=', '')
            ->groupBy('PERIODE')
            ->orderByRaw("STR_TO_DATE(CONCAT('01-', PERIODE), '%d-%m-%Y') DESC")
            ->pluck('PERIODE');

        $mstRows = collect();
        $mstColumns = [];
        $mstError = null;

        try {
            $schema = DB::connection('dashboard_phinnisi')->getSchemaBuilder();
            if ($schema->hasTable('mst_pandu')) {
                $mstColumns = $schema->getColumnListing('mst_pandu');

                // Prefer a specific column for MASA BERLAKU ENDORSERMENT PELAUT when present
                $nameCol = null;
                $dateCol = null;
                $preferredDateCol = null;
                foreach ($mstColumns as $c) {
                    $lower = strtolower($c);
                    if (str_contains($lower, 'masa') && str_contains($lower, 'endor') && str_contains($lower, 'pelaut')) {
                        $preferredDateCol = $c;
                        break;
                    }
                }

                foreach ($mstColumns as $c) {
                    $lower = strtolower($c);
                    if (!$nameCol && (str_contains($lower, 'nama') || str_contains($lower, 'name'))) {
                        $nameCol = $c;
                    }
                    if (!$dateCol) {
                        if ($preferredDateCol) {
                            $dateCol = $preferredDateCol;
                        } elseif (str_contains($lower, 'masa') || str_contains($lower, 'berlaku') || str_contains($lower, 'endor') || str_contains($lower, 'expired') || str_contains($lower, 'tgl')) {
                            $dateCol = $c;
                        }
                    }
                }

                if (!$dateCol || !$nameCol) {
                    $mstError = 'Kolom nama atau tanggal tidak ditemukan di tabel mst_pandu';
                } else {
                    // Build safe backtick names
                    $nameBack = "`" . str_replace("`", "``", $nameCol) . "`";
                    $dateBack = "`" . str_replace("`", "``", $dateCol) . "`";

                    // Query: group by name, get nearest upcoming expiry (min) where expiry between today and 3 months ahead
                    $rows = DB::connection('dashboard_phinnisi')
                        ->table('mst_pandu')
                        ->selectRaw("{$nameBack} as name, MIN(COALESCE(STR_TO_DATE({$dateBack}, '%d-%m-%Y'), STR_TO_DATE({$dateBack}, '%Y-%m-%d'))) as next_expiry")
                        ->whereRaw("COALESCE(STR_TO_DATE({$dateBack}, '%d-%m-%Y'), STR_TO_DATE({$dateBack}, '%Y-%m-%d')) IS NOT NULL")
                        ->groupBy(DB::raw($nameBack))
                        ->havingRaw("(next_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 MONTH) OR next_expiry < CURDATE())")
                        ->orderByRaw('next_expiry ASC')
                        ->get();

                    // Map results and compute days remaining
                    $mstRows = collect($rows)->map(function($r) {
                        $date = $r->next_expiry;
                        $ymd = null;
                        try {
                            $ymd = $date ? date('Y-m-d', strtotime($date)) : null;
                        } catch (\Exception $e) {
                            $ymd = null;
                        }
                        $diff = null;
                        if ($ymd) {
                            $diff = (int) ceil((strtotime($ymd) - strtotime(date('Y-m-d'))) / 86400);
                        }
                        return (object)[
                            'name' => $r->name,
                            'next_expiry' => $ymd,
                            'days_remaining' => $diff
                        ];
                    });
                }
            } else {
                $mstError = 'Tabel mst_pandu tidak ditemukan pada koneksi dashboard_phinnisi';
            }
        } catch (\Exception $e) {
            $mstError = 'Gagal mengambil data mst_pandu: ' . $e->getMessage();
        }

        return view('sarpras', compact('periods', 'selectedPeriode', 'regionalGroups', 'allBranches', 'selectedBranch', 'mstRows', 'mstColumns', 'mstError'));
    }

    public function exportStatusNota(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch = $this->resolveSelectedBranch($request, null);
        $filterStatusNota = $request->get('filter_status_nota', 'all');

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        // Build status nota filter array
        $statusNotaFilter = [];
        if ($filterStatusNota == 'all') {
            $statusNotaFilter = ['menunggu nota', 'belum verifikasi'];
        } else {
            $statusNotaFilter = [$filterStatusNota];
        }

        // Get all status nota data for export (include selisih hari).
        // Di-group per NO_UKK + PPKB_CODE agar hasil export konsisten dengan
        // grid Data Status Nota (satu baris per NO_UKK + PPKB_CODE, no duplicate).
        $statusNotaData = Lhgk::select('NO_UKK', 'PPKB_CODE')
            ->selectRaw('MAX(NM_KAPAL) as NM_KAPAL')
            ->selectRaw('MAX(PELAYARAN) as PELAYARAN')
            ->selectRaw('MAX(NM_PERS_PANDU) as NM_PERS_PANDU')
            ->selectRaw("DATE_FORMAT(MIN(STR_TO_DATE(MULAI_PELAKSANAAN, '%d-%m-%Y %H:%i')), '%d-%m-%Y %H:%i') as MULAI_PELAKSANAAN")
            ->selectRaw("DATE_FORMAT(MAX(STR_TO_DATE(SELESAI_PELAKSANAAN, '%d-%m-%Y %H:%i')), '%d-%m-%Y %H:%i') as SELESAI_PELAKSANAAN")
            ->selectRaw('COALESCE(SUM(PENDAPATAN_PANDU), 0) as PENDAPATAN_PANDU')
            ->selectRaw('COALESCE(SUM(PENDAPATAN_TUNDA), 0) as PENDAPATAN_TUNDA')
            ->selectRaw('MAX(STATUS_NOTA) as STATUS_NOTA')
            ->selectRaw(
                "DATEDIFF(LAST_DAY(STR_TO_DATE(CONCAT('01-', ?), '%d-%m-%Y')), MAX(STR_TO_DATE(SELESAI_PELAKSANAAN, '%d-%m-%Y %H:%i'))) as SELISIH_HARI",
                [$selectedPeriode]
            )
            ->whereIn('STATUS_NOTA', $statusNotaFilter)
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch)
            ->groupBy('NO_UKK', 'PPKB_CODE')
            ->orderByRaw("MIN(STR_TO_DATE(MULAI_PELAKSANAAN, '%d-%m-%Y %H:%i')) desc")
            ->get();

        if ($statusNotaData->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data status nota untuk periode dan cabang yang dipilih');
        }

        // Generate CSV file
        $filename = 'Status_Nota_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() use ($statusNotaData) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header (include Selisih (hari))
            fputcsv($file, [
                'No',
                'No. UKK',
                'No. PPKB',
                'Nama Kapal',
                'Pelayaran',
                'Nama Pandu',
                'Mulai Pelaksanaan',
                'Selesai Pelaksanaan',
                'Selisih (hari)',
                'Pendapatan Pandu',
                'Pendapatan Tunda',
                'Total Pendapatan',
                'Status Nota'
            ]);

            // Data
            $no = 1;
            foreach ($statusNotaData as $data) {
                fputcsv($file, [
                    $no++,
                    $data->NO_UKK,
                    $data->PPKB_CODE ?? '-',
                    $data->NM_KAPAL,
                    $data->PELAYARAN ?? '-',
                    $data->NM_PERS_PANDU,
                    $data->MULAI_PELAKSANAAN,
                    $data->SELESAI_PELAKSANAAN,
                    ($data->SELISIH_HARI !== null ? $data->SELISIH_HARI : ''),
                    number_format($data->PENDAPATAN_PANDU, 0, ',', '.'),
                    number_format($data->PENDAPATAN_TUNDA, 0, ',', '.'),
                    number_format($data->PENDAPATAN_PANDU + $data->PENDAPATAN_TUNDA, 0, ',', '.'),
                    strtoupper($data->STATUS_NOTA)
                ]);
            }

            // Summary
            fputcsv($file, []);
            fputcsv($file, [
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                'TOTAL:',
                number_format($statusNotaData->sum('PENDAPATAN_PANDU'), 0, ',', '.'),
                number_format($statusNotaData->sum('PENDAPATAN_TUNDA'), 0, ',', '.'),
                number_format($statusNotaData->sum('PENDAPATAN_PANDU') + $statusNotaData->sum('PENDAPATAN_TUNDA'), 0, ',', '.')
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportWaitingTime(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        // Get all waiting time data for export (WT > 00:30)
        $waitingTimeData = Lhgk::select(
                'PPKB_CODE',
                'NO_UKK',
                'NO_BKT_PANDU',
                'NM_KAPAL',
                'NM_PERS_PANDU',
                'TGL_TIBA',
                'JAM_TIBA',
                'TGL_PMT',
                'JAM_PMT',
                'PNK',
                'KB',
                'MULAI_PELAKSANAAN',
                'SELESAI_PELAKSANAAN',
                'WT',
                'PANDU_DARI',
                'PANDU_KE'
            )
            ->selectRaw('(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) as wt_decimal')
            ->whereRaw("(CAST(SUBSTRING_INDEX(WT, ' : ', 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, ' : ', -1) AS UNSIGNED) / 60.0) > 0.5")
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch)
            ->orderByRaw('(CAST(SUBSTRING_INDEX(WT, " : ", 1) AS UNSIGNED) + CAST(SUBSTRING_INDEX(WT, " : ", -1) AS UNSIGNED) / 60.0) DESC')
            ->get();

        if ($waitingTimeData->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data waiting time untuk periode dan cabang yang dipilih');
        }

        // Generate CSV file
        $filename = 'Waiting_Time_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() use ($waitingTimeData) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($file, [
                'No',
                'PPKB Code',
                'No. UKK',
                'No. Bukti Pandu',
                'Nama Kapal',
                'Nama Pandu',
                'Tanggal Tiba',
                'Jam Tiba',
                'Tanggal PMT',
                'Jam PMT',
                'PNK',
                'KB',
                'Mulai Pelaksanaan',
                'Selesai Pelaksanaan',
                'WT',
                'Pandu Dari',
                'Pandu Ke'
            ]);

            // Data
            $no = 1;
            foreach ($waitingTimeData as $data) {
                fputcsv($file, [
                    $no++,
                    $data->PPKB_CODE ?? '-',
                    $data->NO_UKK ?? '-',
                    $data->NO_BKT_PANDU ?? '-',
                    $data->NM_KAPAL ?? '-',
                    $data->NM_PERS_PANDU ?? '-',
                    $data->TGL_TIBA ?? '-',
                    $data->JAM_TIBA ?? '-',
                    $data->TGL_PMT ?? '-',
                    $data->JAM_PMT ?? '-',
                    $data->PNK ?? '-',
                    $data->KB ?? '-',
                    $data->MULAI_PELAKSANAAN ?? '-',
                    $data->SELESAI_PELAKSANAAN ?? '-',
                    $data->WT ?? '-',
                    $data->PANDU_DARI ?? '-',
                    $data->PANDU_KE ?? '-'
                ]);
            }

            // Summary
            fputcsv($file, []);
            fputcsv($file, [
                '',
                '',
                '',
                'TOTAL TRANSAKSI:',
                count($waitingTimeData),
                '',
                '',
                '',
                '',
                'RATA-RATA WT:',
                number_format($waitingTimeData->avg('wt_decimal'), 2) . ' jam'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportMismatch(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        // Cari nama kolom no_pkk_inaportnet yang sebenarnya
        $pkkInaportnetCol = null;
        try {
            $cols = DB::connection('dashboard_phinnisi')->getSchemaBuilder()->getColumnListing('pilot_production');
            foreach ($cols as $col) {
                if (stripos($col, 'pkk') !== false && stripos($col, 'ina') !== false) {
                    $pkkInaportnetCol = $col;
                    break;
                }
            }
        } catch (\Exception $e) {
            // lanjut tanpa kolom inaportnet
        }

        $mismatchSubquery = "no_pkk IN (
            SELECT no_pkk FROM pilot_production
            WHERE DATE_FORMAT(STR_TO_DATE(invoice_date, '%d-%m-%Y'), '%m-%Y') = ?
            AND name_branch = ?
            AND no_pkk IS NOT NULL AND no_pkk != ''
            GROUP BY no_pkk
            HAVING SUM(CASE WHEN LOWER(movement_type) = 'masuk' THEN 1 ELSE 0 END) = 0
                OR SUM(CASE WHEN LOWER(movement_type) = 'keluar' THEN 1 ELSE 0 END) = 0
        )";

        $selectCols = ['pilot', 'work_order', 'vessel', 'flag', 'location', 'movement_type', 'no_pkk', 'ppkb_code', 'name_branch', 'delegation'];
        if ($pkkInaportnetCol) {
            array_splice($selectCols, 7, 0, [DB::raw("`{$pkkInaportnetCol}` as no_pkk_inaportnet")]);
        }

        try {
            $data = DB::connection('dashboard_phinnisi')->table('pilot_production')
                ->select($selectCols)
                ->whereRaw("DATE_FORMAT(STR_TO_DATE(invoice_date, '%d-%m-%Y'), '%m-%Y') = ?", [$selectedPeriode])
                ->where('name_branch', $selectedBranch)
                ->whereRaw($mismatchSubquery, [$selectedPeriode, $selectedBranch])
                ->orderBy('no_pkk')
                ->orderBy('movement_type')
                ->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        if ($data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data mismatch untuk periode dan cabang yang dipilih');
        }

        $filename = 'Mismatch_PKK_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($file, [
                'No', 'Pilot', 'Work Order', 'Vessel', 'Flag', 'Location',
                'Movement Type', 'No. PKK', 'No. PKK Inaportnet', 'PPKB Code', 'Name Branch', 'Delegation'
            ]);

            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->pilot ?? '-',
                    $row->work_order ?? '-',
                    $row->vessel ?? '-',
                    $row->flag ?? '-',
                    $row->location ?? '-',
                    $row->movement_type ?? '-',
                    $row->no_pkk ?? '-',
                    $row->no_pkk_inaportnet ?? '-',
                    $row->ppkb_code ?? '-',
                    $row->name_branch ?? '-',
                    $row->delegation ?? '-',
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['', '', '', 'TOTAL RECORD MISMATCH:', \count($data)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPanduSetNotRealization(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        try {
            $data = Lhgk::select(
                    'NO_UKK',
                    'NO_BKT_PANDU',
                    'NM_KAPAL',
                    'JN_KAPAL',
                    'KP_GRT',
                    'NM_PERS_PANDU',
                    'MULAI_PELAKSANAAN',
                    'SELESAI_PELAKSANAAN',
                    'PANDU_DARI',
                    'PANDU_KE',
                    'PENDAPATAN_PANDU',
                    'NO_PKK_INAPORTNET',
                    'REALISAS_PILOT_VIA',
                    'CREATED_BY'
                )
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch)
                ->whereRaw("(PENDAPATAN_PANDU IS NULL OR PENDAPATAN_PANDU = '' OR CAST(REPLACE(PENDAPATAN_PANDU, ',', '') AS DECIMAL(15,2)) = 0)")
                ->whereRaw("LOWER(TRIM(STATUS_NOTA)) = 'terbit nota'")
                ->whereRaw("(JN_KAPAL IS NULL OR UPPER(TRIM(JN_KAPAL)) != 'ABRI')")
                ->orderBy('NO_UKK')
                ->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'pandu_set_not_realization_' . $selectedPeriode . '_' . str_replace(' ', '_', $selectedBranch) . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['No', 'NO UKK', 'No Bukti Pandu', 'Nama Kapal', 'Jenis Kapal', 'KP GRT', 'Nama Personil Pandu', 'Mulai Pelaksanaan', 'Selesai Pelaksanaan', 'Pandu Dari', 'Pandu Ke', 'Pendapatan Pandu', 'No PKK Inaportnet', 'Realisasi Pilot Via', 'Created By']);
            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->NO_UKK ?? '',
                    $row->NO_BKT_PANDU ?? '',
                    $row->NM_KAPAL ?? '',
                    $row->JN_KAPAL ?? '',
                    $row->KP_GRT ?? '',
                    $row->NM_PERS_PANDU ?? '',
                    $row->MULAI_PELAKSANAAN ?? '',
                    $row->SELESAI_PELAKSANAAN ?? '',
                    $row->PANDU_DARI ?? '',
                    $row->PANDU_KE ?? '',
                    $row->PENDAPATAN_PANDU ?? '',
                    $row->NO_PKK_INAPORTNET ?? '',
                    $row->REALISAS_PILOT_VIA ?? '',
                    $row->CREATED_BY ?? '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSiklusPelayanan(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        try {
            $data = $this->siklusPelayananDataQuery($selectedPeriode, $selectedBranch)->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'siklus_pelayanan_' . $selectedPeriode . '_' . str_replace(' ', '_', $selectedBranch) . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['No', 'PPKB Code', 'No UKK', 'Nama Kapal', 'PPKB Ke', 'Mulai Pelaksanaan', 'Selesai Pelaksanaan', 'Pandu Dari', 'Pandu Ke', 'Keterangan']);
            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->PPKB_CODE ?? '',
                    $row->NO_UKK ?? '',
                    $row->NM_KAPAL ?? '',
                    $row->PPKB_KE ?? '',
                    $row->MULAI_PELAKSANAAN ?? '',
                    $row->SELESAI_PELAKSANAAN ?? '',
                    $row->PANDU_DARI ?? '',
                    $row->PANDU_KE ?? '',
                    $row->IS_MISMATCH ? 'Siklus terputus (seharusnya Pandu Dari = ' . ($row->PREV_PANDU_KE ?? '-') . ')' : '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportDeployVsRealisasi(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        try {
            $data = $this->deployVsRealisasiBaseQuery($selectedPeriode, $selectedBranch)
                ->select(
                    'PPKB_CODE',
                    'PPKB_SUBMIT',
                    'NO_UKK',
                    'NO_BKT_PANDU',
                    'NM_KAPAL',
                    'JN_KAPAL',
                    'KP_GRT',
                    'KP_LOA',
                    'NM_PERS_PANDU',
                    'MULAI_PELAKSANAAN',
                    'SELESAI_PELAKSANAAN',
                    'PANDU_DARI',
                    'PANDU_KE',
                    'NO_PKK_INAPORTNET',
                    'PILOT_DEPLOY',
                    'REALISAS_PILOT_VIA'
                )
                ->selectRaw($this->deployVsRealisasiSelisihExpr())
                ->orderBy('MULAI_PELAKSANAAN', 'desc')
                ->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'Deploy_vs_Realisasi_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, [
                'No', 'PPKB Code', 'PPKB Submit', 'No UKK', 'No Bukti Pandu', 'Nama Kapal', 'Jenis Kapal',
                'GRT', 'LOA', 'Nama Personil Pandu', 'Mulai Pelaksanaan', 'Selesai Pelaksanaan',
                'Pandu Dari', 'Pandu Ke', 'No PKK Inaportnet', 'Pilot Deploy', 'Realisasi Via', 'Selisih'
            ]);
            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->PPKB_CODE ?? '',
                    $row->PPKB_SUBMIT ?? '',
                    $row->NO_UKK ?? '',
                    $row->NO_BKT_PANDU ?? '',
                    $row->NM_KAPAL ?? '',
                    $row->JN_KAPAL ?? '',
                    $row->KP_GRT ?? '',
                    $row->KP_LOA ?? '',
                    $row->NM_PERS_PANDU ?? '',
                    $row->MULAI_PELAKSANAAN ?? '',
                    $row->SELESAI_PELAKSANAAN ?? '',
                    $row->PANDU_DARI ?? '',
                    $row->PANDU_KE ?? '',
                    $row->NO_PKK_INAPORTNET ?? '',
                    $row->PILOT_DEPLOY ?? '',
                    $row->REALISAS_PILOT_VIA ?? '',
                    $this->formatSelisihMenit($row->SELISIH_MENIT ?? null),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPendapatanDermaga(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        try {
            $data = $this->pendapatanDermagaBaseQuery($selectedPeriode, $selectedBranch)
                ->select(
                    'PPKB_CODE',
                    'PERIODE',
                    'NO_UKK',
                    'NO_BKT_PANDU',
                    'NM_KAPAL',
                    'JN_KAPAL',
                    'KP_GRT',
                    'KP_LOA',
                    'KD_BENDERA',
                    'PANDU_DARI',
                    'PANDU_KE',
                    'REDE_TYPE',
                    'NM_AGEN',
                    'PENDAPATAN_PANDU',
                    'PENDAPATAN_TUNDA',
                    'ZONE',
                    'DELEGATION'
                )
                ->selectRaw("({$this->dermagaNamaLokasiExpr()}) as NAMA_LOKASI")
                ->orderBy('NAMA_LOKASI')
                ->orderBy('REDE_TYPE')
                ->orderBy('PPKB_CODE')
                ->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'Pendapatan_per_Dermaga_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, [
                'No', 'PPKB Code', 'Periode', 'No UKK', 'No Bukti Pandu', 'Nama Kapal', 'Jenis Kapal',
                'GRT', 'LOA', 'Bendera', 'Nama Lokasi', 'Pandu Dari', 'Pandu Ke', 'Rede Type', 'Nama Agen',
                'Pendapatan Pandu', 'Pendapatan Tunda', 'Zone', 'Delegation'
            ]);
            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->PPKB_CODE ?? '',
                    $row->PERIODE ?? '',
                    $row->NO_UKK ?? '',
                    $row->NO_BKT_PANDU ?? '',
                    $row->NM_KAPAL ?? '',
                    $row->JN_KAPAL ?? '',
                    $row->KP_GRT ?? '',
                    $row->KP_LOA ?? '',
                    $row->KD_BENDERA ?? '',
                    $row->NAMA_LOKASI ?? '',
                    $row->PANDU_DARI ?? '',
                    $row->PANDU_KE ?? '',
                    $row->REDE_TYPE ?? '',
                    $row->NM_AGEN ?? '',
                    $row->PENDAPATAN_PANDU ?? '',
                    $row->PENDAPATAN_TUNDA ?? '',
                    $row->ZONE ?? '',
                    $row->DELEGATION ?? '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportNonPelayananTunda(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        try {
            $data = $this->nonPelayananTundaBaseQuery($selectedPeriode, $selectedBranch)
                ->select(
                    'PPKB_CODE',
                    'NO_UKK',
                    'NO_BKT_PANDU',
                    'NM_KAPAL',
                    'JN_KAPAL',
                    'KP_LOA',
                    'PANDU_DARI',
                    'PANDU_KE',
                    'REDE_TYPE',
                    'MULAI_TUNDA',
                    'STATUS_NOTA'
                )
                ->orderBy('PPKB_CODE')
                ->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'Non_Pelayanan_Tunda_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, [
                'No', 'PPKB Code', 'No UKK', 'No Bukti Pandu', 'Nama Kapal', 'Jenis Kapal', 'LOA',
                'Pandu Dari', 'Pandu Ke', 'Rede Type', 'Mulai Tunda', 'Status Nota'
            ]);
            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->PPKB_CODE ?? '',
                    $row->NO_UKK ?? '',
                    $row->NO_BKT_PANDU ?? '',
                    $row->NM_KAPAL ?? '',
                    $row->JN_KAPAL ?? '',
                    $row->KP_LOA ?? '',
                    $row->PANDU_DARI ?? '',
                    $row->PANDU_KE ?? '',
                    $row->REDE_TYPE ?? '',
                    $row->MULAI_TUNDA ?? '',
                    $row->STATUS_NOTA ?? '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPendapatanDermagaSummary(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        try {
            $data = $this->pendapatanDermagaSummaryQuery($selectedPeriode, $selectedBranch)->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'Ringkasan_Pendapatan_per_Dermaga_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, [
                'No', 'Nama Lokasi', 'Rede Type', 'Total Transaksi',
                'Total Pendapatan Pandu', 'Total Pendapatan Tunda', 'Total Pendapatan'
            ]);
            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->NAMA_LOKASI ?? '',
                    $row->REDE_TYPE ?? '',
                    $row->TOTAL_TRANSAKSI ?? 0,
                    $row->TOTAL_PENDAPATAN_PANDU ?? 0,
                    $row->TOTAL_PENDAPATAN_TUNDA ?? 0,
                    (float) ($row->TOTAL_PENDAPATAN_PANDU ?? 0) + (float) ($row->TOTAL_PENDAPATAN_TUNDA ?? 0),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportDurasiPemanduan0(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        // Get all durasi pemanduan 0 data for export (PND = '00 : 00' atau NULL)
        $durasiPemanduan0Data = Lhgk::select(
                'PPKB_CODE',
                'NO_UKK',
                'NO_BKT_PANDU',
                'NM_KAPAL',
                'NM_PERS_PANDU',
                'TGL_TIBA',
                'JAM_TIBA',
                'TGL_PMT',
                'JAM_PMT',
                'PNK',
                'KB',
                'MULAI_PELAKSANAAN',
                'SELESAI_PELAKSANAAN',
                'PND',
                'PANDU_DARI',
                'PANDU_KE'
            )
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch)
            ->whereRaw("(PND = '00 : 00' OR PND IS NULL OR PND = '' OR PND = '0')")
            ->orderBy('PPKB_CODE')
            ->get();

        if ($durasiPemanduan0Data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data durasi pemanduan 0 untuk periode dan cabang yang dipilih');
        }

        // Generate CSV file
        $filename = 'Durasi_Pemanduan_0_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() use ($durasiPemanduan0Data) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($file, [
                'No',
                'PPKB Code',
                'No. UKK',
                'No. Bukti Pandu',
                'Nama Kapal',
                'Nama Pandu',
                'Tanggal Tiba',
                'Jam Tiba',
                'Tanggal PMT',
                'Jam PMT',
                'PNK',
                'KB',
                'Mulai Pelaksanaan',
                'Selesai Pelaksanaan',
                'PND',
                'Pandu Dari',
                'Pandu Ke'
            ]);

            // Data
            $no = 1;
            foreach ($durasiPemanduan0Data as $data) {
                fputcsv($file, [
                    $no++,
                    $data->PPKB_CODE ?? '-',
                    $data->NO_UKK ?? '-',
                    $data->NO_BKT_PANDU ?? '-',
                    $data->NM_KAPAL ?? '-',
                    $data->NM_PERS_PANDU ?? '-',
                    $data->TGL_TIBA ?? '-',
                    $data->JAM_TIBA ?? '-',
                    $data->TGL_PMT ?? '-',
                    $data->JAM_PMT ?? '-',
                    $data->PNK ?? '-',
                    $data->KB ?? '-',
                    $data->MULAI_PELAKSANAAN ?? '-',
                    $data->SELESAI_PELAKSANAAN ?? '-',
                    $data->PND ?? '-',
                    $data->PANDU_DARI ?? '-',
                    $data->PANDU_KE ?? '-'
                ]);
            }

            // Summary
            fputcsv($file, []);
            fputcsv($file, [
                '',
                '',
                '',
                'TOTAL TRANSAKSI:',
                count($durasiPemanduan0Data)
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportAnomali(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        $anomaliSql = "
            NO_UKK IN (
                SELECT NO_UKK
                FROM lhgk
                WHERE PERIODE   = ?
                AND   NM_BRANCH = ?
                AND   GERAKAN  IN ('ARRIVE', 'DEPARTURE', 'SHIFTING')
                GROUP BY NO_UKK
                HAVING
                    COUNT(*) > 1
                    AND SUM(CASE WHEN MULAI_TUNDA IS NOT NULL AND MULAI_TUNDA != '' THEN 1 ELSE 0 END) = 1
            )
        ";

        $anomaliData = Lhgk::select(
                'PPKB_CODE',
                'NO_UKK',
                'NO_BKT_PANDU',
                'NM_KAPAL',
                'KP_GRT',
                'KP_LOA',
                'NM_PERS_PANDU',
                'MULAI_PELAKSANAAN',
                'PANDU_DARI',
                'PANDU_KE',
                'GERAKAN',
                'NO_PKK_INAPORTNET',
                'MULAI_TUNDA',
                'PENDAPATAN_TUNDA'
            )
            ->whereRaw($anomaliSql, [$selectedPeriode, $selectedBranch])
            ->whereIn('GERAKAN', ['ARRIVE', 'DEPARTURE', 'SHIFTING'])
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch)
            ->orderBy('NO_UKK')
            ->orderBy('MULAI_PELAKSANAAN')
            ->get();

        if ($anomaliData->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data anomali untuk periode dan cabang yang dipilih');
        }

        $filename = 'Anomali_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() use ($anomaliData, $selectedPeriode, $selectedBranch) {
            $file = fopen('php://output', 'w');

            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header
            fputcsv($file, [
                'No',
                'PPKB Code',
                'No. UKK',
                'No. Bukti Pandu',
                'Nama Kapal',
                'GT',
                'LOA',
                'Nama Pandu',
                'Mulai Pelaksanaan',
                'Pandu Dari',
                'Pandu Ke',
                'Gerakan',
                'No. PKK Inaportnet',
                'Mulai Tunda',
                'Pendapatan Tunda'
            ]);

            // Data
            $no = 1;
            foreach ($anomaliData as $data) {
                fputcsv($file, [
                    $no++,
                    $data->PPKB_CODE ?? '-',
                    $data->NO_UKK ?? '-',
                    $data->NO_BKT_PANDU ?? '-',
                    $data->NM_KAPAL ?? '-',
                    $data->KP_GRT ?? '-',
                    $data->KP_LOA ?? '-',
                    $data->NM_PERS_PANDU ?? '-',
                    $data->MULAI_PELAKSANAAN ?? '-',
                    $data->PANDU_DARI ?? '-',
                    $data->PANDU_KE ?? '-',
                    $data->GERAKAN ?? '-',
                    $data->NO_PKK_INAPORTNET ?? '-',
                    $data->MULAI_TUNDA ?? '-',
                    $data->PENDAPATAN_TUNDA ?? '-',
                ]);
            }

            // Summary
            fputcsv($file, []);
            fputcsv($file, [
                '',
                '',
                '',
                'TOTAL RECORD:',
                count($anomaliData),
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportBackdate(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        $backdateSql = "
            STR_TO_DATE(SUBSTRING(MULAI_PELAKSANAAN, 1, 10), '%d-%m-%Y') <
            STR_TO_DATE(
                CONCAT(
                    SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 1), '-',
                    CASE SUBSTRING_INDEX(SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 2), ' ', -1)
                        WHEN 'Januari'   THEN '01' WHEN 'Februari'  THEN '02'
                        WHEN 'Maret'     THEN '03' WHEN 'April'     THEN '04'
                        WHEN 'Mei'       THEN '05' WHEN 'Juni'      THEN '06'
                        WHEN 'Juli'      THEN '07' WHEN 'Agustus'   THEN '08'
                        WHEN 'September' THEN '09' WHEN 'Oktober'   THEN '10'
                        WHEN 'November'  THEN '11' WHEN 'Desember'  THEN '12'
                        ELSE '00' END,
                    '-', SUBSTRING_INDEX(PPKB_SUBMIT, ' ', -1)
                ), '%d-%m-%Y')
        ";

        $data = Lhgk::select(
                'PPKB_CODE',
                'PPKB_SUBMIT',
                'NO_UKK',
                'NO_BKT_PANDU',
                'TGL_JAM_TIBA',
                'NM_KAPAL',
                'JN_KAPAL',
                'TGL_TIBA',
                'JAM_TIBA',
                'TGL_PMT',
                'JAM_PMT',
                'MULAI_PELAKSANAAN',
                'SELESAI_PELAKSANAAN',
                'CREATED_BY',
                'PILOT_DEPLOY_BY'
            )
            ->selectRaw("DATEDIFF(
                STR_TO_DATE(CONCAT(
                    SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 1), '-',
                    CASE SUBSTRING_INDEX(SUBSTRING_INDEX(PPKB_SUBMIT, ' ', 2), ' ', -1)
                        WHEN 'Januari'   THEN '01' WHEN 'Februari'  THEN '02'
                        WHEN 'Maret'     THEN '03' WHEN 'April'     THEN '04'
                        WHEN 'Mei'       THEN '05' WHEN 'Juni'      THEN '06'
                        WHEN 'Juli'      THEN '07' WHEN 'Agustus'   THEN '08'
                        WHEN 'September' THEN '09' WHEN 'Oktober'   THEN '10'
                        WHEN 'November'  THEN '11' WHEN 'Desember'  THEN '12'
                        ELSE '00' END,
                    '-', SUBSTRING_INDEX(PPKB_SUBMIT, ' ', -1)
                ), '%d-%m-%Y'),
                STR_TO_DATE(SUBSTRING(MULAI_PELAKSANAAN, 1, 10), '%d-%m-%Y')
            ) as selisih_backdate")
            ->whereNotNull('MULAI_PELAKSANAAN')
            ->where('MULAI_PELAKSANAAN', '!=', '')
            ->whereNotNull('PPKB_SUBMIT')
            ->where('PPKB_SUBMIT', '!=', '')
            ->whereRaw($backdateSql)
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch)
            ->orderBy('MULAI_PELAKSANAAN', 'desc')
            ->get();

        if ($data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data backdate untuk periode dan cabang yang dipilih');
        }

        $filename = 'PPKB_Realisasi_Backdate_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0'
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');

            // BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header row
            fputcsv($file, [
                'No',
                'PPKB Code',
                'PPKB Submit',
                'No. UKK',
                'No. Bkt Pandu',
                'Tgl Jam Tiba',
                'Nama Kapal',
                'Jenis Kapal',
                'Tgl Tiba',
                'Jam Tiba',
                'Tgl PMT',
                'Jam PMT',
                'Mulai Pelaksanaan',
                'Selesai Pelaksanaan',
                'Selisih Hari',
                'Created By',
                'Pilot Deploy By'
            ]);

            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->PPKB_CODE            ?? '-',
                    $row->PPKB_SUBMIT          ?? '-',
                    $row->NO_UKK               ?? '-',
                    $row->NO_BKT_PANDU         ?? '-',
                    $row->TGL_JAM_TIBA         ?? '-',
                    $row->NM_KAPAL             ?? '-',
                    $row->JN_KAPAL             ?? '-',
                    $row->TGL_TIBA             ?? '-',
                    $row->JAM_TIBA             ?? '-',
                    $row->TGL_PMT              ?? '-',
                    $row->JAM_PMT              ?? '-',
                    $row->MULAI_PELAKSANAAN    ?? '-',
                    $row->SELESAI_PELAKSANAAN  ?? '-',
                    ($row->selisih_backdate !== null ? $row->selisih_backdate . ' hari' : '-'),
                    $row->CREATED_BY           ?? '-',
                    $row->PILOT_DEPLOY_BY      ?? '-'
                ]);
            }

            // Summary
            fputcsv($file, []);
            fputcsv($file, ['', 'TOTAL TRANSAKSI BACKDATE:', count($data)]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportRealisasiWeb(Request $request)
    {
        $selectedPeriode = $request->get('periode');
        $selectedBranch  = $this->resolveSelectedBranch($request, null);

        if (!$selectedPeriode || !$selectedBranch) {
            return redirect()->back()->with('error', 'Pilih periode dan cabang terlebih dahulu');
        }

        $data = Lhgk::select(
                'PPKB_CODE',
                'NO_UKK',
                'NO_BKT_PANDU',
                'NM_KAPAL',
                'NM_PERS_PANDU',
                'PPKB_SUBMIT',
                'MULAI_PELAKSANAAN',
                'PANDU_DARI',
                'PANDU_KE',
                'REALISAS_PILOT_VIA',
                'CREATED_BY'
            )
            ->whereRaw("UPPER(REALISAS_PILOT_VIA) = 'WEB'")
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch)
            ->orderBy('PPKB_CODE')
            ->get();

        if ($data->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data realisasi web untuk periode dan cabang yang dipilih');
        }

        $filename = 'Realisasi_Web_' . str_replace(' ', '_', $selectedBranch) . '_' . str_replace('-', '', $selectedPeriode) . '_' . date('YmdHis') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0'
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');

            // BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header row
            fputcsv($file, [
                'No',
                'PPKB Code',
                'No. UKK',
                'No. Bukti Pandu',
                'Nama Kapal',
                'Nama Pandu',
                'PPKB Submit',
                'Mulai Pelaksanaan',
                'Pandu Dari',
                'Pandu Ke',
                'Realisasi Pilot Via',
                'Created By'
            ]);

            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->PPKB_CODE          ?? '-',
                    $row->NO_UKK             ?? '-',
                    $row->NO_BKT_PANDU       ?? '-',
                    $row->NM_KAPAL           ?? '-',
                    $row->NM_PERS_PANDU      ?? '-',
                    $row->PPKB_SUBMIT        ?? '-',
                    $row->MULAI_PELAKSANAAN  ?? '-',
                    $row->PANDU_DARI         ?? '-',
                    $row->PANDU_KE           ?? '-',
                    $row->REALISAS_PILOT_VIA ?? '-',
                    $row->CREATED_BY         ?? '-'
                ]);
            }

            // Summary
            fputcsv($file, []);
            fputcsv($file, ['', 'TOTAL TRANSAKSI REALISASI WEB:', count($data)]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function analisisKelelahan(Request $request)
    {
        // Get selected period and branch
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $request->get('cabang', 'all');

        // Get regional groups
        $regionalGroups = $this->getRegionalGroups();

        // Get available periods
        $periods = Lhgk::select('PERIODE')
            ->whereNotNull('PERIODE')
            ->where('PERIODE', '!=', '')
            ->groupBy('PERIODE')
            ->orderByRaw("STR_TO_DATE(CONCAT('01-', PERIODE), '%d-%m-%Y') DESC")
            ->pluck('PERIODE');

        // Only load data if both filters are selected (not 'all')
        if ($selectedPeriode == 'all' || $selectedBranch == 'all') {
            $panduData = collect(); // Return empty collection
            return view('analisis-kelelahan', compact('panduData', 'periods', 'selectedPeriode', 'regionalGroups', 'selectedBranch'));
        }

        // Build query for pandu statistics
        $query = Lhgk::select('NM_PERS_PANDU')
            ->selectRaw('COUNT(*) as total_pelayanan')
            ->selectRaw('MIN(mulai_pelaksanaan) as jam_mulai_pertama')
            ->selectRaw('MAX(selesai_pelaksanaan) as jam_selesai_terakhir')
            ->whereNotNull('NM_PERS_PANDU')
            ->whereNotNull('mulai_pelaksanaan')
            ->whereNotNull('selesai_pelaksanaan')
            ->where('PERIODE', $selectedPeriode)
            ->where('NM_BRANCH', $selectedBranch);

        $panduData = $query->groupBy('NM_PERS_PANDU')
            ->orderBy('total_pelayanan', 'desc')
            ->get();

        // Calculate working hours and fatigue level
        foreach ($panduData as $pandu) {
            // Get all services for this pilot
            $servicesQuery = Lhgk::select('mulai_pelaksanaan', 'selesai_pelaksanaan', 'NM_KAPAL', 'PILOT_DEPLOY')
                ->where('NM_PERS_PANDU', $pandu->NM_PERS_PANDU)
                ->whereNotNull('mulai_pelaksanaan')
                ->whereNotNull('selesai_pelaksanaan')
                ->where('PERIODE', $selectedPeriode)
                ->where('NM_BRANCH', $selectedBranch);

            $pandu->services = $servicesQuery->orderBy('mulai_pelaksanaan')->get();

            // Calculate total hours
            $totalMinutes = 0;
            foreach ($pandu->services as $service) {
                try {
                    $mulai = $service->mulai_pelaksanaan;
                    $selesai = $service->selesai_pelaksanaan;
                    
                    if (empty($mulai) || empty($selesai)) {
                        continue;
                    }
                    
                    // Extract time part if datetime format (e.g., "30-11-2025 22:43" -> "22:43")
                    if (strpos($mulai, ' ') !== false) {
                        $parts = explode(' ', $mulai);
                        $mulai = end($parts);
                    }
                    if (strpos($selesai, ' ') !== false) {
                        $parts = explode(' ', $selesai);
                        $selesai = end($parts);
                    }
                    
                    // Try different time formats
                    $formats = ['H:i:s', 'H:i', 'G:i:s', 'G:i'];
                    $start = null;
                    $end = null;
                    
                    foreach ($formats as $format) {
                        if (!$start) {
                            $start = \DateTime::createFromFormat($format, $mulai);
                        }
                        if (!$end) {
                            $end = \DateTime::createFromFormat($format, $selesai);
                        }
                    }
                    
                    if ($start && $end) {
                        $diff = $end->getTimestamp() - $start->getTimestamp();
                        if ($diff < 0) {
                            $diff += 86400; // Add 24 hours if crossing midnight
                        }
                        $totalMinutes += $diff / 60;
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }

            $pandu->total_jam_kerja = round($totalMinutes / 60, 2);
            $pandu->rata_rata_jam_per_layanan = $pandu->total_pelayanan > 0 ? round($pandu->total_jam_kerja / $pandu->total_pelayanan, 2) : 0;
            
            // Extract time from datetime for display
            if (!empty($pandu->jam_mulai_pertama) && strpos($pandu->jam_mulai_pertama, ' ') !== false) {
                $parts = explode(' ', $pandu->jam_mulai_pertama);
                $pandu->jam_mulai_pertama = end($parts);
            }
            if (!empty($pandu->jam_selesai_terakhir) && strpos($pandu->jam_selesai_terakhir, ' ') !== false) {
                $parts = explode(' ', $pandu->jam_selesai_terakhir);
                $pandu->jam_selesai_terakhir = end($parts);
            }
            
            // Calculate busiest hour
            $hourDistribution = [];
            foreach ($pandu->services as $service) {
                try {
                    $mulai = $service->mulai_pelaksanaan;
                    if (!empty($mulai)) {
                        // Extract time part if datetime format (e.g., "30-11-2025 22:43" -> "22:43")
                        if (strpos($mulai, ' ') !== false) {
                            $parts = explode(' ', $mulai);
                            $mulai = end($parts); // Get the time part
                        }
                        
                        $formats = ['H:i:s', 'H:i', 'G:i:s', 'G:i'];
                        foreach ($formats as $format) {
                            $time = \DateTime::createFromFormat($format, $mulai);
                            if ($time) {
                                $hour = $time->format('H');
                                if (!isset($hourDistribution[$hour])) {
                                    $hourDistribution[$hour] = 0;
                                }
                                $hourDistribution[$hour]++;
                                break;
                            }
                        }
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
            
            if (!empty($hourDistribution)) {
                arsort($hourDistribution);
                $busiestHour = array_key_first($hourDistribution);
                $busiestCount = $hourDistribution[$busiestHour];
                $pandu->jam_tersibuk = $busiestHour . ':00';
                $pandu->jumlah_pelayanan_jam_tersibuk = $busiestCount;
            } else {
                $pandu->jam_tersibuk = '-';
                $pandu->jumlah_pelayanan_jam_tersibuk = 0;
            }
            
            // Calculate services per day distribution
            $dayDistribution = [];
            foreach ($pandu->services as $service) {
                try {
                    $pilotDeploy = $service->PILOT_DEPLOY;
                    if (!empty($pilotDeploy)) {
                        // Extract date part (handle various formats)
                        $date = $pilotDeploy;
                        
                        // If it contains time, extract just the date
                        if (strpos($date, ' ') !== false) {
                            $parts = explode(' ', $date);
                            $date = $parts[0];
                        }
                        
                        // Normalize date format to DD-MM-YYYY
                        $dateFormats = ['d-m-Y', 'd/m/Y', 'Y-m-d', 'd-M-Y', 'd-M-y', 'd-m-y'];
                        $dateObj = null;
                        foreach ($dateFormats as $format) {
                            $dateObj = \DateTime::createFromFormat($format, $date);
                            if ($dateObj) {
                                break;
                            }
                        }
                        
                        if ($dateObj) {
                            $normalizedDate = $dateObj->format('d-m-Y');
                            if (!isset($dayDistribution[$normalizedDate])) {
                                $dayDistribution[$normalizedDate] = 0;
                            }
                            $dayDistribution[$normalizedDate]++;
                        }
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
            
            if (!empty($dayDistribution)) {
                arsort($dayDistribution);
                $pandu->distribusi_harian = $dayDistribution;
                $busiestDay = array_key_first($dayDistribution);
                $busiestDayCount = $dayDistribution[$busiestDay];
                $pandu->hari_tersibuk = $busiestDay;
                $pandu->jumlah_pelayanan_hari_tersibuk = $busiestDayCount;
            } else {
                $pandu->distribusi_harian = [];
                $pandu->hari_tersibuk = '-';
                $pandu->jumlah_pelayanan_hari_tersibuk = 0;
            }
            
            // Calculate hourly distribution per day
            $hourlyPerDay = [];
            foreach ($pandu->services as $service) {
                try {
                    $pilotDeploy = $service->PILOT_DEPLOY;
                    $mulai = $service->mulai_pelaksanaan;
                    
                    if (!empty($pilotDeploy) && !empty($mulai)) {
                        // Extract date
                        $date = $pilotDeploy;
                        if (strpos($date, ' ') !== false) {
                            $parts = explode(' ', $date);
                            $date = $parts[0];
                        }
                        
                        // Normalize date
                        $dateFormats = ['d-m-Y', 'd/m/Y', 'Y-m-d', 'd-M-Y', 'd-M-y', 'd-m-y'];
                        $dateObj = null;
                        foreach ($dateFormats as $format) {
                            $dateObj = \DateTime::createFromFormat($format, $date);
                            if ($dateObj) {
                                break;
                            }
                        }
                        
                        if ($dateObj) {
                            $normalizedDate = $dateObj->format('d-m-Y');
                            
                            // Extract hour from time
                            $time = $mulai;
                            if (strpos($time, ' ') !== false) {
                                $parts = explode(' ', $time);
                                $time = end($parts);
                            }
                            
                            $formats = ['H:i:s', 'H:i', 'G:i:s', 'G:i'];
                            foreach ($formats as $format) {
                                $timeObj = \DateTime::createFromFormat($format, $time);
                                if ($timeObj) {
                                    $hour = $timeObj->format('H');
                                    
                                    if (!isset($hourlyPerDay[$normalizedDate])) {
                                        $hourlyPerDay[$normalizedDate] = [];
                                    }
                                    if (!isset($hourlyPerDay[$normalizedDate][$hour])) {
                                        $hourlyPerDay[$normalizedDate][$hour] = 0;
                                    }
                                    $hourlyPerDay[$normalizedDate][$hour]++;
                                    break;
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
            
            // Sort hourly data per day
            foreach ($hourlyPerDay as $date => &$hours) {
                ksort($hours);
            }
            $pandu->distribusi_jam_per_hari = $hourlyPerDay;
            
            // Fatigue level calculation
            // High: > 8 hours/day average, Medium: 6-8 hours, Low: < 6 hours
            if ($pandu->rata_rata_jam_per_layanan > 4) {
                $pandu->tingkat_kelelahan = 'Tinggi';
                $pandu->badge_class = 'danger';
            } elseif ($pandu->rata_rata_jam_per_layanan > 2) {
                $pandu->tingkat_kelelahan = 'Sedang';
                $pandu->badge_class = 'warning';
            } else {
                $pandu->tingkat_kelelahan = 'Rendah';
                $pandu->badge_class = 'success';
            }
        }

        return view('analisis-kelelahan', compact('panduData', 'periods', 'selectedPeriode', 'regionalGroups', 'selectedBranch'));
    }

    public function uploadCsv(Request $request)
    {
        return redirect()->back()->with('error', 'Fitur upload file CSV sedang dinonaktifkan.');

        // Increase execution time for very large files
        set_time_limit(0); // No limit
        ini_set('memory_limit', '1024M'); // 1GB
        ini_set('max_execution_time', '0');
        
        $request->validate([
            'csv_file' => 'required|file|mimetypes:text/plain,text/csv,application/csv,text/comma-separated-values,application/vnd.ms-excel|max:10240'
        ], [
            'csv_file.required' => 'File CSV harus diupload',
            'csv_file.file' => 'File yang diupload harus berupa file',
            'csv_file.mimetypes' => 'File harus berupa CSV',
            'csv_file.max' => 'Ukuran file maksimal 10MB'
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        // Read file with proper encoding handling
        $content = file_get_contents($path);
        
        // Remove BOM (Byte Order Mark) if present
        $bom = pack('H*','EFBBBF');
        $content = preg_replace("/^$bom/", '', $content);
        
        // Convert to UTF-8 if needed
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'auto');
        }
        
        // Parse CSV
        $lines = explode("\n", $content);
        $csvData = array_map(function($line) {
            return str_getcsv(trim($line));
        }, $lines);
        
        // Remove empty lines
        $csvData = array_filter($csvData, function($row) {
            return !empty(array_filter($row));
        });
        
        $header = array_shift($csvData);

        if (empty($header)) {
            return redirect()->back()->withErrors(['csv_file' => 'File CSV kosong atau format tidak valid']);
        }
        
        // Clean header: remove BOM and trim whitespace
        $header = array_map(function($col) {
            // Remove BOM characters and other invisible characters
            $col = preg_replace('/[\x00-\x1F\x7F-\xFF]/', '', $col);
            // Remove zero-width characters
            $col = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $col);
            return trim($col);
        }, $header);

        $imported = 0;
        $errors = [];
        
        // Disable query log and foreign key checks for maximum performance
        DB::connection()->disableQueryLog();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('SET AUTOCOMMIT=0');

        try {
            // Larger batch size for better performance
            $batchSize = 500;
            $batch = [];
            $totalRows = count($csvData);
            
            foreach ($csvData as $index => $row) {
                try {
                    // Skip empty rows
                    if (count(array_filter($row)) === 0) {
                        continue;
                    }
                    
                    $data = [];
                    foreach ($header as $key => $column) {
                        if (isset($row[$key])) {
                            // Trim whitespace and convert empty strings to null
                            $value = trim($row[$key]);
                            
                            // Normalize PILOT_DEPLOY format to DD-MM-YYYY
                            if ($column === 'PILOT_DEPLOY' && !empty($value)) {
                                $value = $this->normalizeDateFormat($value);
                            }
                            
                            // Handle numeric columns: convert '-' and empty to null
                            $numericColumns = ['PT', 'PENDAPATAN_PANDU', 'PENDAPATAN_TUNDA', 'KP_GRT'];
                            if (in_array($column, $numericColumns)) {
                                if ($value === '' || $value === '-' || $value === 'null') {
                                    $value = null;
                                }
                            }
                            
                            $data[$column] = $value === '' ? null : $value;
                        }
                    }

                    if (!empty($data)) {
                        $batch[] = $data;
                        
                        // Insert batch when reaches batch size
                        if (count($batch) >= $batchSize) {
                            try {
                                // Use DB::table for faster insert (no Eloquent overhead)
                                DB::table('lhgk')->insert($batch);
                                $imported += count($batch);
                                $batch = [];
                            } catch (\Exception $e) {
                                // If batch insert fails, try one by one
                                foreach ($batch as $batchIndex => $item) {
                                    try {
                                        DB::table('lhgk')->insert($item);
                                        $imported++;
                                    } catch (\Exception $itemError) {
                                        $errorMsg = $itemError->getMessage();
                                        if (strpos($errorMsg, 'SQLSTATE') !== false) {
                                            preg_match('/SQLSTATE\[.*?\]: (.*?)(?:\(|$)/', $errorMsg, $matches);
                                            $errorMsg = $matches[1] ?? $errorMsg;
                                        }
                                        $errors[] = "Baris " . ($index - count($batch) + $batchIndex + 2) . ": " . $errorMsg;
                                    }
                                }
                                $batch = [];
                            }
                        }
                    }
                } catch (\Exception $e) {
                    $errorMsg = $e->getMessage();
                    if (strpos($errorMsg, 'SQLSTATE') !== false) {
                        preg_match('/SQLSTATE\[.*?\]: (.*?)(?:\(|$)/', $errorMsg, $matches);
                        $errorMsg = $matches[1] ?? $errorMsg;
                    }
                    $errors[] = "Baris " . ($index + 2) . ": " . $errorMsg;
                }
            }
            
            // Insert remaining batch
            if (!empty($batch)) {
                try {
                    DB::table('lhgk')->insert($batch);
                    $imported += count($batch);
                } catch (\Exception $e) {
                    // If batch insert fails, try one by one
                    foreach ($batch as $batchIndex => $item) {
                        try {
                            DB::table('lhgk')->insert($item);
                            $imported++;
                        } catch (\Exception $itemError) {
                            $errorMsg = $itemError->getMessage();
                            if (strpos($errorMsg, 'SQLSTATE') !== false) {
                                preg_match('/SQLSTATE\[.*?\]: (.*?)(?:\(|$)/', $errorMsg, $matches);
                                $errorMsg = $matches[1] ?? $errorMsg;
                            }
                            $errors[] = "Baris " . (count($csvData) - count($batch) + $batchIndex + 2) . ": " . $errorMsg;
                        }
                    }
                }
            }
            
            // Commit and re-enable settings
            DB::statement('COMMIT');
            DB::statement('SET AUTOCOMMIT=1');
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            
            // Re-enable query log
            DB::connection()->enableQueryLog();
            
            // Show results
            if ($imported > 0) {
                $message = "Berhasil import $imported data";
                if (!empty($errors)) {
                    $message .= " dengan " . count($errors) . " baris gagal";
                }
                
                $response = ['success' => $message];
                if (!empty($errors)) {
                    // Limit errors shown to 20 for display
                    $response['import_errors'] = array_slice($errors, 0, 20);
                    if (count($errors) > 20) {
                        $response['import_errors'][] = "... dan " . (count($errors) - 20) . " error lainnya";
                    }
                }
                
                return redirect()->back()->with($response);
            } else {
                // No data imported
                return redirect()->back()->withErrors([
                    'csv_file' => 'Import gagal: Tidak ada data yang berhasil diimport. ' . 
                    (count($errors) > 0 ? 'Error pertama: ' . $errors[0] : '')
                ])->with('import_errors', array_slice($errors, 0, 20));
            }
            
            // Commit and re-enable settings
            DB::statement('COMMIT');
            DB::statement('SET AUTOCOMMIT=1');
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            
        } catch (\Exception $e) {
            DB::rollBack();
            DB::connection()->enableQueryLog();
            return redirect()->back()->withErrors(['csv_file' => 'Import gagal: ' . $e->getMessage()]);
        }
    }

    /**
     * Normalize date format to DD-MM-YYYY
     */
    private function normalizeDateFormat($date)
    {
        // Remove extra spaces
        $date = trim($date);
        
        // Try to parse various date formats
        $formats = [
            'd-m-Y',    // 01-10-2024
            'j-n-Y',    // 1-10-2024
            'd/m/Y',    // 01/10/2024
            'j/n/Y',    // 1/10/2024
            'Y-m-d',    // 2024-10-01
            'd-M-Y',    // 01-Oct-2024
        ];
        
        foreach ($formats as $format) {
            $dateObj = \DateTime::createFromFormat($format, $date);
            if ($dateObj !== false) {
                // Return in DD-MM-YYYY format with leading zeros
                return $dateObj->format('d-m-Y');
            }
        }
        
        // If no format matches, return original value
        return $date;
    }
}
