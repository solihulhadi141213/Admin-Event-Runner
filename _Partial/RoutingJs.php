<script type="text/javascript">
    // Detail Akses: mengisi spacer pada modal sebelum konten dimuat
    $('#scrollingModal2').on('show.bs.modal', function () {
        $('#IsiModalBody').html('<?= str_repeat("<br>", 187) ?>');
    });
</script>
<?php
    $versionDate = date('YmdHis');
    $page = $_GET['Page'] ?? '';

    // Mapping halaman ke file JavaScript masing-masing (PHP 8+ match expression)
    $pageScript = match ($page) {
        ''                   => '_Page/Dashboard/Dashboard.js',
        'MyProfile'          => '_Page/MyProfile/MyProfile.js',
        'AksesFitur'         => '_Page/AksesFitur/AksesFitur.js',
        'AksesEntitas'       => '_Page/AksesEntitas/AksesEntitas.js',
        'Akses'              => '_Page/Akses/Akses.js',
        'Member'             => '_Page/Member/Member.js',
        'Event'              => "_Page/Event/Event.js?v={$versionDate}",
        'Merchandise'        => '_Page/Merchandise/Merchandise.js',
        'RegistrasiEvent'    => '_Page/RegistrasiEvent/RegistrasiEvent.js',
        'TransaksiPenjualan' => "_Page/TransaksiPenjualan/TransaksiPenjualan.js?v={$versionDate}",
        'RekapTransaksi'     => '_Page/RekapTransaksi/RekapTransaksi.js',
        'KontenUtama'        => '_Page/KontenUtama/KontenUtama.js',
        'Galeri'             => '_Page/Galeri/Galeri.js',
        'Vidio'              => '_Page/Vidio/Vidio.js',
        'Testimoni'          => '_Page/Testimoni/Testimoni.js',
        'SettingGeneral'     => '_Page/SettingGeneral/SettingGeneral.js',
        'SettingPayment'     => '_Page/SettingPayment/SettingPayment.js',
        'SettingEmail'       => '_Page/SettingEmail/SettingEmail.js',
        'RajaOngkir'         => '_Page/RajaOngkir/RajaOngkir.js',
        'ApiKey'             => '_Page/ApiKey/ApiKey.js',
        'RegionalData'       => '_Page/RegionalData/RegionalData.js',
        'SettingTransaksi'   => '_Page/SettingTransaksi/SettingTransaksi.js',
        'LaporanTransaksi'   => '_Page/LaporanTransaksi/LaporanTransaksi.js',
        'Aktivitas'          => '_Page/Aktivitas/Aktivitas.js',
        'Viewer'             => '_Page/Viewer/Viewer.js',
        'Help'               => '_Page/Help/Help.js',
        'Checkin'            => "_Page/Checkin/Checkin.js?v={$versionDate}",
        default              => null,
    };

    // Muat script global, script spesifik halaman (jika ada), dan script login default
    echo '<script type="text/javascript" src="_Partial/Universal.js"></script>' . PHP_EOL;

    if ($pageScript !== null) {
        echo '<script type="text/javascript" src="' . htmlspecialchars($pageScript, ENT_QUOTES, 'UTF-8') . '"></script>' . PHP_EOL;
    }

    echo '<script type="text/javascript" src="_Page/Login/Login.js"></script>' . PHP_EOL;
?>
