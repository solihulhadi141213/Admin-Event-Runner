// Helper HTML Loading Spinner
function getAksesLoadingSpinner(pesan = 'Memuat data...') {
    return '<div class="text-center py-3 text-muted">' +
        '<div class="spinner-border spinner-border-sm text-primary me-2" role="status">' +
            '<span class="visually-hidden">Loading...</span>' +
        '</div>' +
        '<small>' + pesan + '</small>' +
    '</div>';
}

// Fungsi Menampilkan Data
function filterAndLoadTable() {
    var ProsesFilter = $('#ProsesFilter').serialize();
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/TabelAkses.php',
        data: ProsesFilter,
        beforeSend: function() {
            $('#MenampilkanTabelAkses').html(
                '<div class="card"><div class="card-body">' +
                    getAksesLoadingSpinner('Memuat data akses...') +
                '</div></div>'
            );
        },
        success: function(data) {
            $('#MenampilkanTabelAkses').html(data);
        }
    });
}

$(document).ready(function() {
    // Menampilkan Data Pertama Kali
    filterAndLoadTable();

    // Validasi Form Tambah Akses
    var nama_akses_max_length = 100;
    var kontak_akses_max_length = 20;
    var password1_max_length = 20;

    function updateCharCountNamaAkses() {
        var charCount = $('#nama_akses').val().length;
        $('#nama_akses_length').text(charCount + '/' + nama_akses_max_length);
    }
    function updateCharCountKontakAkses() {
        var charCount = $('#kontak_akses').val().length;
        $('#kontak_akses_length').text(charCount + '/' + kontak_akses_max_length);
    }
    function updateCharCountPasswordAkses1() {
        var charCount = $('#password1').val().length;
        $('#password1_length').text(charCount + '/' + password1_max_length);
    }

    // Fungsi untuk membatasi input hanya pada huruf dan spasi
    function restrictInput(value) {
        return value.replace(/[^a-zA-Z\s]/g, '');
    }
    function restrictNumberInput(value) {
        return value.replace(/[^0-9\s]/g, '');
    }

    updateCharCountNamaAkses();
    updateCharCountKontakAkses();
    updateCharCountPasswordAkses1();

    $('#nama_akses').on('input change', function() {
        var currentValue = restrictInput($(this).val());
        if (currentValue.length > nama_akses_max_length) {
            currentValue = currentValue.substring(0, nama_akses_max_length);
        }
        $(this).val(currentValue);
        updateCharCountNamaAkses();
    });

    $('#kontak_akses').on('input change', function() {
        var currentValue = restrictNumberInput($(this).val());
        if (currentValue.length > kontak_akses_max_length) {
            currentValue = currentValue.substring(0, kontak_akses_max_length);
        }
        $(this).val(currentValue);
        updateCharCountKontakAkses();
    });

    $('#password1').on('input change', function() {
        var currentValue = $(this).val();
        if (currentValue.length > password1_max_length) {
            currentValue = currentValue.substring(0, password1_max_length);
        }
        $(this).val(currentValue);
        updateCharCountPasswordAkses1();
    });
});

// Autofocus input utama pada modal statis
$('#ModalFilterAkses').on('shown.bs.modal', function() {
    $('#keyword').trigger('focus');
});
$('#ModalTambahAkses').on('shown.bs.modal', function() {
    $('#nama_akses').trigger('focus');
});

// Submit Filter
$('#ProsesFilter').submit(function() {
    $('#page').val("1");
    filterAndLoadTable();
    $('#ModalFilterAkses').modal('hide');
});

// Ubah input kata kunci sesuai dasar pencarian
$('#keyword_by').change(function() {
    var keyword_by = $('#keyword_by').val();
    $('#FormFilter').html(getAksesLoadingSpinner('Memuat filter...'));
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormFilter.php',
        data: {keyword_by: keyword_by},
        success: function(data) {
            $('#FormFilter').html(data);
        }
    });
});

// Kondisi saat tampilkan password
$('.form-check-input').click(function() {
    if ($(this).is(':checked')) {
        $('#password1').attr('type', 'text');
        $('#password2').attr('type', 'text');
    } else {
        $('#password1').attr('type', 'password');
        $('#password2').attr('type', 'password');
    }
});

