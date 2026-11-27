<div class="modal fade" id="ModalFilter" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter">
                <input type="hidden" name="page" id="page" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="batas">
                                <small>Limit/Batas</small>
                            </label>
                        </div>
                        <div class="col-8">
                            <select name="batas" id="batas" class="form-control">
                                <option value="5">5</option>
                                <option selected value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="250">250</option>
                                <option value="500">500</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="id_event_fiilter">
                                <small>Event</small>
                            </label>
                        </div>
                        <div class="col-8">
                            <select name="id_event" id="id_event_fiilter" class="form-control">
                                <option value="">Pilih</option>
                                <?php
                                    $query_event = mysqli_query($Conn, "SELECT id_event, nama_event FROM event ORDER BY id_event DESC");
                                    while ($data_event = mysqli_fetch_array($query_event)) {
                                        $id_event       = $data_event['id_event'];
                                        $nama_event     = $data_event['nama_event'];
                                        echo '<option value="'.$id_event.'">'.$nama_event.'</option>';
                                    }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="id_event_kateggori_fiilter">
                                <small>Kategori Event</small>
                            </label>
                        </div>
                        <div class="col-8">
                            <select name="id_event_kategori" id="id_event_kateggori_fiilter" class="form-control">
                                <option value="">Pilih</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="KeywordBy">
                                <small>Dasar Pencarian</small>
                            </label>
                        </div>
                        <div class="col-8">
                            <select name="keyword_by" id="KeywordBy" class="form-control">
                                <option value="">Pilih</option>
                                <option value="nama">Nama</option>
                                <option value="email">Email</option>
                                <option value="bib">BIB</option>
                                <option value="datetime_scan">Datetime Scan</option>
                                <option value="status">Status Pembayaran</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4">
                            <label for="keyword">
                                <small>Pencarian</small>
                            </label>
                        </div>
                        <div class="col-8" id="FormFilter">
                            <input type="text" name="keyword" id="keyword" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success btn-rounded">
                        <i class="bi bi-save"></i> Filter
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="ModalCari" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark">
                    <i class="bi bi-arrow-down-right"></i> Checkin Peserta (Manual)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <form action="javascript:voiid(0);" id="ProsesPencarianPeserta">
                            <label for="keyword_peserta">
                                <small>NamaPeserta / Alamat Email</small>
                            </label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="keyword_peserta" id="keyword_peserta">
                                <button type="submit" class="btn btn-md btn-primary">
                                    <i class="bi bi-search"></i> Cari
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="row mb-3 border-1 border-bottom">
                    <div class="col-md-12 mb-3">
                        <!-- Interval -->
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12" id="hasil_pencarian_peserta">
                        <!-- Hasil Pencarian Peserta Akan Muncul Disini -->
                        <div class="alert alert-warning">
                            Belum Ada Hasil Pencarian Yang Ditampilkan
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalExport" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Checkin/ProsesExport.php" method="GET" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Export Data Checkin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12" id="FormExport">
                            <!-- Form Export Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" disabled class="btn btn-success btn-rounded" id="ButtonExport">
                        <i class="bi bi-download"></i> Export
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalBibGenerateBib" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesGenerateBib" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-arrow-clockwise"></i> Generate BIB Peserta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-12 mb-3" id="FormBibGenerateBib">
                            <!-- Form Generate Bib Akan Muncul Disini -->
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12 mb-3" id="NotifikasiibGenerateBib">
                            <!-- Notifikasi Generate Bib Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" disabled class="btn btn-success btn-rounded" id="ButtonGenerateBib">
                        <i class="bi bi-check-circle"></i> Generate
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalKirimEmail" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesKirimEmail" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-send"></i> Kirim QR & BIB Peserta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_event_kategori" id="put_id_event_kategori">
                    <div class="row mb-3">
                        <div class="col-5"><small>Total Data</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-6"><small id="put_total_data" class="text-info">0</small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-5"><small>Email Terkirim</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-6"><small id="put_email_terkirim" class="text-info">0</small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-5"><small>Email Kosong</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-6"><small id="put_email_kosong" class="text-danger">0</small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-5"><small>BIB Kosong</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-6"><small id="put_bib_kosong" class="text-danger">0</small></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12 mb-3" id="NotifikasiKirimEmail">
                            <!-- Notifikasi Kirim Email Akan Muncul Disini -->
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12 mb-3 text-center">
                            <a href="javascript:void(0);" id="ResetStatusPengiriman"><i class="bi bi-repeat"></i> Reset Log Pengiriman</a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" disabled class="btn btn-success btn-rounded" id="ButtonKirimEmail">
                        <i class="bi bi-send"></i> Kirim
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalCheckinBerhasil" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
           <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> Status Checkin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-12 text-center">
                        <h1 id="title_icon"></h1>
                        <b id="title_modal"></b>
                        <p id="description_modal"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer" id="FooterCheckinBerhasil">
                <button type="button" disabled class="btn btn-primary btn-rounded" id="BtnShowDetailPeserta" data-bs-toggle="modal" data-bs-target="#ModalDetailPeserta" data-id="">
                    <i class="bi bi-arrow-up-right"></i> Lihat Peserta
                </button>
                <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalDetailPeserta" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
           <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-info-circle"></i> Detail Peserta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12" id="FormDetailPeserta">
                        <!-- Form Detail Peserta -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>