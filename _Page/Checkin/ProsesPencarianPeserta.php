<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    //Tangkap Kata Kunci
    if(empty($_POST['keyword_peserta'])){
        echo '
            <div class="alert alert-warning">
                Belum Ada Hasil Pencarian Yang Ditampilkan.
            </div>
        ';
    }else{
        $keyword_peserta = $_POST['keyword_peserta'];

        //Cari peserta
        $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta FROM event_peserta WHERE nama like '%$keyword_peserta%' OR email like '%$keyword_peserta%'"));

        //Jika Tiidak Diitemukan
        if(empty($jml_data)){
            echo '
                <div class="alert alert-warning">
                    Tidak ada data peserta yang ditemukan!
                </div>
            ';
        }else{
            $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE nama like '%$keyword_peserta%' OR email like '%$keyword_peserta%' ORDER BY id_event_peserta ASC LIMIT 1, 5");
            while ($data = mysqli_fetch_array($query)) {
                $id_event_peserta = $data['id_event_peserta'];
                $id_event = $data['id_event'];
                $id_event_kategori = $data['id_event_kategori'];
                $nama = $data['nama'];
                $email = $data['email'];

                //Buka nama event dan kategori
                $nama_event = GetDetailData($Conn, 'event', 'id_event', $id_event, 'nama_event');
                $kategori = GetDetailData($Conn, 'event_kategori', 'id_event', $id_event, 'kategori');

                //Cek apakah sudah checkin
                $id_event_checkin = GetDetailData($Conn, 'event_checkin', 'id_event_peserta', $id_event_peserta, 'id_event_checkin');

                if(empty($id_event_checkin)){
                    $button_checkin='
                        <button type="button" class="btn btn-sm btn-outline-primary btn_save_checkin" data-id="'.$id_event_peserta.'">
                            Check In <i class="bi bi-chevron-right"></i>
                        </button>
                    ';
                }else{
                    $button_checkin='
                        <button type="button" disabled class="btn btn-sm btn-info">
                            Check In <i class="bi bi-chevron-right"></i>
                        </button>
                    ';
                }

                //Tampilkan Data
                echo '
                    <div class="row mb-3 border-1 border-bottom">
                        <div class="col-8 mb-3">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <small>
                                        '.$nama.' <br> <small>'.$email.'</small>
                                    </small>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <small>
                                        '.$nama_event.' <br> <small>'.$kategori.'</small>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-4 mb-3 text-end">'.$button_checkin.'</div>
                    </div>
                ';
            }
        }
    }

?>