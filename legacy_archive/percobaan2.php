<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #F9F9F9;
            color: #333;
        }

        /* Header */
        .header {
            padding: 20px;
            text-align: left;
            background-color: #E0E0E0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            font-size: 20px;
            margin: 0;
        }

        .header p {
            margin: 5px 0 0;
            font-size: 16px;
            color: #555;
        }

        /* Main Container */
        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 50px 20px;
            gap: 30px;
        }

        /* Button Styles */
        .button {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 120px;
            height: 120px;
            background-color: #E6F7FC;
            border: 2px solid #0072CE;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }

        .button img {
            width: 50px;
            height: 50px;
            margin-bottom: 10px;
        }

        .button:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        .button span {
            font-size: 14px;
            color: #0072CE;
            font-weight: bold;
        }

        /* Specific Buttons */
        .topup {
            background-color: #E6F7FC;
        }

        .pesan-tempat {
            background-color: #F4F4F4;
        }

        .ganti-pin {
            background-color: #FFF5E6;
        }

        .logout {
            background-color: #FFCCCC;
            border-color: #FF0000;
        }

        .logout span {
            color: #FF0000;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>Selamat Malam Edi Sukasah</h1>
        <p>KAI P3 | Rp. 772.000</p>
    </div>

    <!-- Main Container -->
    <div class="container">
        <!-- Top Up Button -->
        <div class="button topup">
            <img src="https://via.placeholder.com/50?text=Top+Up" alt="Top Up Icon">
            <span>Top Up</span>
        </div>

        <!-- Pesan Tempat Button -->
        <div class="button pesan-tempat">
            <img src="https://via.placeholder.com/50?text=Pesan" alt="Pesan Tempat Icon">
            <span>Pesan Tempat</span>
        </div>

        <!-- Ganti PIN Button -->
        <div class="button ganti-pin">
            <img src="https://via.placeholder.com/50?text=Pin" alt="Ganti PIN Icon">
            <span>Ganti PIN</span>
        </div>

        <!-- Logout Button -->
        <div class="button logout">
            <img src="https://via.placeholder.com/50?text=Logout" alt="Logout Icon">
            <span>Logout</span>
        </div>
    </div>
</body>
</html>
