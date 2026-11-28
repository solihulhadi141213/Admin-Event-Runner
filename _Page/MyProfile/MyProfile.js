// Helper Loading Spinner
function getMyProfileLoadingSpinner(pesan = 'Memuat data...') {
    return '<div class="text-center py-3 text-muted">' +
        '<div class="spinner-border spinner-border-sm text-primary me-2" role="status">' +
            '<span class="visually-hidden">Loading...</span>' +
        '</div>' +
        '<small>' + pesan + '</small>' +
    '</div>';
}

// Fungsi Menampilkan Data Aktivitas User
function ShowMyActivity() {
    var ProsesFilterAktivitas = $('#ProsesFilterAktivitas').serialize();
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/TabelAktivitas.php',
        data: ProsesFilterAktivitas,
        beforeSend: function() {
            $('#MenampilkanTabelAktivitas').html(getMyProfileLoadingSpinner('Memuat riwayat aktivitas...'));
        },
        success: function(data) {
            $('#MenampilkanTabelAktivitas').html(data);
        }
    });
}

// Menampilkan Data Pertama Kali
$(document).ready(function() {
    ShowMyActivity();
});

// Autofocus modal filter aktivitas
$('#ModalFilterAktivitas').on('shown.bs.modal', function() {
    $('#keyword_aktivitas').trigger('focus');
});

// Ketika keyword_by_aktivitas Diubah
$('#keyword_by_aktivitas').change(function() {
    var keyword_by_aktivitas = $('#keyword_by_aktivitas').val();
    $('#FormKeywordAktivitas').html(getMyProfileLoadingSpinner('Memuat filter...'));
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/FormKeywordAktivitas.php',
        data: {keyword_by_aktivitas: keyword_by_aktivitas},
        success: function(data) {
            $('#FormKeywordAktivitas').html(data);
        }
    });
});

// Proses Pencarian Aktivitas
$('#ProsesFilterAktivitas').submit(function() {
    $('#PageFilterAktivitas').val('1');
    ShowMyActivity();
    $('#ModalFilterAktivitas').modal('hide');
});

// Edit Akses
$('#ProsesEditAkses123').submit(function() {
    $('#NotifikasiEditProfile').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesEditAkses123')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/ProsesEditAkses.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiEditProfile').html(data);
            var NotifikasiEditAksesBerhasil = $('#NotifikasiEditAksesBerhasil').html();
            if (NotifikasiEditAksesBerhasil == "Success") {
                location.reload();
            }
        }
    });
});

// Modal Ubah Foto Profil
$('#ModalUbahFotoProfil').on('show.bs.modal', function() {
    $('#FormUbahFotoProfil').html(getMyProfileLoadingSpinner('Memuat form ubah foto...'));
    $('#NotifikasiUbahFotoProfil').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/FormUbahFotoProfil.php',
        success: function(data) {
            $('#FormUbahFotoProfil').html(data);
            $('#FormUbahFotoProfil').find('input:visible:first').trigger('focus');
        }
    });
});

// Proses Upload Foto
$('#ProsesUbahFotoProfil').submit(function() {
    $('#NotifikasiUbahFotoProfil').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesUbahFotoProfil')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/ProsesUbahFotoProfil.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiUbahFotoProfil').html(data);
            var NotifikasiUbahFotoProfilBerhasil = $('#NotifikasiUbahFotoProfilBerhasil').html();
            if (NotifikasiUbahFotoProfilBerhasil == "Success") {
                window.location.href = "index.php?Page=MyProfile";
            }
        }
    });
});

// Modal Ubah Profil
$('#ModalUbahInformasiProfil').on('show.bs.modal', function() {
    $('#FormUbahInformasiProfil').html(getMyProfileLoadingSpinner('Memuat form ubah profil...'));
    $('#NotifikasiUbahInformasiProfil').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/FormUbahInformasiProfil.php',
        success: function(data) {
            $('#FormUbahInformasiProfil').html(data);
            $('#FormUbahInformasiProfil').find('input:visible:first').trigger('focus');
        }
    });
});

// Proses Ubah Informasi Profile
$('#ProsesUbahInformasiProfil').submit(function() {
    $('#NotifikasiUbahInformasiProfil').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesUbahInformasiProfil')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/ProsesUbahInformasiProfil.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiUbahInformasiProfil').html(data);
            var NotifikasiUbahInformasiProfilBerhasil = $('#NotifikasiUbahInformasiProfilBerhasil').html();
            if (NotifikasiUbahInformasiProfilBerhasil == "Success") {
                window.location.href = "index.php?Page=MyProfile";
            }
        }
    });
});

// Modal Ubah Password
$('#ModalUbahPassword').on('show.bs.modal', function() {
    $('#FormUbahPassword').html(getMyProfileLoadingSpinner('Memuat form ubah password...'));
    $('#NotifikasiUbahPassword').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/FormUbahPassword.php',
        success: function(data) {
            $('#FormUbahPassword').html(data);
            $('#FormUbahPassword').find('input[type="password"]:visible:first').trigger('focus');
        }
    });
});

// Proses Ubah Password
$('#ProsesUbahPassword').submit(function() {
    $('#NotifikasiUbahPassword').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesUbahPassword')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/MyProfile/ProsesUbahPassword.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiUbahPassword').html(data);
            var NotifikasiUbahPasswordBerhasil = $('#NotifikasiUbahPasswordBerhasil').html();
            if (NotifikasiUbahPasswordBerhasil == "Success") {
                window.location.href = "index.php?Page=MyProfile";
            }
        }
    });
});