// Proses Tambah Akses
$('#ProsesTambahAkses').submit(function() {
    $('#NotifikasiTambahAkses').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesTambahAkses')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/ProsesTambahAkses.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiTambahAkses').html(data);
            var NotifikasiTambahAksesBerhasil = $('#NotifikasiTambahAksesBerhasil').html();
            if (NotifikasiTambahAksesBerhasil == "Success") {
                $('#NotifikasiTambahAkses').html('');
                $('#page').val("1");
                $("#ProsesFilter")[0].reset();
                $("#ProsesTambahAkses")[0].reset();
                $('#ModalTambahAkses').modal('hide');
                Swal.fire(
                    'Success!',
                    'Tambah Akses Berhasil!',
                    'success'
                );
                filterAndLoadTable();
            }
        }
    });
});

// Detail Akses
$('#ModalDetailAkses').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormDetailAkses').html(getAksesLoadingSpinner('Memuat detail akses...'));
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormDetailAkses.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormDetailAkses').html(data);
        }
    });
});

// Edit Akses
$('#ModalEditAkses').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormEditAkses').html(getAksesLoadingSpinner('Memuat form edit akses...'));
    $('#NotifikasiEditAkses').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormEditAkses.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormEditAkses').html(data);
            $('#FormEditAkses').find('input:visible:first').trigger('focus');
        }
    });
});

// Proses Edit Akses
$('#ProsesEditAkses').submit(function() {
    $('#NotifikasiEditAkses').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesEditAkses')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/ProsesEditAkses.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiEditAkses').html(data);
            var NotifikasiEditAksesBerhasil = $('#NotifikasiEditAksesBerhasil').html();
            if (NotifikasiEditAksesBerhasil == "Success") {
                $('#NotifikasiEditAkses').html('');
                $('#ModalEditAkses').modal('hide');
                Swal.fire(
                    'Success!',
                    'Ubah Informasi Akses Berhasil!',
                    'success'
                );
                filterAndLoadTable();
            }
        }
    });
});

// Edit Level Akses
$('#ModalEditLevelAkses').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormEditLevelAkses').html(getAksesLoadingSpinner('Memuat form level akses...'));
    $('#NotifikasiEditLevelAkses').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormEditLevelAkses.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormEditLevelAkses').html(data);
            $('#FormEditLevelAkses').find('select:visible:first, input:visible:first').trigger('focus');
        }
    });
});

// Proses Ubah Level Akses
$('#ProsesEditLevelAkses').submit(function() {
    $('#NotifikasiEditLevelAkses').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesEditLevelAkses')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/ProsesEditLevelAkses.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiEditLevelAkses').html(data);
            var NotifikasiEditLevelAksesBerhasil = $('#NotifikasiEditLevelAksesBerhasil').html();
            if (NotifikasiEditLevelAksesBerhasil == "Success") {
                $('#NotifikasiEditLevelAkses').html('');
                $('#ModalEditLevelAkses').modal('hide');
                Swal.fire(
                    'Success!',
                    'Ubah Level Akses Berhasil!',
                    'success'
                );
                filterAndLoadTable();
            }
        }
    });
});

// Modal Ubah Foto
$('#ModalUbahFotoAkses').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormUbahFotoAkses').html(getAksesLoadingSpinner('Memuat form ubah foto...'));
    $('#NotifikasiUbahFotoAkses').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormUbahFotoAkses.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormUbahFotoAkses').html(data);
            $('#FormUbahFotoAkses').find('input:visible:first').trigger('focus');
        }
    });
});

// Proses Ubah Foto Profil
$('#ProsesUbahFotoAkses').submit(function() {
    $('#NotifikasiUbahFotoAkses').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesUbahFotoAkses')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/ProsesUbahFotoAkses.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiUbahFotoAkses').html(data);
            var NotifikasiUbahFotoAksesBerhasil = $('#NotifikasiUbahFotoAksesBerhasil').html();
            if (NotifikasiUbahFotoAksesBerhasil == "Success") {
                $('#NotifikasiUbahFotoAksesBerhasil').html('');
                $('#NotifikasiUbahFotoAkses').html('');
                $('#ModalUbahFotoAkses').modal('hide');
                Swal.fire(
                    'Success!',
                    'Ubah Foto Akses Berhasil!',
                    'success'
                );
                filterAndLoadTable();
            }
        }
    });
});

