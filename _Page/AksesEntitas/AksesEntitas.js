
// ==========================================
// FUNGSI MENAMPILKAN DATA
// ==========================================
function filterAndLoadTable() {
    var prosesFilter = $('#ProsesFilter').serialize();

    $.ajax({
        type: 'POST',
        url: '_Page/AksesEntitas/TabelAksesEntitas.php',
        data: prosesFilter,
        success: function (data) {
            $('#MenampilkanTabelAksesEntitas').html(data);
        },
        error: function (xhr, status, error) {
            console.error('Gagal memuat tabel:', error);

            $('#MenampilkanTabelAksesEntitas').html(
                '<div class="alert alert-danger">Gagal memuat data. Silakan coba kembali.</div>'
            );
        }
    });
}


// ==========================================
// FUNGSI COUNTER KARAKTER
// ==========================================
function updateCharCount(inputSelector, counterSelector, maxLength) {

    var inputElement = $(inputSelector);
    var counterElement = $(counterSelector);

    // Pastikan elemen tersedia
    if (inputElement.length === 0 || counterElement.length === 0) {
        return;
    }

    var val = inputElement.val() || '';

    counterElement.text(val.length + '/' + maxLength);
}


// ==========================================
// FUNGSI MEMBATASI KARAKTER
// ==========================================
function enforceMaxLength(inputSelector, counterSelector, maxLength) {

    $(document)
        .off('input.aksesEntitas', inputSelector)
        .on('input.aksesEntitas', inputSelector, function () {

            var currentValue = $(this).val() || '';

            if (currentValue.length > maxLength) {
                currentValue = currentValue.substring(0, maxLength);
                $(this).val(currentValue);
            }

            updateCharCount(inputSelector, counterSelector, maxLength);
        });
}


// ==========================================
// FUNGSI RESET COUNTER
// ==========================================
function resetCharCount() {

    updateCharCount('#akses', '#akses_length', 20);
    updateCharCount('#keterangan', '#keterangan_length', 200);

}


// ==========================================
// DOCUMENT READY
// ==========================================
$(document).ready(function () {

    // Tampilkan data pertama kali
    filterAndLoadTable();

    // Inisialisasi counter karakter
    resetCharCount();

    // Aktifkan pembatas karakter
    enforceMaxLength('#akses', '#akses_length', 20);
    enforceMaxLength('#keterangan', '#keterangan_length', 200);


    // ======================================
    // CHECKBOX KATEGORI
    // ======================================
    $(document).on('change', '.KelasKategori', function () {

        var kategoriId = $(this).val();
        var isChecked = $(this).is(':checked');

        $('.ListFitur[kategori="' + kategoriId + '"]')
            .prop('checked', isChecked);

    });


    // ======================================
    // CHECKBOX FITUR
    // ======================================
    $(document).on('change', '.ListFitur', function () {

        var kategoriId = $(this).attr('kategori');

        var totalInKategori = $('.ListFitur[kategori="' + kategoriId + '"]').length;

        var checkedInKategori = $('.ListFitur[kategori="' + kategoriId + '"]:checked').length;

        $('#IdKategori' + kategoriId).prop(
            'checked',
            totalInKategori > 0 && totalInKategori === checkedInKategori
        );

    });


    // ======================================
    // PAGINATION
    // ======================================
    $(document).on('click', '#NextPage, #PrevPage', function (e) {

        e.preventDefault();

        var targetPage = $(this).val();

        if (targetPage !== undefined && targetPage !== '') {

            $('#page').val(targetPage);

            filterAndLoadTable();

        }

    });

});


// ==========================================
// FILTER DATA
// ==========================================
$(document).on('submit', '#ProsesFilter', function (e) {

    e.preventDefault();

    $('#page').val('1');

    filterAndLoadTable();

    $('#ModalFilter').modal('hide');

});


// ==========================================
// PROSES TAMBAH AKSES ENTITAS
// ==========================================
$(document).on('submit', '#ProsesTambahAksesEntitas', function (e) {
    e.preventDefault();

    var form = this;
    var prosesTambahAksesEntitas = $(form).serialize();
    var notifEl = $('#NotifikasiTambahAksesEntitas');

    notifEl.html(
        '<div class="spinner-border text-secondary" role="status">' +
        '<span class="visually-hidden">Loading...</span></div>'
    );

    $.ajax({
        type: 'POST',
        url: '_Page/AksesEntitas/ProsesTambahAksesEntitas.php',
        data: prosesTambahAksesEntitas,
        success: function (data) {
            notifEl.html(data);

            if ($('#NotifikasiTambahAksesEntitasBerhasil').text().trim() === 'Success') {
                notifEl.html('');

                if ($('#page').length) {
                    $('#page').val('1');
                }
                if ($('#ProsesFilter')[0]) {
                    $('#ProsesFilter')[0].reset();
                }

                form.reset();

                if (typeof resetCharCount === 'function') {
                    resetCharCount();
                } else {
                    $('#akses_length').text('0/20');
                    $('#keterangan_length').text('0/200');
                }

                var modalEl = document.getElementById('ModalTambahAksesEntitas');
                var modalInstance = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
                if (modalInstance) {
                    modalInstance.hide();
                } else {
                    $('#ModalTambahAksesEntitas').modal('hide');
                }

                Swal.fire(
                    'Success!',
                    'Tambah Entitas Akses Berhasil!',
                    'success'
                );

                if (typeof filterAndLoadTable === 'function') {
                    filterAndLoadTable();
                }
            }
        },
        error: function (xhr, status, error) {
            console.error('Tambah akses error:', error);
            notifEl.html(
                '<div class="alert alert-danger">Gagal memproses penambahan data.</div>'
            );
        }
    });
});


