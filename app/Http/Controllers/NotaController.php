<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Nota;
use Illuminate\Support\Facades\DB;

class NotaController extends Controller
{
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

    public function index(Request $request)
    {
        // Get selected period and branch
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        // Get regional groups
        $regionalGroups = $this->restrictRegionalGroups($request, $this->getRegionalGroups());

        // Get available periods (extract from INVOICE_DATE MM-YYYY format)
        try {
            $periods = Nota::selectRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') as periode')
                ->whereNotNull('INVOICE_DATE')
                ->where('INVOICE_DATE', '!=', '')
                ->groupBy('periode')
                ->orderByRaw('STR_TO_DATE(CONCAT(\'01-\', periode), \'%d-%m-%Y\') DESC')
                ->pluck('periode');
        } catch (\Exception $e) {
            \Log::error('monitoring-nota: failed to load periods: ' . $e->getMessage());
            $periods = collect();
        }

        // Initialize variables
        $totalNota = 0;
        $totalPendapatanPandu = 0;
        $totalPendapatanTunda = 0;
        $totalNotaBatal = 0;
        $totalPendapatanPanduBatal = 0;
        $totalPendapatanTundaBatal = 0;
        $revenuePerPandu = collect();
        $revenuePerTunda = collect();
        $pemanduanLokasiSummary = collect();
        $tundaLokasiSummary = collect();

        // Breakdown per delegation (Pelindo vs SPJM). Card total yang sudah ada
        // TETAP menampilkan gabungan keduanya; angka ini hanya info tambahan.
        $totalNotaPelindo = 0;
        $totalNotaSpjm = 0;
        $totalPendapatanPanduPelindo = 0;
        $totalPendapatanPanduSpjm = 0;
        $totalPendapatanTundaPelindo = 0;
        $totalPendapatanTundaSpjm = 0;
        $totalNotaBatalPelindo = 0;
        $totalNotaBatalSpjm = 0;
        $totalPendapatanPanduBatalPelindo = 0;
        $totalPendapatanPanduBatalSpjm = 0;
        $totalPendapatanTundaBatalPelindo = 0;
        $totalPendapatanTundaBatalSpjm = 0;

