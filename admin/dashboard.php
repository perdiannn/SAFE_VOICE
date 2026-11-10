<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
$dari = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$s = Laporan::statistik($dari ?: null, $sampai ?: null);
$toChart = function (array $rows, string $labelKey): array {
  $labels = [];
  $values = [];

  foreach ($rows as $key => $row) {
    if (is_array($row)) {
      $label = $row[$labelKey]
        ?? $row['label']
        ?? $row['nama']
        ?? (string) $key;
      $value = $row['total']
        ?? $row['jumlah']
        ?? $row['count']
        ?? 0;
    } else {
      $label = (string) $key;
      $value = $row;
    }
    $labels[] = $label;
    $values[] = (int) $value;
  }
  return [
    'labels' => $labels,
    'values' => $values,
  ];
};

$chartJenis = $toChart($s['perJenis'], 'jenis_kekerasan'); // Konversi data untuk chart jenis kekerasan
$chartUrgensi = $toChart($s['perUrgensi'], 'tingkat_urgensi'); // Konversi data untuk chart tingkat urgensi
$chartStatus = $toChart($s['perStatus'], 'status'); // Konversi data untuk chart status laporan
$chartWilayah = $toChart($s['perWilayah'], 'wilayah'); // Konversi data untuk chart wilayah laporan terbanyak
// $chartBulan = $toChart($s['perBulan'], 'bulan'); // Konversi data untuk chart tren laporan bulanan

layout_start('Dashboard'); ?>
<div class="pagehead">
  <div>
    <h1>Dashboard Statistik</h1>
    <p class="muted">Ringkasan laporan KDRT yang masuk.</p>
  </div>
  <form method="GET" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap">
    <div>
      <label style="margin:0" for="d">Dari</label>
      <input id="d" type="date" name="dari" value="<?= e($dari) ?>">
    </div>
    <div>
      <label style="margin:0" for="s">Sampai</label>
      <input id="s" type="date" name="sampai" value="<?= e($sampai) ?>">
    </div>
    <button class="btn">Terapkan</button>
  </form>
</div>
<div class="grid g4 mb">
  <div class="card stat"><b><?= (int) $s['total'] ?></b>Total laporan</div>
  <div class="card stat"><b><?= (int) $s['baru'] ?></b>Belum ditinjau</div>
  <div class="card stat"><b><?= (int) $s['diproses'] ?></b>Sedang diproses</div>
  <div class="card stat"><b><?= (int) $s['selesai'] ?></b>Selesai</div>
