<?php
    // Koneksi dan konfigurasi
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    // Validasi input
    if (empty($_POST['id_event'])) {
        echo '<div class="text-danger text-center">ID Event tidak boleh kosong!</div>';
        exit;
    }
    if (empty($_POST['id_event_kategori'])) {
        echo '<div class="text-danger text-center">Kategori Event tidak boleh kosong!</div>';
        exit;
    }
    if (empty($_POST['kode_awal'])) {
        echo '<div class="text-danger text-center">Kode Awal BIB tidak boleh kosong!</div>';
        exit;
    }

    // Variabel dasar
    $id_event           = mysqli_real_escape_string($Conn, $_POST['id_event']);
    $id_event_kategori  = mysqli_real_escape_string($Conn, $_POST['id_event_kategori']);
    $kode_awal          = mysqli_real_escape_string($Conn, $_POST['kode_awal']);

    // 🔍 Ambil daftar peserta berdasarkan kategori
    $qPeserta = mysqli_query($Conn, "
        SELECT id_event_peserta, email
        FROM event_peserta
        WHERE id_event_kategori='$id_event_kategori'
        ORDER BY datetime ASC
    ");
    $jml_peserta = mysqli_num_rows($qPeserta);

    if ($jml_peserta <= 0) {
        echo '<div class="text-danger text-center">Tidak ada peserta pada kategori ini!</div>';
        exit;
    }

    // 🔢 Cari bib terbesar yang sudah ada (jika regenerasi sebagian)
    $qLast = mysqli_query($Conn, "
        SELECT bib FROM event_bib 
        WHERE id_event_kategori='$id_event_kategori' 
        AND bib LIKE '$kode_awal%' 
        ORDER BY bib DESC LIMIT 1
    ");
    if (mysqli_num_rows($qLast) > 0) {
        $dLast = mysqli_fetch_assoc($qLast);
        $lastNum = intval(substr($dLast['bib'], strlen($kode_awal))); // ambil angka belakang
    } else {
        $lastNum = 0;
    }

    // Hitung jumlah digit BIB (agar zero padding fleksibel)
    $digitLength = strlen(strval($jml_peserta)); // misal 3 digit jika 100 peserta
    if ($digitLength < 3) $digitLength = 3; // minimal 3 digit

    // Mulai looping peserta
    $no = 0;
    $sukses = 0;
    while ($d = mysqli_fetch_assoc($qPeserta)) {
        $no++;
        $urutan = $lastNum + $no;
        $bibNumber = $kode_awal . str_pad($urutan, $digitLength, "0", STR_PAD_LEFT);

        $id_event_peserta = $d['id_event_peserta'];
        $email            = $d['email'];

        // Cek apakah peserta sudah punya BIB
        $cekBib = mysqli_query($Conn, "
            SELECT id_event_bib FROM event_bib
            WHERE id_event_peserta='$id_event_peserta'
        ");

        if (mysqli_num_rows($cekBib) > 0) {
            // Update BIB jika sudah ada
            $dBib = mysqli_fetch_assoc($cekBib);
            $id_event_bib = $dBib['id_event_bib'];
            $update = mysqli_query($Conn, "
                UPDATE event_bib SET 
                    bib='$bibNumber',
                    id_event='$id_event',
                    id_event_kategori='$id_event_kategori',
                    send_email='0'
                WHERE id_event_bib='$id_event_bib'
            ");
            if ($update) $sukses++;
        } else {
            // Insert BIB baru
            $insert = mysqli_query($Conn, "
                INSERT INTO event_bib (
                    id_event, id_event_kategori, id_event_peserta, bib, send_email
                ) VALUES (
                    '$id_event', '$id_event_kategori', '$id_event_peserta', '$bibNumber', '0'
                )
            ");
            if ($insert) $sukses++;
        }
    }

    // Tampilkan hasil
    if ($sukses == $jml_peserta) {
        echo '<div class="text-success text-center">
            <i class="bi bi-check-circle"></i> 
            Generate BIB <b id="NotifikasiibGenerateBibBerhasil">Berhasil</b> Total ' . $sukses . ' peserta diproses.
        </div>';
    } else {
        echo '<div class="text-warning text-center">
            <i class="bi bi-exclamation-triangle"></i> 
            Sebagian berhasil: ' . $sukses . ' dari ' . $jml_peserta . ' peserta.
        </div>';
    }
?>
