<?php
include "../../_Config/Connection.php";
include "../../_Config/GlobalFunction.php";
include "../../_Config/SettingGeneral.php";

if (isset($_GET['foto']) && $_GET['foto'] !== '') {
    // Sanitize input to prevent directory traversal
    $foto = basename($_GET['foto']);
    // Build absolute path using __DIR__ for reliability
    $foto_path = __DIR__ . '/../../assets/img/Member/' . $foto;

    if (is_file($foto_path) && is_readable($foto_path)) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($foto_path) ?: 'application/octet-stream';

        // Set header untuk jenis gambar
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: inline; filename="' . $foto . '"');

        // Baca dan kirimkan konten gambar
        readfile($foto_path);
        exit;
    } else {
        http_response_code(404);
        echo "Gambar Tidak Terbaca";
        exit;
    }
}
?>