</div>
<?php if ($s['darurat']): ?>
  <div class="alertbox mb">
    <h3>Laporan Darurat yang perlu diprioritaskan</h3>
    <div class="tablewrap">
      <table>
        <tbody>
          <?php foreach ($s['darurat'] as $l): ?>
            <tr>
              <td>
                <a href="<?= e(url('admin/detail.php?id=' . $l['id_laporan'])) ?>">
                  <strong><?= e($l['kode_laporan']) ?></strong>
                </a>
              </td>
              <td><?= e(ucfirst($l['jenis_kekerasan'])) ?>, <?= e($l['wilayah']) ?></td>
              <td><?= badge($l['status']) ?></td>
              <td class="muted small"><?= e(tgl($l['created_at'], true)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Grafik Statistik -->
<div class="chart-section">
  <div class="pagehead">
    <div>
      <h2>Visualisasi Data Laporan</h2>
      <p class="muted">
        Analisis laporan berdasarkan jenis kekerasan,
        urgensi, status, wilayah, dan periode.
      </p>
    </div>
  </div>

  <div class="grid g2">
    <!-- Grafik 1: Doughnut Jenis Kekerasan -->
    <div class="card chart-card">
      <h3>Jenis Kekerasan</h3>
      <p class="muted small">
        Proporsi laporan berdasarkan jenis kekerasan.
      </p>
      <div class="chart-container">
        <canvas id="chartJenis"></canvas>
      </div>
    </div>

    <!-- Grafik 2: Pie Tingkat Urgensi -->
    <div class="card chart-card">
      <h3>Tingkat Urgensi</h3>
      <p class="muted small">
        Perbandingan tingkat urgensi laporan.
      </p>
      <div class="chart-container">
        <canvas id="chartUrgensi"></canvas>
      </div>
    </div>

    <!-- Grafik 3: Bar Status -->
    <div class="card chart-card">
      <h3>Status Laporan</h3>
      <p class="muted small">
        Jumlah laporan pada setiap tahapan penanganan.
      </p>
      <div class="chart-container chart-wide">
        <canvas id="chartStatus"></canvas>
      </div>
    </div>

    <!-- Grafik 4: Bar Horizontal Wilayah -->
    <div class="card chart-card">
      <h3>Wilayah Laporan Terbanyak</h3>
      <p class="muted small">
        Wilayah dengan jumlah laporan terbanyak.
      </p>
      <div class="chart-container chart-wide">
        <canvas id="chartWilayah"></canvas>
      </div>
    </div>

    <!-- Grafik 5: Line Periode Bulanan
        <div class="card chart-card full-width">
            <h3>Tren Laporan Bulanan</h3>
            <p class="muted small">
                Perkembangan jumlah laporan berdasarkan periode bulan.
            </p>
            <div class="chart-container chart-line">
                <canvas id="chartBulan"></canvas>
            </div> -->
  </div>
</div>
</div>

<script>
  // Data dari PHP
  const dataJenis = <?= json_encode(
                      $chartJenis,
                      JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                    ) ?>;

  const dataUrgensi = <?= json_encode(
                        $chartUrgensi,
                        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                      ) ?>;

  const dataStatus = <?= json_encode(
                        $chartStatus,
                        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                      ) ?>;

  const dataWilayah = <?= json_encode(
                        $chartWilayah,
                        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                      ) ?>;

  // const dataBulan = 
  //     $chartBulan,
  //     JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
  // 

  // Konfigurasi umum
  Chart.defaults.font.family = "'Public Sans', sans-serif";
  Chart.defaults.color = '#64748b';

  const tooltipConfig = {
    backgroundColor: '#172b2b',
    padding: 12,
    cornerRadius: 8
  };

  // Grafik 1: Doughnut Jenis Kekerasan
  new Chart(document.getElementById('chartJenis'), {
    type: 'doughnut',
    data: {
      labels: dataJenis.labels,
      datasets: [{
        label: 'Jumlah Laporan',
        data: dataJenis.values,
        backgroundColor: [
          '#0F766E', // Teal - Fisik
          '#3B82F6', // Blue - Psikis
          '#D97706', // Amber - Seksual
          '#DC2626', // Red - Ekonomi/Penelantaran
          '#64748B' // Slate - Lainnya
        ],
        borderColor: '#FFFFFF',
        borderWidth: 3,
        hoverOffset: 10,
        borderRadius: 4,
        spacing: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      animation: {
        animateRotate: true,
        animateScale: true,
        duration: 900
      },
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            padding: 18,
            boxWidth: 8,
            boxHeight: 8,
            font: {
              family: 'Public Sans',
              size: 12,
              weight: '500'
            },
            color: '#475569'
          }
        },
        tooltip: {
          backgroundColor: '#1E293B',
          titleColor: '#FFFFFF',
          bodyColor: '#E2E8F0',
          padding: 12,
          cornerRadius: 8,
          displayColors: true,
          callbacks: {
            label: function(context) {
              const value = context.raw || 0;
              const total = context.dataset.data.reduce(
                (sum, item) => sum + item,
                0
              );
              const percentage = total > 0 ?
                ((value / total) * 100).toFixed(1) :
                0;
              return ` ${value} laporan (${percentage}%)`;
            }
          }
        }
      }
    }
  });

  // GRAFIK 2: PIE CHART - TINGKAT URGENSI
  new Chart(document.getElementById('chartUrgensi'), {
    type: 'pie',
    data: {
      labels: dataUrgensi.labels,
      datasets: [{
        label: 'Jumlah Laporan',
        data: dataUrgensi.values,
        // Warna berdasarkan tingkat urgensi
        backgroundColor: [
          '#DC2626', // Merah  - Darurat
          '#EA580C', // Oranye - Tinggi
          '#D97706', // Amber  - Sedang
          '#0F766E' // Teal   - Rendah
        ],
        borderColor: '#FFFFFF',
        borderWidth: 3,
        hoverOffset: 10
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            padding: 18,
            boxWidth: 8,
            boxHeight: 8,
            font: {
              family: 'Public Sans',
              size: 12,
              weight: '500'
            },
            color: '#475569'
          }
        },
        tooltip: tooltipConfig
      }
    }
  });

  // GRAFIK 3: BAR HORIZONTAL - STATUS LAPORAN
  new Chart(document.getElementById('chartStatus'), {
    type: 'bar',
    data: {
      labels: dataStatus.labels,
      datasets: [{
        label: 'Jumlah Laporan',
        data: dataStatus.values,
        backgroundColor: '#0F766E',
        borderRadius: 6,
        barThickness: 24
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        },
        tooltip: tooltipConfig
      },
      scales: {
        x: {
          beginAtZero: true,
          ticks: {
            precision: 0,
            color: '#64748B',
            font: {
              family: 'Public Sans',
              size: 11
            }
          },
          grid: {
            color: '#E2E8F0'
          }
        },
        y: {
          grid: {
            display: false
          },
          ticks: {
            color: '#475569',
            font: {
              family: 'Public Sans',
              size: 12
            }
          }
        }
      }
    }
  });

  // GRAFIK 4: BAR HORIZONTAL - WILAYAH
  new Chart(document.getElementById('chartWilayah'), {
    type: 'bar',
    data: {
      labels: dataWilayah.labels,
      datasets: [{
        label: 'Jumlah Laporan',
        data: dataWilayah.values,
        backgroundColor: '#3B82F6',
        borderRadius: 6,
        barThickness: 22
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        },
        tooltip: tooltipConfig
      },
      scales: {
        x: {
          beginAtZero: true,
          ticks: {
            precision: 0,
            color: '#64748B',
            font: {
              family: 'Public Sans',
              size: 11
            }
          },
          grid: {
            color: '#E2E8F0'
          }
        },
        y: {
          grid: {
            display: false
          },
          ticks: {
            color: '#475569',
            font: {
              family: 'Public Sans',
              size: 12
            }
          }
        }
      }
    }
  });

  // GRAFIK 5: LINE CHART - TREN LAPORAN BULANAN
  // new Chart(document.getElementById('chartBulan'), {
  //     type: 'line',

  //     data: {
  //         labels: dataBulan.labels,

  //         datasets: [{
  //             label: 'Jumlah Laporan',
  //             data: dataBulan.values,

  //             borderColor: '#0F766E',
  //             backgroundColor: 'rgba(15, 118, 110, 0.12)',

  //             fill: true,
  //             tension: 0.35,

  //             pointRadius: 4,
  //             pointHoverRadius: 7,
  //             pointBackgroundColor: '#0F766E',
  //             pointBorderColor: '#FFFFFF',
  //             pointBorderWidth: 2
  //         }]
  //     },

  //     options: {
  //         responsive: true,
  //         maintainAspectRatio: false,

  //         plugins: {
  //             legend: {
  //                 display: false
  //             },

  //             tooltip: tooltipConfig
  //         },

  //         scales: {
  //             x: {
  //                 ticks: {
  //                     color: '#64748B',
  //                     font: {
  //                         family: 'Public Sans',
  //                         size: 11
  //                     }
  //                 },

  //                 grid: {
  //                     display: false
  //                 }
  //             },

  //             y: {
  //                 beginAtZero: true,

  //                 ticks: {
  //                     precision: 0,
  //                     color: '#64748B',
  //                     font: {
  //                         family: 'Public Sans',
  //                         size: 11
  //                     }
  //                 },

  //                 grid: {
  //                     color: '#E2E8F0'
  //                 }
  //             }
  //         }
  //     }
  // });
</script>

<?php layout_end();
