<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    if (!empty($_GET['thumbnail'])) {
        $thumbnail = basename($_GET['thumbnail']);
        $thumbnail_path = "../../assets/img/Vidio/" . $thumbnail;
        if (is_file($thumbnail_path) && is_readable($thumbnail_path)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($thumbnail_path) ?: 'application/octet-stream';
            // Set header untuk jenis gambar
            header('Content-Type: ' . $mimeType);
            header('Content-Disposition: inline; filename="' . $thumbnail . '"');

            // Baca dan kirimkan konten gambar
            readfile($thumbnail_path);
            exit;
        } else {
            echo "Gambar Tidak Terbaca";
        }
    }
?>