// ==========================================
// MODAL DETAIL AKSES ENTITAS
// ==========================================
// ==========================================
// MODAL DETAIL AKSES ENTITAS
// ==========================================
$(document).on('click', '[data-bs-target="#ModalDetailEntitas"]', function (e) {
    e.preventDefault();
    var uuidAksesEntitas = $(this).data('id');
    var modalEl = document.getElementById('ModalDetailEntitas');

    if (!modalEl) {
        console.error('Elemen #ModalDetailEntitas tidak ditemukan di DOM');
        return;
    }

    $('#FormDetailEntitas').html('Loading...');

    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        var modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    } else {
        $('#ModalDetailEntitas').modal('show');
    }

    $.ajax({
        type: 'POST',
        url: '_Page/AksesEntitas/FormDetailEntitias.php',
        data: { uuid_akses_entitas: uuidAksesEntitas },
        success: function (data) {
            $('#FormDetailEntitas').html(data);
        },
        error: function () {
            $('#FormDetailEntitas').html('<small class="text-danger">Gagal memuat detail entitas.</small>');
        }
    });
});


// ==========================================
// MODAL HAPUS AKSES ENTITAS
// ==========================================
$(document).on('show.bs.modal', '#ModalHapusAksesEntitas', function (e) {

    var uuidAksesEntitas = $(e.relatedTarget).data('id');

    $('#FormHapusAksesEntitas').html('Loading...');

    $('#NotifikasiHapusAksesEntitas').html('');

    $.ajax({
        type: 'POST',
        url: '_Page/AksesEntitas/FormHapusAksesEntitas.php',
        data: {
            uuid_akses_entitas: uuidAksesEntitas
        },

        success: function (data) {

            $('#FormHapusAksesEntitas').html(data);

        },

        error: function (xhr, status, error) {

            console.error('Form hapus error:', error);

            $('#FormHapusAksesEntitas').html(
                '<div class="alert alert-danger">Gagal mengambil form penghapusan.</div>'
            );

        }
    });

});


// ==========================================
// PROSES HAPUS AKSES ENTITAS
// ==========================================
$(document).on('submit', '#ProsesHapusAksesEntitas', function (e) {

    e.preventDefault();

    var form = $(this);

    var notifEl = $('#NotifikasiHapusAksesEntitas');

    notifEl.html(
        '<div class="spinner-border text-secondary" role="status">' +
        '<span class="visually-hidden">Loading...</span></div>'
    );

    $.ajax({
        type: 'POST',
        url: '_Page/AksesEntitas/ProsesHapusAksesEntitas.php',
        data: form.serialize(),

        success: function (data) {

            notifEl.html(data);

            if ($('#NotifikasiHapusAksesEntitasBerhasil').text().trim() === 'Success') {

                notifEl.html('');

                form[0].reset();

                $('#ModalHapusAksesEntitas').modal('hide');

                Swal.fire(
                    'Success!',
                    'Hapus Entitas Akses Berhasil!',
                    'success'
                );

                filterAndLoadTable();

            }

        },

        error: function (xhr, status, error) {

            console.error('Hapus akses error:', error);

            notifEl.html(
                '<div class="alert alert-danger">Gagal memproses penghapusan data.</div>'
            );

        }
    });

});


// ==========================================
// MODAL EDIT AKSES ENTITAS
// ==========================================
$(document).on('show.bs.modal', '#ModalEditAksesEntitas', function (e) {

    var uuidAksesEntitas = $(e.relatedTarget).data('id');

    $('#FormEditAksesEntitas').html('Loading...');

    $('#NotifikasiEditAksesEntitas').html('');

    $.ajax({
        type: 'POST',
        url: '_Page/AksesEntitas/FormEditAksesEntitas.php',
        data: {
            uuid_akses_entitas: uuidAksesEntitas
        },

        success: function (data) {

            $('#FormEditAksesEntitas').html(data);

            // Jika form edit memiliki counter karakter
            updateCharCount('#akses_edit', '#akses_edit_length', 20);
            updateCharCount('#keterangan_edit', '#keterangan_edit_length', 200);

        },

        error: function (xhr, status, error) {

            console.error('Form edit error:', error);

            $('#FormEditAksesEntitas').html(
                '<div class="alert alert-danger">Gagal mengambil form edit.</div>'
            );

        }
    });

});


// ==========================================
// PROSES EDIT AKSES ENTITAS
// ==========================================
$(document).on('submit', '#ProsesEditAksesEntitas', function (e) {

    e.preventDefault();

    var form = $(this);

    var notifEl = $('#NotifikasiEditAksesEntitas');

    notifEl.html(
        '<div class="spinner-border text-secondary" role="status">' +
        '<span class="visually-hidden">Loading...</span></div>'
    );

    $.ajax({
        type: 'POST',
        url: '_Page/AksesEntitas/ProsesEditAksesEntitas.php',
        data: form.serialize(),

        success: function (data) {

            notifEl.html(data);

            if ($('#NotifikasiEditAksesEntitasBerhasil').text().trim() === 'Success') {

                notifEl.html('');

                $('#ModalEditAksesEntitas').modal('hide');

                Swal.fire(
                    'Success!',
                    'Edit Entitas Akses Berhasil!',
                    'success'
                );

                filterAndLoadTable();

            }

        },

        error: function (xhr, status, error) {

            console.error('Edit akses error:', error);

            notifEl.html(
                '<div class="alert alert-danger">Gagal memproses perubahan data.</div>'
            );

        }
    });

});
