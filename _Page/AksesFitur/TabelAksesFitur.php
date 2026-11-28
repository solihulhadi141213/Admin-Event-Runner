<?php
    //koneksi dan session
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set("Asia/Jakarta");
    //Validasi Session Akses Masih ADa
    if(empty($SessionIdAkses)){
        echo '<div class="card">';
        echo '  <div class="card-body text-center">';
        echo '      <small class="text-muted">';
        echo '          Sesi akses sudah berakhir, silahkan login ulang!';
        echo '      </small>';
        echo '  </div>';
        echo '</div>';
    }else{
        //Keyword_by
        if(!empty($_POST['keyword_by'])){
            $keyword_by=$_POST['keyword_by'];
        }else{
            $keyword_by="";
        }
        //keyword
        if(!empty($_POST['keyword'])){
            $keyword=$_POST['keyword'];
        }else{
            $keyword="";
        }
        //batas
        if(!empty($_POST['batas'])){
            $batas=$_POST['batas'];
        }else{
            $batas="10";
        }
        //ShortBy
        if(!empty($_POST['ShortBy'])){
            $ShortBy=$_POST['ShortBy'];
            if($ShortBy=="ASC"){
                $NextShort="DESC";
            }else{
                $NextShort="ASC";
            }
        }else{
            $ShortBy="DESC";
            $NextShort="ASC";
        }
        //OrderBy
        if(!empty($_POST['OrderBy'])){
            $OrderBy=$_POST['OrderBy'];
        }else{
            $OrderBy="id_akses_fitur";
        }
        //Atur Page
        if(!empty($_POST['page'])){
            $page=$_POST['page'];
            $posisi = ( $page - 1 ) * $batas;
        }else{
            $page="1";
            $posisi = 0;
        }
        //Whitelist kolom yang diperbolehkan untuk mencegah SQL injection
        $allowedColumns=['kategori','nama','kode','keterangan'];
        $safeSearchBy=in_array($keyword_by, $allowedColumns) ? $keyword_by : 'nama';
        $allowedOrder=['kategori','nama','kode','keterangan','id_akses_fitur'];
        $safeOrder=in_array($OrderBy, $allowedOrder) ? $OrderBy : 'id_akses_fitur';
        $allowedShort=['ASC','DESC'];
        $safeShort=in_array($ShortBy, $allowedShort) ? $ShortBy : 'DESC';

        if(empty($keyword_by)){
            if(empty($keyword)){
                $stmtJml=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur");
                $stmtJml->execute();
                $ResultJml=$stmtJml->get_result();
                $jml_data=$ResultJml->num_rows;
                $stmtJml->close();
            }else{
                $stmtJml=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE kategori LIKE ? OR nama LIKE ? OR kode LIKE ? OR keterangan LIKE ?");
                $likeKeyword="%".$keyword."%";
                $stmtJml->bind_param("ssss", $likeKeyword, $likeKeyword, $likeKeyword, $likeKeyword);
                $stmtJml->execute();
                $ResultJml=$stmtJml->get_result();
                $jml_data=$ResultJml->num_rows;
                $stmtJml->close();
            }
        }else{
            if(empty($keyword)){
                $stmtJml=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur");
                $stmtJml->execute();
                $ResultJml=$stmtJml->get_result();
                $jml_data=$ResultJml->num_rows;
                $stmtJml->close();
            }else{
                $stmtJml=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE $safeSearchBy LIKE ?");
                $likeKeyword="%".$keyword."%";
                $stmtJml->bind_param("s", $likeKeyword);
                $stmtJml->execute();
                $ResultJml=$stmtJml->get_result();
                $jml_data=$ResultJml->num_rows;
                $stmtJml->close();
            }
        }
        //Mengatur Halaman
        $JmlHalaman = ceil($jml_data/$batas); 
        $prev=$page-1;
        $next=$page+1;
        if($next>$JmlHalaman){
            $next=$page;
        }else{
            $next=$page+1;
        }
        if($prev<"1"){
            $prev="1";
        }else{
            $prev=$page-1;
        }
?>
    <script>
        //ketika klik next
        $('#NextPage').click(function() {
            var page=$('#NextPage').val();
            $('#page').val(page);
            filterAndLoadTable();
        });
        //Ketika klik Previous
        $('#PrevPage').click(function() {
            var page = $('#PrevPage').val();
            $('#page').val(page);
            filterAndLoadTable();
        });
    </script>
    <?php
        if(empty($jml_data)){
            echo '<div class="card">';
            echo '  <div class="card-body text-center">';
            echo '      <small class="text-muted">';
            echo '          Tidak Ada Data Fitur Yang Dapat Ditampilkan';
            echo '      </small>';
            echo '  </div>';
            echo '</div>';
        }else{
            $no = 1+$posisi;
            //KONDISI PENGATURAN MASING FILTER
            if(empty($keyword_by)){
                if(empty($keyword)){
                    $stmtQuery=$Conn->prepare("SELECT*FROM akses_fitur ORDER BY $safeOrder $safeShort LIMIT ?, ?");
                    $stmtQuery->bind_param("ii", $posisi, $batas);
                    $stmtQuery->execute();
                    $query_result=$stmtQuery->get_result();
                }else{
                    $stmtQuery=$Conn->prepare("SELECT*FROM akses_fitur WHERE kategori LIKE ? OR nama LIKE ? OR kode LIKE ? OR keterangan LIKE ? ORDER BY $safeOrder $safeShort LIMIT ?, ?");
                    $likeKeyword="%".$keyword."%";
                    $stmtQuery->bind_param("ssssii", $likeKeyword, $likeKeyword, $likeKeyword, $likeKeyword, $posisi, $batas);
                    $stmtQuery->execute();
                    $query_result=$stmtQuery->get_result();
                }
            }else{
                if(empty($keyword)){
                    $stmtQuery=$Conn->prepare("SELECT*FROM akses_fitur ORDER BY $safeOrder $safeShort LIMIT ?, ?");
                    $stmtQuery->bind_param("ii", $posisi, $batas);
                    $stmtQuery->execute();
                    $query_result=$stmtQuery->get_result();
                }else{
                    $stmtQuery=$Conn->prepare("SELECT*FROM akses_fitur WHERE $safeSearchBy LIKE ? ORDER BY $safeOrder $safeShort LIMIT ?, ?");
                    $likeKeyword="%".$keyword."%";
                    $stmtQuery->bind_param("sii", $likeKeyword, $posisi, $batas);
                    $stmtQuery->execute();
                    $query_result=$stmtQuery->get_result();
                }
            }
            while ($data = mysqli_fetch_array($query_result)) {
                $id_akses_fitur= $data['id_akses_fitur'];
                $kategori= $data['kategori'];
                $nama= $data['nama'];
                $kode= $data['kode'];
                $keterangan= $data['keterangan'];
                //Jumlah Pengguna
    ?>
                <div class="card hover-shadow">
                    <div class="card-body">
                        <div class="filter">
                            <a class="icon text-secondary" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-three-dots"></i>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow" style="">
                                <li class="dropdown-header text-start">
                                    <h6>Option</h6>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalDetail" data-id="<?php echo "$id_akses_fitur"; ?>">
                                        <i class="bi bi-info-circle"></i> Detail
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditFitur" data-id="<?php echo "$id_akses_fitur"; ?>">
                                        <i class="bi bi-pencil"></i> Edit Fitur
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalHapusFitur" data-id="<?php echo "$id_akses_fitur"; ?>">
                                        <i class="bi bi-x"></i> Hapus Fitur
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <b>
                                    <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalDetail" data-id="<?php echo "$id_akses_fitur"; ?>">
                                        <?php echo "$no. $nama"; ?>
                                    </a>
                                </b>
                            </div>
                            <div class="col-md-12">
                                <ul>
                                    <li>
                                        <small>
                                            Kategori : <small class="text-muted"><?php echo $kategori; ?></small>
                                        </small>
                                    </li>
                                    <li>
                                        <small>
                                            Kode : <small class="text-muted"><?php echo $kode; ?></small>
                                        </small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
    <?php
                $no++; 
            }
        }
    ?>
    <div class="row">
        <div class="col-md-12 text-center">
            <div class="btn-group shadow-0" role="group" aria-label="Basic example">
                <button class="btn btn-md btn-grayish" id="PrevPage" value="<?php echo $prev;?>">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button class="btn btn-md btn-outline-grayish">
                    <?php echo "$page of $JmlHalaman"; ?>
                </button>
                <button class="btn btn-md btn-grayish" id="NextPage" value="<?php echo $next;?>">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>
<?php } ?>
