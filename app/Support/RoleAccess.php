<?php

namespace App\Support;

class RoleAccess
{
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'reg1' => 'Regional 1',
        'reg2' => 'Regional 2',
        'reg3' => 'Regional 3',
        'reg4' => 'Regional 4',
    ];

    public const REGIONAL_ROLES = ['reg1', 'reg2', 'reg3', 'reg4'];

    public const SUPER_ADMIN_ONLY_ROUTES = [
        'admin.users.index',
        'admin.users.create',
        'admin.users.store',
        'admin.users.edit',
        'admin.users.update',
        'admin.users.destroy',
        'admin.login.logs',
    ];

    // Routes reg1-4 are allowed to reach: Dashboard LHGK + Monitoring Nota and
    // the export/ajax endpoints that belong to those two pages only.
    public const REGIONAL_ALLOWED_ROUTES = [
        'dashboard',
        'export.departure.delay',
        'export.status.nota',
        'export.waiting.time',
        'export.durasi.pemanduan.0',
        'export.anomali',
        'export.mismatch',
        'export.pandu.set.not.realization',
        'export.siklus.pelayanan',
        'export.deploy.vs.realisasi',
        'export.pendapatan.dermaga',
        'export.pendapatan.dermaga.summary',
        'export.non.pelayanan.tunda',
        'export.backdate',
        'export.realisasi.web',
        'monitoring.nota',
        'get.nota.batal.data',
        'export.nota.batal',
        'export.top.shipping.agent',
        'export.pemanduan.lokasi.summary',
        'export.tunda.lokasi.summary',
        'get.pnbp.data',
        'export.pnbp',
    ];

    public static function wilayahForRole(string $role): ?string
    {
        return match ($role) {
            'reg1' => 'WILAYAH 1',
            'reg2' => 'WILAYAH 2',
            'reg3' => 'WILAYAH 3',
            'reg4' => 'WILAYAH 4',
            default => null,
        };
    }

    public static function roleLabel(string $role): string
    {
        return self::ROLES[$role] ?? $role;
    }

    // Branch -> Wilayah mapping shared by GpsController/NotaController/DashboardController/SummaryTundaController.
    public static function regionalGroups(): array
    {
        return [
            'WILAYAH 1' => [
                'REGIONAL 1 BELAWAN', 'REGIONAL 1 BATAM', 'REGIONAL 1 PANGKALAN SUSU',
                'REGIONAL 1 TEMBILAHAN', 'REGIONAL 1 TANJUNG BALAI KARIMUN', 'REGIONAL 1 PEKANBARU',
                'REGIONAL 1 SUNGAI PAKNING', 'REGIONAL 1 LHOKSEUMAWE', 'REGIONAL 1 MALAHAYATI',
                'REGIONAL 1 SIBOLGA', 'REGIONAL 1 TANJUNG PINANG', 'REGIONAL 1 DUMAI',
                'REGIONAL 1 SELAT MALAKA', 'REGIONAL 1 KUALA TANJUNG', 'REGIONAL 1 BENGKALIS',
                'REGIONAL 1 TANJUNG BALAI ASAHAN', 'REGIONAL 1 SELAT PANJANG', 'REGIONAL 1 KUALA CINAKU',
                'REGIONAL 1 GUNUNGSITOLI',
            ],
            'WILAYAH 2' => [
                'REGIONAL 2 BANTEN', 'REGIONAL 2 CIREBON', 'REGIONAL 2 TELUK BAYUR',
                'REGIONAL 2 PALEMBANG', 'REGIONAL 2 JAMBI', 'REGIONAL 2 TANJUNG PRIOK',
                'REGIONAL 2 TANJUNG PANDAN', 'REGIONAL 2 PANGKAL BALAM', 'REGIONAL 2 PONTIANAK',
                'REGIONAL 2 PANJANG', 'REGIONAL 2 BENGKULU', 'REGIONAL 2 SUNDA KELAPA',
            ],
            'WILAYAH 3' => [
                'REGIONAL 3 BATANG', 'REGIONAL 3 BENOA', 'REGIONAL 3 SAMPIT',
                'REGIONAL 3 BANJARMASIN', 'REGIONAL 3 KUMAI', 'REGIONAL 3 TANJUNG INTAN',
                'REGIONAL 3 CELUKAN BAWANG', 'REGIONAL 3 BUNATI & SATUI', 'REGIONAL 3 BATULICIN',
                'REGIONAL 3 KOTABARU', 'REGIONAL 3 MEKARPUTIH', 'REGIONAL 3 LEMBAR',
                'REGIONAL 3 TENAU KUPANG', 'REGIONAL 3 TANJUNG WANGI', 'REGIONAL 3 TANJUNG PERAK',
                'REGIONAL 3 TANJUNG EMAS', 'REGIONAL 3 BIMA', 'REGIONAL 3 BADAS',
                'REGIONAL 3 PULANG PISAU', 'REGIONAL 3 PROBOLINGGO', 'REGIONAL 3 LABUAN BAJO',
                'REGIONAL 3 KALABAHI', 'REGIONAL 3 TEGAL', 'REGIONAL 3 ENDE',
                'REGIONAL 3 MAUMERE', 'REGIONAL 3 WAINGAPU', 'REGIONAL 3 KALIANGET',
            ],
            'WILAYAH 4' => [
                'REGIONAL 4 AMAMAPARE', 'REGIONAL 4 TANJUNG SANTAN', 'REGIONAL 4 SANGKULIRANG',
                'REGIONAL 4 SANGATTA', 'REGIONAL 4 BONTANG', 'REGIONAL 4 UNIT INDOMINCO',
                'REGIONAL 4 BIAK', 'REGIONAL 4 LUWUK', 'REGIONAL 4 TANAH GROGOT',
                'REGIONAL 4 AMURANG', 'REGIONAL 4 TANJUNG REDEB', 'REGIONAL 4 BALIKPAPAN',
                'REGIONAL 4 MANOKWARI', 'REGIONAL 4 TERNATE', 'REGIONAL 4 FAKFAK',
                'REGIONAL 4 TOLITOLI', 'REGIONAL 4 SORONG', 'REGIONAL 4 JAYAPURA',
                'REGIONAL 4 GORONTALO', 'REGIONAL 4 PAREPARE', 'REGIONAL 4 AMBON',
                'REGIONAL 4 MERAUKE', 'REGIONAL 4 PANTOLOAN', 'REGIONAL 4 BITUNG',
                'REGIONAL 4 NUNUKAN', 'REGIONAL 4 TARAKAN', 'REGIONAL 4 SAMARINDA',
                'REGIONAL 4 KENDARI', 'REGIONAL 4 MAKASSAR', 'REGIONAL 4 BULA',
                'REGIONAL 4 MANADO', 'REGIONAL 4 SAUMLAKI',
            ],
            'JAI' => [
                'JAI AREA IV STS MUSI', 'JAI BAYAH', 'JAI LAIWUI',
                'REGIONAL 4 NUSANTARA REGAS', 'JAI PATIMBAN', 'KANCI I', 'KANCI II',
            ],
        ];
    }

    // Branch names visible to the given role, or null when the role has no branch restriction.
    public static function allowedBranchesForRole(string $role): ?array
    {
        $wilayah = self::wilayahForRole($role);
        if ($wilayah === null) {
            return null;
        }

        return self::regionalGroups()[$wilayah] ?? [];
    }
}
