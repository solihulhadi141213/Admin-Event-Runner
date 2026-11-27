//Fungsi Menampilkan Data Peserta
function ShowPesertaEvent() {
    var ProsesFilter = $('#ProsesFilter').serialize();

    // Efek transisi: fadeOut dulu
    $('#TabelPeserta').fadeOut(200, function () {
        $.ajax({
            type    : 'POST',
            url     : '_Page/Checkin/TabelPeserta.php',
            data    : ProsesFilter,
            success : function(data) {
                $('#TabelPeserta').html(data);

                // Setelah ganti konten → fadeIn lagi
                $('#TabelPeserta').fadeIn(200);
            }
        });
    });
}

//Fungsi Menampilkan Detail Peserta Pada Modal
function ShowDetailPeserta(id_event_peserta) {

    // Efek transisi: fadeOut dulu
    $('#FormDetailPeserta').html('Loading...');
     $.ajax({
        type    : 'POST',
        url     : '_Page/Checkin/FormDetailPeserta.php',
        data    : {id_event_peserta: id_event_peserta},
        success : function(data) {
            $('#FormDetailPeserta').html(data);
        }
    });
}


//Fungsi menampilkan kategori event
function ShowKategoriEvent() {
    var id_event = $('#id_event_fiilter').val();

    //Loading
    $('#id_event_kateggori_fiilter').html('<option>Loading...</option>');

    //Tampilkan dengan AJAX
    $.ajax({
        type    : 'POST',
        url     : '_Page/Checkin/SelectKategoriEvent.php',
        data    : {id_event: id_event},
        success : function(data) {
            $('#id_event_kateggori_fiilter').html(data);
        }
    });
}

//Fungsi Cek Status Pengiriman Email
function ShowStatusSendEmail(id_event_kategori) {
    $.ajax({
        type: 'POST',
        url: '_Page/Checkin/ProsesRekapKiriimemail.php',
        data: { id_event_kategori: id_event_kategori },
        dataType: 'json',
        success: function (response) {
            if (response.status === "success") {
                //Tempelkan Nilai Rekap
                $('#put_total_data').html(response.total_data);
                $('#put_email_terkirim').html(response.email_terkirim);
                $('#put_email_kosong').html(response.email_kosong);
                $('#put_bib_kosong').html(response.bib_kosong);

                //Reset notifikasi
                $('#NotifikasiKirimEmail').html('');

                //Logika Kondisi Tombol
                if (parseInt(response.bib_kosong) > 0) {
                    //Jika masih ada BIB kosong
                    $("#ButtonKirimEmail").prop("disabled", true);
                    $('#NotifikasiKirimEmail').html(
                        '<div class="alert alert-warning mb-0">' +
                        '<i class="bi bi-exclamation-triangle"></i> Masih ada peserta dengan BIB kosong. Silakan lengkapi terlebih dahulu sebelum mengirim email.' +
                        '</div>'
                    );
                } else if (parseInt(response.email_terkirim) < parseInt(response.total_data)) {
                    //Jika masih ada email yang belum terkirim
                    $("#ButtonKirimEmail").prop("disabled", false);
                } else {
                    //Semua email sudah terkirim
                    $("#ButtonKirimEmail").prop("disabled", true);
                    $('#NotifikasiKirimEmail').html(
                        '<div class="alert alert-info mb-0">' +
                        '<i class="bi bi-check-circle"></i> Semua email telah terkirim.' +
                        '</div>'
                    );
                }
            } else {
                //Jika response gagal
                $('#NotifikasiKirimEmail').html(
                    '<div class="alert alert-danger mb-0">' +
                    '<i class="bi bi-x-circle"></i> ' + response.message +
                    '</div>'
                );
                $("#ButtonKirimEmail").prop("disabled", true);
            }
        },
        error: function () {
            $('#NotifikasiKirimEmail').html(
                '<div class="alert alert-danger mb-0">' +
                '<i class="bi bi-bug"></i> Gagal mengambil data dari server.' +
                '</div>'
            );
            $("#ButtonKirimEmail").prop("disabled", true);
        }
    });
}


