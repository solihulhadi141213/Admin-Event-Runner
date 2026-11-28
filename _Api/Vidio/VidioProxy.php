<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    if (!empty($_GET['vidio'])) {
        $vidio = basename($_GET['vidio']);
        $vidio_path = "../../assets/img/Vidio/" . $vidio;

        if (is_file($vidio_path) && is_readable($vidio_path)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($vidio_path) ?: 'video/mp4';

            // Set header untuk video
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . filesize($vidio_path));
            header('Content-Disposition: inline; filename="' . $vidio . '"');

            // Baca dan kirimkan konten video
            readfile($vidio_path);
            exit;
        } else {
            http_response_code(404);
            echo "Video Tidak Terbaca";
        }
    }
?>