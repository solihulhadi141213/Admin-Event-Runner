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

    // Ambil data akses dalam 1 query menggunakan Prepared Statement
    $stmt = $Conn->prepare(
        "SELECT nama_akses, kontak_akses, email_akses, image_akses, akses, datetime_daftar, datetime_update
         FROM akses WHERE id_akses = ? LIMIT 1"
    );
    $stmt->bind_param("s", $id_akses);
    $stmt->execute();
    $dataAkses = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (empty($dataAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Data Akses Tidak Ditemukan</small></div></div>';
        exit;
    }

    $nama_akses = htmlspecialchars($dataAkses['nama_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $kontak_akses = htmlspecialchars($dataAkses['kontak_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $email_akses = htmlspecialchars($dataAkses['email_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $akses = htmlspecialchars($dataAkses['akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $image_akses_raw = !empty($dataAkses['image_akses']) ? basename($dataAkses['image_akses']) : 'No-Image.png';
    $image_akses = htmlspecialchars($image_akses_raw, ENT_QUOTES, 'UTF-8');

    $DateDaftar = !empty($dataAkses['datetime_daftar']) ? date('d/m/Y H:i:s T', strtotime($dataAkses['datetime_daftar'])) : '-';
    $DateUpdate = !empty($dataAkses['datetime_update']) ? date('d/m/Y H:i:s T', strtotime($dataAkses['datetime_update'])) : '-';

    // Ambil semua izin yang dimiliki user dalam 1 query
    $izinDimiliki = [];
    $stmtIzin = $Conn->prepare("SELECT kode FROM akses_ijin WHERE id_akses = ?");
    $stmtIzin->bind_param("s", $id_akses);
    $stmtIzin->execute();
    $resIzin = $stmtIzin->get_result();
    while ($rowIzin = $resIzin->fetch_assoc()) {
        $izinDimiliki[$rowIzin['kode']] = true;
    }
    $stmtIzin->close();

    // Ambil semua fitur aplikasi dalam 1 query dan kelompokkan per kategori
    $fiturPerKategori = [];
    $stmtFitur = $Conn->prepare("SELECT kategori, kode, nama FROM akses_fitur ORDER BY kategori ASC, nama ASC");
    $stmtFitur->execute();
    $resFitur = $stmtFitur->get_result();
    while ($rowFitur = $resFitur->fetch_assoc()) {
        $fiturPerKategori[$rowFitur['kategori']][] = $rowFitur;
    }
    $stmtFitur->close();
?>
<div class="accordion accordion-flush" id="accordionFlushExample">
    <div class="accordion-item">
        <h2 class="accordion-header" id="flush-headingOne">
            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseOne" aria-expanded="true" aria-controls="flush-collapseOne">
                A. Identitas Pengguna
            </button>
        </h2>
        <div id="flush-collapseOne" class="accordion-collapse collapse show" aria-labelledby="flush-headingOne" data-bs-parent="#accordionFlushExample">
            <div class="accordion-body">
                <div class="row mb-3 mt-3">
                    <div class="col-md-12 mb-4">
                        <div class="row mb-3">
                            <div class="col col-md-4"><small>Nama Lengkap</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?php echo $nama_akses; ?></small></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col col-md-4"><small>Kontak</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?php echo $kontak_akses; ?></small></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col col-md-4"><small>Email</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?php echo $email_akses; ?></small></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col col-md-4"><small>Akses</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?php echo $akses; ?></small></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col col-md-4"><small>Datetime Create</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?php echo $DateDaftar; ?></small></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col col-md-4"><small>Update Time</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?php echo $DateUpdate; ?></small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="accordion-item">
        <h2 class="accordion-header" id="flush-headingTwo">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseTwo" aria-expanded="false" aria-controls="flush-collapseTwo">
                B. Foto Profil
            </button>
        </h2>
        <div id="flush-collapseTwo" class="accordion-collapse collapse" aria-labelledby="flush-headingTwo" data-bs-parent="#accordionFlushExample">
            <div class="accordion-body">
                <div class="row mb-3 mt-3">
                    <div class="col-md-12 text-center mb-2">
                        <img src="assets/img/User/<?php echo $image_akses; ?>" alt="Foto Profil" width="50%" class="rounded-circle">
                    </div>
                    <div class="col-md-12 text-center">
                        <small class="text-muted"><?php echo $image_akses; ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="accordion-item">
        <h2 class="accordion-header" id="flush-headingThree">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseThree" aria-expanded="false" aria-controls="flush-collapseThree">
                C. Ijin Akses Fitur
            </button>
        </h2>
        <div id="flush-collapseThree" class="accordion-collapse collapse" aria-labelledby="flush-headingThree" data-bs-parent="#accordionFlushExample">
            <div class="accordion-body">
                <div class="row mb-3 mt-3">
                    <?php
                        $no = 1;
                        foreach ($fiturPerKategori as $KategoriList => $daftarFitur) {
                            $kategoriSafe = htmlspecialchars($KategoriList, ENT_QUOTES, 'UTF-8');
                            echo '<div class="col-md-12">';
                            echo '  <small class="credit">' . $no . '. ' . $kategoriSafe . '</small><br>';
                            echo '  <ul>';
                            foreach ($daftarFitur as $DataFitur) {
                                $NamaFitur = htmlspecialchars($DataFitur['nama'] ?? '', ENT_QUOTES, 'UTF-8');
                                $KodeFitur = $DataFitur['kode'] ?? '';
                                $icon = isset($izinDimiliki[$KodeFitur])
                                    ? '<i class="bi bi-check text-success"></i>'
                                    : '<i class="bi bi-x text-danger"></i>';
                                echo '<li><small class="text-muted">' . $NamaFitur . ' ' . $icon . '</small></li>';
                            }
                            echo '  </ul>';
                            echo '</div>';
                            $no++;
                        }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>
