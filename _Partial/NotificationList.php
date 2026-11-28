<?php
    // Karena ini dijalankan dengan JS maka panggil ulang koneksi
    include "../_Config/Connection.php";
    include "../_Config/GlobalFunction.php";
    include "../_Config/Session.php";

    // 1. Menghitung jumlah event yang tidak memiliki kategori (1 query dengan NOT EXISTS)
    $JumlahEventTidakAdaKategori = 0;
    $stmtEvent = $Conn->prepare(
        "SELECT COUNT(*) AS total
         FROM event e
         WHERE NOT EXISTS (
             SELECT 1 FROM event_kategori ek WHERE ek.id_event = e.id_event
         )"
    );
    if ($stmtEvent !== false) {
        if ($stmtEvent->execute()) {
            $resEvent = $stmtEvent->get_result()->fetch_assoc();
            $JumlahEventTidakAdaKategori = (int)($resEvent['total'] ?? 0);
        }
        $stmtEvent->close();
    }

    $JumlahPesertaBaru = 0;
    $JumlahPembayaranBaru = 0;

    // 2. Mengambil daftar peserta event berstatus Pending yang belum memiliki transaksi (1 query, menghindari N+1 & query ganda)
    $pesertaTinjauanList = [];
    $statusPending = 'Pending';
    $stmtPeserta = $Conn->prepare(
        "SELECT ep.id_event, ep.id_member, ep.nama
         FROM event_peserta ep
         WHERE ep.status = ?
           AND NOT EXISTS (
               SELECT 1 FROM transaksi t WHERE t.kode_transaksi = ep.id_event_peserta
           )"
    );
    if ($stmtPeserta !== false) {
        $stmtPeserta->bind_param("s", $statusPending);
        if ($stmtPeserta->execute()) {
            $resPeserta = $stmtPeserta->get_result();
            while ($row = $resPeserta->fetch_assoc()) {
                $pesertaTinjauanList[] = $row;
            }
        }
        $stmtPeserta->close();
    }
    $JumlahTinjauanPesertaEvent = count($pesertaTinjauanList);

    // 3. Menghitung jumlah pembelian menunggu verifikasi (1 query COUNT)
    $JumlahPembelianMenunggu = 0;
    $kategoriPembelian = 'Pembelian';
    $statusMenunggu = 'Menunggu';
    $stmtPembelian = $Conn->prepare(
        "SELECT COUNT(*) AS total
         FROM transaksi
         WHERE kategori = ? AND status = ?"
    );
    if ($stmtPembelian !== false) {
        $stmtPembelian->bind_param("ss", $kategoriPembelian, $statusMenunggu);
        if ($stmtPembelian->execute()) {
            $resPembelian = $stmtPembelian->get_result()->fetch_assoc();
            $JumlahPembelianMenunggu = (int)($resPembelian['total'] ?? 0);
        }
        $stmtPembelian->close();
    }

    $JumlahNotifikasi = $JumlahEventTidakAdaKategori + $JumlahPesertaBaru + $JumlahPembayaranBaru + $JumlahTinjauanPesertaEvent + $JumlahPembelianMenunggu;

    // Menampilkan daftar notifikasi
    if (empty($JumlahNotifikasi)) {
        echo '<li class="dropdown-header">';
        echo '  Tidak Ada Pemberitahuan Yang Tersedia';
        echo '</li>';
    } else {
        echo '<li class="dropdown-header">';
        echo '  Anda Mempunyai ' . $JumlahNotifikasi . ' pemberitahuan';
        echo '</li>';

        if (!empty($JumlahEventTidakAdaKategori)) {
            echo '<li><hr class="dropdown-divider"></li>';
            echo '<li class="notification-item">';
            echo '  <i class="bi bi-exclamation-circle text-danger"></i>';
            echo '  <div>';
            echo '      <h4><a href="index.php?Page=Event">Event Belum Diatur</a></h4>';
            echo '      <p>Ada ' . $JumlahEventTidakAdaKategori . ' event belum memiliki data kategori</p>';
            echo '  </div>';
            echo '</li>';
        }

        if (!empty($JumlahPesertaBaru)) {
            echo '<li><hr class="dropdown-divider"></li>';
            echo '<li class="notification-item">';
            echo '  <i class="bi bi-exclamation-circle text-danger"></i>';
            echo '  <div>';
            echo '      <h4><a href="index.php?Page=Peserta">Peserta Baru</a></h4>';
            echo '      <p>Ada ' . $JumlahPesertaBaru . ' peserta yang belum anda respon</p>';
            echo '  </div>';
            echo '</li>';
        }

        if (!empty($JumlahTinjauanPesertaEvent)) {
            echo '<li><hr class="dropdown-divider"></li>';
            foreach ($pesertaTinjauanList as $DataPesertaEventTinjauan) {
                $id_event = htmlspecialchars((string)$DataPesertaEventTinjauan['id_event'], ENT_QUOTES, 'UTF-8');
                $id_member = htmlspecialchars((string)$DataPesertaEventTinjauan['id_member'], ENT_QUOTES, 'UTF-8');
                $NamaPeserta = htmlspecialchars((string)$DataPesertaEventTinjauan['nama'], ENT_QUOTES, 'UTF-8');

                echo '<li class="notification-item">';
                echo '  <i class="bi bi-exclamation-circle text-danger"></i>';
                echo '  <div>';
                echo '      <h4><a href="index.php?Page=Event&Sub=DetailPeserta&id1=' . $id_event . '&id2=' . $id_member . '">' . $NamaPeserta . '</a></h4>';
                echo '      <p>Peserta membutuhkan peninjauan anda.</p>';
                echo '  </div>';
                echo '</li>';
            }
        }

        if (!empty($JumlahPembelianMenunggu)) {
            echo '<li><hr class="dropdown-divider"></li>';
            echo '<li class="notification-item">';
            echo '  <i class="bi bi-exclamation-circle text-danger"></i>';
            echo '  <div>';
            echo '      <h4><a href="index.php?Page=TransaksiPenjualan">' . $JumlahPembelianMenunggu . ' Pembelian</a></h4>';
            echo '      <p>Pembelian Menunggu Validasi.</p>';
            echo '  </div>';
            echo '</li>';
        }
    }
?>
