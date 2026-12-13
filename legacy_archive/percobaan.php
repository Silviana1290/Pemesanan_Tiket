<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Tiket</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f9;
        }

        .sidebar {
            width: 300px;
            background-color: #004a8f;
            color: #fff;
            padding: 20px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group select,
        .form-group input[type="date"] {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 5px;
        }

        .form-group input[type="date"] {
            background-color: #fff;
            color: #333;
        }

        .form-group select {
            background-color: #f4f4f9;
            color: #333;
        }

        .form-group .btn {
            width: 100%;
            padding: 10px;
            background-color: #ff9500;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }

        .form-group .btn:hover {
            background-color: #e57c00;
        }

        .cek-booking {
            text-align: center;
            margin-top: 20px;
        }

        .cek-booking a {
            color: #ff9500;
            text-decoration: none;
            font-weight: bold;
        }

        .cek-booking a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Pemesanan Tiket</h2>
    <form action="proses_pemesanan.php" method="POST">
        <div class="form-group">
            <label for="stasiun_asal">Stasiun Asal</label>
            <select id="stasiun_asal" name="stasiun_asal" required>
                <option value="" disabled selected>Pilih Stasiun Asal</option>
                <option value="Jakarta">Jakarta</option>
                <option value="Bandung">Bandung</option>
                <option value="Surabaya">Surabaya</option>
                <!-- Tambahkan opsi lainnya -->
            </select>
        </div>
        <div class="form-group">
            <label for="stasiun_tujuan">Stasiun Tujuan</label>
            <select id="stasiun_tujuan" name="stasiun_tujuan" required>
                <option value="" disabled selected>Pilih Stasiun Tujuan</option>
                <option value="Jakarta">Jakarta</option>
                <option value="Bandung">Bandung</option>
                <option value="Surabaya">Surabaya</option>
                <!-- Tambahkan opsi lainnya -->
            </select>
        </div>
        <div class="form-group">
            <label for="tanggal">Tanggal Berangkat</label>
            <input type="date" id="tanggal" name="tanggal" required>
        </div>
        <div class="form-group">
            <label for="dewasa">Dewasa</label>
            <select id="dewasa" name="dewasa" required>
                <option value="1">1 Dewasa</option>
                <option value="2">2 Dewasa</option>
                <option value="3">3 Dewasa</option>
            </select>
        </div>
        <div class="form-group">
            <label for="infant">Infant</label>
            <select id="infant" name="infant" required>
                <option value="0">0 Infant</option>
                <option value="1">1 Infant</option>
                <option value="2">2 Infant</option>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" class="btn">Pesan & Cari Kereta</button>
        </div>
    </form>
    <div class="cek-booking">
        <a href="cek_kode_booking.php">Cek Kode Booking</a>
    </div>
</div>

</body>
</html>
