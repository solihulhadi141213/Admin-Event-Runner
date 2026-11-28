<?php
include "../../_Config/Connection.php";
include "../../_Config/GlobalFunction.php";
include "../../_Config/SettingGeneral.php";

if (isset($_GET['galeri']) && $_GET['galeri'] !== '') {
    // Sanitize input to prevent directory traversal
    $galeri = basename($_GET['galeri']);
    // Build absolute path using __DIR__ for reliability
    $galeri_path = __DIR__ . '/../../assets/img/Galeri/' . $galeri;

    if (is_file($galeri_path) && is_readable($galeri_path)) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($galeri_path) ?: 'application/octet-stream';

        // Set header untuk jenis gambar
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: inline; filename="' . $galeri . '"');

        // Baca dan kirimkan konten gambar
        readfile($galeri_path);
        exit;
    } else {
        http_response_code(404);
        echo "Gambar Tidak Terbaca";
        exit;
    }
}
?>
