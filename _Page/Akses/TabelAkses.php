<?php
    // Koneksi dan session
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set("Asia/Jakarta");

    if (empty($SessionIdAkses)) {
        echo '<div class="card">';
        echo '  <div class="card-body text-center">';
        echo '      <small class="text-danger">Sesi akses sudah berakhir, silahkan login ulang!</small>';
        echo '  </div>';
        echo '</div>';
        exit;
    }

    // Whitelist kolom untuk filter dan pengurutan (mencegah SQL Injection)
    $allowedColumns = [
        'id_akses',
        'nama_akses',
        'kontak_akses',
        'email_akses',
        'akses',
        'datetime_daftar',
        'datetime_update'
    ];
    $allowedShort = ['ASC', 'DESC'];

    $keyword_by = (!empty($_POST['keyword_by']) && in_array($_POST['keyword_by'], $allowedColumns, true))
        ? $_POST['keyword_by']
        : '';
    $keyword = trim((string)($_POST['keyword'] ?? ''));

    $batas = (!empty($_POST['batas']) && (int)$_POST['batas'] > 0) ? (int)$_POST['batas'] : 10;
    $ShortBy = (!empty($_POST['ShortBy']) && in_array(strtoupper($_POST['ShortBy']), $allowedShort, true))
        ? strtoupper($_POST['ShortBy'])
        : 'DESC';
    $NextShort = ($ShortBy === 'ASC') ? 'DESC' : 'ASC';

    $OrderBy = (!empty($_POST['OrderBy']) && in_array($_POST['OrderBy'], $allowedColumns, true))
        ? $_POST['OrderBy']
        : 'id_akses';

    $page = (!empty($_POST['page']) && (int)$_POST['page'] > 0) ? (int)$_POST['page'] : 1;
    $posisi = ($page - 1) * $batas;

    // Susun kondisi WHERE secara dinamis dengan Prepared Statement
    $whereSql = '';
    $bindTypes = '';
    $bindParams = [];

    if ($keyword !== '') {
        $likeKeyword = '%' . $keyword . '%';
        if ($keyword_by === '') {
            $whereSql = " WHERE a.nama_akses LIKE ? OR a.kontak_akses LIKE ? OR a.email_akses LIKE ? OR a.akses LIKE ? OR a.datetime_daftar LIKE ? OR a.datetime_update LIKE ?";
            $bindTypes = 'ssssss';
            $bindParams = [$likeKeyword, $likeKeyword, $likeKeyword, $likeKeyword, $likeKeyword, $likeKeyword];
        } else {
            $whereSql = " WHERE a.{$keyword_by} LIKE ?";
            $bindTypes = 's';
            $bindParams = [$likeKeyword];
        }
    }

    // Hitung total data menggunakan Prepared Statement
    $sqlCount = "SELECT COUNT(*) AS total FROM akses a" . $whereSql;
    $stmtCount = $Conn->prepare($sqlCount);
    if ($bindTypes !== '') {
        $stmtCount->bind_param($bindTypes, ...$bindParams);
    }
    $stmtCount->execute();
    $jml_data = (int)($stmtCount->get_result()->fetch_assoc()['total'] ?? 0);
    $stmtCount->close();

    // Mengatur Halaman
    $JmlHalaman = ($jml_data > 0) ? (int)ceil($jml_data / $batas) : 1;
    $prev = ($page > 1) ? ($page - 1) : 1;
    $next = ($page < $JmlHalaman) ? ($page + 1) : $page;
?>
<script>
    // Ketika klik next
    $('#NextPage').click(function() {
        var page = $('#NextPage').val();
        $('#page').val(page);
        filterAndLoadTable();
    });
    // Ketika klik Previous
    $('#PrevPage').click(function() {
        var page = $('#PrevPage').val();
        $('#page').val(page);
        filterAndLoadTable();
    });
