<?php
    include '_Page/Logout/ModalLogout.php';

    $page = $_GET['Page'] ?? '';

    // Mapping halaman ke file modal masing-masing (PHP 8+ match expression)
    $modalFile = match ($page) {
        ''                   => '_Page/Dashboard/ModalDashboard.php',
        'Modal'              => '_Page/Modal/ModalModal.php',
        'MyProfile'          => '_Page/MyProfile/ModalMyProfile.php',
        'AksesFitur'         => '_Page/AksesFitur/ModalAksesFitur.php',
        'AksesEntitas'       => '_Page/AksesEntitas/ModalAksesEntitas.php',
        'Akses'              => '_Page/Akses/ModalAkses.php',
        'Member'             => '_Page/Member/ModalMember.php',
        'Event'              => '_Page/Event/ModalEvent.php',
        'Merchandise'        => '_Page/Merchandise/ModalMerchandise.php',
        'RegistrasiEvent'    => '_Page/RegistrasiEvent/ModalRegistrasiEvent.php',
        'TransaksiPenjualan' => '_Page/TransaksiPenjualan/ModalTransaksiPenjualan.php',
        'KontenUtama'        => '_Page/KontenUtama/ModalKontenUtama.php',
        'Galeri'             => '_Page/Galeri/ModalGaleri.php',
        'Vidio'              => '_Page/Vidio/ModalVidio.php',
        'Testimoni'          => '_Page/Testimoni/ModalTestimoni.php',
        'Help'               => '_Page/Help/ModalHelp.php',
        'SettingGeneral'     => '_Page/SettingGeneral/ModalSettingGeneral.php',
        'SettingPayment'     => '_Page/SettingPayment/ModalSettingPayment.php',
        'SettingEmail'       => '_Page/SettingEmail/ModalSettingEmail.php',
        'RajaOngkir'         => '_Page/RajaOngkir/ModalRajaOngkir.php',
        'ApiKey'             => '_Page/ApiKey/ModalApiKey.php',
        'RegionalData'       => '_Page/RegionalData/ModalRegionalData.php',
        'SettingTransaksi'   => '_Page/SettingTransaksi/ModalSettingTransaksi.php',
        'LaporanTransaksi'   => '_Page/LaporanTransaksi/ModalLaporanTransaksi.php',
        'Aktivitas'          => '_Page/Aktivitas/ModalAktivitas.php',
        'Viewer'             => '_Page/Viewer/ModalViewer.php',
        'Checkin'            => '_Page/Checkin/ModalCheckin.php',
        default              => null,
    };

    if ($modalFile !== null) {
        include $modalFile;
    }
?>
