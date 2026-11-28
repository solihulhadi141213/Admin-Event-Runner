<?php
    // Koneksi
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    // Harus Login Terlebih Dulu
    if (empty($SessionIdAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Sesi Login Sudah Berakhir, Silahkan Login Ulang!</small></div></div>';
        exit;
    }

    // Tangkap id_akses
    if (empty($_POST['id_akses'])) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">ID Akses Tidak Boleh Kosong</small></div></div>';
        exit;
    }

    $id_akses = validateAndSanitizeInput($_POST['id_akses']);

    // Menangkap Periode awal dan akhir
    $periode1 = !empty($_POST['periode1']) ? validateAndSanitizeInput($_POST['periode1']) : date('Y-m-01');
    $periode2 = !empty($_POST['periode2']) ? validateAndSanitizeInput($_POST['periode2']) : date('Y-m-d');

    if ($periode1 > $periode2) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Periode Awal Tidak Boleh Lebih Besar Dari Periode Akhir</small></div></div>';
        exit;
    }

    // Ambil rekap aktivitas per kategori dalam 1 query menggunakan Prepared Statement
    $periode2End = $periode2 . ' 23:59:59';
    $stmtLog = $Conn->prepare(
        "SELECT kategori_log, COUNT(*) AS jumlah
         FROM log
         WHERE id_akses = ? AND datetime_log >= ? AND datetime_log <= ?
         GROUP BY kategori_log
         ORDER BY MAX(id_log) DESC"
    );
    $stmtLog->bind_param("sss", $id_akses, $periode1, $periode2End);
    $stmtLog->execute();
    $resLog = $stmtLog->get_result();

    $rekapLog = [];
    $JumlahAktivitas = 0;
    while ($row = $resLog->fetch_assoc()) {
        $rekapLog[] = $row;
        $JumlahAktivitas += (int)$row['jumlah'];
    }
    $stmtLog->close();
?>
<div class="row mb-3">
    <div class="col-md-12">
        <form action="javascript:void(0);" id="ProsesRekapAktivitasAkses">
            <input type="hidden" name="id_akses" id="id_akses_edit" value="<?php echo htmlspecialchars($id_akses, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <input type="date" name="periode1" id="periode1" class="form-control" value="<?php echo htmlspecialchars($periode1, ENT_QUOTES, 'UTF-8'); ?>">
                    <label for="periode1">
                        <small class="text-muted">Periode Awal</small>
                    </label>
                </div>
                <div class="col-md-4 mb-3">
                    <input type="date" name="periode2" id="periode2" class="form-control" value="<?php echo htmlspecialchars($periode2, ENT_QUOTES, 'UTF-8'); ?>">
                    <label for="periode2">
                        <small class="text-muted">Periode Akhir</small>
                    </label>
                </div>
                <div class="col-md-4 mb-3">
                    <button type="submit" class="btn btn-md btn-block btn-primary">
                        <i class="bi bi-search"></i> Tampilkan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="table table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <td align="left"><b>No</b></td>
                        <td align="left"><b>Kategori</b></td>
                        <td align="center"><b>Jumlah</b></td>
                        <td align="center"><b>%</b></td>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        if ($JumlahAktivitas === 0) {
                            echo '<tr>';
                            echo '  <td class="text-center text-danger" colspan="4">Record Aktivitas Tidak Ditemukan</td>';
                            echo '</tr>';
                        } else {
                            $no = 1;
                            $JumlahTotalAktivitas = 0;
                            $JumlahTotalPersentase = 0;
                            foreach ($rekapLog as $data) {
                                $kategori_log = htmlspecialchars($data['kategori_log'] ?? '', ENT_QUOTES, 'UTF-8');
                                $JumlahLog = (int)$data['jumlah'];
                                $persentase = (int)round(($JumlahLog / $JumlahAktivitas) * 100);
                                $JumlahLogFormat = number_format($JumlahLog, 0, ',', '.');
                                $JumlahTotalAktivitas += $JumlahLog;
                                $JumlahTotalPersentase += $persentase;

                                echo '<tr>';
                                echo '  <td class="text-left">' . $no . '</td>';
                                echo '  <td class="text-left">' . $kategori_log . '</td>';
                                echo '  <td class="text-center">' . $JumlahLogFormat . '</td>';
                                echo '  <td class="text-center">' . $persentase . '</td>';
                                echo '</tr>';
                                $no++;
                            }
                            $JumlahTotalAktivitasFormat = number_format($JumlahTotalAktivitas, 0, ',', '.');
                            $JumlahTotalPersentaseFormat = number_format($JumlahTotalPersentase, 0, ',', '.');
                            echo '<tr>';
                            echo '  <td class="text-left"></td>';
                            echo '  <td class="text-left"><b>TOTAL</b></td>';
                            echo '  <td class="text-center"><b>' . $JumlahTotalAktivitasFormat . '</b></td>';
                            echo '  <td class="text-center"><b>' . $JumlahTotalPersentaseFormat . '</b></td>';
                            echo '</tr>';
                        }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    // Proses Filter Rekap Aktivitas Akses
    $('#ProsesRekapAktivitasAkses').submit(function() {
        var form = $('#ProsesRekapAktivitasAkses')[0];
        var data = new FormData(form);
        $.ajax({
            type: 'POST',
            url: '_Page/Akses/FormLogAkses.php',
            data: data,
            cache: false,
            processData: false,
            contentType: false,
            beforeSend: function() {
                $('#FormLogAkses').html(
                    '<div class="text-center py-3 text-muted">' +
                        '<div class="spinner-border spinner-border-sm text-primary me-2" role="status">' +
                            '<span class="visually-hidden">Loading...</span>' +
                        '</div>' +
                        '<small>Memuat rekap aktivitas...</small>' +
                    '</div>'
                );
            },
            success: function(data) {
                $('#FormLogAkses').html(data);
            }
        });
    });
</script>
