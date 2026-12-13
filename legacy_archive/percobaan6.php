<?php
    include "koneksi.php";

    // Periksa koneksi database
    if (!$koneksi) {
        die("Connection failed: " . mysqli_connect_error());
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Ambil data dari form
        $kodeKai = $_POST['kodeKai'];
        $namaKai = $_POST['namaKai'];
        $asal = $_POST['asal'];
        $tujuan = $_POST['tujuan'];
        $harga = $_POST['harga'];
        $tanggal_berangkat = $_POST['tanggal_berangkat'];
        $jam_berangkat = $_POST['jam_berangkat'];
        $jam_tiba = $_POST['jam_tiba'];
        $status = 'Tersedia';
        $jumlah = 0;

        // Perintah SQL untuk menyimpan data
        $sql = "INSERT INTO train (kodeKai, namaKai, asal, tujuan, harga, tanggal_berangkat, jam_berangkat, jam_tiba, status, jumlah) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        // Siapkan query
        $stmt = $koneksi->prepare($sql);

        // Cek apakah prepare() berhasil
        if ($stmt === false) {
            die("SQL Prepare Error: " . $koneksi->error);
        }

        // Bind parameter
        $stmt->bind_param("sssssssssi", $kodeKai, $namaKai, $asal, $tujuan, $harga, $tanggal_berangkat, $jam_berangkat, $jam_tiba, $status, $jumlah);

        // Eksekusi query
        if ($stmt->execute()) {
            echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'Berhasil!',
            text: 'Jadwal berhasil ditambahkan!',
            icon: 'success',
            customClass: {
                confirmButton: 'swal-button-custom' // Tambahkan class khusus
            }
        }).then(() => {
            window.location.href = 'jadwal.php';
        });
    });
</script>";

        } else {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Gagal!',
                        text: 'Gagal menambahkan jadwal: " . $stmt->error . "',
                        icon: 'error'
						customClass: {
                confirmButton: 'swal-button-custom' // Tambahkan class khusus
            }
                    });
                });
            </script>";
        }

        // Menutup statement
        $stmt->close();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Swal.fire Example</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="button-container">
        <button type="submit">Simpan Jadwal</button>
        <button type="button" onclick="window.history.back();"><i class="fas fa-arrow-left"></i> Kembali</button>
    </div>
</body>
</html>