</script>
<?php
    if ($jml_data === 0) {
        echo '<div class="card">';
        echo '  <div class="card-body text-center">';
        echo '      <small class="text-danger">Tidak Ada Data Entitias Yang Dapat Ditampilkan</small>';
        echo '  </div>';
        echo '</div>';
    } else {
        $no = 1 + $posisi;

        // Ambil data akses beserta jumlah aktivitas dalam 1 query (menghindari N+1 query)
        $sqlData = "SELECT
                        a.id_akses,
                        a.nama_akses,
                        a.kontak_akses,
                        a.email_akses,
                        a.akses,
                        a.datetime_daftar,
                        a.datetime_update,
                        COALESCE(l.jml_aktivitas, 0) AS jml_aktivitas
                    FROM akses a
                    LEFT JOIN (
                        SELECT id_akses, COUNT(*) AS jml_aktivitas
                        FROM log
                        GROUP BY id_akses
                    ) l ON a.id_akses = l.id_akses
                    {$whereSql}
                    ORDER BY a.{$OrderBy} {$ShortBy}
                    LIMIT ?, ?";

        $stmtData = $Conn->prepare($sqlData);
        $dataTypes = $bindTypes . 'ii';
        $dataParams = array_merge($bindParams, [$posisi, $batas]);
        $stmtData->bind_param($dataTypes, ...$dataParams);
        $stmtData->execute();
        $resData = $stmtData->get_result();

        while ($data = $resData->fetch_assoc()) {
            $id_akses = (int)$data['id_akses'];
            $nama_akses = htmlspecialchars($data['nama_akses'] ?? '', ENT_QUOTES, 'UTF-8');
            $kontak_akses = htmlspecialchars($data['kontak_akses'] ?? '', ENT_QUOTES, 'UTF-8');
            $email_akses = htmlspecialchars($data['email_akses'] ?? '', ENT_QUOTES, 'UTF-8');
            $akses = htmlspecialchars($data['akses'] ?? '', ENT_QUOTES, 'UTF-8');
            $JumlahAktivitas = (int)$data['jml_aktivitas'];

            $DateDaftar = !empty($data['datetime_daftar']) ? date('d/m/Y H:i:s', strtotime($data['datetime_daftar'])) : '-';
            $DateUpdate = !empty($data['datetime_update']) ? date('d/m/Y H:i:s', strtotime($data['datetime_update'])) : '-';
?>
            <div class="card hover-shadow">
                <div class="card-body">
                    <div class="filter">
                        <a class="icon text-secondary" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-three-dots"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                            <li class="dropdown-header text-start">
                                <h6>Option</h6>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalDetailAkses" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-info-circle"></i> Detail
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditAkses" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-pencil"></i> Ubah Info
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditLevelAkses" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-tag"></i> Ubah Level
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalUbahFotoAkses" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-image"></i> Ubah Foto
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalUbahPassword" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-lock"></i> Ubah Password
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalUbahIzinAkses" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-key"></i> Izin Akses
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalLogAkses" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-list-check"></i> Log Aktivitas
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalHapusAkses" data-id="<?php echo $id_akses; ?>">
                                    <i class="bi bi-x"></i> Hapus
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <b>
                                <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalDetailAkses" data-id="<?php echo $id_akses; ?>">
                                    <?php echo "$no. $nama_akses"; ?>
                                </a>
                            </b>
                        </div>
                        <div class="col-md-4">
                            <div class="row">
                                <div class="col col-md-4">
                                    <small class="credit">Dibuat</small>
                                </div>
                                <div class="col col-md-8">
                                    <small class="text-muted"><?php echo $DateDaftar; ?></small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col col-md-4">
                                    <small class="credit">Update</small>
                                </div>
                                <div class="col col-md-8">
                                    <small class="text-muted"><?php echo $DateUpdate; ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="row">
                                <div class="col col-md-4">
                                    <small class="credit">Email</small>
                                </div>
                                <div class="col col-md-8">
                                    <small class="text-muted"><?php echo $email_akses; ?></small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col col-md-4">
                                    <small class="credit">Kontak</small>
                                </div>
                                <div class="col col-md-8">
                                    <small class="text-muted"><?php echo $kontak_akses; ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="row">
                                <div class="col col-md-4">
                                    <small class="credit">Entitias</small>
                                </div>
                                <div class="col col-md-8">
                                    <small class="text-muted"><?php echo $akses; ?></small>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col col-md-4">
                                    <small class="credit">Aktivitas</small>
                                </div>
                                <div class="col col-md-8">
                                    <small class="text-muted"><?php echo $JumlahAktivitas; ?> Record</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
<?php
            $no++;
        }
        $stmtData->close();
    }
?>
<div class="row">
    <div class="col-md-12 text-center">
        <div class="btn-group shadow-0" role="group" aria-label="Navigasi Halaman">
            <button class="btn btn-md btn-grayish" id="PrevPage" value="<?php echo $prev; ?>">
                <i class="bi bi-chevron-left"></i>
            </button>
            <button class="btn btn-md btn-outline-grayish">
                <?php echo "$page of $JmlHalaman"; ?>
            </button>
            <button class="btn btn-md btn-grayish" id="NextPage" value="<?php echo $next; ?>">
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</div>
