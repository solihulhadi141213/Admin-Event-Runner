// Grafik Pendaftaran Member
$(document).ready(function () {
    const dataUrl = '_Page/Dashboard/GrafikPendaftaranMember.php';
    const $container = $('#GrafikPendaftaranMember');

    // Ambil data grafik dari backend
    $.ajax({
        url: dataUrl,
        method: 'GET',
        beforeSend: function () {
            $container.html(
                '<div class="text-center py-5 text-muted">' +
                    '<div class="spinner-border spinner-border-sm text-primary me-2" role="status">' +
                        '<span class="visually-hidden">Loading...</span>' +
                    '</div>' +
                    '<small>Memuat grafik pendaftaran member...</small>' +
                '</div>'
            );
        },
        success: function (response) {
            $container.empty();

            // Inisialisasi opsi ApexCharts
            var options = {
                chart: {
                    type: 'area',
                    height: 370,
                    toolbar: {
                        show: false
                    }
                },
                series: [{
                    name: 'Pendaftaran Member',
                    data: response
                }],
                xaxis: {
                    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    title: {
                        text: 'Bulan'
                    }
                },
                yaxis: {
                    title: {
                        text: 'Jumlah Pendaftaran'
                    }
                },
                title: {
                    text: 'Pendaftaran Member Baru',
                    align: 'center'
                }
            };

            // Render chart ke elemen HTML
            var chart = new ApexCharts(document.querySelector('#GrafikPendaftaranMember'), options);
            chart.render();
        },
        error: function (error) {
            console.error('Gagal mengambil data:', error);
            $container.html(
                '<div class="alert alert-danger mb-0 text-center">' +
                    '<small>Gagal memuat grafik pendaftaran member.</small>' +
                '</div>'
            );
        }
    });
});
