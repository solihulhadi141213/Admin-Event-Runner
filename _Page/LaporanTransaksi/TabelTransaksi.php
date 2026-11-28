<div class="row">
    <div class="col-md-12">
        <div class="table table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr>
                        <td align="center"><b>No</b></td>
                        <td align="center"><b>Periode</b></td>
                        <td align="center"><b>Pendaftaran</b></td>
                        <td align="center"><b>Penjualan</b></td>
                        <td align="center"><b>Jumlah</b></td>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        include_once '../../_Config/Connection.php';

                        // Whitelist & sanitasi input
                        $allowedPeriode = ['Bulanan', 'Harian'];
                        $periode = (isset($_POST['periode']) && in_array($_POST['periode'], $allowedPeriode, true))
                            ? $_POST['periode']
                            : 'Bulanan';

                        $tahun = isset($_POST['tahun']) ? (int) $_POST['tahun'] : (int) date('Y');
                        $bulan = isset($_POST['bulan']) ? str_pad((int) $_POST['bulan'], 2, '0', STR_PAD_LEFT) : date('m');

                        // Validasi range
                        if ($tahun < 2000 || $tahun > 2100) { $tahun = (int) date('Y'); }
                        if ((int)$bulan < 1 || (int)$bulan > 12) { $bulan = date('m'); }

                        $total_pendaftaran_all = 0;
                        $total_pembelian_all = 0;
                        $total_jumlah_all = 0;
                        $no = 1;

                        if ($periode === "Bulanan") {
                            $bulanIndo = [
                                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                                '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
                                '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
                                '10' => 'Oktober',  '11' => 'November', '12' => 'Desember'
                            ];

                            // Satu query bulk: ambil SUM per bulan per kategori untuk seluruh tahun
                            $stmtBulanan = $Conn->prepare(
                                "SELECT MONTH(datetime) AS bln, kategori, COALESCE(SUM(jumlah), 0) AS total
                                 FROM transaksi
                                 WHERE kategori IN ('Pendaftaran', 'Pembelian')
                                   AND YEAR(datetime) = ?
                                 GROUP BY MONTH(datetime), kategori"
                            );
                            $stmtBulanan->bind_param("i", $tahun);
                            $stmtBulanan->execute();
                            $resultBulanan = $stmtBulanan->get_result();

                            // Mapping hasil ke array [bulan][kategori] = total
                            $dataBulanan = [];
                            while ($row = $resultBulanan->fetch_assoc()) {
                                $bln = str_pad($row['bln'], 2, '0', STR_PAD_LEFT);
                                $dataBulanan[$bln][$row['kategori']] = (float) $row['total'];
                            }
                            $stmtBulanan->close();

                            foreach ($bulanIndo as $key => $namaBulan) {
                                $keyword = $tahun . '-' . $key;
                                $total_pendaftaran = $dataBulanan[$key]['Pendaftaran'] ?? 0;
                                $total_pembelian   = $dataBulanan[$key]['Pembelian'] ?? 0;
                                $jumlah_total      = $total_pendaftaran + $total_pembelian;

                                $total_pendaftaran_format = "Rp " . number_format($total_pendaftaran, 0, ',', '.');
                                $total_pembelian_format   = "Rp " . number_format($total_pembelian, 0, ',', '.');
                                $jumlah_total_format      = "Rp " . number_format($jumlah_total, 0, ',', '.');

                                $safeKeyword  = htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8');
                                $safePeriode  = htmlspecialchars($periode, ENT_QUOTES, 'UTF-8');
                                $safeNamaBulan = htmlspecialchars($namaBulan, ENT_QUOTES, 'UTF-8');

                                echo '<tr>';
                                echo '  <td align="center">' . $no . '</td>';
                                echo '  <td align="left">' . $safeNamaBulan . '</td>';
                                echo '  <td align="right">
                                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalExportLaporan" data-periode="' . $safePeriode . '" data-keyword="' . $safeKeyword . '" data-kategori="Pendaftaran">
                                                ' . $total_pendaftaran_format . '
                                            </a>
                                        </td>';
                                echo '  <td align="right">
                                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalExportLaporan" data-periode="' . $safePeriode . '" data-keyword="' . $safeKeyword . '" data-kategori="Pembelian">
                                                ' . $total_pembelian_format . '
                                            </a>
                                        </td>';
                                echo '  <td align="right">' . $jumlah_total_format . '</td>';
                                echo '</tr>';
                                $no++;
                                $total_pendaftaran_all += $total_pendaftaran;
                                $total_pembelian_all   += $total_pembelian;
                                $total_jumlah_all      += $jumlah_total;
                            }
                        } else {
                            // Harian
                            $jumlahHari = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, $tahun);

                            // Satu query bulk: ambil SUM per hari per kategori untuk bulan tersebut
                            $dateStart = sprintf('%04d-%s-01', $tahun, $bulan);
                            $dateEnd   = sprintf('%04d-%s-%02d', $tahun, $bulan, $jumlahHari);

                            $stmtHarian = $Conn->prepare(
                                "SELECT DAY(datetime) AS hari, kategori, COALESCE(SUM(jumlah), 0) AS total
                                 FROM transaksi
                                 WHERE kategori IN ('Pendaftaran', 'Pembelian')
                                   AND DATE(datetime) BETWEEN ? AND ?
                                 GROUP BY DAY(datetime), kategori"
                            );
                            $stmtHarian->bind_param("ss", $dateStart, $dateEnd);
                            $stmtHarian->execute();
                            $resultHarian = $stmtHarian->get_result();

                            // Mapping hasil ke array [hari][kategori] = total
                            $dataHarian = [];
                            while ($row = $resultHarian->fetch_assoc()) {
                                $dataHarian[(int)$row['hari']][$row['kategori']] = (float) $row['total'];
                            }
                            $stmtHarian->close();

                            for ($tanggal = 1; $tanggal <= $jumlahHari; $tanggal++) {
                                $tanggal_format = sprintf("%02d", $tanggal);
                                $keyword = $tahun . '-' . $bulan . '-' . $tanggal_format;

                                $total_pendaftaran = $dataHarian[$tanggal]['Pendaftaran'] ?? 0;
                                $total_pembelian   = $dataHarian[$tanggal]['Pembelian'] ?? 0;
                                $jumlah_total      = $total_pendaftaran + $total_pembelian;

                                $total_pendaftaran_format = "Rp " . number_format($total_pendaftaran, 0, ',', '.');
                                $total_pembelian_format   = "Rp " . number_format($total_pembelian, 0, ',', '.');
                                $jumlah_total_format      = "Rp " . number_format($jumlah_total, 0, ',', '.');

                                $safeKeyword = htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8');
                                $safePeriode = htmlspecialchars($periode, ENT_QUOTES, 'UTF-8');
                                $safeBulan   = htmlspecialchars($bulan, ENT_QUOTES, 'UTF-8');

                                echo '<tr>';
                                echo '  <td align="center">' . $no . '</td>';
                                echo '  <td align="left">' . $tanggal . '/' . $safeBulan . '/' . $tahun . '</td>';
                                echo '  <td align="right">
                                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalExportLaporan" data-periode="' . $safePeriode . '" data-keyword="' . $safeKeyword . '" data-kategori="Pendaftaran">
                                                ' . $total_pendaftaran_format . '
                                            </a>
                                        </td>';
                                echo '  <td align="right">
                                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalExportLaporan" data-periode="' . $safePeriode . '" data-keyword="' . $safeKeyword . '" data-kategori="Pembelian">
                                                ' . $total_pembelian_format . '
                                            </a>
                                        </td>';
                                echo '  <td align="right">' . $jumlah_total_format . '</td>';
                                echo '</tr>';
                                $no++;
                                $total_pendaftaran_all += $total_pendaftaran;
                                $total_pembelian_all   += $total_pembelian;
                                $total_jumlah_all      += $jumlah_total;
                            }
                        }
                        $total_pendaftaran_all_format = "Rp " . number_format($total_pendaftaran_all, 0, ',', '.');
                        $total_pembelian_all_format   = "Rp " . number_format($total_pembelian_all, 0, ',', '.');
                        $total_jumlah_all_format      = "Rp " . number_format($total_jumlah_all, 0, ',', '.');
                    ?>
                    <tr>
                        <td colspan="2" align="center">
                            <b>TOTAL JUMLAH</b>
                        </td>
                        <td align="right">
                            <b><?php echo $total_pendaftaran_all_format; ?></b>
                        </td>
                        <td align="right">
                            <b><?php echo $total_pembelian_all_format; ?></b>
                        </td>
                        <td align="right">
                            <b><?php echo $total_jumlah_all_format; ?></b>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
