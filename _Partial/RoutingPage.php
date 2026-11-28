<?php
    $page = $_GET['Page'] ?? '';

    // Mapping halaman ke file PHP masing-masing (PHP 8+ match expression)
    $pageFile = match ($page) {
        ''                      => '_Page/Dashboard/Dashboard.php',
        'Modal'                 => '_Page/Modal/Modal.php',
        'AksesFitur'            => '_Page/AksesFitur/AksesFitur.php',
        'AksesEntitas'          => '_Page/AksesEntitas/AksesEntitas.php',
        'Akses'                 => '_Page/Akses/Akses.php',
        'Member'                => '_Page/Member/Member.php',
        'Event'                 => '_Page/Event/Event.php',
        'Merchandise'           => '_Page/Merchandise/Merchandise.php',
        'RegistrasiEvent'       => '_Page/RegistrasiEvent/RegistrasiEvent.php',
        'TransaksiPenjualan'    => '_Page/TransaksiPenjualan/TransaksiPenjualan.php',
        'KontenUtama'           => '_Page/KontenUtama/KontenUtama.php',
        'Galeri'                => '_Page/Galeri/Galeri.php',
        'Vidio'                 => '_Page/Vidio/Vidio.php',
        'Testimoni'             => '_Page/Testimoni/Testimoni.php',
        'MyProfile'             => '_Page/MyProfile/MyProfile.php',
        'SettingGeneral'        => '_Page/SettingGeneral/SettingGeneral.php',
        'SettingPayment'        => '_Page/SettingPayment/SettingPayment.php',
        'SettingEmail'          => '_Page/SettingEmail/SettingEmail.php',
        'ApiKey'                => '_Page/ApiKey/ApiKey.php',
        'RegionalData'          => '_Page/RegionalData/RegionalData.php',
        'SettingTransaksi'      => '_Page/SettingTransaksi/SettingTransaksi.php',
        'RajaOngkir'            => '_Page/RajaOngkir/RajaOngkir.php',
        'Help'                  => '_Page/Help/Help.php',
        'LaporanTransaksi'      => '_Page/LaporanTransaksi/LaporanTransaksi.php',
        'Aktivitas'             => '_Page/Aktivitas/Aktivitas.php',
        'Viewer'                => '_Page/Viewer/Viewer.php',
        'AkunPerkiraan'         => '_Page/AkunPerkiraan/AkunPerkiraan.php',
        'RekapitulasiTransaksi' => '_Page/RekapitulasiTransaksi/RekapitulasiTransaksi.php',
        'Error'                 => '_Page/Error/Error.php',
        'Checkin'               => '_Page/Checkin/Checkin.php',
        default                 => null,
    };

    if ($pageFile !== null) {
        include $pageFile;
    }
?>
