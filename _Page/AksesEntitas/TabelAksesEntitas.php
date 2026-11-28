<?php
date_default_timezone_set("Asia/Jakarta");
include "../../_Config/Connection.php";
include "../../_Config/GlobalFunction.php";
include "../../_Config/Session.php";

if (empty($SessionIdAkses)) {
    echo '<div class="card">';
    echo '  <div class="card-body text-center">';
    echo '      <code class="text-danger">Sesi akses sudah berakhir, silahkan login ulang!</code>';
    echo '  </div>';
    echo '</div>';
    exit;
}

// Mendukung KeywordBy (dari modal) maupun keyword_by
$rawKeywordBy = $_POST['KeywordBy'] ?? ($_POST['keyword_by'] ?? '');
$keyword = trim((string) ($_POST['keyword'] ?? ''));
$batas = max(1, (int) ($_POST['batas'] ?? 10));
$page = max(1, (int) ($_POST['page'] ?? 1));
$posisi = ($page - 1) * $batas;

$allowedColumns = ['akses', 'keterangan'];
$keywordBy = in_array($rawKeywordBy, $allowedColumns, true) ? $rawKeywordBy : '';

$orderByInput = $_POST['OrderBy'] ?? 'akses';
$orderBy = in_array($orderByInput, $allowedColumns, true) ? $orderByInput : 'akses';

$shortByInput = strtoupper((string) ($_POST['ShortBy'] ?? 'DESC'));
$shortBy = in_array($shortByInput, ['ASC', 'DESC'], true) ? $shortByInput : 'DESC';

$likeKeyword = '%' . $keyword . '%';

// Hitung total data
if ($keyword === '') {
    $stmtJml = $Conn->prepare("SELECT COUNT(*) AS total FROM akses_entitas");
    $stmtJml->execute();
} elseif ($keywordBy !== '') {
    $stmtJml = $Conn->prepare("SELECT COUNT(*) AS total FROM akses_entitas WHERE `$keywordBy` LIKE ?");
    $stmtJml->bind_param("s", $likeKeyword);
    $stmtJml->execute();
} else {
    $stmtJml = $Conn->prepare("SELECT COUNT(*) AS total FROM akses_entitas WHERE akses LIKE ? OR keterangan LIKE ?");
    $stmtJml->bind_param("ss", $likeKeyword, $likeKeyword);
    $stmtJml->execute();
}
$resJml = $stmtJml->get_result();
$rowJml = $resJml->fetch_assoc();
$jmlData = (int) ($rowJml['total'] ?? 0);
$stmtJml->close();

$jmlHalaman = max(1, (int) ceil($jmlData / $batas));
if ($page > $jmlHalaman) {
    $page = $jmlHalaman;
    $posisi = ($page - 1) * $batas;
}
$prev = max(1, $page - 1);
$next = min($jmlHalaman, $page + 1);

