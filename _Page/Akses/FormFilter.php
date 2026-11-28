<?php
    // Koneksi
    include "../../_Config/Connection.php";

    $keyword_by = $_POST['keyword_by'] ?? '';
    if ($keyword_by === "akses") {
        echo '<select name="keyword" id="keyword" class="form-control">';
        echo '  <option value="">Pilih</option>';
        // Ambil daftar entitas akses beserta jumlahnya dalam 1 query
        $stmt = $Conn->prepare("SELECT akses, COUNT(id_akses) AS jumlah FROM akses GROUP BY akses ORDER BY akses DESC");
        $stmt->execute();
        $res = $stmt->get_result();
        while ($data = $res->fetch_assoc()) {
            $akses = htmlspecialchars($data['akses'] ?? '', ENT_QUOTES, 'UTF-8');
            $jumlah_data = (int)($data['jumlah'] ?? 0);
            echo '  <option value="' . $akses . '">' . $akses . ' (' . $jumlah_data . ')</option>';
        }
        $stmt->close();
        echo '</select>';
    } else {
        echo '<input type="text" name="keyword" id="keyword" class="form-control">';
    }
?>
