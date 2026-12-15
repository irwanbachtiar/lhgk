<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GPS - Dashboard LHGK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .filter-section {
            background: white;
            padding: 15px;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .map-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        #gpsMap {
            width: 100%;
            height: 650px;
            border-radius: 10px;
        }
        .gps-mobile-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #198754;
            color: #fff;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 1px 4px rgba(0,0,0,0.4);
            font-size: 14px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-geo-fill"></i> GPS Posisi Kapal</span>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-light btn-sm">
                    <i class="bi bi-graph-up-arrow"></i> Dashboard LHGK
                </a>
                <a href="<?php echo e(route('contribution')); ?>" class="btn btn-light btn-sm">
                    <i class="bi bi-ship"></i> Ship Contribution
                </a>
                <a href="<?php echo e(route('summary.tunda')); ?>" class="btn btn-light btn-sm">
                    <i class="bi bi-life-preserver"></i> Summary Tunda
                </a>
                <?php echo $__env->make('partials.user-menu-inline', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="<?php echo e(route('gps')); ?>" class="row align-items-center">
                <div class="col-md-2">
                    <label class="form-label"><i class="bi bi-funnel"></i> Filter:</label>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-building"></i> Cabang:</label>
                    <select name="cabang" class="form-select">
                        <option value="all" <?php echo e($selectedBranch == 'all' ? 'selected' : ''); ?>>Semua Cabang</option>
                        <?php $__currentLoopData = $regionalGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $wilayah => $branches): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <optgroup label="<?php echo e($wilayah); ?>">
                                <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($branch); ?>" <?php echo e($selectedBranch == $branch ? 'selected' : ''); ?> title="<?php echo e($branch); ?>">
                                        <?php echo e(Str::limit($branch, 50)); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </optgroup>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="bi bi-calendar-range"></i> Periode:</label>
                    <div class="d-flex">
                        <select name="periode" class="form-select">
                            <option value="all" <?php echo e($selectedPeriode == 'all' ? 'selected' : ''); ?>>Semua Periode</option>
                            <?php $__currentLoopData = $periods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $period): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($period); ?>" <?php echo e($selectedPeriode == $period ? 'selected' : ''); ?>>
                                    <?php echo e($period); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <button type="submit" class="btn btn-primary ms-2">Terapkan</button>
                    </div>
                </div>
                <div class="col-md-2">
                    <?php if($selectedPeriode != 'all' || $selectedBranch != 'all' || $searchBuktiPandu !== ''): ?>
                        <a href="<?php echo e(route('gps')); ?>" class="btn btn-outline-secondary mt-4">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
            <hr class="my-3">
            <form method="GET" action="<?php echo e(route('gps')); ?>" class="row align-items-end g-2">
                <div class="col-md-5">
                    <label class="form-label"><i class="bi bi-search"></i> Cari No. Bukti Pandu:</label>
                    <input type="text" name="search_bukti_pandu" class="form-control"
                           value="<?php echo e($searchBuktiPandu); ?>" placeholder="Masukkan No. Bukti Pandu...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                    <?php if($searchBuktiPandu !== ''): ?>
                        <a href="<?php echo e(route('gps')); ?>" class="btn btn-outline-secondary" title="Hapus pencarian">
                            <i class="bi bi-x-circle"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="col-md-5 text-muted small">
                    Jika diisi, peta hanya menampilkan titik GPS yang cocok dengan No. Bukti Pandu ini (lintas periode &amp; cabang).
                </div>
            </form>
        </div>

        <!-- Map -->
        <div class="row">
            <div class="col-12">
                <div class="map-card">
                    <?php if($searchBuktiPandu !== ''): ?>
                        <?php if($pointsCount == 0): ?>
                            <div class="alert alert-secondary text-center mb-3">
                                <i class="bi bi-geo-alt fs-1"></i>
                                <h5 class="mt-3">Tidak ada data GPS untuk No. Bukti Pandu "<?php echo e($searchBuktiPandu); ?>"</h5>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success mb-3">
                                <i class="bi bi-geo-alt-fill"></i>
                                Menampilkan <strong><?php echo e(number_format($pointsCount)); ?> titik GPS</strong>
                                untuk pencarian No. Bukti Pandu <strong>"<?php echo e($searchBuktiPandu); ?>"</strong>
                                <?php if($searchTotalMatches > $searchResultLimit): ?>
                                    <br><small>Total cocok: <?php echo e(number_format($searchTotalMatches)); ?>. Hanya <?php echo e(number_format($searchResultLimit)); ?> teratas yang ditampilkan — perkecil/perjelas kata kunci untuk hasil yang lebih spesifik.</small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif($selectedPeriode == 'all' || $selectedBranch == 'all'): ?>
                        <div class="alert alert-info text-center mb-3">
                            <i class="bi bi-info-circle fs-1"></i>
                            <h5 class="mt-3">Silakan pilih Cabang dan Periode, atau cari No. Bukti Pandu, untuk menampilkan titik GPS</h5>
                        </div>
                    <?php elseif($pointsCount == 0): ?>
                        <div class="alert alert-secondary text-center mb-3">
                            <i class="bi bi-geo-alt fs-1"></i>
                            <h5 class="mt-3">Tidak ada data GPS untuk filter yang dipilih</h5>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success mb-3">
                            <i class="bi bi-geo-alt-fill"></i>
                            Menampilkan <strong><?php echo e(number_format($pointsCount)); ?> titik GPS</strong>
                            untuk <strong><?php echo e($selectedBranch); ?></strong> periode <strong><?php echo e($selectedPeriode); ?></strong>
                            <?php if($needsSplit): ?>
                                (Bagian <?php echo e($selectedBagian); ?>)
                            <?php endif; ?>
                            <?php if($needsSplit): ?>
                                <div class="mt-2">
                                    <small>
                                        Data cabang ini cukup besar sehingga dipecah 2 agar peta tidak lambat dimuat.
                                    </small>
                                    <div class="btn-group btn-group-sm mt-1" role="group">
                                        <a href="<?php echo e(route('gps', ['periode' => $selectedPeriode, 'cabang' => $selectedBranch, 'bagian' => '1'])); ?>"
                                           class="btn <?php echo e($selectedBagian == '1' ? 'btn-primary' : 'btn-outline-primary'); ?>">
                                            Bagian 1 (Tgl 1-10) &middot; <?php echo e(number_format($bagianCounts['1'])); ?> titik
                                        </a>
                                        <a href="<?php echo e(route('gps', ['periode' => $selectedPeriode, 'cabang' => $selectedBranch, 'bagian' => '2'])); ?>"
                                           class="btn <?php echo e($selectedBagian == '2' ? 'btn-primary' : 'btn-outline-primary'); ?>">
                                            Bagian 2 (Tgl 11-20) &middot; <?php echo e(number_format($bagianCounts['2'])); ?> titik
                                        </a>
                                        <a href="<?php echo e(route('gps', ['periode' => $selectedPeriode, 'cabang' => $selectedBranch, 'bagian' => '3'])); ?>"
                                           class="btn <?php echo e($selectedBagian == '3' ? 'btn-primary' : 'btn-outline-primary'); ?>">
                                            Bagian 3 (Tgl 21-akhir) &middot; <?php echo e(number_format($bagianCounts['3'])); ?> titik
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div id="gpsMap"></div>
                </div>
            </div>
        </div>

        <!-- Data Grid Section -->
        <?php if($selectedPeriode != 'all' && $selectedBranch != 'all' && $gridCount > 0): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="map-card">
                    <?php if(!$showGrid): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-table" style="font-size: 3rem; color: #764ba2;"></i>
                        <h5 class="mt-3">Data GPS</h5>
                        <p class="text-muted">
                            Ditemukan <strong style="color: #764ba2;"><?php echo e(number_format($gridCount)); ?> data</strong>
                            untuk <strong><?php echo e($selectedBranch); ?></strong> periode <strong><?php echo e($selectedPeriode); ?></strong>
                        </p>
                        <a href="<?php echo e(route('gps', ['periode' => $selectedPeriode, 'cabang' => $selectedBranch, 'show_grid' => 1])); ?>#gps-grid-section"
                           class="btn" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <i class="bi bi-eye"></i> Tampilkan Data Grid
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="d-flex justify-content-between align-items-center mb-3" id="gps-grid-section">
                        <h5 class="mb-0">
                            <i class="bi bi-table"></i> Data GPS
                        </h5>
                        <div>
                            <a href="<?php echo e(route('export.gps', ['periode' => $selectedPeriode, 'cabang' => $selectedBranch])); ?>"
                               class="btn btn-success btn-sm me-2">
                                <i class="bi bi-file-earmark-excel"></i> Download Excel
                            </a>
                            <a href="<?php echo e(route('gps', ['periode' => $selectedPeriode, 'cabang' => $selectedBranch])); ?>"
                               class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-x-circle"></i> Sembunyikan
                            </a>
                        </div>
                    </div>

                    <?php if($gridData && $gridData->count() > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-sm">
                            <thead class="table-dark">
                                <tr>
                                    <th>No</th>
                                    <th>PPKB Code</th>
                                    <th>Periode</th>
                                    <th>No. UKK</th>
                                    <th>No. Bukti Pandu</th>
                                    <th>Tgl Jam Tiba</th>
                                    <th>Nama Kapal</th>
                                    <th>Jenis Kapal</th>
                                    <th>Nama Pandu</th>
                                    <th>Mulai Pelaksanaan</th>
                                    <th>Selesai Pelaksanaan</th>
                                    <th>Gerakan</th>
                                    <th>Realisasi Via</th>
                                    <th>Command On</th>
                                    <th>Command Off</th>
                                    <th>Departure</th>
                                    <th>Onboard</th>
                                    <th>Pilot Off</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $gridData; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><?php echo e($gridData->firstItem() + $index); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->PPKB_CODE ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->PERIODE ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->NO_UKK ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->NO_BKT_PANDU ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->TGL_JAM_TIBA ?? '-'); ?></td>
                                    <td class="text-nowrap small"><strong title="<?php echo e($row->NM_KAPAL); ?>"><?php echo e(Str::limit($row->NM_KAPAL, 30)); ?></strong></td>
                                    <td class="text-nowrap small"><?php echo e($row->JN_KAPAL ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->NM_PERS_PANDU ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->MULAI_PELAKSANAAN ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->SELESAI_PELAKSANAAN ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->GERAKAN ?? '-'); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?php echo e(strtoupper($row->REALISAS_PILOT_VIA ?? '-')); ?></span>
                                    </td>
                                    <td class="text-nowrap small"><?php echo e($row->COMMANDON ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->COMMANDOFF ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->DEPARTURE ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->ONBOARD ?? '-'); ?></td>
                                    <td class="text-nowrap small"><?php echo e($row->PILOTOFF ?? '-'); ?></td>
                                </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if($gridData->hasPages()): ?>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted">
                            Menampilkan <?php echo e($gridData->firstItem()); ?> - <?php echo e($gridData->lastItem()); ?> dari <?php echo e($gridData->total()); ?> data
                        </div>
                        <div>
                            <?php echo e($gridData->links('pagination::bootstrap-5')); ?>

                        </div>
                    </div>
                    <?php endif; ?>
                    <?php else: ?>
                    <div class="alert alert-secondary">
                        <i class="bi bi-info-circle"></i> Tidak ada data untuk ditampilkan
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        const gpsPoints = <?php echo json_encode($points, 15, 512) ?>;

        const map = L.map('gpsMap').setView([-2.5, 118], 5);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Ukuran icon mobile mengikuti level zoom peta: makin zoom out, makin kecil.
        function getMobileIconSize(zoom) {
            const size = Math.round(26 * Math.pow(1.25, zoom - 12));
            return Math.max(10, Math.min(36, size));
        }

        function createMobileIcon(zoom) {
            const size = getMobileIconSize(zoom);
            const fontSize = Math.round(size * 0.55);
            return L.divIcon({
                html: '<div class="gps-mobile-icon" style="width:' + size + 'px;height:' + size + 'px;">' +
                      '<i class="bi bi-phone-fill" style="font-size:' + fontSize + 'px;"></i></div>',
                className: '',
                iconSize: [size, size],
                iconAnchor: [size / 2, size / 2],
                popupAnchor: [0, -size / 2]
            });
        }

        if (gpsPoints.length > 0) {
            const markers = [];
            const mobileMarkers = [];
            gpsPoints.forEach(function (p) {
                const isMobile = (p.realisasi_via || '').toUpperCase() === 'MOBILE';
                const marker = L.marker([p.lat, p.lng], isMobile ? { icon: createMobileIcon(map.getZoom()) } : {}).addTo(map);
                if (isMobile) {
                    mobileMarkers.push(marker);
                }
                let popupHtml = '<strong>' + (p.nm_kapal || '-') + '</strong><br>' +
                    'PPKB Code: ' + (p.ppkb_code || '-') + '<br>';
                if (p.no_bukti_pandu) {
                    popupHtml += 'No. Bukti Pandu: ' + p.no_bukti_pandu + '<br>';
                }
                if (p.nm_branch) {
                    popupHtml += 'Cabang: ' + p.nm_branch + '<br>';
                }
                popupHtml += 'Mulai Pelaksanaan: ' + (p.mulai_pelaksanaan || '-') + '<br>' +
                    'Pandu Dari - Ke: ' + (p.pandu_dari || '-') + ' &rarr; ' + (p.pandu_ke || '-') + '<br>' +
                    'Realisasi Via: ' + (p.realisasi_via || '-') + '<br>' +
                    'Koordinat: ' + p.lat + ', ' + p.lng;
                marker.bindPopup(popupHtml);
                markers.push(marker);
            });

            const group = L.featureGroup(markers);
            map.fitBounds(group.getBounds(), { maxZoom: 12, padding: [30, 30] });

            map.on('zoomend', function () {
                const icon = createMobileIcon(map.getZoom());
                mobileMarkers.forEach(function (m) {
                    m.setIcon(icon);
                });
            });
        }
    </script>
</body>
</html>
<?php /**PATH /Users/irwan/Downloads/project ai/lhgk/resources/views/gps.blade.php ENDPATH**/ ?>