if ($jmlData === 0) {
    echo '<div class="card">';
    echo '  <div class="card-body text-center">';
    echo '      <small class="text-muted">Tidak Ada Data Entitas Yang Dapat Ditampilkan</small>';
    echo '  </div>';
    echo '</div>';
} else {
    if ($keyword === '') {
        $stmtList = $Conn->prepare("SELECT uuid_akses_entitas, akses, keterangan FROM akses_entitas ORDER BY `$orderBy` $shortBy LIMIT ?, ?");
        $stmtList->bind_param("ii", $posisi, $batas);
    } elseif ($keywordBy !== '') {
        $stmtList = $Conn->prepare("SELECT uuid_akses_entitas, akses, keterangan FROM akses_entitas WHERE `$keywordBy` LIKE ? ORDER BY `$orderBy` $shortBy LIMIT ?, ?");
        $stmtList->bind_param("sii", $likeKeyword, $posisi, $batas);
    } else {
        $stmtList = $Conn->prepare("SELECT uuid_akses_entitas, akses, keterangan FROM akses_entitas WHERE akses LIKE ? OR keterangan LIKE ? ORDER BY `$orderBy` $shortBy LIMIT ?, ?");
        $stmtList->bind_param("ssii", $likeKeyword, $likeKeyword, $posisi, $batas);
    }
    $stmtList->execute();
    $resList = $stmtList->get_result();

    $stmtCountUser = $Conn->prepare("SELECT COUNT(*) AS jml FROM akses WHERE akses = ?");
    $stmtCountRole = $Conn->prepare("SELECT COUNT(*) AS jml FROM akses_referensi WHERE uuid_akses_entitas = ?");

    $no = 1 + $posisi;
    while ($data = $resList->fetch_assoc()) {
        $uuid = (string) $data['uuid_akses_entitas'];
        $akses = (string) $data['akses'];
        $keterangan = (string) $data['keterangan'];

        $uuidShort = mb_strlen($uuid) > 15 ? mb_substr($uuid, 0, 15) . '...' : $uuid;
        $keteranganShort = mb_strlen($keterangan) > 30 ? mb_substr($keterangan, 0, 30) . '...' : $keterangan;

        $stmtCountUser->bind_param("s", $akses);
        $stmtCountUser->execute();
        $jumlahPengguna = (int) ($stmtCountUser->get_result()->fetch_assoc()['jml'] ?? 0);

        $stmtCountRole->bind_param("s", $uuid);
        $stmtCountRole->execute();
        $jumlahRole = (int) ($stmtCountRole->get_result()->fetch_assoc()['jml'] ?? 0);

        $uuidSafe = htmlspecialchars($uuid, ENT_QUOTES, 'UTF-8');
        $aksesSafe = htmlspecialchars($akses, ENT_QUOTES, 'UTF-8');
        $uuidShortSafe = htmlspecialchars($uuidShort, ENT_QUOTES, 'UTF-8');
        $keteranganShortSafe = htmlspecialchars($keteranganShort, ENT_QUOTES, 'UTF-8');
?>
        <div class="card hover-shadow mb-2">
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
                            <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalDetailEntitas" data-id="<?= $uuidSafe; ?>">
                                <i class="bi bi-info-circle"></i> Detail
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditAksesEntitas" data-id="<?= $uuidSafe; ?>">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalHapusAksesEntitas" data-id="<?= $uuidSafe; ?>">
                                <i class="bi bi-x"></i> Hapus
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <b>
                            <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalDetailEntitas" data-id="<?= $uuidSafe; ?>">
                                <?= $no . '. ' . $aksesSafe; ?>
                            </a>
                        </b>
                    </div>
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col col-md-4"><small>UUID</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?= $uuidShortSafe; ?></small></div>
                        </div>
                        <div class="row">
                            <div class="col col-md-4"><small>Keterangan</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?= $keteranganShortSafe; ?></small></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="row">
                            <div class="col col-md-4"><small>Pengguna</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?= $jumlahPengguna; ?> Orang</small></div>
                        </div>
                        <div class="row">
                            <div class="col col-md-4"><small>Ijin/Fitur</small></div>
                            <div class="col col-md-8"><small class="text-muted"><?= $jumlahRole; ?> Record</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php
        $no++;
    }
    $stmtCountUser->close();
    $stmtCountRole->close();
    $stmtList->close();
}
?>
<div class="row mt-3">
    <div class="col-md-12 text-center">
        <div class="btn-group shadow-0" role="group" aria-label="Pagination">
            <button type="button" class="btn btn-md btn-grayish" id="PrevPage" value="<?= $prev; ?>" <?= $page <= 1 ? 'disabled' : ''; ?>>
                <i class="bi bi-chevron-left"></i>
            </button>
            <button type="button" class="btn btn-md btn-outline-grayish" disabled>
                <?= $page . ' of ' . $jmlHalaman; ?>
            </button>
            <button type="button" class="btn btn-md btn-grayish" id="NextPage" value="<?= $next; ?>" <?= $page >= $jmlHalaman ? 'disabled' : ''; ?>>
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>
</div>