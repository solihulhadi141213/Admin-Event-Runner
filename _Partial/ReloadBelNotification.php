<?php
    // Karena ini dijalankan dengan JS maka panggil ulang koneksi
    include "../_Config/Connection.php";
    include "../_Config/GlobalFunction.php";

    $JumlahEventTidakAdaKategori = 0;
    $JumlahPesertaBaru = 0;
    $JumlahPembayaranBaru = 0;
    $JumlahTinjauanPesertaEvent = 0;
    $JumlahPembelianMenunggu = 0;

    // Mengambil seluruh hitungan notifikasi dalam 1 query prepared statement (menghindari N+1)
    $statusPending = 'Pending';
    $kategoriPembelian = 'Pembelian';
    $statusMenunggu = 'Menunggu';

    $stmt = $Conn->prepare(
        "SELECT
            (SELECT COUNT(*) FROM event e WHERE NOT EXISTS (
                SELECT 1 FROM event_kategori ek WHERE ek.id_event = e.id_event
            )) AS jumlah_event,
            (SELECT COUNT(*) FROM event_peserta ep WHERE ep.status = ? AND NOT EXISTS (
                SELECT 1 FROM transaksi t WHERE t.kode_transaksi = ep.id_event_peserta
            )) AS jumlah_peserta,
            (SELECT COUNT(*) FROM transaksi WHERE kategori = ? AND status = ?) AS jumlah_pembelian"
    );

    if ($stmt !== false) {
        $stmt->bind_param("sss", $statusPending, $kategoriPembelian, $statusMenunggu);
        if ($stmt->execute()) {
            $data = $stmt->get_result()->fetch_assoc();
            $JumlahEventTidakAdaKategori = (int)($data['jumlah_event'] ?? 0);
            $JumlahTinjauanPesertaEvent = (int)($data['jumlah_peserta'] ?? 0);
            $JumlahPembelianMenunggu = (int)($data['jumlah_pembelian'] ?? 0);
        }
        $stmt->close();
    }

    $JumlahNotifikasi = $JumlahEventTidakAdaKategori + $JumlahPesertaBaru + $JumlahPembayaranBaru + $JumlahTinjauanPesertaEvent + $JumlahPembelianMenunggu;

    // Menampilkan icon bel dan badge jumlah notifikasi
    echo '<i class="bi bi-bell"></i>';
    if (!empty($JumlahNotifikasi)) {
        echo '<span class="badge bg-danger rounded-pill badge-number">' . $JumlahNotifikasi . '</span>';
    }
?>