        // Only load data if at least one filter is selected (not 'all')
        if ($selectedPeriode != 'all' || $selectedBranch != 'all') {
            // Build query
            $query = Nota::query();

            if ($selectedPeriode != 'all') {
                $query->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            }

            if ($selectedBranch != 'all') {
                $query->where('NAME_BRANCH', $selectedBranch);
            }

            try {
                // Statistics - only get totals, no need to paginate data
                // Count distinct INVOICE
                $totalNota = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->select('INVOICE')
                    ->where('INVOICE', 'NOT LIKE', '%INV%')
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->distinct()
                    ->count('INVOICE');
                
                // Sum revenue directly from REVENUE column (all rows)
                $totalPendapatanPandu = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->sum('REVENUE');
                
                // Get total tunda revenue - sum directly from REVENUE column (all rows)
                $totalPendapatanTunda = DB::connection('dashboard_phinnisi')->table('tunda_prod')
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->sum('REVENUE');

                // Breakdown per delegation (Pelindo vs SPJM) untuk Total Nota,
                // Pendapatan Pandu, dan Pendapatan Tunda. Card total di atas
                // tetap menjumlahkan semua delegation - ini cuma info tambahan.
                $notaByDelegation = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->where('INVOICE', 'NOT LIKE', '%INV%')
                    ->whereIn('DELEGATION', ['PELINDO', 'SPJM'])
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->select('DELEGATION', DB::raw('COUNT(DISTINCT INVOICE) as total'))
                    ->groupBy('DELEGATION')
                    ->get()->keyBy('DELEGATION');

                $panduRevenueByDelegation = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->whereIn('DELEGATION', ['PELINDO', 'SPJM'])
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->select('DELEGATION', DB::raw('SUM(REVENUE) as total'))
                    ->groupBy('DELEGATION')
                    ->get()->keyBy('DELEGATION');

                $tundaRevenueByDelegation = DB::connection('dashboard_phinnisi')->table('tunda_prod')
                    ->whereIn('DELEGATION', ['PELINDO', 'SPJM'])
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->select('DELEGATION', DB::raw('SUM(REVENUE) as total'))
                    ->groupBy('DELEGATION')
                    ->get()->keyBy('DELEGATION');

                $totalNotaPelindo = (int) ($notaByDelegation['PELINDO']->total ?? 0);
                $totalNotaSpjm = (int) ($notaByDelegation['SPJM']->total ?? 0);
                $totalPendapatanPanduPelindo = (float) ($panduRevenueByDelegation['PELINDO']->total ?? 0);
                $totalPendapatanPanduSpjm = (float) ($panduRevenueByDelegation['SPJM']->total ?? 0);
                $totalPendapatanTundaPelindo = (float) ($tundaRevenueByDelegation['PELINDO']->total ?? 0);
                $totalPendapatanTundaSpjm = (float) ($tundaRevenueByDelegation['SPJM']->total ?? 0);

                // Get cancelled invoices (Nota Batal) - BILLING starting with "HIS"
                // Count distinct BILLING from pandu_prod only
                $totalNotaBatal = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->where('BILLING', 'LIKE', 'HIS%')
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->distinct()
                    ->count('BILLING');
                
                // Get total revenue from cancelled invoices (Pandu) - sum directly from REVENUE column
                $totalPendapatanPanduBatal = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->where('BILLING', 'LIKE', 'HIS%')
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->sum('REVENUE');
                
                // Get total revenue from cancelled invoices (Tunda)
                $totalPendapatanTundaBatal = DB::connection('dashboard_phinnisi')->table('tunda_prod')
                    ->where('BILLING', 'LIKE', 'HIS%')
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->sum('REVENUE');

                // Breakdown per delegation (Pelindo vs SPJM) untuk Nota Batal -
                // card total di atas tetap gabungan semua delegation.
                $notaBatalByDelegation = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->where('BILLING', 'LIKE', 'HIS%')
                    ->whereIn('DELEGATION', ['PELINDO', 'SPJM'])
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->select('DELEGATION', DB::raw('COUNT(DISTINCT BILLING) as total'))
                    ->groupBy('DELEGATION')
                    ->get()->keyBy('DELEGATION');

                $panduBatalRevenueByDelegation = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->where('BILLING', 'LIKE', 'HIS%')
                    ->whereIn('DELEGATION', ['PELINDO', 'SPJM'])
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->select('DELEGATION', DB::raw('SUM(REVENUE) as total'))
                    ->groupBy('DELEGATION')
                    ->get()->keyBy('DELEGATION');

                $tundaBatalRevenueByDelegation = DB::connection('dashboard_phinnisi')->table('tunda_prod')
                    ->where('BILLING', 'LIKE', 'HIS%')
                    ->whereIn('DELEGATION', ['PELINDO', 'SPJM'])
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->select('DELEGATION', DB::raw('SUM(REVENUE) as total'))
                    ->groupBy('DELEGATION')
                    ->get()->keyBy('DELEGATION');

                $totalNotaBatalPelindo = (int) ($notaBatalByDelegation['PELINDO']->total ?? 0);
                $totalNotaBatalSpjm = (int) ($notaBatalByDelegation['SPJM']->total ?? 0);
                $totalPendapatanPanduBatalPelindo = (float) ($panduBatalRevenueByDelegation['PELINDO']->total ?? 0);
                $totalPendapatanPanduBatalSpjm = (float) ($panduBatalRevenueByDelegation['SPJM']->total ?? 0);
                $totalPendapatanTundaBatalPelindo = (float) ($tundaBatalRevenueByDelegation['PELINDO']->total ?? 0);
                $totalPendapatanTundaBatalSpjm = (float) ($tundaBatalRevenueByDelegation['SPJM']->total ?? 0);
                
                // Get revenue per pilot - sum directly from REVENUE column (all rows)
                $revenuePerPandu = DB::connection('dashboard_phinnisi')->table('pandu_prod')
                    ->where('PILOT', '!=', '')
                    ->whereNotNull('PILOT')
                    ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                        return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                    })
                    ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                        return $q->where('NAME_BRANCH', $selectedBranch);
                    })
                    ->select('PILOT', DB::raw('SUM(REVENUE) as total_revenue'), DB::raw('COUNT(*) as total_transaksi'))
                    ->groupBy('PILOT')
                    ->orderByDesc('total_revenue')
                    ->get();
            } catch (\Exception $e) {
                \Log::error('Error getting statistics: ' . $e->getMessage());
            }
            
            // Get revenue per tunda - detect column name first
            try {
                // Get table structure to find correct column name
                $tundaColumns = DB::connection('dashboard_phinnisi')->select("SHOW COLUMNS FROM tunda_prod");
                $tundaNameColumn = null;
                
                // Look for name column in table structure
                $possibleNames = ['namatunda', 'NAMATUNDA', 'nama_tunda', 'NAMA_TUNDA', 'NM_TUNDA', 'nm_tunda', 
                                 'TUGBOAT_NAME', 'tugboat_name', 'NAMA', 'nama', 'NAME', 'name', 'TUGBOAT', 'tugboat'];
                
                foreach ($tundaColumns as $col) {
                    if (in_array($col->Field, $possibleNames)) {
                        $tundaNameColumn = $col->Field;
                        break;
                    }
                }
                
                    if ($tundaNameColumn) {
                        // Query tunda_prod directly, left join pandu to get branch mapping,
                        // use COALESCE to fallback to tunda's own branch when pandu mapping is absent.
                        // Exclude cancelled billings (HIS%). Group by tunda name to sum all revenues
                        // and count distinct billings.
                        $revenuePerTunda = DB::connection('dashboard_phinnisi')->table('tunda_prod as tunda')
                            ->leftJoin(DB::raw('(SELECT BILLING, MAX(NAME_BRANCH) as NAME_BRANCH FROM dashboard_phinnisi.pandu_prod GROUP BY BILLING) as pandu'), 'tunda.BILLING', '=', 'pandu.BILLING')
                            ->where("tunda.{$tundaNameColumn}", '!=', '')
                            ->whereNotNull("tunda.{$tundaNameColumn}")
                            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(tunda.INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
                            })
                            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                                return $q->whereRaw('COALESCE(pandu.NAME_BRANCH, tunda.NAME_BRANCH) = ?', [$selectedBranch]);
                            })
                            ->select("tunda.{$tundaNameColumn} as tunda_name", DB::raw('SUM(tunda.REVENUE) as total_revenue'), DB::raw('COUNT(DISTINCT tunda.BILLING) as total_transaksi'))
                            ->groupBy("tunda.{$tundaNameColumn}")
                            ->orderByDesc('total_revenue')
                            ->get();
                    }
            } catch (\Exception $e) {
                // If error, return empty collection
                \Log::error('Error getting tunda revenue: ' . $e->getMessage());
                $revenuePerTunda = collect();
            }
            
            // Get top 10 shipping agents (combined pandu + tunda revenue)
            try {
                $topShippingAgents = $this->topShippingAgentsQuery($selectedPeriode, $selectedBranch, 10)->get();
            } catch (\Exception $e) {
                $topShippingAgents = collect();
            }

            // Ringkasan pendapatan pemanduan per Nama Lokasi & Jenis (TUKS/Derum)
            try {
                $pemanduanLokasiSummary = $this->pemanduanLokasiSummaryQuery($selectedPeriode, $selectedBranch)->get();
            } catch (\Exception $e) {
                \Log::error('Error getting pemanduan lokasi summary: ' . $e->getMessage());
                $pemanduanLokasiSummary = collect();
            }

            // Ringkasan pendapatan tunda per Nama Lokasi & Jenis (TUKS/Derum)
            try {
                $tundaLokasiSummary = $this->pemanduanLokasiSummaryQuery($selectedPeriode, $selectedBranch, 'tunda_prod')->get();
            } catch (\Exception $e) {
                \Log::error('Error getting tunda lokasi summary: ' . $e->getMessage());
                $tundaLokasiSummary = collect();
            }
        } else {
            $topShippingAgents = collect();
        }

        // No pagination needed since we're not showing the table
        $notaData = collect();

        return view('monitoring-nota', compact(
            'periods',
            'selectedPeriode',
            'regionalGroups',
            'selectedBranch',
            'totalNota',
            'totalPendapatanPandu',
            'totalPendapatanTunda',
            'totalNotaBatal',
            'totalPendapatanPanduBatal',
            'totalPendapatanTundaBatal',
            'totalNotaPelindo',
            'totalNotaSpjm',
            'totalPendapatanPanduPelindo',
            'totalPendapatanPanduSpjm',
            'totalPendapatanTundaPelindo',
            'totalPendapatanTundaSpjm',
            'totalNotaBatalPelindo',
            'totalNotaBatalSpjm',
            'totalPendapatanPanduBatalPelindo',
            'totalPendapatanPanduBatalSpjm',
            'totalPendapatanTundaBatalPelindo',
            'totalPendapatanTundaBatalSpjm',
            'revenuePerPandu',
            'revenuePerTunda',
            'topShippingAgents',
            'pemanduanLokasiSummary',
            'tundaLokasiSummary'
        ));
    }

    /**
     * Pendapatan SAP page
     */
    public function pendapatanSap(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedCabang = $request->get('cabang', 'all');

        // Use `name_branch` column from `profit_center` for branch filter
        $profitCenterCol = 'name_branch';
        $allBranches = collect();
        try {
            $allBranches = DB::connection('dashboard_phinnisi')->table('profit_center')
                ->whereNotNull($profitCenterCol)
                ->where($profitCenterCol, '!=', '')
                ->groupBy($profitCenterCol)
                ->orderBy($profitCenterCol)
                ->pluck($profitCenterCol);
        } catch (\Exception $e) {
            $allBranches = collect();
        }

        // Periods derived from tanggal nota column in pendapatan_sap
        $periods = collect();
        $tanggalNotaCol = null;
        try {
            $cols = DB::connection('dashboard_phinnisi')->select("SHOW COLUMNS FROM pendapatan_sap");
            $fields = array_map(function($c){ return $c->Field; }, $cols);
            // detect column name for tanggal nota
            foreach ($fields as $f) {
                $normalized = strtolower(str_replace([' ', '_'], '', $f));
                if (in_array($normalized, ['tanggalnota', 'tglnota', 'tanggalket', 'tanggaldok', 'tanggal', 'tanggal_nota', 'tgl_nota', 'invoicedate', 'invoice_date'])) {
                    $tanggalNotaCol = $f;
                    break;
                }
            }

            if ($tanggalNotaCol) {
                $periods = DB::connection('dashboard_phinnisi')->table('pendapatan_sap')
                    ->selectRaw("DATE_FORMAT(STR_TO_DATE({$tanggalNotaCol}, '%d-%m-%Y'), '%m-%Y') as periode")
                    ->whereNotNull($tanggalNotaCol)
                    ->where($tanggalNotaCol, '!=', '')
                    ->groupBy('periode')
                    ->orderByRaw("STR_TO_DATE(CONCAT('01-', periode), '%d-%m-%Y') DESC")
                    ->pluck('periode');
            }
        } catch (\Exception $e) {
            $periods = collect();
            $tanggalNotaCol = null;
        }

        // If no filters, render empty state similar to monitoring-nota
        if ($selectedPeriode == 'all' && $selectedCabang == 'all') {
            $totalRows = 0;
            $totalRevenue = 0;
            return view('pendapatan-sap', compact('periods', 'selectedPeriode', 'allBranches', 'selectedCabang', 'totalRows', 'totalRevenue'));
        }

        // Build base query on pendapatan_sap
        $conn = DB::connection('dashboard_phinnisi');
        $table = 'pendapatan_sap';

        // If table doesn't exist, return view with error flag
        try {
            $schema = $conn->getSchemaBuilder();
            if (!$schema->hasTable($table)) {
                return view('pendapatan-sap', compact('periods', 'selectedPeriode', 'allBranches', 'selectedCabang'))
                    ->with('missingTable', true);
            }
        } catch (\Exception $e) {
            return view('pendapatan-sap', compact('periods', 'selectedPeriode', 'allBranches', 'selectedCabang'))
                ->with('missingTable', true)->with('missingTableError', $e->getMessage());
        }

        // Detect revenue column
        $revenueCol = null;
        $sapProfitCenterCol = null;
        try {
            $cols = $conn->select("SHOW COLUMNS FROM {$table}");
            $fields = array_map(function($c){ return $c->Field; }, $cols);
            $candidates = ['REVENUE', 'revenue', 'PENDAPATAN', 'pendapatan', 'TOTAL', 'amount'];
            foreach ($candidates as $cand) {
                if (in_array($cand, $fields)) {
                    $revenueCol = $cand;
                    break;
                }
            }
            // detect profit_center column name in pendapatan_sap
            foreach ($fields as $f) {
                if (strtolower(str_replace([' ', '_'], '', $f)) === 'profitcenter' || strtolower($f) === 'profit_center') {
                    $sapProfitCenterCol = $f;
                    break;
                }
            }
        } catch (\Exception $e) {
            $revenueCol = null;
        }

        $query = $conn->table($table);
        if ($selectedPeriode != 'all') {
            if ($tanggalNotaCol) {
                $query->whereRaw("DATE_FORMAT(STR_TO_DATE({$tanggalNotaCol}, '%d-%m-%Y'), '%m-%Y') = ?", [$selectedPeriode]);
            } else {
                $query->where('PERIODE', $selectedPeriode);
            }
        }
        if ($selectedCabang != 'all') {
            $query->where(function($q) use ($selectedCabang) {
                $q->where('NAME_BRANCH', $selectedCabang)
                  ->orWhere('name_branch', $selectedCabang)
                  ->orWhere('CABANG', $selectedCabang)
                  ->orWhere('PROFIT_CENTER', $selectedCabang);
            });
        }

        $totalRows = 0;
        $totalRevenue = 0;
        try {
            $totalRows = $query->count();
            if ($revenueCol) {
                $totalRevenue = $query->sum($revenueCol);
            }
        } catch (\Exception $e) {
            $totalRows = 0;
            $totalRevenue = 0;
        }

        // Compute requested metrics:
        // totalNota: distinct count of no_faktur
        // pendapatanPandu: sum pendapatan_idr where gl_account in [4010200000, 4110200000] and cust_no not null/empty
        $totalNota = 0;
        $pendapatanPandu = 0;
        try {
            $notaQuery = $conn->table($table);
            if ($selectedPeriode != 'all') {
                if ($tanggalNotaCol) {
                    $notaQuery->whereRaw("DATE_FORMAT(STR_TO_DATE({$tanggalNotaCol}, '%d-%m-%Y'), '%m-%Y') = ?", [$selectedPeriode]);
                } else {
                    $notaQuery->where('PERIODE', $selectedPeriode);
                }
            }
            if ($selectedCabang != 'all') {
                if ($sapProfitCenterCol) {
                    // join profit_center table on profit_center code and filter by name_branch
                    $notaQuery->join('profit_center as pc', "pendapatan_sap.{$sapProfitCenterCol}", '=', 'pc.profit_center')
                        ->where('pc.name_branch', $selectedCabang);
                } else {
                    $notaQuery->where(function($q) use ($selectedCabang) {
                        $q->where('NAME_BRANCH', $selectedCabang)
                          ->orWhere('name_branch', $selectedCabang)
                          ->orWhere('CABANG', $selectedCabang)
                          ->orWhere('PROFIT_CENTER', $selectedCabang);
                    });
                }
            }

            $totalNota = $notaQuery->distinct()->count('no_faktur');

            $panduQuery = $conn->table($table);
            if ($selectedPeriode != 'all') {
                if ($tanggalNotaCol) {
                    $panduQuery->whereRaw("DATE_FORMAT(STR_TO_DATE({$tanggalNotaCol}, '%d-%m-%Y'), '%m-%Y') = ?", [$selectedPeriode]);
                } else {
                    $panduQuery->where('PERIODE', $selectedPeriode);
                }
            }
            if ($selectedCabang != 'all') {
                if ($sapProfitCenterCol) {
                    $panduQuery->join('profit_center as pc', "pendapatan_sap.{$sapProfitCenterCol}", '=', 'pc.profit_center')
                        ->where('pc.name_branch', $selectedCabang);
                } else {
                    $panduQuery->where(function($q) use ($selectedCabang) {
                        $q->where('NAME_BRANCH', $selectedCabang)
                          ->orWhere('name_branch', $selectedCabang)
                          ->orWhere('CABANG', $selectedCabang)
                          ->orWhere('PROFIT_CENTER', $selectedCabang);
                    });
                }
            }

            $panduQuery->whereNotNull('cust_no')->where('cust_no', '!=', '');
            $panduQuery->whereIn('gl_account', ['4010200000', '4110200000']);
            $pendapatanPandu = $panduQuery->sum('pendapatan_idr');
        } catch (\Exception $e) {
            $totalNota = 0;
            $pendapatanPandu = 0;
        }

        return view('pendapatan-sap', compact('periods', 'selectedPeriode', 'allBranches', 'selectedCabang', 'totalNota', 'pendapatanPandu'));
    }

    public function uploadCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240'
        ]);

        set_time_limit(0);
        ini_set('memory_limit', '1G');

        $file = $request->file('csv_file');
        $content = file_get_contents($file->getRealPath());
        
        // Remove BOM
        $bom = pack('H*','EFBBBF');
        $content = preg_replace("/^$bom/", '', $content);
        
        // Convert to UTF-8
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
        
        // Clean header
        $header = array_map(function($col) {
            $col = preg_replace('/[\x00-\x1F\x7F-\xFF]/', '', $col);
            $col = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $col);
            return trim($col);
        }, $header);

        $imported = 0;
        $errors = [];
        
        DB::connection()->disableQueryLog();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('SET AUTOCOMMIT=0');

        try {
            $batchSize = 500;
            $batch = [];
            
            foreach ($csvData as $index => $row) {
                try {
                    if (count(array_filter($row)) === 0) {
                        continue;
                    }
                    
                    $data = [];
                    foreach ($header as $key => $column) {
                        if (isset($row[$key])) {
                            $value = trim($row[$key]);
                            
                            // Normalize date formats
                            if ($column === 'PILOT_DEPLOY' && !empty($value)) {
                                $value = $this->normalizeDateFormat($value);
                            }
                            
                            // Handle numeric columns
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
                        
                        if (count($batch) >= $batchSize) {
                            try {
                                DB::connection('dashboard_phinnisi')->table('pandu_prod')->insert($batch);
                                $imported += count($batch);
                                $batch = [];
                            } catch (\Exception $e) {
                                foreach ($batch as $batchIndex => $item) {
                                    try {
                                        DB::connection('dashboard_phinnisi')->table('pandu_prod')->insert($item);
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
                    $errors[] = "Baris " . ($index + 2) . ": " . $e->getMessage();
                }
            }
            
            // Insert remaining batch
            if (!empty($batch)) {
                try {
                    DB::connection('dashboard_phinnisi')->table('pandu_prod')->insert($batch);
                    $imported += count($batch);
                } catch (\Exception $e) {
                    foreach ($batch as $batchIndex => $item) {
                        try {
                            DB::connection('dashboard_phinnisi')->table('pandu_prod')->insert($item);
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
            
            // Commit
            DB::statement('COMMIT');
            DB::statement('SET AUTOCOMMIT=1');
            DB::statement('SET FOREIGN_KEY_CHECKS=1');

            if ($imported > 0) {
                $message = "Berhasil import {$imported} data";
                if (count($errors) > 0) {
                    $message .= " dengan " . count($errors) . " error";
                }
                return redirect()->back()->with('success', $message)->with('import_errors', array_slice($errors, 0, 20));
            } else {
                return redirect()->back()->withErrors([
                    'csv_file' => 'Import gagal: Tidak ada data yang berhasil diimport. ' . 
                    (count($errors) > 0 ? 'Error pertama: ' . $errors[0] : '')
                ])->with('import_errors', array_slice($errors, 0, 20));
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            DB::connection()->enableQueryLog();
            return redirect()->back()->withErrors(['csv_file' => 'Import gagal: ' . $e->getMessage()]);
        }
    }

    private function normalizeDateFormat($date)
    {
        if (empty($date)) {
            return null;
        }

        $formats = [
            'd-m-Y', 'd/m/Y', 'Y-m-d', 'd-M-Y', 'd/M/Y',
            'm-d-Y', 'm/d/Y', 'd.m.Y', 'Y/m/d'
        ];

        foreach ($formats as $format) {
            $parsed = \DateTime::createFromFormat($format, $date);
            if ($parsed && $parsed->format($format) === $date) {
                return $parsed->format('d-m-Y');
            }
        }

        return $date;
    }

    public function uploadTundaCsv(Request $request)
    {
        $request->validate([
            'tunda_csv_file' => 'required|file|mimes:csv,txt|max:10240'
        ]);

        set_time_limit(0);
        ini_set('memory_limit', '1G');

        $file = $request->file('tunda_csv_file');
        $content = file_get_contents($file->getRealPath());
        
        // Remove BOM
        $bom = pack('H*','EFBBBF');
        $content = preg_replace("/^$bom/", '', $content);
        
        // Convert to UTF-8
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
            return redirect()->back()->withErrors(['tunda_csv_file' => 'File CSV kosong atau format tidak valid']);
        }
        
        // Clean header
        $header = array_map(function($col) {
            $col = preg_replace('/[\x00-\x1F\x7F-\xFF]/', '', $col);
            $col = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $col);
            return trim($col);
        }, $header);

        $imported = 0;
        $errors = [];
        
        DB::connection()->disableQueryLog();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('SET AUTOCOMMIT=0');

        try {
            $batchSize = 500;
            $batch = [];
            
            foreach ($csvData as $index => $row) {
                try {
                    if (count(array_filter($row)) === 0) {
                        continue;
                    }
                    
                    $data = [];
                    foreach ($header as $key => $column) {
                        if (isset($row[$key])) {
                            $value = trim($row[$key]);
                            
                            // Handle numeric columns - convert '-' to null
                            if (strpos($column, 'REVENUE') !== false || strpos($column, 'revenue') !== false) {
                                if ($value === '' || $value === '-' || $value === 'null') {
                                    $value = null;
                                }
                            }
                            
                            $data[$column] = $value === '' ? null : $value;
                        }
                    }

                    if (!empty($data)) {
                        $batch[] = $data;
                        
                        if (count($batch) >= $batchSize) {
                            try {
                                DB::connection('dashboard_phinnisi')->table('tunda_prod')->insert($batch);
                                $imported += count($batch);
                                $batch = [];
                            } catch (\Exception $e) {
                                foreach ($batch as $batchIndex => $item) {
                                    try {
                                        DB::connection('dashboard_phinnisi')->table('tunda_prod')->insert($item);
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
                    $errors[] = "Baris " . ($index + 2) . ": " . $e->getMessage();
                }
            }
            
            // Insert remaining batch
            if (!empty($batch)) {
                try {
                    DB::connection('dashboard_phinnisi')->table('tunda_prod')->insert($batch);
                    $imported += count($batch);
                } catch (\Exception $e) {
                    foreach ($batch as $batchIndex => $item) {
                        try {
                            DB::connection('dashboard_phinnisi')->table('tunda_prod')->insert($item);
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
            
            // Commit
            DB::statement('COMMIT');
            DB::statement('SET AUTOCOMMIT=1');
            DB::statement('SET FOREIGN_KEY_CHECKS=1');

            if ($imported > 0) {
                $message = "Berhasil import {$imported} data tunda";
                if (count($errors) > 0) {
                    $message .= " dengan " . count($errors) . " error";
                }
                return redirect()->back()->with('success', $message)->with('import_errors', array_slice($errors, 0, 20));
            } else {
                return redirect()->back()->withErrors([
                    'tunda_csv_file' => 'Import gagal: Tidak ada data yang berhasil diimport. ' . 
                    (count($errors) > 0 ? 'Error pertama: ' . $errors[0] : '')
                ])->with('import_errors', array_slice($errors, 0, 20));
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            DB::connection()->enableQueryLog();
            return redirect()->back()->withErrors(['tunda_csv_file' => 'Import gagal: ' . $e->getMessage()]);
        }
    }

    public function getNotaBatalData(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        // Query pandu_prod
        $panduQuery = DB::connection('dashboard_phinnisi')
            ->table('pandu_prod')
            ->select(
                'BILLING',
                'INVOICE',
                'INVOICE_DATE',
                'NO_PKK',
                'VESSEL_NAME',
                'SHIPPING_AGENT',
                'FLAG',
                'DELEGATION',
                DB::raw('SUM(REVENUE) as REVENUE_PANDU'),
                DB::raw('0 as REVENUE_TUNDA')
            )
            ->where('BILLING', 'LIKE', 'HIS%')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->groupBy('BILLING', 'INVOICE', 'INVOICE_DATE', 'NO_PKK', 'VESSEL_NAME', 'SHIPPING_AGENT', 'FLAG', 'DELEGATION');

        // Query tunda_prod
        $tundaQuery = DB::connection('dashboard_phinnisi')
            ->table('tunda_prod')
            ->select(
                'BILLING',
                'INVOICE',
                'INVOICE_DATE',
                'NO_PKK',
                'VESSEL_NAME',
                'SHIPPING_AGENT',
                'FLAG',
                'DELEGATION',
                DB::raw('0 as REVENUE_PANDU'),
                DB::raw('SUM(REVENUE) as REVENUE_TUNDA')
            )
            ->where('BILLING', 'LIKE', 'HIS%')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->groupBy('BILLING', 'INVOICE', 'INVOICE_DATE', 'NO_PKK', 'VESSEL_NAME', 'SHIPPING_AGENT', 'FLAG', 'DELEGATION');

        // Combine results
        try {
            $panduData = $panduQuery->get();
            $tundaData = $tundaQuery->get();
        } catch (\Exception $e) {
            $panduData = collect();
            $tundaData = collect();
        }

        // Merge by BILLING
        $merged = collect();
        
        // Add all pandu data
        foreach ($panduData as $pandu) {
            $merged->push($pandu);
        }
        
        // Add or merge tunda data
        foreach ($tundaData as $tunda) {
            $existing = $merged->first(function($item) use ($tunda) {
                return $item->BILLING == $tunda->BILLING && 
                       $item->INVOICE == $tunda->INVOICE;
            });
            
            if ($existing) {
                $existing->REVENUE_TUNDA = $tunda->REVENUE_TUNDA;
            } else {
                $merged->push($tunda);
            }
        }

        // Sort by date descending
        $notaBatal = $merged->sortByDesc(function($item) {
            return $item->INVOICE_DATE;
        })->values();

        return response()->json([
            'data' => $notaBatal,
            'total' => $notaBatal->count()
        ]);
    }

    public function exportNotaBatal(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        // Query pandu_prod
        $panduQuery = DB::connection('dashboard_phinnisi')
            ->table('pandu_prod')
            ->select(
                'BILLING',
                'INVOICE',
                'INVOICE_DATE',
                'NO_PKK',
                'VESSEL_NAME',
                'SHIPPING_AGENT',
                'FLAG',
                'DELEGATION',
                DB::raw('SUM(REVENUE) as REVENUE_PANDU'),
                DB::raw('0 as REVENUE_TUNDA')
            )
            ->where('BILLING', 'LIKE', 'HIS%')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->groupBy('BILLING', 'INVOICE', 'INVOICE_DATE', 'NO_PKK', 'VESSEL_NAME', 'SHIPPING_AGENT', 'FLAG', 'DELEGATION');

        // Query tunda_prod
        $tundaQuery = DB::connection('dashboard_phinnisi')
            ->table('tunda_prod')
            ->select(
                'BILLING',
                'INVOICE',
                'INVOICE_DATE',
                'NO_PKK',
                'VESSEL_NAME',
                'SHIPPING_AGENT',
                'FLAG',
                'DELEGATION',
                DB::raw('0 as REVENUE_PANDU'),
                DB::raw('SUM(REVENUE) as REVENUE_TUNDA')
            )
            ->where('BILLING', 'LIKE', 'HIS%')
            ->when($selectedPeriode != 'all', function($q) use ($selectedPeriode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$selectedPeriode]);
            })
            ->when($selectedBranch != 'all', function($q) use ($selectedBranch) {
                return $q->where('NAME_BRANCH', $selectedBranch);
            })
            ->groupBy('BILLING', 'INVOICE', 'INVOICE_DATE', 'NO_PKK', 'VESSEL_NAME', 'SHIPPING_AGENT', 'FLAG', 'DELEGATION');

        // Combine results
        try {
            $panduData = $panduQuery->get();
            $tundaData = $tundaQuery->get();
        } catch (\Exception $e) {
            $panduData = collect();
            $tundaData = collect();
        }

        // Merge by BILLING
        $merged = collect();
        
        // Add all pandu data
        foreach ($panduData as $pandu) {
            $merged->push($pandu);
        }
        
        // Add or merge tunda data
        foreach ($tundaData as $tunda) {
            $existing = $merged->first(function($item) use ($tunda) {
                return $item->BILLING == $tunda->BILLING && 
                       $item->INVOICE == $tunda->INVOICE;
            });
            
            if ($existing) {
                $existing->REVENUE_TUNDA = $tunda->REVENUE_TUNDA;
            } else {
                $merged->push($tunda);
            }
        }

        // Sort by date descending
        $notaBatal = $merged->sortByDesc(function($item) {
            return $item->INVOICE_DATE;
        })->values();

        // Create CSV
        $filename = 'nota_batal_' . ($selectedBranch != 'all' ? $selectedBranch . '_' : '') . 
                    ($selectedPeriode != 'all' ? $selectedPeriode . '_' : '') . 
                    date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($notaBatal) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($file, [
                'No',
                'Billing',
                'Invoice',
                'Invoice Date',
                'No PKK',
                'Vessel Name',
                'Shipping Agent',
                'Flag',
                'Revenue Pandu',
                'Revenue Tunda',
                'Delegation'
            ]);
            
            // Data
            $no = 1;
            foreach ($notaBatal as $row) {
                fputcsv($file, [
                    $no++,
                    $row->BILLING,
                    $row->INVOICE,
                    $row->INVOICE_DATE,
                    $row->NO_PKK,
                    $row->VESSEL_NAME,
                    $row->SHIPPING_AGENT,
                    $row->FLAG,
                    $row->REVENUE_PANDU,
                    $row->REVENUE_TUNDA,
                    $row->DELEGATION
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Query top shipping agent berdasarkan total pendapatan gabungan
     * (pandu_prod + tunda_prod), dipakai bersama oleh halaman monitoring
     * nota dan fitur export Excel-nya.
     */
    private function topShippingAgentsQuery($periode, $branch, $limit = 10)
    {
        $filterByPeriodeBranch = function ($q) use ($periode, $branch) {
            return $q->when($periode != 'all', function ($q) use ($periode) {
                    return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$periode]);
                })
                ->when($branch != 'all', function ($q) use ($branch) {
                    return $q->where('NAME_BRANCH', $branch);
                });
        };

        $panduAgents = $filterByPeriodeBranch(
            DB::connection('dashboard_phinnisi')->table('pandu_prod')
                ->select('SHIPPING_AGENT', DB::raw('SUM(REVENUE) as total_revenue'))
                ->whereNotNull('SHIPPING_AGENT')
                ->where('SHIPPING_AGENT', '!=', '')
        )->groupBy('SHIPPING_AGENT');

        $combined = $filterByPeriodeBranch(
            DB::connection('dashboard_phinnisi')->table('tunda_prod')
                ->select('SHIPPING_AGENT', DB::raw('SUM(REVENUE) as total_revenue'))
                ->whereNotNull('SHIPPING_AGENT')
                ->where('SHIPPING_AGENT', '!=', '')
        )->groupBy('SHIPPING_AGENT')
            ->unionAll($panduAgents);

        return DB::connection('dashboard_phinnisi')
            ->query()
            ->fromSub($combined, 'combined')
            ->select('SHIPPING_AGENT', DB::raw('SUM(total_revenue) as total_revenue'))
            ->groupBy('SHIPPING_AGENT')
            ->orderByDesc('total_revenue')
            ->limit($limit);
    }

    /**
     * Ekspresi SQL untuk menentukan nama lokasi dari FROM_LOCATION/TO_LOCATION:
     * ambil salah satu yang bukan istilah umum (LAUT, REDE, LABUH).
     */
    private function pemanduanNamaLokasiExpr()
    {
        return "CASE
            WHEN FROM_LOCATION NOT LIKE '%LAUT%' AND FROM_LOCATION NOT LIKE '%REDE%' AND FROM_LOCATION NOT LIKE '%LABUH%' THEN FROM_LOCATION
            WHEN TO_LOCATION NOT LIKE '%LAUT%' AND TO_LOCATION NOT LIKE '%REDE%' AND TO_LOCATION NOT LIKE '%LABUH%' THEN TO_LOCATION
            WHEN FROM_LOCATION NOT LIKE '%LAUT%' THEN FROM_LOCATION
            WHEN TO_LOCATION NOT LIKE '%LAUT%' THEN TO_LOCATION
            ELSE NULL
        END";
    }

    /**
     * Ekspresi SQL untuk menentukan jenis pemanduan dari 2 digit pertama
     * REVENUE_ACCOUNT: "40" => Derum, "41" => TUKS.
     */
    private function pemanduanJenisExpr()
    {
        return "CASE
            WHEN LEFT(REVENUE_ACCOUNT, 2) = '40' THEN 'Derum'
            WHEN LEFT(REVENUE_ACCOUNT, 2) = '41' THEN 'TUKS'
            ELSE NULL
        END";
    }

    /**
     * Ringkasan pendapatan pemanduan/tundaan (pandu_prod atau tunda_prod)
     * dikelompokkan berdasarkan Nama Lokasi, jenis (Derum/TUKS), dan
     * Delegation, dipakai bersama oleh halaman monitoring nota dan fitur
     * export Excel-nya.
     */
    private function pemanduanLokasiSummaryQuery($periode, $branch, $table = 'pandu_prod')
    {
        $namaLokasiExpr = $this->pemanduanNamaLokasiExpr();
        $jenisExpr = $this->pemanduanJenisExpr();

        return DB::connection('dashboard_phinnisi')->table($table)
            ->whereRaw("({$namaLokasiExpr}) IS NOT NULL")
            ->whereRaw("({$jenisExpr}) IS NOT NULL")
            ->when($periode != 'all', function ($q) use ($periode) {
                return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$periode]);
            })
            ->when($branch != 'all', function ($q) use ($branch) {
                return $q->where('NAME_BRANCH', $branch);
            })
            ->selectRaw("({$namaLokasiExpr}) as NAMA_LOKASI")
            ->selectRaw("({$jenisExpr}) as JENIS")
            ->addSelect('DELEGATION')
            ->selectRaw('COUNT(*) as TOTAL_TRANSAKSI')
            ->selectRaw('SUM(REVENUE) as TOTAL_PENDAPATAN')
            ->groupBy(DB::raw($namaLokasiExpr))
            ->groupBy(DB::raw($jenisExpr))
            ->groupBy('DELEGATION')
            ->orderBy('NAMA_LOKASI')
            ->orderBy('JENIS')
            ->orderBy('DELEGATION');
    }

    /**
     * Export Ringkasan Pendapatan Pemanduan per Lokasi (TUKS/Derum) ke Excel (CSV)
     */
    public function exportPemanduanLokasiSummary(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        try {
            $data = $this->pemanduanLokasiSummaryQuery($selectedPeriode, $selectedBranch)->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'pendapatan_pemanduan_per_lokasi_' . ($selectedBranch != 'all' ? $selectedBranch . '_' : '') .
                    ($selectedPeriode != 'all' ? $selectedPeriode . '_' : '') .
                    date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['No', 'Nama Lokasi', 'Jenis', 'Delegation', 'Total Transaksi', 'Total Pendapatan']);

            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->NAMA_LOKASI,
                    $row->JENIS,
                    $row->DELEGATION,
                    $row->TOTAL_TRANSAKSI,
                    $row->TOTAL_PENDAPATAN,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export Ringkasan Pendapatan Tunda per Lokasi (TUKS/Derum) ke Excel (CSV)
     */
    public function exportTundaLokasiSummary(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        try {
            $data = $this->pemanduanLokasiSummaryQuery($selectedPeriode, $selectedBranch, 'tunda_prod')->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'pendapatan_tunda_per_lokasi_' . ($selectedBranch != 'all' ? $selectedBranch . '_' : '') .
                    ($selectedPeriode != 'all' ? $selectedPeriode . '_' : '') .
                    date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['No', 'Nama Lokasi', 'Jenis', 'Delegation', 'Total Transaksi', 'Total Pendapatan']);

            $no = 1;
            foreach ($data as $row) {
                fputcsv($file, [
                    $no++,
                    $row->NAMA_LOKASI,
                    $row->JENIS,
                    $row->DELEGATION,
                    $row->TOTAL_TRANSAKSI,
                    $row->TOTAL_PENDAPATAN,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export Top 10 Shipping Agent ke Excel (CSV)
     */
    public function exportTopShippingAgents(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        try {
            $data = $this->topShippingAgentsQuery($selectedPeriode, $selectedBranch, 10)->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $filename = 'top_shipping_agent_' . ($selectedBranch != 'all' ? $selectedBranch . '_' : '') .
                    ($selectedPeriode != 'all' ? $selectedPeriode . '_' : '') .
                    date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['Rank', 'Shipping Agent', 'Total Pendapatan (Pandu + Tunda)']);

            $rank = 1;
            foreach ($data as $agent) {
                fputcsv($file, [
                    $rank++,
                    $agent->SHIPPING_AGENT,
                    $agent->total_revenue,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Data PNBP: satu baris per nomor invoice. Revenue pandu (pandu_prod) dan
     * revenue tunda (tunda_prod) dengan invoice yang sama digabung; nota batal
     * (BILLING HIS%) tidak dihitung. Atribut kapal diambil dari pandu_prod,
     * fallback ke tunda_prod untuk invoice yang hanya ada di tunda_prod.
     * Keterangan = daftar dermaga tujuan (TO_LOCATION) pada invoice tersebut.
     */
    /**
     * Ekspresi SQL: TO_LOCATION dianggap dermaga bila tidak mengandung LAUT,
     * REDE, atau kata LABUH (Area Labuh, Zona Labuh, ...). Lokasi yang
     * mengandung STS selalu dianggap dermaga. LABUH dicocokkan sebagai awal
     * kata agar "PELABUHAN" tidak ikut terhitung sebagai area labuh.
     */
    private function pnbpDermagaExpr()
    {
        return "(UPPER(TO_LOCATION) REGEXP '(^|[^A-Z])STS([^A-Z]|$)'
            OR (UPPER(TO_LOCATION) NOT LIKE '%LAUT%'
                AND UPPER(TO_LOCATION) NOT LIKE '%REDE%'
                AND UPPER(TO_LOCATION) NOT REGEXP '(^|[^A-Z])LABUH'))";
    }

    private function pnbpQuery($periode, $branch)
    {
        $dermagaExpr = $this->pnbpDermagaExpr();
        $source = function ($table, $isPandu) use ($periode, $branch, $dermagaExpr) {
            return DB::connection('dashboard_phinnisi')->table($table)
                ->select(
                    'INVOICE',
                    DB::raw('MAX(INVOICE_DATE) as INVOICE_DATE'),
                    DB::raw('MAX(VESSEL_NAME) as VESSEL_NAME'),
                    DB::raw('MAX(NO_PKK) as NO_PKK'),
                    DB::raw('MAX(NO_PKK_INAPORTNET) as NO_PKK_INAPORTNET'),
                    DB::raw('MAX(PPKB_CODE) as PPKB_CODE'),
                    DB::raw('MAX(BILLING) as BILLING'),
                    DB::raw('MAX(FLAG) as FLAG'),
                    DB::raw('MAX(GRT) as GRT'),
                    DB::raw('MAX(LOA) as LOA'),
                    DB::raw('MAX(DELEGATION) as DELEGATION'),
                    DB::raw("GROUP_CONCAT(DISTINCT CASE WHEN TRIM(TO_LOCATION) != '' AND {$dermagaExpr} THEN TRIM(TO_LOCATION) END ORDER BY TRIM(TO_LOCATION) SEPARATOR ', ') as KETERANGAN"),
                    DB::raw($isPandu ? 'SUM(REVENUE) as REVENUE_PANDU' : '0 as REVENUE_PANDU'),
                    DB::raw($isPandu ? '0 as REVENUE_TUNDA' : 'SUM(REVENUE) as REVENUE_TUNDA'),
                    DB::raw(($isPandu ? '1' : '0') . ' as IS_PANDU')
                )
                ->whereNotNull('INVOICE')
                ->where('INVOICE', '!=', '')
                ->where('BILLING', 'NOT LIKE', 'HIS%')
                ->when($periode != 'all', function ($q) use ($periode) {
                    return $q->whereRaw('DATE_FORMAT(STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\'), \'%m-%Y\') = ?', [$periode]);
                })
                ->when($branch != 'all', function ($q) use ($branch) {
                    return $q->where('NAME_BRANCH', $branch);
                })
                ->groupBy('INVOICE');
        };

        $combined = $source('pandu_prod', true)->unionAll($source('tunda_prod', false));

        // Ambil atribut dari pandu_prod bila ada, selain itu dari tunda_prod.
        $pick = function ($col) {
            return DB::raw("COALESCE(MAX(CASE WHEN IS_PANDU = 1 THEN {$col} END), MAX({$col})) as {$col}");
        };

        return DB::connection('dashboard_phinnisi')
            ->query()
            ->fromSub($combined, 'pnbp_src')
            ->select(
                'INVOICE',
                $pick('INVOICE_DATE'),
                $pick('VESSEL_NAME'),
                $pick('NO_PKK'),
                $pick('NO_PKK_INAPORTNET'),
                $pick('PPKB_CODE'),
                $pick('BILLING'),
                $pick('FLAG'),
                $pick('GRT'),
                $pick('LOA'),
                $pick('DELEGATION'),
                $pick('KETERANGAN'),
                DB::raw('SUM(REVENUE_PANDU) as REVENUE_PANDU'),
                DB::raw('SUM(REVENUE_TUNDA) as REVENUE_TUNDA')
            )
            ->groupBy('INVOICE');
    }

    private function pnbpOrderedQuery($periode, $branch)
    {
        return DB::connection('dashboard_phinnisi')
            ->query()
            ->fromSub($this->pnbpQuery($periode, $branch), 'pnbp')
            ->orderByRaw('STR_TO_DATE(INVOICE_DATE, \'%d-%m-%Y\') DESC')
            ->orderBy('INVOICE');
    }

    private function pnbpJenisPelayanan($row)
    {
        $pandu = (float) $row->REVENUE_PANDU != 0;
        $tunda = (float) $row->REVENUE_TUNDA != 0;
        if ($pandu && $tunda) {
            return 'Pemanduan & Penundaan';
        }
        if ($tunda) {
            return 'Penundaan';
        }
        return 'Pemanduan';
    }

    private function pnbpFormatRow($row)
    {
        $total = (float) $row->REVENUE_PANDU + (float) $row->REVENUE_TUNDA;
        return [
            'VESSEL_NAME' => $row->VESSEL_NAME,
            'NO_PKK' => $row->NO_PKK,
            'NO_PKK_INAPORTNET' => $row->NO_PKK_INAPORTNET,
            'INVOICE' => $row->INVOICE,
            'PPKB_CODE' => $row->PPKB_CODE,
            'BILLING' => $row->BILLING,
            'FLAG' => $row->FLAG,
            'GRT' => $row->GRT,
            'LOA' => $row->LOA,
            'JENIS_PELAYANAN' => $this->pnbpJenisPelayanan($row),
            'REVENUE_PANDU' => (float) $row->REVENUE_PANDU,
            'REVENUE_TUNDA' => (float) $row->REVENUE_TUNDA,
            'TOTAL' => $total,
            'PNBP' => $total * self::PNBP_RATE,
            'KETERANGAN' => $row->KETERANGAN ?? '',
            'DELEGATION' => $row->DELEGATION,
        ];
    }

    private const PNBP_RATE = 0.05;

    public function getPnbpData(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);
        $perPage = 100;
        $page = max(1, (int) $request->get('page', 1));

        try {
            // Ringkasan (jumlah invoice & total) cukup dihitung sekali, saat halaman
            // pertama dimuat; halaman berikutnya memakai ringkasan yang disimpan di browser.
            $summary = null;
            if ($request->boolean('with_summary', true)) {
                $summary = DB::connection('dashboard_phinnisi')
                    ->query()
                    ->fromSub($this->pnbpQuery($selectedPeriode, $selectedBranch), 'pnbp')
                    ->selectRaw('COUNT(*) as total_rows, COALESCE(SUM(REVENUE_PANDU), 0) as revenue_pandu, COALESCE(SUM(REVENUE_TUNDA), 0) as revenue_tunda')
                    ->first();
            }

            $rows = $this->pnbpOrderedQuery($selectedPeriode, $selectedBranch)
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get()
                ->map(fn ($row) => $this->pnbpFormatRow($row));
        } catch (\Exception $e) {
            \Log::error('monitoring-nota: failed to load PNBP data: ' . $e->getMessage());
            return response()->json(['error' => 'Gagal memuat data PNBP'], 500);
        }

        $response = [
            'data' => $rows,
            'page' => $page,
            'per_page' => $perPage,
        ];

        if ($summary) {
            $grandTotal = (float) $summary->revenue_pandu + (float) $summary->revenue_tunda;
            $response['summary'] = [
                'total' => (int) $summary->total_rows,
                'last_page' => max(1, (int) ceil($summary->total_rows / $perPage)),
                'totals' => [
                    'REVENUE_PANDU' => (float) $summary->revenue_pandu,
                    'REVENUE_TUNDA' => (float) $summary->revenue_tunda,
                    'TOTAL' => $grandTotal,
                    'PNBP' => $grandTotal * self::PNBP_RATE,
                ],
            ];
        }

        return response()->json($response);
    }

    public function exportPnbp(Request $request)
    {
        $selectedPeriode = $request->get('periode', 'all');
        $selectedBranch = $this->resolveSelectedBranch($request);

        try {
            $rows = $this->pnbpOrderedQuery($selectedPeriode, $selectedBranch)->get();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengambil data: ' . $e->getMessage());
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PNBP');

        $headers = ['NO', 'NAMA KAPAL', 'NOMOR PKK', "NOMOR PKK\nINAPORTNET", 'NOMOR INVOICE', 'NOMOR PPKB', 'NOMOR DPJK',
            "BENDERA\nKAPAL", 'GT', 'LOA', 'JENIS PELAYANAN', "REVENUE\nPEMANDUAN", "REVENUE\nPENUNDAAN",
            'TOTAL', "KONTRIBUSI PNBP\n(Rp)", 'KETERANGAN', 'DELEGATION'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getRowDimension(1)->setRowHeight(32);

        $r = 2;
        foreach ($rows as $i => $row) {
            $d = $this->pnbpFormatRow($row);
            $sheet->setCellValue('A' . $r, $i + 1);
            // Kolom nomor ditulis sebagai teks agar tidak berubah jadi angka ilmiah
            foreach (['B' => 'VESSEL_NAME', 'C' => 'NO_PKK', 'D' => 'NO_PKK_INAPORTNET', 'E' => 'INVOICE', 'F' => 'PPKB_CODE',
                      'G' => 'BILLING', 'H' => 'FLAG', 'K' => 'JENIS_PELAYANAN', 'P' => 'KETERANGAN', 'Q' => 'DELEGATION'] as $col => $key) {
                $sheet->setCellValueExplicit($col . $r, (string) $d[$key], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $sheet->setCellValue('I' . $r, is_numeric($d['GRT']) ? (float) $d['GRT'] : $d['GRT']);
            $sheet->setCellValue('J' . $r, is_numeric($d['LOA']) ? (float) $d['LOA'] : $d['LOA']);
            $sheet->setCellValue('L' . $r, $d['REVENUE_PANDU']);
            $sheet->setCellValue('M' . $r, $d['REVENUE_TUNDA']);
            $sheet->setCellValue('N' . $r, "=L{$r}+M{$r}");
            $sheet->setCellValue('O' . $r, "=N{$r}*5%");
            $r++;
        }
        $lastRow = $r - 1;

        // Baris total
        $sheet->setCellValue('A' . $r, 'TOTAL');
        $sheet->mergeCells("A{$r}:K{$r}");
        foreach (['L', 'M', 'N', 'O'] as $col) {
            $sheet->setCellValue($col . $r, $lastRow >= 2 ? "=SUM({$col}2:{$col}{$lastRow})" : 0);
        }
        $sheet->getStyle("A{$r}:Q{$r}")->getFont()->setBold(true);
        $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('A1:Q1')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle("A1:Q{$r}")->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->getStyle("L2:O{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A2:A{$lastRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $widths = ['A' => 6, 'B' => 28, 'C' => 18, 'D' => 22, 'E' => 26, 'F' => 16, 'G' => 18, 'H' => 14, 'I' => 10,
                   'J' => 10, 'K' => 24, 'L' => 16, 'M' => 16, 'N' => 16, 'O' => 18, 'P' => 45, 'Q' => 14];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A2');

        $filename = 'pnbp_' . ($selectedBranch != 'all' ? preg_replace('/[^A-Za-z0-9_-]+/', '_', $selectedBranch) . '_' : '') .
                    ($selectedPeriode != 'all' ? $selectedPeriode . '_' : '') .
                    date('Ymd_His') . '.xlsx';

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
