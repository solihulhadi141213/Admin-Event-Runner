<?php
    // Karena ini dijalankan dengan JS maka panggil ulang koneksi
    include "../_Config/Connection.php";
    include "../_Config/GlobalFunction.php";

    // Menghitung testimoni pending menggunakan prepared statement
    $JumlahTestimoniPending = 0;
    $statusDraft = 'Draft';
    $stmt = $Conn->prepare("SELECT COUNT(*) AS total FROM web_testimoni WHERE status = ?");

    if ($stmt !== false) {
        $stmt->bind_param("s", $statusDraft);
        if ($stmt->execute()) {
            $data = $stmt->get_result()->fetch_assoc();
            $JumlahTestimoniPending = (int)($data['total'] ?? 0);
        }
        $stmt->close();
    }

    $JumlahNotifikasi = $JumlahTestimoniPending;

    // Menampilkan icon pesan dan badge jumlah notifikasi
    echo '<i class="bi bi-chat-left-text text-light"></i>';
    if (!empty($JumlahNotifikasi)) {
        echo '<span class="badge bg-success badge-number">' . $JumlahNotifikasi . '</span>';
    }
?>