// Modal Ubah Password
$('#ModalUbahPassword').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormUbahPassword').html(getAksesLoadingSpinner('Memuat form ubah password...'));
    $('#NotifikasiUbahPassword').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormUbahPassword.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormUbahPassword').html(data);
            $('#FormUbahPassword').find('input[type="password"]:visible:first').trigger('focus');
        }
    });
});

// Proses Ubah Password Akses
$('#ProsesUbahPassword').submit(function() {
    $('#NotifikasiUbahPassword').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesUbahPassword')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/ProsesUbahPassword.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiUbahPassword').html(data);
            var NotifikasiUbahPasswordBerhasil = $('#NotifikasiUbahPasswordBerhasil').html();
            if (NotifikasiUbahPasswordBerhasil == "Success") {
                $('#NotifikasiUbahPasswordBerhasil').html('');
                $('#NotifikasiUbahPassword').html('');
                $('#ModalUbahPassword').modal('hide');
                Swal.fire(
                    'Success!',
                    'Ubah Password Akses Berhasil!',
                    'success'
                );
                filterAndLoadTable();
            }
        }
    });
});

// Modal Ubah Izin Akses
$('#ModalUbahIzinAkses').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormUbahIzinAkses').html(getAksesLoadingSpinner('Memuat daftar izin akses...'));
    $('#NotifikasiUbahIzinAkses').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormUbahIzinAkses.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormUbahIzinAkses').html(data);
            $('#NotifikasiUbahIzinAkses').html('');
        }
    });
});

// Proses Ubah Izin Akses
$('#ProsesUbahIzinAkses').submit(function() {
    $('#NotifikasiUbahIzinAkses').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesUbahIzinAkses')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/ProsesUbahIzinAkses.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiUbahIzinAkses').html(data);
            var NotifikasiUbahIzinAksesBerhasil = $('#NotifikasiUbahIzinAksesBerhasil').html();
            if (NotifikasiUbahIzinAksesBerhasil == "Success") {
                $('#NotifikasiUbahIzinAksesBerhasil').html('');
                $('#ModalUbahIzinAkses').modal('hide');
                Swal.fire(
                    'Success!',
                    'Ubah Izin Akses Berhasil!',
                    'success'
                );
                filterAndLoadTable();
            }
        }
    });
});

// Modal Hapus Akses
$('#ModalHapusAkses').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormHapusAkses').html(getAksesLoadingSpinner('Memuat konfirmasi hapus...'));
    $('#NotifikasiHapusAkses').html('');
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormHapusAkses.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormHapusAkses').html(data);
        }
    });
});

// Proses Hapus Akses
$('#ProsesHapusAkses').submit(function() {
    $('#NotifikasiHapusAkses').html('<div class="spinner-border spinner-border-sm text-secondary" role="status"><span class="visually-hidden">Loading...</span></div>');
    var form = $('#ProsesHapusAkses')[0];
    var data = new FormData(form);
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/ProsesHapusAkses.php',
        data: data,
        cache: false,
        processData: false,
        contentType: false,
        enctype: 'multipart/form-data',
        success: function(data) {
            $('#NotifikasiHapusAkses').html(data);
            var NotifikasiHapusAksesBerhasil = $('#NotifikasiHapusAksesBerhasil').html();
            if (NotifikasiHapusAksesBerhasil == "Success") {
                $('#NotifikasiHapusAkses').html('');
                $('#ModalHapusAkses').modal('hide');
                Swal.fire(
                    'Success!',
                    'Hapus Data Akses Berhasil!',
                    'success'
                );
                filterAndLoadTable();
            }
        }
    });
});

// Modal Log Akses
$('#ModalLogAkses').on('show.bs.modal', function(e) {
    var id_akses = $(e.relatedTarget).data('id');
    $('#FormLogAkses').html(getAksesLoadingSpinner('Memuat log aktivitas...'));
    $.ajax({
        type: 'POST',
        url: '_Page/Akses/FormLogAkses.php',
        data: {id_akses: id_akses},
        success: function(data) {
            $('#FormLogAkses').html(data);
        }
    });
});
