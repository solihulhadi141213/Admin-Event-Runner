<?php
    /* Query Statistik Dashboard menggunakan Prepared Statement */
    $sekarang = date('Y-m-d H:i:s');

    // Statistik Member (Total, Pending, Active) dalam 1 query
    $stmtMemberStat = $Conn->prepare(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'Pending'), 0) AS pending,
            COALESCE(SUM(status = 'Active'), 0) AS active
         FROM member"
    );
    $stmtMemberStat->execute();
    $statMember = $stmtMemberStat->get_result()->fetch_assoc();
    $stmtMemberStat->close();

    $JumlahMember = (int) ($statMember['total'] ?? 0);
    $JumlahmemberPending = number_format((int) ($statMember['pending'] ?? 0), 0, ',', '.');
    $JumlahmemberAktif = number_format((int) ($statMember['active'] ?? 0), 0, ',', '.');
    $JumlahMembertotal = number_format($JumlahMember, 0, ',', '.');

    // Statistik Event (Total, Rencana, Selesai) dalam 1 query
    $stmtEventStat = $Conn->prepare(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(tanggal_mulai > ?), 0) AS rencana,
            COALESCE(SUM(tanggal_mulai < ?), 0) AS selesai
         FROM event"
    );
    $stmtEventStat->bind_param("ss", $sekarang, $sekarang);
    $stmtEventStat->execute();
    $statEvent = $stmtEventStat->get_result()->fetch_assoc();
    $stmtEventStat->close();

    $JumlahEvent = (int) ($statEvent['total'] ?? 0);
    $JumlahEventRencana = number_format((int) ($statEvent['rencana'] ?? 0), 0, ',', '.');
    $JumlahEventSelesai = number_format((int) ($statEvent['selesai'] ?? 0), 0, ',', '.');
    $JumlahEventTotal = number_format($JumlahEvent, 0, ',', '.');

    // Statistik Merchandise
    $stmtMerchStat = $Conn->prepare("SELECT COUNT(*) AS total FROM barang");
    $stmtMerchStat->execute();
    $statMerch = $stmtMerchStat->get_result()->fetch_assoc();
    $stmtMerchStat->close();
    $JumlahMerchandise = (int) ($statMerch['total'] ?? 0);

    // Statistik Transaksi (Total, Pendaftaran, Pembelian) dalam 1 query
    $stmtTrxStat = $Conn->prepare(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(kategori = 'Pendaftaran'), 0) AS pendaftaran,
            COALESCE(SUM(kategori = 'Pembelian'), 0) AS pembelian
         FROM transaksi"
    );
    $stmtTrxStat->execute();
    $statTrx = $stmtTrxStat->get_result()->fetch_assoc();
    $stmtTrxStat->close();

    $JumlahTransaksi = (int) ($statTrx['total'] ?? 0);
    $JumlahTransaksiEvent = number_format((int) ($statTrx['pendaftaran'] ?? 0), 0, ',', '.');
    $JumlahTransaksiPenjualan = number_format((int) ($statTrx['pembelian'] ?? 0), 0, ',', '.');
    $JumlahTransaksiTotal = number_format($JumlahTransaksi, 0, ',', '.');
