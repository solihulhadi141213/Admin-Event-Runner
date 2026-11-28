<?php
// ------------------------------------------------------------
// Image Proxy – sajikan gambar dari folder Marchandise
// Kompatibel PHP 8.5: gunakan new finfo() (OOP) bukan finfo_open/finfo_close
// ------------------------------------------------------------
ob_start();
include '../../_Config/Connection.php';
include '../../_Config/GlobalFunction.php';
include '../../_Config/SettingGeneral.php';
ob_end_clean(); // buang output yang tidak sengaja dari include

if (isset($_GET['foto'])) {
    // ------------------------------------------------
    // 1. Sanitasi nama file untuk mencegah path traversal
    // ------------------------------------------------
    $foto      = basename($_GET['foto']);
    $foto_path = "../../assets/img/Marchandise/{$foto}";

    // ------------------------------------------------
    // 2. Validasi keberadaan dan keterbacaan file
    // ------------------------------------------------
    if (!is_file($foto_path)) {
        header('HTTP/1.1 404 Not Found');
        echo 'File tidak ditemukan';
        exit;
    }
    if (!is_readable($foto_path)) {
        header('HTTP/1.1 403 Forbidden');
        echo 'File tidak dapat dibaca';
        exit;
    }

    // ------------------------------------------------
    // 3. Tentukan MIME type lalu keluarkan gambar
    //    PHP 8.5: gunakan OOP new finfo() – finfo_open/finfo_close deprecated
    // ------------------------------------------------
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($foto_path);

    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: inline; filename="' . $foto . '"');
    if (ob_get_level()) {
        ob_end_clean();
    }
    readfile($foto_path);
    exit;
}
?>