$(document).ready(function() {

    //Menampilkan Daftar Peserta Pertama Kali
    ShowPesertaEvent();

    //Apabila id_event_filter diubah
    $('#id_event_fiilter').change(function(){
       ShowKategoriEvent();
    });

    //Ketika submit pencarian
    $('#ProsesFilter').submit(function(){

        //Reset Halaman
        $('#page').val("1");

        //Tampilkan Data
        ShowPesertaEvent();

        //Sembunyikan Modal
        $('#ModalFilter').modal('hide');
    });

    //PAGGING
    $(document).on('click', '#next_button', function() {
        var page_now = parseInt($('#page').val(), 10); // Pastikan nilai diambil sebagai angka
        var next_page = page_now + 1;
        $('#page').val(next_page);
        ShowPesertaEvent(0);
    });
    $(document).on('click', '#prev_button', function() {
        var page_now = parseInt($('#page').val(), 10); // Pastikan nilai diambil sebagai angka
        var next_page = page_now - 1;
        $('#page').val(next_page);
        ShowPesertaEvent(0);
    });

    //Ketika KeywordBy Diubah
    $('#KeywordBy').change(function(){
        var KeywordBy = $('#KeywordBy').val();
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Checkin/FormFilter.php',
            data        : {KeywordBy: KeywordBy},
            success     : function(data){
                $('#FormFilter').html(data);
            }
        });
    });

    //Ketika Modal Export Muncul
    $('#ModalExport').on('show.bs.modal', function (e) {
        var id_event            = $('#id_event_fiilter').val();
        var id_event_kategori   = $('#id_event_kateggori_fiilter').val();
        
        //Kirim Data Melalui AJAX
         $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Checkin/FormExport.php',
            data        : {id_event: id_event, id_event_kategori: id_event_kategori},
            success     : function(data){
                $('#FormExport').html(data);
            }
        });
    });

    //Ketika Modal Generate Bib Muncul
    $('#ModalBibGenerateBib').on('show.bs.modal', function (e) {
        var id_event            = $('#id_event_fiilter').val();
        var id_event_kategori   = $('#id_event_kateggori_fiilter').val();
        
        //Kirim Data Melalui AJAX
         $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Checkin/FormBibGenerateBib.php',
            data        : {id_event: id_event, id_event_kategori: id_event_kategori},
            success     : function(data){
                $('#FormBibGenerateBib').html(data);

                //Kosongkan Notifikasi
                $('#NotifikasiibGenerateBib').html('');
            }
        });
    });

    //Proses Generate BIB
    $('#ProsesGenerateBib').submit(function(){

        //Tangkap Data
        var ProsesGenerateBib = $('#ProsesGenerateBib').serialize();

        //Loading
        $('#NotifikasiibGenerateBib').html('<div class="row"><div class="col-12 text-center">Data Sedang Di Proses.<br> Silahkan Tunggu...</div></div>');

        // Efek transisi: fadeOut dulu
        $.ajax({
            type    : 'POST',
            url     : '_Page/Checkin/ProsesGenerateBib.php',
            data    : ProsesGenerateBib,
            success : function(data) {
                $('#NotifikasiibGenerateBib').html(data);
                var NotifikasiibGenerateBibBerhasil=$('#NotifikasiibGenerateBibBerhasil').html();
                if(NotifikasiibGenerateBibBerhasil=="Berhasil"){
                    //tutup modal
                    $('#ModalBibGenerateBib').modal('hide');

                    //Reset Halaman
                    $('#page').val("1");

                    //Tampilkan Data
                    ShowPesertaEvent();

                    //Tampilkan Swal
                    Swal.fire('Berhasil!', 'BIB berhasil di buat!', 'success');

                }
            }
        });
        
    });

    //Modal Kirim Email
    $('#ModalKirimEmail').on('show.bs.modal', function (e) {
        var id_event_kategori = $('#id_event_kateggori_fiilter').val();
        $('#put_id_event_kategori').val(id_event_kategori);
        ShowStatusSendEmail(id_event_kategori);
    });

    //Ketika tombol reset di click
    $('#ResetStatusPengiriman').click(function () {
        $('#NotifikasiKirimEmail').html(`Loading...`);
        var id_event_kategori = $('#id_event_kateggori_fiilter').val();
        //kirim melaluii ajax
        $.ajax({
            type    : 'POST',
            url     : '_Page/Checkin/ProsesResetStatusPengiriman.php',
            data    : {id_event_kategori: id_event_kategori},
            success : function(data) {
                $('#NotifikasiKirimEmail').html(data);
                var NotifikasiKirimEmailBerhasil=$('#NotifikasiKirimEmailBerhasil').html();
                if(NotifikasiKirimEmailBerhasil=="Berhasil"){

                    //Reset Halaman
                    $('#page').val("1");

                    //Tampilkan Data
                    ShowPesertaEvent();

                    //muat ulang info
                    ShowStatusSendEmail(id_event_kategori);

                }
            }
        });
    });
    
    // Proses Kirim Email
    $('#ProsesKirimEmail').submit(function () {
        var id_event_kategori = $('#put_id_event_kategori').val();
        $("#ButtonKirimEmail").prop("disabled", true);

        // Progress Bar HTML
        $('#NotifikasiKirimEmail').html(`
            <div class="progress mb-3" style="height: 25px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" 
                    role="progressbar" id="progressBar" style="width: 0%">0%</div>
            </div>
            <div class="text-center text-dark"><small>Memproses pengiriman email...</small></div>
        `);

        // Jalankan Proses Kirim Email via AJAX (looping per peserta di server)
        $.ajax({
            type: 'POST',
            url: '_Page/Checkin/ProsesKirimEmail.php',
            data: { id_event_kategori: id_event_kategori },
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    // Jalankan progress simulasi
                    var total = response.total;
                    var processed = 0;

                    function processNext() {
                        if (processed < total) {
                            processed++;
                            var progress = Math.round((processed / total) * 100);
                            $('#progressBar').css('width', progress + '%').html(progress + '%');

                            // Update status rekap
                            ShowStatusSendEmail(id_event_kategori);

                            setTimeout(processNext, 200); // jeda simulasi 0.2 detik per kirim
                        } else {
                            $('#NotifikasiKirimEmail').append(`
                                <div class="alert alert-success mt-2 text-center">
                                    Proses pengiriman email selesai.
                                </div>
                            `);
                            $("#ButtonKirimEmail").prop("disabled", false);
                            ShowStatusSendEmail(id_event_kategori);

                            //Reset Halaman
                            $('#page').val("1");

                            //Tampilkan Data
                            ShowPesertaEvent();
                        }
                    }

                    processNext();
                } else {
                    $('#NotifikasiKirimEmail').html('<div class="alert alert-danger">' + response.message + '</div>');
                    $("#ButtonKirimEmail").prop("disabled", false);
                }
            },
            error: function () {
                $('#NotifikasiKirimEmail').html('<div class="alert alert-danger">Terjadi kesalahan server.</div>');
                $("#ButtonKirimEmail").prop("disabled", false);
            }
        });
    });


    // =============================================SCAN QR CODE=================================================
    let html5QrCode;
    let isScanning = false;
    
    // Inisialisasi scanner
    function initScanner() {
        if (typeof Html5Qrcode === 'undefined') {
            console.error('Html5Qrcode library tidak ditemukan!');
            showAlert('error', 'Error', 'Library QR Scanner tidak ditemukan!', false);
            return;
        }
        html5QrCode = new Html5Qrcode("camera_viewer");
        console.log('Scanner initialized');
    }
    
    // Mulai scan QR Code
    function startScan() {
        if (isScanning) {
            console.log('Scanner sudah berjalan');
            return;
        }
        
        console.log('Memulai scanner...');
        Html5Qrcode.getCameras().then(cameras => {
            console.log('Cameras found:', cameras);
            
            if (cameras && cameras.length) {
                const cameraId = cameras.length > 1 ? cameras[1].id : cameras[0].id;
                console.log('Using camera:', cameraId);
                
                html5QrCode.start(
                    cameraId,
                    {
                        fps: 10,
                        qrbox: { width: 250, height: 250 },
                        aspectRatio: 1.0
                    },
                    qrCodeMessage => {
                        console.log('QR Code detected:', qrCodeMessage);
                        onScanSuccess(qrCodeMessage);
                    },
                    errorMessage => {
                        // Ignore scanning errors
                    }
                ).then(() => {
                    isScanning = true;
                    updateCameraView(true);
                    console.log('Scanner started successfully');
                }).catch(err => {
                    console.error("Failed to start scanner:", err);
                    showAlert('error', 'Error', 'Tidak dapat mengakses kamera. Pastikan Anda memberikan izin akses kamera.', false);
                });
            } else {
                console.error('No cameras found');
                showAlert('error', 'Error', 'Tidak ada kamera yang terdeteksi di perangkat ini.', false);
            }
        }).catch(err => {
            console.error("Cannot access cameras:", err);
            showAlert('error', 'Error', 'Tidak dapat mengakses kamera. Pastikan Anda memberikan izin akses kamera.', false);
        });
    }
    
    // Berhenti scan QR Code
    function stopScan() {
        if (!isScanning || !html5QrCode) {
            console.log('Scanner tidak aktif atau tidak tersedia');
            return;
        }
        
        console.log('Menghentikan scanner...');
        html5QrCode.stop().then(() => {
            isScanning = false;
            updateCameraView(false);
            console.log('Scanner stopped successfully');
        }).catch(err => {
            console.error("Gagal menghentikan scanner:", err);
        });
    }
    
    // Update tampilan kamera
    function updateCameraView(isActive) {
        if (isActive) {
            $("#camera_viewer .camera-placeholder").hide();
        } else {
            $("#camera_viewer .camera-placeholder").show();
        }
    }
    
    // Handler ketika QR Code berhasil dipindai
    function onScanSuccess(decodedText) {
        console.log("QR Code berhasil dipindai:", decodedText);
        
        // Berhenti scan setelah berhasil
        stopScan();
        
        // Update tombol ke state stop
        $("#start_scan").find("i").removeClass("bi-stop-circle").addClass("bi-qr-code-scan");
        
        // Kirim data ke server via AJAX
        sendCheckInData(decodedText);
    }
    
    // Kirim data check in ke server
    function sendCheckInData(qrData) {
        console.log('Sending checkin data:', qrData);
        
        // Tampilkan loading
        Swal.fire({
            title: 'Memproses...',
            text: 'Sedang memproses check in peserta',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: '_Page/Checkin/ProsesCheckin.php',
            type: 'POST',
            data: {
                qr_data: qrData
            },
            dataType: 'json',
            timeout: 10000, // 10 detik timeout
            success: function(response) {
                console.log('Server response:', response);
                Swal.close();
                
                if (response.status === 'success') {
                    showAlert('success', 'Berhasil', response.message, qrData);
                } else {
                    showAlert('error', 'Gagal', response.message, true);
                }
                
                // Log debug info jika ada
                if (response.debug) {
                    console.log('Debug info:', response.debug);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    readyState: xhr.readyState,
                    statusCode: xhr.status
                });
                
                Swal.close();
                
                let errorMessage = 'Terjadi kesalahan saat mengirim data. Silakan coba lagi.';
                
                // Coba parsing error response
                if (xhr.responseText) {
                    try {
                        const errorResponse = JSON.parse(xhr.responseText);
                        if (errorResponse.message) {
                            errorMessage = errorResponse.message;
                        }
                        if (errorResponse.debug) {
                            console.log('Server debug:', errorResponse.debug);
                        }
                    } catch (e) {
                        console.log('Raw response:', xhr.responseText);
                        errorMessage = 'Response tidak valid dari server: ' + xhr.responseText.substring(0, 100);
                    }
                }
                
                if (status === 'timeout') {
                    errorMessage = 'Request timeout. Server terlalu lama merespon.';
                } else if (xhr.status === 404) {
                    errorMessage = 'File proses tidak ditemukan. Periksa path URL.';
                } else if (xhr.status === 500) {
                    errorMessage = 'Internal Server Error. Periksa error log server.';
                }
                
                showAlert('error', 'Error', errorMessage, true);
            }
        });
    }
    
    // Fungsi untuk menampilkan SweetAlert
    function showAlert(status, title, text, id_event_peserta) {

        //Tampilkan Modal
        $("#ModalCheckinBerhasil").modal('show');

        //Tempelkan title dan text
        if(status=="error"){
            
            //Jika Error Atau Gagal
            $('#title_icon').html('<i class="bi bi-exclamation-triangle text-danger"></i>'); //Tempelkan Icon Modal
            $('#title_modal').html(title); //Tempelkan Judul Modal
            $('#description_modal').html('<small class="text-danger">'+text+'</small>'); //Tempelkan Keterangan Modal
            $('#BtnShowDetailPeserta').prop('disabled', true); //Enable Tombol
            $('#BtnShowDetailPeserta').attr('data-id', 0); //Tempelkan Nilai id_event_peserta
        }else{

            //jIKA bERHASIL
            $('#title_icon').html('<i class="bi bi-check-circle text-success"></i>'); //Tempelkan Icon Modal
            $('#title_modal').html(title); //Tempelkan Judul Modal
            $('#description_modal').html('<small class="text-dark">'+text+'</small>'); //Tempelkan Keterangan Modal
            $('#BtnShowDetailPeserta').prop('disabled', false); //Enable Tombol
            $('#BtnShowDetailPeserta').attr('data-id', id_event_peserta); //Kosongkan Nilai pada data-id
        }
        
        //Start Scan Lagi
        startScan();
        
        //Reload daftar Peserta
        ShowPesertaEvent();
    }
    
    // Event handler untuk tombol mulai scan
    $("#start_scan").click(function() {
        console.log('Scan button clicked, current state:', isScanning);
        
        if (!isScanning) {
            startScan();
            $(this).find("i").removeClass("bi-qr-code-scan").addClass("bi-stop-circle");
        } else {
            stopScan();
            $(this).find("i").removeClass("bi-stop-circle").addClass("bi-qr-code-scan");
        }
    });
    
    // Event handler untuk pencarian manual
    $("#search_participant").click(function() {
        const searchTerm = $("#inputSearch").val().trim();
        console.log('Manual search:', searchTerm);
        
        if (searchTerm === "") {
            showAlert('warning', 'Peringatan', 'Masukkan ID atau nama peserta terlebih dahulu.', false);
            return;
        }
        
        sendCheckInData(searchTerm);
        $("#ModalCari").modal('hide');
    });
    
    // Event handler untuk enter pada input search
    $("#inputSearch").keypress(function(e) {
        if (e.which === 13) {
            $("#search_participant").click();
        }
    });
    
    // Inisialisasi scanner saat halaman dimuat
    initScanner();
    console.log('Page loaded and scanner initialized');


    //Pada Saat Dilakukan Pencarian
    $('#ProsesPencarianPeserta').on('submit', function(e) {
        e.preventDefault();
        
        // Loading
        $('#hasil_pencarian_peserta').html('<div class="row"><div class="col-12 text-center">Loading...</div></div>');
        
        // Membuat objek FormData
        var formData = new FormData(this);
        // Mengirim data melalui AJAX
        $.ajax({
            url             : '_Page/Checkin/ProsesPencarianPeserta.php',
            type            : 'POST',
            data            : formData,
            contentType     : false,
            processData     : false,
            success: function(response) {
                $('#hasil_pencarian_peserta').html(response);
            }
        });
    });

    // Event delegation untuk btn_save_checkin (karena elemen mungkin dinamis)
    $(document).on('click', '.btn_save_checkin', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var id_event_peserta = $button.data('id'); // Mengambil data-id dari button yang diklik
        
        // Simpan teks asli button
        var originalText = $button.html();
        
        // Loading state
        $button.html('<i class="bi bi-check"></i> Loading...');
        $button.prop('disabled', true);
        
        // Mengirim data melalui AJAX
        $.ajax({
            url             : '_Page/Checkin/ProsesCheckinManual.php',
            type            : 'POST',
            data            : {id_event_peserta: id_event_peserta},
            dataType       : 'json',
            success: function(response) {
                // Reset button state
                $button.prop('disabled', false);
                
                if (response.status === 'success') {
                    // Success state
                    $button.html('<i class="bi bi-check-circle"></i> Check-in Berhasil');
                    $button.removeClass('btn-primary').addClass('btn-success');
                    
                    // Nonaktifkan button setelah berhasil check-in
                    $button.prop('disabled', true);
                    
                    // Tutup modal
                    $('#ModalCari').modal('hide');
                    
                    // Tampilkan Sweet Alert sukses
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Check-in berhasil dilakukan',
                        confirmButtonColor: '#3085d6',
                        confirmButtonText: 'OK'
                    });
                    
                } else {
                    // Error state
                    $button.html(originalText);
                    $button.removeClass('btn-primary').addClass('btn-danger');
                    
                    // Tutup modal
                    $('#ModalCari').modal('hide');
                    
                    // Tampilkan Sweet Alert error
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Gagal check-in: ' + (response.message || 'Terjadi kesalahan'),
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'OK'
                    });
                    
                    // Kembalikan style setelah 2 detik
                    setTimeout(function() {
                        $button.removeClass('btn-danger').addClass('btn-primary');
                    }, 2000);
                }
            },
            error: function(xhr, status, error) {
                // Reset button state
                $button.html(originalText);
                $button.prop('disabled', false);
                $button.removeClass('btn-primary').addClass('btn-danger');
                
                // Tutup modal
                $('#ModalCari').modal('hide');
                
                // Tampilkan Sweet Alert error
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan!',
                    text: 'Terjadi kesalahan: ' + error,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'OK'
                });
                
                // Kembalikan style setelah 2 detik
                setTimeout(function() {
                    $button.removeClass('btn-danger').addClass('btn-primary');
                }, 2000);
            }
        });
    });

    //Ketika Modal Detail Peserta Muncul
    $('#ModalDetailPeserta').on('show.bs.modal', function (e) {

        //Tangkap Data Yang Dipilih
        var id_event_peserta = $(e.relatedTarget).data('id');

        //Panggil Function
        ShowDetailPeserta(id_event_peserta);
        
    });


    
});