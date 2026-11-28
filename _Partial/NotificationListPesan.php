<?php
    // Karena ini dijalankan dengan JS maka panggil ulang koneksi
    include "../_Config/Connection.php";
    include "../_Config/SettingGeneral.php";
    include "../_Config/GlobalFunction.php";
    include "../_Config/Session.php";

    // Mengambil daftar testimoni berstatus Draft beserta data member dalam 1 query prepared statement (menghindari N+1)
    $testimoniList = [];
    $statusDraft = 'Draft';
    $stmt = $Conn->prepare(
        "SELECT
            wt.id_web_testimoni,
            wt.testimoni,
            wt.datetime,
            m.nama AS nama_member,
            m.foto AS foto_member
         FROM web_testimoni wt
         LEFT JOIN member m ON wt.id_member = m.id_member
         WHERE wt.status = ?
         ORDER BY wt.datetime DESC"
    );

    if ($stmt !== false) {
        $stmt->bind_param("s", $statusDraft);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $testimoniList[] = $row;
            }
        }
        $stmt->close();
    }

    $JumlahTestimoniPending = count($testimoniList);

    // Apabila tidak ada notifikasi
    if ($JumlahTestimoniPending === 0) {
        echo '<li class="dropdown-header">';
        echo '  Tidak Ada Pemberitahuan Yang Tersedia';
        echo '</li>';
    } else {
        echo '<li class="dropdown-header">';
        echo '  Ada ' . $JumlahTestimoniPending . ' Testimoni Menunggu Moderasi';
        echo '</li>';
        echo '<li><hr class="dropdown-divider"></li>';

        foreach ($testimoniList as $DataTestimoni) {
            $id_web_testimoni = htmlspecialchars((string)$DataTestimoni['id_web_testimoni'], ENT_QUOTES, 'UTF-8');
            $testimoni = (string)($DataTestimoni['testimoni'] ?? '');
            $datetime = (string)($DataTestimoni['datetime'] ?? '');

            // Format testimoni singkat
            $shortTestimoni = strlen($testimoni) > 30
                ? substr($testimoni, 0, 30) . '...'
                : $testimoni;

            $NamaMember = htmlspecialchars((string)($DataTestimoni['nama_member'] ?? ''), ENT_QUOTES, 'UTF-8');
            $foto = (string)($DataTestimoni['foto_member'] ?? '');

            // Path URL Foto Profil
            if (empty($foto)) {
                $path_foto = "assets/img/no_image.jpg";
            } else {
                $path_foto = $base_url . "/ImageProxy.php?dir=Member&filename=" . urlencode($foto);
            }

            // Format Tanggal
            $strtotime = strtotime($datetime);
            $tanggal_testimoni = $strtotime !== false ? date('d F Y H:i', $strtotime) : '';

            echo '<li class="message-item">';
            echo '  <a href="index.php?Page=Testimoni&Sub=Detail&id=' . $id_web_testimoni . '">';
            echo '      <img src="' . htmlspecialchars($path_foto, ENT_QUOTES, 'UTF-8') . '" alt="" class="rounded-circle">';
            echo '      <div>';
            echo '          <h4>' . $NamaMember . '</h4>';
            echo '          <p><code class="text text-grayish">' . htmlspecialchars($shortTestimoni, ENT_QUOTES, 'UTF-8') . '</code></p>';
            echo '          <p class="text text-dark">' . htmlspecialchars($tanggal_testimoni, ENT_QUOTES, 'UTF-8') . '</p>';
            echo '      </div>';
            echo '  </a>';
            echo '</li>';
        }
    }
?>
