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
            background-color: #f3f4f6;
        }

        header {
            background-color: #004aad;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header .logo img {
            height: 40px;
        }

        header nav a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            font-weight: bold;
        }

        main {
            padding: 20px;
            text-align: center;
        }

        .form-section {
            background-color: white;
            padding: 20px;
            margin: 20px auto;
            width: 50%;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }

        label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }

        select, input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .btn-primary {
            background-color: #004aad;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }

        .btn-primary:hover {
            background-color: #00317a;
        }

        footer {
            text-align: center;
            margin-top: 20px;
            background-color: #004aad;
            color: white;
            padding: 10px 0;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">
                <img src="assets/kai-logo.png" alt="Logo KAI">
            </div>
            <nav>
                <a href="#">Beranda</a>
                <a href="#">Layanan</a>
                <a href="#">Preorder</a>
                <a href="#">Login</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="form-section">
            <h1>Klik, Pesan, Berangkat!</h1>
            <p>Solusi Praktis Pesan Tiket Bus Damri Pakai Access by KAI</p>

            <form method="POST" action="proses.php">
                <div class="form-group">
                    <label for="stasiun-asal">Stasiun Asal</label>
                    <select id="stasiun-asal" name="stasiun_asal" required>
                        <option value="" disabled selected>Stasiun Asal</option>
                        <option value="Bandar Lampung">Bandar Lampung</option>
                        <option value="Ketapang (KTP)">Ketapang (KTP)</option>
                        <option value="Labuan Ratu (LAR)">Labuan Ratu (LAR)</option>
                        <option value="Negara Ratu (NRR)">Negara Ratu (NRR)</option>
                        <option value="Sulusuban (SLS)">Sulusuban (SLS)</option>
                        <option value="Tegineneng (TGI)">Tegineneng (TGI)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="stasiun-tujuan">Stasiun Tujuan</label>
                    <select id="stasiun-tujuan" name="stasiun_tujuan" required>
                        <option value="" disabled selected>Stasiun Tujuan</option>
                        <option value="Bandung">Bandung</option>
                        <option value="Jakarta">Jakarta</option>
                        <option value="Surabaya">Surabaya</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal">Tanggal Keberangkatan</label>
                    <input type="date" id="tanggal" name="tanggal" required>
                </div>

                <button type="submit" name="submit" class="btn-primary">Cari Tiket</button>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; 2024 KAI Access. All rights reserved.</p>
    </footer>
</body>
</html>
