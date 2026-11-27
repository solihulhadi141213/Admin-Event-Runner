<?php
// ------------------------------------------------------------
// Image Proxy – serve images from the Marchandise folder
// ------------------------------------------------------------
// Start with a clean output buffer; included config files may echo whitespace.
ob_start();
include '../../_Config/Connection.php';
include '../../_Config/GlobalFunction.php';
include '../../_Config/SettingGeneral.php';
ob_end_clean(); // discard any accidental output from includes

if (isset($_GET['foto'])) {
    // ------------------------------------------------
    // 1. Sanitize filename to prevent path traversal attacks
    // ------------------------------------------------
    $foto = basename($_GET['foto']); // removes any directory components
    $foto_path = "../../assets/img/Marchandise/{$foto}"; // folder name as on disk

    // ------------------------------------------------
    // 2. Validate existence and readability of the file
    // ------------------------------------------------
    if (!file_exists($foto_path)) {
        header('HTTP/1.1 404 Not Found');
        echo 'File not found';
        exit;
    }
    if (!is_readable($foto_path)) {
        header('HTTP/1.1 403 Forbidden');
        echo 'File not readable';
        exit;
    }

    // ------------------------------------------------
    // 3. Determine MIME type and output the image
    // ------------------------------------------------
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $foto_path);
    finfo_close($finfo);

    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: inline; filename="' . $foto . '"');
    // Ensure no buffered output precedes the binary data
    if (ob_get_level()) {
        ob_end_clean();
    }
    readfile($foto_path);
    exit;
}
?>