?>
<section class="section dashboard">
    <!-- Baris Kartu Ringkasan Statistik -->
    <div class="row">
        <div class="col-lg-12">
            <div class="row">
                <div class="col col-xxl-3 col-xl-3 col-lg-3 col-md-12 col-sm-12 col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-secondary">
                                    <i class="bi bi-person-circle text-white"></i>
                                </div>
                                <div class="ps-3">
                                    <h4><?php echo number_format($JumlahMember, 0, ',', '.'); ?></h4>
                                    <span class="text text-grayish small pt-1">Member</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col col-xxl-3 col-xl-3 col-lg-3 col-md-12 col-sm-12 col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-primary">
                                    <i class="bi bi-calendar text-white"></i>
                                </div>
                                <div class="ps-3">
                                    <h4><?php echo number_format($JumlahEvent, 0, ',', '.'); ?></h4>
                                    <span class="text text-grayish small pt-1">Event</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col col-xxl-3 col-xl-3 col-lg-3 col-md-12 col-sm-12 col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-warning">
                                    <i class="bi bi-bag-check text-white"></i>
                                </div>
                                <div class="ps-3">
                                    <h4><?php echo number_format($JumlahMerchandise, 0, ',', '.'); ?></h4>
                                    <span class="text text-grayish small pt-1">Merch</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col col-xxl-3 col-xl-3 col-lg-3 col-md-12 col-sm-12 col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-info">
                                    <i class="bi bi-cart text-white"></i>
                                </div>
                                <div class="ps-3">
                                    <h4><?php echo number_format($JumlahTransaksi, 0, ',', '.'); ?></h4>
                                    <span class="text text-grayish small pt-1">Transaksi</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris Grafik Pendaftaran Member & Daftar Pendaftar Baru -->
    <div class="row">
        <div class="col-md-8 mb-4">
            <div class="card h-100 mb-0">
                <div class="card-body d-flex flex-column justify-content-center" id="GrafikPendaftaranMember">
                    <!-- Indikator Loading Spinner sebelum grafik selesai dimuat -->
                    <div class="text-center py-5 text-muted" id="LoadingGrafikMember">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <small>Memuat grafik pendaftaran member...</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h5 class="card-title">Member<span>| 6 Pendaftar Baru</span></h5>
                    <div class="activity">
                        <?php
                            if (empty($JumlahMember)) {
                                echo '<div class="activity-item d-flex">';
                                echo '  Belum Ada Pendaftar';
                                echo '</div>';
                            } else {
                                // Ambil 6 pendaftar member terbaru menggunakan Prepared Statement
                                $limitBaru = 6;
                                $stmtBaru = $Conn->prepare("SELECT datetime, nama FROM member ORDER BY datetime DESC LIMIT ?");
                                $stmtBaru->bind_param("i", $limitBaru);
                                $stmtBaru->execute();
                                $resBaru = $stmtBaru->get_result();

                                while ($DataMember = $resBaru->fetch_assoc()) {
                                    $nama = htmlspecialchars($DataMember['nama'] ?? '', ENT_QUOTES, 'UTF-8');
                                    $datetime = $DataMember['datetime'] ?? '';
                                    $TanggalDaftar = !empty($datetime) ? date('d/m/y H:i', strtotime($datetime)) : '-';
                                    echo '<div class="activity-item d-flex">';
                                    echo '  <i class="bi bi-circle-fill activity-badge text-success align-self-start"></i>';
                                    echo '  <div class="activity-content">';
                                    echo '      <b>' . $nama . '</b><br><small class="text-muted"><i class="bi bi-calendar"></i> ' . $TanggalDaftar . '</small>';
                                    echo '  </div>';
                                    echo '</div>';
                                }
                                $stmtBaru->close();
                            }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Baris Ringkasan Status Member, Status Event, dan Kategori Transaksi -->
    <div class="row">
        <!-- Kartu Status Member -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <b class="card-title">Status Member</b>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col col-md-6">
                            <small>Pending</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahmemberPending; ?> Orang</small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-6">
                            <small>Active</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahmemberAktif; ?> Orang</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col col-md-6">
                            <small>Total</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahMembertotal; ?> Orang</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="index.php?Page=Member" class="btn btn-sm btn-outline-grayish btn-rounded">
                        <small>Halaman Member <i class="bi bi-arrow-right-circle"></i></small>
                    </a>
                </div>
            </div>
        </div>

        <!-- Kartu Status Event -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <b class="card-title">Status Event</b>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col col-md-6">
                            <small>Rencana</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahEventRencana; ?> Event</small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-6">
                            <small>Selesai</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahEventSelesai; ?> Event</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col col-md-6">
                            <small>Total</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahEventTotal; ?> Event</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="index.php?Page=Event" class="btn btn-sm btn-outline-grayish btn-rounded">
                        <small>Halaman Event <i class="bi bi-arrow-right-circle"></i></small>
                    </a>
                </div>
            </div>
        </div>

        <!-- Kartu Kategori Transaksi -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <b class="card-title">Kategori Transaksi</b>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col col-md-6">
                            <small>Event</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahTransaksiEvent; ?> Record</small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-6">
                            <small>Penjualan</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahTransaksiPenjualan; ?> Record</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col col-md-6">
                            <small>Total</small>
                        </div>
                        <div class="col col-md-6">
                            <small class="text-muted"><?php echo $JumlahTransaksiTotal; ?> Record</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="index.php?Page=RegistrasiEvent" class="btn btn-sm btn-outline-grayish btn-rounded">
                        <small>Transaksi Event <i class="bi bi-arrow-right-circle"></i></small>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
