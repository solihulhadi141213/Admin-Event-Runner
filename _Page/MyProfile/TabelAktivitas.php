<?php
    // Koneksi dan session
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    if (empty($SessionIdAkses)) {
        echo '<div class="row">';
        echo '  <div class="col-md-12 text-center text-danger">';
        echo '      Sesi Login Sudah Berakhir, Silahkan Login Ulang';
        echo '  </div>';
        echo '</div>';
        exit;
    }

    // Whitelist kolom untuk filter dan pengurutan (mencegah SQL Injection)
    $allowedColumns = ['id_log', 'datetime_log', 'kategori_log', 'deskripsi_log'];
    $allowedShort = ['ASC', 'DESC'];

    $keyword_by = (!empty($_POST['keyword_by']) && in_array($_POST['keyword_by'], $allowedColumns, true))
        ? $_POST['keyword_by']
        : '';
    $keyword = trim((string)($_POST['keyword'] ?? ''));

    $batas = (!empty($_POST['batas']) && (int)$_POST['batas'] > 0) ? (int)$_POST['batas'] : 10;
    $ShortBy = (!empty($_POST['ShortBy']) && in_array(strtoupper($_POST['ShortBy']), $allowedShort, true))
        ? strtoupper($_POST['ShortBy'])
        : 'DESC';
    $OrderBy = (!empty($_POST['OrderBy']) && in_array($_POST['OrderBy'], $allowedColumns, true))
        ? $_POST['OrderBy']
        : 'id_log';

    $page = (!empty($_POST['page']) && (int)$_POST['page'] > 0) ? (int)$_POST['page'] : 1;
    $posisi = ($page - 1) * $batas;

    // Susun kondisi WHERE menggunakan Prepared Statement
    $whereSql = " WHERE id_akses = ?";
    $bindTypes = "s";
    $bindParams = [$SessionIdAkses];

    if ($keyword !== '') {
        $likeKeyword = '%' . $keyword . '%';
        if ($keyword_by === '') {
            $whereSql .= " AND (datetime_log LIKE ? OR kategori_log LIKE ? OR deskripsi_log LIKE ?)";
            $bindTypes .= "sss";
            array_push($bindParams, $likeKeyword, $likeKeyword, $likeKeyword);
        } else {
            $whereSql .= " AND {$keyword_by} LIKE ?";
            $bindTypes .= "s";
            $bindParams[] = $likeKeyword;
        }
    }

    // Hitung total data
    $stmtCount = $Conn->prepare("SELECT COUNT(*) AS total FROM log" . $whereSql);
    $stmtCount->bind_param($bindTypes, ...$bindParams);
    $stmtCount->execute();
    $jml_data = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
    $stmtCount->close();

    // Mengatur Halaman
    $JmlHalaman = ($jml_data > 0) ? (int)ceil($jml_data / $batas) : 1;
    $prev = ($page > 1) ? ($page - 1) : 1;
    $next = ($page < $JmlHalaman) ? ($page + 1) : $page;
?>
<script>
    // Fungsi bantu muat halaman tabel aktivitas dengan loading spinner
    function loadAktivitasPage(targetPage) {
        $.ajax({
            url: "_Page/MyProfile/TabelAktivitas.php",
            method: "POST",
            data: {
                page: targetPage,
                batas: <?php echo json_encode($batas); ?>,
                keyword: <?php echo json_encode($keyword); ?>,
                keyword_by: <?php echo json_encode($keyword_by); ?>,
                OrderBy: <?php echo json_encode($OrderBy); ?>,
                ShortBy: <?php echo json_encode($ShortBy); ?>
            },
            beforeSend: function() {
                $('#MenampilkanTabelAktivitas').html(
                    '<div class="text-center py-4 text-muted">' +
                        '<div class="spinner-border spinner-border-sm text-primary me-2" role="status">' +
                            '<span class="visually-hidden">Loading...</span>' +
                        '</div>' +
                        '<small>Memuat riwayat aktivitas...</small>' +
                    '</div>'
                );
            },
            success: function(data) {
                $('#MenampilkanTabelAktivitas').html(data);
                $('#PageFilterAktivitas').val(targetPage);
            }
        });
    }

    // Ketika klik Next
    $('#NextPageAktivitas').click(function() {
        loadAktivitasPage($('#NextPageAktivitas').val());
    });
    // Ketika klik Previous
    $('#PrevPageAktivitas').click(function() {
        loadAktivitasPage($('#PrevPageAktivitas').val());
    });
</script>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="table-responsive">
            <table class="table table-hover align-items-center mb-0">
                <thead>
                    <tr>
                        <th class="text-center"><b>No</b></th>
                        <th class="text-center"><b>Tanggal</b></th>
                        <th class="text-center"><b>Keterangan</b></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        if ($jml_data === 0) {
                            echo '<tr>';
                            echo '  <td colspan="3" class="text-center text-danger">Tidak Ada Data Log</td>';
                            echo '</tr>';
                        } else {
                            $no = 1 + $posisi;
                            $sqlData = "SELECT id_log, datetime_log, kategori_log, deskripsi_log
                                        FROM log
                                        {$whereSql}
                                        ORDER BY {$OrderBy} {$ShortBy}
                                        LIMIT ?, ?";
                            $stmtData = $Conn->prepare($sqlData);
                            $dataTypes = $bindTypes . "ii";
                            $dataParams = array_merge($bindParams, [$posisi, $batas]);
                            $stmtData->bind_param($dataTypes, ...$dataParams);
                            $stmtData->execute();
                            $resData = $stmtData->get_result();

                            while ($data = $resData->fetch_assoc()) {
                                $datetime_log = $data['datetime_log'] ?? '';
                                $kategori_log = htmlspecialchars($data['kategori_log'] ?? '', ENT_QUOTES, 'UTF-8');
                                $deskripsi_log = htmlspecialchars($data['deskripsi_log'] ?? '', ENT_QUOTES, 'UTF-8');

                                $timestamp = !empty($datetime_log) ? strtotime($datetime_log) : false;
                                $Tanggal = $timestamp ? date('d/m/Y', $timestamp) : '-';
                                $Jam = $timestamp ? date('H:i:s T', $timestamp) : '-';
                    ?>
                                <tr>
                                    <td class="text-center text-xs">
                                        <small><?php echo $no; ?></small>
                                    </td>
                                    <td class="text-left" align="left">
                                        <small class="text-dark"><?php echo $Tanggal; ?></small><br>
                                        <small class="text-muted"><?php echo $Jam; ?></small>
                                    </td>
                                    <td class="text-left" align="left">
                                        <small class="text-dark"><?php echo $kategori_log; ?></small><br>
                                        <small class="text-muted"><?php echo $deskripsi_log; ?></small>
                                    </td>
                                </tr>
                    <?php
                                $no++;
                            }
                            $stmtData->close();
                        }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-12 text-center">
        <div class="btn-group shadow-0" role="group" aria-label="Navigasi Halaman Aktivitas">
            <button class="btn btn-md btn-info" id="PrevPageAktivitas" value="<?php echo $prev; ?>">
                <i class="bi bi-chevron-left"></i>
            </button>
            <button class="btn btn-md btn-outline-info">
                <?php echo "$page/$JmlHalaman"; ?>
            </button>
            <button class="btn btn-md btn-info" id="NextPageAktivitas" value="<?php echo $next; ?>">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</div>
