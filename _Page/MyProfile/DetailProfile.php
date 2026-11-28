<?php
    date_default_timezone_set('Asia/Jakarta');

    // Ambil Detail Akses dalam 1 query menggunakan Prepared Statement
    $stmtProfil = $Conn->prepare(
        "SELECT nama_akses, kontak_akses, email_akses, image_akses, akses, datetime_daftar, datetime_update
         FROM akses WHERE id_akses = ? LIMIT 1"
    );
    $stmtProfil->bind_param("s", $SessionIdAkses);
    $stmtProfil->execute();
    $dataProfil = $stmtProfil->get_result()->fetch_assoc();
    $stmtProfil->close();

    $nama = htmlspecialchars($dataProfil['nama_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $kontak = htmlspecialchars($dataProfil['kontak_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars($dataProfil['email_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $akses = htmlspecialchars($dataProfil['akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $datetime_update = $dataProfil['datetime_update'] ?? '';
    $UpdateTime = !empty($datetime_update) ? date('d/m/Y H:i T', strtotime($datetime_update)) : '-';

    // Ambil seluruh izin akses user dalam 1 query
    $izinDimiliki = [];
    $stmtIzin = $Conn->prepare("SELECT kode FROM akses_ijin WHERE id_akses = ?");
    $stmtIzin->bind_param("s", $SessionIdAkses);
    $stmtIzin->execute();
    $resIzin = $stmtIzin->get_result();
    while ($rowIzin = $resIzin->fetch_assoc()) {
        $izinDimiliki[$rowIzin['kode']] = true;
    }
    $stmtIzin->close();

    // Ambil seluruh fitur aplikasi dalam 1 query dan kelompokkan per kategori
    $fiturPerKategori = [];
    $stmtFitur = $Conn->prepare("SELECT kategori, kode, nama FROM akses_fitur ORDER BY kategori ASC, nama ASC");
    $stmtFitur->execute();
    $resFitur = $stmtFitur->get_result();
    while ($rowFitur = $resFitur->fetch_assoc()) {
        $fiturPerKategori[$rowFitur['kategori']][] = $rowFitur;
    }
    $stmtFitur->close();
?>
<!-- Informasi Halaman -->
<div class="row mb-3">
    <div class="col-md-12">
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <small class="modal-text">
                Berikut ini adalah halaman profil pengguna. Hanya anda yang bisa melihat informasi pada halaman ini.<br>
                Anda bisa mengelola informasi profil, mengubah foto dan password anda sendiri.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </small>
        </div>
    </div>
</div>

<!-- Konten Utama Profil -->
<div class="row">
    <!-- Kartu Informasi Pengguna -->
    <div class="col-md-4 mb-3">
        <div class="card">
            <div class="card-header text-center">
                <b class="card-title">
                    <i class="bi bi-info-circle"></i> Informasi Pengguna
                </b>
            </div>
            <div class="card-body">
                <div class="row mb-3 border-1 border-bottom">
                    <div class="col-md-12 mb-3 text-center">
                        <img src="assets/img/User/<?php echo htmlspecialchars($SessionGambar, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto Profil" width="180px" height="180px" class="rounded-circle">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col col-md-6">Nama</div>
                    <div class="col col-md-6">
                        <small class="text-muted"><?php echo $nama; ?></small>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col col-md-6">Email</div>
                    <div class="col col-md-6">
                        <small class="text-muted"><?php echo $email; ?></small>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col col-md-6">Kontak</div>
                    <div class="col col-md-6">
                        <small class="text-muted"><?php echo $kontak; ?></small>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col col-md-6">Akses</div>
                    <div class="col col-md-6">
                        <small class="text-muted"><?php echo $akses; ?></small>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col col-md-6 mb-3">Last Update</div>
                    <div class="col col-md-6 mb-3">
                        <small class="text-muted"><?php echo $UpdateTime; ?></small>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col col-md-12">
                        <div class="list-group">
                            <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="modal" data-bs-target="#ModalUbahFotoProfil">
                                <i class="bi bi-image"></i> Ubah Foto
                            </button>
                            <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="modal" data-bs-target="#ModalUbahInformasiProfil">
                                <i class="bi bi-person-circle"></i> Ubah Profil
                            </button>
                            <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="modal" data-bs-target="#ModalUbahPassword">
                                <i class="bi bi-key"></i> Ubah Password
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kartu Tab Rules & Aktivitas -->
    <div class="col-md-8 mb-3">
        <div class="card">
            <div class="card-body pt-3">
                <ul class="nav nav-tabs nav-tabs-bordered border-1 border-bottom" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profile-overview" aria-selected="true" role="tab">
                            Rules
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#profile-edit" aria-selected="false" role="tab" tabindex="-1">
                            Aktivitas
                        </button>
                    </li>
                </ul>
                <div class="tab-content pt-2">
                    <!-- Tab Rules / Izin Akses -->
                    <div class="tab-pane fade profile-overview active show" id="profile-overview" role="tabpanel">
                        <div class="row mt-3">
                            <?php
                                $NoKategori = 1;
                                foreach ($fiturPerKategori as $kategori => $daftarFitur) {
                                    $kategoriSafe = htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8');
                                    echo '<div class="col-md-4">';
                                    echo '  <b>' . $NoKategori . '. ' . $kategoriSafe . '</b>';
                                    echo '  <ul>';
                                    foreach ($daftarFitur as $DataFitur) {
                                        $KodeFitur = $DataFitur['kode'] ?? '';
                                        $NamaFitur = htmlspecialchars($DataFitur['nama'] ?? '', ENT_QUOTES, 'UTF-8');
                                        if (isset($izinDimiliki[$KodeFitur])) {
                                            echo '<li><small>' . $NamaFitur . '</small> <span class="text-success"><i class="bi bi-check"></i></span></li>';
                                        } else {
                                            echo '<li><small class="text-muted">' . $NamaFitur . '</small></li>';
                                        }
                                    }
                                    echo '  </ul>';
                                    echo '</div>';
                                    $NoKategori++;
                                }
                            ?>
                        </div>
                    </div>

                    <!-- Tab Aktivitas -->
                    <div class="tab-pane fade profile-edit pt-3" id="profile-edit" role="tabpanel">
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                    Berikut ini adalah halaman yang menampilkan data aktivitas penggunaan aplikasi.<br>
                                    Anda bisa mengirimkan laporan ketika anda menemukan aktivitas mencurigakan.
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-9"></div>
                            <div class="col-md-3">
                                <a class="btn btn-md btn-outline-dark btn-rounded w-100" href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalFilterAktivitas">
                                    <i class="bi bi-filter"></i> Filter
                                </a>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12" id="MenampilkanTabelAktivitas">
                                <div class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <small>Memuat riwayat aktivitas...</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
