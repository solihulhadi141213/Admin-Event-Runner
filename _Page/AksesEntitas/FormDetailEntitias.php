<?php
date_default_timezone_set('Asia/Jakarta');
include "../../_Config/Connection.php";
include "../../_Config/GlobalFunction.php";
include "../../_Config/Session.php";

if (empty($SessionIdAkses)) {
    echo '<div class="alert alert-warning" role="alert"><small class="text-muted">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small></div>';
    exit;
}

if (empty($_POST['uuid_akses_entitas'])) {
    echo '<small class="text-muted">ID Entitas Tidak Boleh Kosong!</small>';
    exit;
}

$uuidInput = validateAndSanitizeInput($_POST['uuid_akses_entitas']);
$stmtEntitas = $Conn->prepare("SELECT uuid_akses_entitas, akses, keterangan FROM akses_entitas WHERE uuid_akses_entitas = ? LIMIT 1");
$stmtEntitas->bind_param("s", $uuidInput);
$stmtEntitas->execute();
$entitas = $stmtEntitas->get_result()->fetch_assoc();
$stmtEntitas->close();

if (!$entitas) {
    echo '<small class="text-muted">ID Entitas Tidak Valid, Atau Tidak Ditemukan Pada Database!</small>';
    exit;
}

$uuidEntitas = (string) $entitas['uuid_akses_entitas'];
$namaAksesSafe = htmlspecialchars((string) $entitas['akses'], ENT_QUOTES, 'UTF-8');
$keteranganSafe = htmlspecialchars((string) $entitas['keterangan'], ENT_QUOTES, 'UTF-8');
?>
<div class="accordion accordion-flush" id="accordionFlushExampleEntitas">
    <div class="accordion-item">
        <h2 class="accordion-header" id="flush-headingDetail">
            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseDetail" aria-expanded="true" aria-controls="flush-collapseDetail">
                Detail Entitas
            </button>
        </h2>
        <div id="flush-collapseDetail" class="accordion-collapse collapse show" aria-labelledby="flush-headingDetail" data-bs-parent="#accordionFlushExampleEntitas">
            <div class="accordion-body">
                <div class="row mb-2">
                    <div class="col-md-4"><small class="fw-semibold">Nama Entitas</small></div>
                    <div class="col-md-8"><small class="text-muted"><?= $namaAksesSafe; ?></small></div>
                </div>
                <div class="row">
                    <div class="col-md-4"><small class="fw-semibold">Keterangan</small></div>
                    <div class="col-md-8"><small class="text-muted"><?= $keteranganSafe; ?></small></div>
                </div>
            </div>
        </div>
    </div>
    <?php
    $stmtKategori = $Conn->prepare("SELECT DISTINCT kategori FROM akses_fitur WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
    $stmtKategori->execute();
    $resKategori = $stmtKategori->get_result();

    $stmtFitur = $Conn->prepare("SELECT id_akses_fitur, nama FROM akses_fitur WHERE kategori = ? ORDER BY nama ASC");
    $stmtCekIjin = $Conn->prepare("SELECT 1 FROM akses_referensi WHERE uuid_akses_entitas = ? AND id_akses_fitur = ? LIMIT 1");

    $no = 1;
    while ($rowKat = $resKategori->fetch_assoc()) {
        $kategoriRaw = (string) $rowKat['kategori'];
        $kategoriSafe = htmlspecialchars($kategoriRaw, ENT_QUOTES, 'UTF-8');
    ?>
        <div class="accordion-item">
            <h2 class="accordion-header" id="flush-headingKat<?= $no; ?>">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseKat<?= $no; ?>" aria-expanded="false" aria-controls="flush-collapseKat<?= $no; ?>">
                    <small class="fw-semibold"><?= $no . '. ' . $kategoriSafe; ?></small>
                </button>
            </h2>
            <div id="flush-collapseKat<?= $no; ?>" class="accordion-collapse collapse" aria-labelledby="flush-headingKat<?= $no; ?>" data-bs-parent="#accordionFlushExampleEntitas">
                <div class="accordion-body">
                    <ul class="list-unstyled mb-0">
                        <?php
                        $stmtFitur->bind_param("s", $kategoriRaw);
                        $stmtFitur->execute();
                        $resFitur = $stmtFitur->get_result();

                        while ($rowFitur = $resFitur->fetch_assoc()) {
                            $idFitur = (int) $rowFitur['id_akses_fitur'];
                            $namaFiturSafe = htmlspecialchars((string) $rowFitur['nama'], ENT_QUOTES, 'UTF-8');

                            $stmtCekIjin->bind_param("si", $uuidEntitas, $idFitur);
                            $stmtCekIjin->execute();
                            $punyaAkses = $stmtCekIjin->get_result()->num_rows > 0;
                        ?>
                            <li class="mb-1">
                                <small class="text-muted">
                                    <?= $namaFiturSafe; ?>
                                    <?= $punyaAkses ? '<i class="bi bi-check text-success"></i>' : '<i class="bi bi-x text-danger"></i>'; ?>
                                </small>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php
        $no++;
    }
    $stmtCekIjin->close();
    $stmtFitur->close();
    $stmtKategori->close();
    ?>
</div>