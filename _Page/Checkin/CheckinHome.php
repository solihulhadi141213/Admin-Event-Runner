<section class="section dashboard">
    <div class="row">
        <div class="col-md-12">
            <?php
                echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">';
                echo '  <small>';
                echo '      <code class="text-dark">';
                echo '          Halaman event digunakan untuk mengelola proses checkin peserta.';
                echo '          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                echo '      </code>';
                echo '  </small>';
                echo '</div>';
            ?>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-8 mb-3">
                            <b class="card-title">Scan QR Peserta</b>
                        </div>
                        <div class="col-4 mb-3 text-end">
                            <button type="button" class="btn btn-md btn-info btn-floating" data-bs-toggle="modal" data-bs-target="#ModalCari">
                                <i class="bi bi-search"></i>
                            </button>
                            <button type="button" class="btn btn-md btn-primary btn-floating" id="start_scan">
                                <i class="bi bi-qr-code-scan"></i>
                            </button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 mb-3 text-center" id="camera_viewer">
                            <div class="camera-placeholder">
                                <i class="bi bi-camera-video-off" style="font-size: 48px;"></i>
                                <p class="mt-2">Kamera belum diaktifkan</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        <div class="col-8">
                            <b class="card-title"># Daftar Peserta</b>
                        </div>
                        <div class="col-4 text-end">
                            <button type="button" class="btn btn-md btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalFilter">
                                <i class="bi bi-filter"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3 border-1 border-bottom">
                        <div class="col-12 mb-3 text-center">
                            <span id="title_data_tabel">
                                <!-- Titla Tabel Akan Muncul Disini -->
                            </span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="table table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th><b>No</b></th>
                                            <th><b>Tgl.Daftar</b></th>
                                            <th><b>Nama Peserta</b></th>
                                            <th><b>Email</b></th>
                                            <th><b>BIB</b></th>
                                            <th><b>Status</b></th>
                                            <th><b>Check In</b></th>
                                            <th><b>Send QR</b></th>
                                        </tr>
                                    </thead>
                                    <tbody id="TabelPeserta">
                                        <tr>
                                            <td class="text-center" colspan="9">
                                                <small>Loading...</small>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12 mb-3" id="button_option_table">
                            <!-- Opsi Tombol Lain Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="row">
                        <div class="col-6">
                            <small id="data_count">
                                Count : 0 Record
                            </small>
                        </div>
                        <div class="col-6 text-end">
                            <button type="button" class="btn btn-sm btn-outline-info btn-floating" id="prev_button">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <button type="button" disabled class="btn btn-sm btn-outline-info btn-rounded" id="page_info">
                                Page 0 / 0
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info btn-floating" id="next_button">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>