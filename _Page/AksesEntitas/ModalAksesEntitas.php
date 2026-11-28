<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter">
                <input type="hidden" name="page" id="page">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col col-md-4">
                            <label for="batas">
                                <small>Limit/Batas</small>
                            </label>
                        </div>
                        <div class="col col-md-8">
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
                        <div class="col col-md-4">
                            <label for="OrderBy">
                                <small>Mode Urutan</small>
                            </label>
                        </div>
                        <div class="col col-md-8">
                            <select name="OrderBy" id="OrderBy" class="form-control">
                                <option value="">Pilih</option>
                                <option value="akses">Nama Entitas</option>
                                <option value="keterangan">Keterangan</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-4">
                            <label for="ShortBy">
                                <small>Tipe Urutan</small>
                            </label>
                        </div>
                        <div class="col col-md-8">
                            <select name="ShortBy" id="ShortBy" class="form-control">
                                <option value="ASC">A To Z</option>
                                <option selected value="DESC">Z To A</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="KeywordBy">
                                <small>Dasar Pencarian</small>
                            </label>
                        </div>
                        <div class="col-md-8">
                            <select name="KeywordBy" id="KeywordBy" class="form-control">
                                <option value="">Pilih</option>
                                <option value="akses">Nama Entitas</option>
                                <option value="keterangan">Keterangan</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col col-md-4">
                            <label for="keyword">
                                <small>Kata Kunci</small>
                            </label>
                        </div>
                        <div class="col col-md-8" id="FormFilter">
                            <input type="text" name="keyword" id="keyword" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success btn-rounded">
                        <i class="bi bi-check"></i> Tampilkan
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalTambahAksesEntitas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambahAksesEntitas" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Akses Entitas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="akses">Nama Entitas <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <small class="text-muted" id="akses_length">0/20</small>
                                </span>
                                <input type="text" class="form-control" name="akses" id="akses" maxlength="255" autofocus>
                            </div>
                            <small class="text-muted">
                                Nama level akses, unit kerja atau bisa diisi dengan nama jabatan.
                            </small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="keterangan">Keterangan <span class="text-danger">*</span></label>
                        </div>
                        <div class="col-md-9">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <small class="text-muted" id="keterangan_length">0/200</small>
                                </span>
                                <input type="text" class="form-control" name="keterangan" id="keterangan">
                            </div>
                            <small class="text-muted">
                                Gambaran umum tugas dan fungsi entitas tersebut.
                            </small>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-12 mb-2">
                            <label class="form-label mb-0">Ijin Akses</label>
                        </div>
                        <div class="col-md-12">
                            <?php
                            // Cek apakah ada data fitur akses
                            $stmtJml = $Conn->prepare("SELECT id_akses_fitur FROM akses_fitur LIMIT 1");
                            $stmtJml->execute();
                            $resultJml = $stmtJml->get_result();
                            $adaFitur = ($resultJml && $resultJml->num_rows > 0);
                            $stmtJml->close();

                            if (!$adaFitur) {
                                echo '<div class="row">';
                                echo '  <div class="col-md-12 text-center">';
                                echo '      <small class="text-danger">Belum Ada Data Fitur Akses Yang Dibuat</small>';
                                echo '  </div>';
                                echo '</div>';
                            } else {
                                echo '<div class="accordion" id="accordionExample">';
                                $no_kategori = 1;

                                $stmtKategoriFitur = $Conn->prepare("SELECT DISTINCT kategori FROM akses_fitur WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
                                $stmtKategoriFitur->execute();
                                $qryKategoriFitur = $stmtKategoriFitur->get_result();

                                $stmtFitur = $Conn->prepare("SELECT id_akses_fitur, kode, nama, kategori, keterangan FROM akses_fitur WHERE kategori = ? ORDER BY nama ASC");

                                while ($dataKategori = $qryKategoriFitur->fetch_assoc()) {
                                    $kategoriRaw = (string) $dataKategori['kategori'];
                                    $kategoriSafe = htmlspecialchars($kategoriRaw, ENT_QUOTES, 'UTF-8');

                                    echo '<div class="accordion-item">';
                                    echo '  <h2 class="accordion-header" id="heading' . $no_kategori . '">';
                                    echo '      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse' . $no_kategori . '" aria-expanded="false" aria-controls="collapse' . $no_kategori . '">';
                                    echo '          <small class="fw-semibold">' . $no_kategori . '. ' . $kategoriSafe . '</small>';
                                    echo '      </button>';
                                    echo '  </h2>';
                                    echo '  <div id="collapse' . $no_kategori . '" class="accordion-collapse collapse" aria-labelledby="heading' . $no_kategori . '" data-bs-parent="#accordionExample">';
                                    echo '      <div class="accordion-body">';
                                    echo '          <div class="form-check mb-2">';
                                    echo '              <input type="checkbox" class="form-check-input KelasKategori" id="IdKategori' . $no_kategori . '" value="' . $no_kategori . '">';
                                    echo '              <label class="form-check-label" for="IdKategori' . $no_kategori . '"><small class="fw-semibold">Pilih Semua</small></label>';
                                    echo '          </div>';
                                    echo '          <ul class="list-unstyled ms-3 mb-0">';

                                    $stmtFitur->bind_param("s", $kategoriRaw);
                                    $stmtFitur->execute();
                                    $qryFitur = $stmtFitur->get_result();

                                    while ($dataFitur = $qryFitur->fetch_assoc()) {
                                        $idAksesFitur = (int) $dataFitur['id_akses_fitur'];
                                        $namaSafe = htmlspecialchars((string) $dataFitur['nama'], ENT_QUOTES, 'UTF-8');
                                        $keteranganSafe = htmlspecialchars((string) $dataFitur['keterangan'], ENT_QUOTES, 'UTF-8');
                                        $kodeSafe = htmlspecialchars((string) $dataFitur['kode'], ENT_QUOTES, 'UTF-8');

                                        echo '<li class="mb-1">';
                                        echo '  <div class="form-check">';
                                        echo '      <input type="checkbox" name="rules[]" class="form-check-input ListFitur" data-kategori="' . $no_kategori . '" kategori="' . $no_kategori . '" id="IdFitur' . $idAksesFitur . '" value="' . $idAksesFitur . '">';
                                        echo '      <label class="form-check-label" for="IdFitur' . $idAksesFitur . '" title="' . $keteranganSafe . '">';
                                        echo '          <small class="text-muted">' . $namaSafe . ' <span class="text-secondary">(' . $kodeSafe . ')</span></small>';
                                        echo '      </label>';
                                        echo '  </div>';
                                        echo '</li>';
                                    }

                                    echo '          </ul>';
                                    echo '      </div>';
                                    echo '  </div>';
                                    echo '</div>';
                                    $no_kategori++;
                                }

                                $stmtFitur->close();
                                $stmtKategoriFitur->close();
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12 text-center" id="NotifikasiTambahAksesEntitas">
                            <!-- Loading proses akan tampil disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success btn-rounded">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalDetailEntitas" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark">
                    <i class="bi bi-info-circle"></i> Detail Entitas Akses
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12" id="FormDetailEntitas"></div>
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

<div class="modal fade" id="ModalHapusAksesEntitas" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusAksesEntitas" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-trash"></i> Hapus Akses Entitas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12" id="FormHapusAksesEntitas"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 text-center" id="NotifikasiHapusAksesEntitas"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success btn-rounded">
                        <i class="bi bi-check"></i> Ya, Hapus
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tidak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalEditAksesEntitas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEditAksesEntitas" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-pencil"></i> Edit Akses Entitas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12" id="FormEditAksesEntitas"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-12" id="NotifikasiEditAksesEntitas"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success btn-rounded">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-dark btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>