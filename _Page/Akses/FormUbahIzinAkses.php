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
        "SELECT nama_akses, kontak_akses, email_akses, akses, datetime_daftar, datetime_update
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
    $stmtFitur = $Conn->prepare("SELECT id_akses_fitur, kode, nama, kategori FROM akses_fitur ORDER BY kategori ASC, nama ASC");
    $stmtFitur->execute();
    $resFitur = $stmtFitur->get_result();
    while ($rowFitur = $resFitur->fetch_assoc()) {
        $fiturPerKategori[$rowFitur['kategori']][] = $rowFitur;
    }
    $stmtFitur->close();
?>
<input type="hidden" name="id_akses" id="id_akses_edit" value="<?php echo htmlspecialchars($id_akses, ENT_QUOTES, 'UTF-8'); ?>">
<div class="accordion accordion-flush" id="AkordionIjinAkses">
    <div class="accordion-item">
        <h2 class="accordion-header" id="flush-headingIjinAkses1">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseIjinAkses1" aria-expanded="false" aria-controls="flush-collapseIjinAkses1">
                A. Detail Akses
            </button>
        </h2>
        <div id="flush-collapseIjinAkses1" class="accordion-collapse collapse" aria-labelledby="flush-headingIjinAkses1" data-bs-parent="#AkordionIjinAkses">
            <div class="accordion-body">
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
    <div class="accordion-item">
        <h2 class="accordion-header" id="flush-headingIjinAkses2">
            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseIjinAkses2" aria-expanded="true" aria-controls="flush-collapseIjinAkses2">
                B. Ijin Akses
            </button>
        </h2>
        <div id="flush-collapseIjinAkses2" class="accordion-collapse collapse show" aria-labelledby="flush-headingIjinAkses2" data-bs-parent="#AkordionIjinAkses">
            <div class="accordion-body">
                <div class="row">
                    <div class="col-md-12">
                        <?php
                            if (empty($fiturPerKategori)) {
                                echo '<small class="text-center text-danger d-block">Belum ada data fitur aplikasi, silahkan tambahkan fitur aplikasi terlebih dulu</small>';
                            } else {
                                echo '<div class="row">';
                                $no_kategori = 1;
                                foreach ($fiturPerKategori as $kategori => $daftarFitur) {
                                    $kategoriSafe = htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8');
                                    echo '<div class="col-md-12 mb-2">';
                                    echo '  <small class="credit">' . $no_kategori . '. ' . $kategoriSafe . '</small>';
                                    echo '  <ul>';
                                    foreach ($daftarFitur as $DataFitur) {
                                        $id_akses_fitur = (int)$DataFitur['id_akses_fitur'];
                                        $NamaFitur = htmlspecialchars($DataFitur['nama'] ?? '', ENT_QUOTES, 'UTF-8');
                                        $kode = $DataFitur['kode'] ?? '';
                                        $checked = isset($izinDimiliki[$kode]) ? 'checked' : '';
                                        echo '<li>';
                                        echo '  <input type="checkbox" ' . $checked . ' name="rules[]" id="IdFiturEdit' . $id_akses_fitur . '" value="' . $id_akses_fitur . '"> ';
                                        echo '  <label for="IdFiturEdit' . $id_akses_fitur . '"><small class="text-muted">' . $NamaFitur . '</small></label>';
                                        echo '</li>';
                                    }
                                    echo '  </ul>';
                                    echo '</div>';
                                    $no_kategori++;
                                }
                                echo '</div>';
                            }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
