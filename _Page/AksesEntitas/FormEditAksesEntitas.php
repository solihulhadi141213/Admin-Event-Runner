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
$namaAkses = (string) $entitas['akses'];
$keterangan = (string) $entitas['keterangan'];

$uuidSafe = htmlspecialchars($uuidEntitas, ENT_QUOTES, 'UTF-8');
$namaAksesSafe = htmlspecialchars($namaAkses, ENT_QUOTES, 'UTF-8');
$keteranganSafe = htmlspecialchars($keterangan, ENT_QUOTES, 'UTF-8');
?>
<input type="hidden" name="uuid_akses_entitas" value="<?= $uuidSafe; ?>">

<div class="row mb-3">
    <div class="col-md-3">
        <label for="akses_edit">Nama Entitas</label>
    </div>
    <div class="col-md-9">
        <div class="input-group">
            <span class="input-group-text">
                <small><code class="text-dark" id="akses_length_edit"><?= mb_strlen($namaAkses); ?>/20</code></small>
            </span>
            <input type="text" class="form-control" name="akses" id="akses_edit" value="<?= $namaAksesSafe; ?>">
        </div>
        <small><code class="text-secondary">Nama level akses, unit kerja atau bisa diisi dengan nama jabatan.</code></small>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-3">
        <label for="keterangan_edit">Keterangan</label>
    </div>
    <div class="col-md-9">
        <div class="input-group">
            <span class="input-group-text">
                <small><code class="text-dark" id="keterangan_length_edit"><?= mb_strlen($keterangan); ?>/200</code></small>
            </span>
            <input type="text" class="form-control" name="keterangan" id="keterangan_edit" value="<?= $keteranganSafe; ?>">
        </div>
        <small><code class="text-secondary">Gambaran umum tugas dan fungsi entitas tersebut.</code></small>
    </div>
</div>

<div class="row">
    <div class="col-md-12 mb-2">
        <label class="form-label mb-0">Ijin Akses</label>
    </div>
    <div class="col-md-12">
        <?php
        $stmtKategori = $Conn->prepare("SELECT DISTINCT kategori FROM akses_fitur WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
        $stmtKategori->execute();
        $resKategori = $stmtKategori->get_result();

        if ($resKategori->num_rows === 0) {
            echo '<div class="text-center text-danger"><small class="text-muted">Belum Ada Data Fitur Akses Yang Dibuat</small></div>';
        } else {
            echo '<div class="accordion" id="accordionEditEntitas">';
            $stmtFitur = $Conn->prepare("SELECT id_akses_fitur, nama, keterangan FROM akses_fitur WHERE kategori = ? ORDER BY nama ASC");
            $stmtCekIjin = $Conn->prepare("SELECT 1 FROM akses_referensi WHERE uuid_akses_entitas = ? AND id_akses_fitur = ? LIMIT 1");

            $noKat = 1;
            while ($rowKat = $resKategori->fetch_assoc()) {
                $kategoriRaw = (string) $rowKat['kategori'];
                $kategoriSafe = htmlspecialchars($kategoriRaw, ENT_QUOTES, 'UTF-8');

                $stmtFitur->bind_param("s", $kategoriRaw);
                $stmtFitur->execute();
                $resFitur = $stmtFitur->get_result();

                $fiturItems = [];
                $checkedCount = 0;
                while ($rowFitur = $resFitur->fetch_assoc()) {
                    $idFitur = (int) $rowFitur['id_akses_fitur'];
                    $stmtCekIjin->bind_param("si", $uuidEntitas, $idFitur);
                    $stmtCekIjin->execute();
                    $isChecked = $stmtCekIjin->get_result()->num_rows > 0;
                    if ($isChecked) {
                        $checkedCount++;
                    }
                    $fiturItems[] = [
                        'id' => $idFitur,
                        'nama' => (string) $rowFitur['nama'],
                        'keterangan' => (string) $rowFitur['keterangan'],
                        'checked' => $isChecked,
                    ];
                }
                $allChecked = count($fiturItems) > 0 && $checkedCount === count($fiturItems);
        ?>
                <div class="accordion-item">
                    <h2 class="accordion-header" id="heading_edit<?= $noKat; ?>">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_edit<?= $noKat; ?>" aria-expanded="false" aria-controls="collapse_edit<?= $noKat; ?>">
                            <small class="fw-semibold"><?= $noKat . '. ' . $kategoriSafe; ?></small>
                        </button>
                    </h2>
                    <div id="collapse_edit<?= $noKat; ?>" class="accordion-collapse collapse" aria-labelledby="heading_edit<?= $noKat; ?>" data-bs-parent="#accordionEditEntitas">
                        <div class="accordion-body">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input KelasKategori" id="IdKategoriEdit<?= $noKat; ?>" value="<?= $noKat; ?>" <?= $allChecked ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="IdKategoriEdit<?= $noKat; ?>"><small class="fw-semibold">Pilih Semua</small></label>
                            </div>
                            <ul class="list-unstyled ms-3 mb-0">
                                <?php foreach ($fiturItems as $item):
                                    $namaFiturSafe = htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8');
                                    $ketFiturSafe = htmlspecialchars($item['keterangan'], ENT_QUOTES, 'UTF-8');
                                    $idFitur = $item['id'];
                                ?>
                                    <li class="mb-1">
                                        <div class="form-check">
                                            <input type="checkbox" name="rules[]" class="form-check-input ListFitur" kategori="<?= $noKat; ?>" id="IdFiturEdit<?= $idFitur; ?>" value="<?= $idFitur; ?>" <?= $item['checked'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="IdFiturEdit<?= $idFitur; ?>" title="<?= $ketFiturSafe; ?>">
                                                <small class="text-muted"><?= $namaFiturSafe; ?></small>
                                            </label>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
        <?php
                $noKat++;
            }
            $stmtCekIjin->close();
            $stmtFitur->close();
            echo '</div>';
        }
        $stmtKategori->close();
        ?>
    </div>
</div>

<script>
(function () {
    var maxAksesEdit = 20;
    var maxKetEdit = 200;

    function syncEditCounters() {
        $('#akses_length_edit').text(($('#akses_edit').val() || '').length + '/' + maxAksesEdit);
        $('#keterangan_length_edit').text(($('#keterangan_edit').val() || '').length + '/' + maxKetEdit);
    }

    syncEditCounters();

    $('#akses_edit').off('input.editCounter').on('input.editCounter', function () {
        var val = $(this).val();
        if (val.length > maxAksesEdit) {
            $(this).val(val.substring(0, maxAksesEdit));
        }
        syncEditCounters();
    });

    $('#keterangan_edit').off('input.editCounter').on('input.editCounter', function () {
        var val = $(this).val();
        if (val.length > maxKetEdit) {
            $(this).val(val.substring(0, maxKetEdit));
        }
        syncEditCounters();
    });
})();
</script>