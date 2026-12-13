<?php
// order_tiket.php
?>

<div id="carijadwal2">
    <button id="close">close</button>
    <header id="rheader">
        <h1>Cari Jadwal</h1>
    </header>
    <form id="rform" method="POST" action="hasilpencarian.php">
        <label>Tanggal &#40;tanggal&#45;bulan&#45;tahun&#41;</label><br>
        <?php
            echo "<select name='tanggal'>";
            for ($i = 1; $i <= 31; $i++) {
                echo "<option value='$i'>$i</option>";
            }
            echo "</select>&#45;";
            echo "<select name='bulan'>";
            for ($i = 1; $i <= 12; $i++) {
                echo "<option value='$i'>$i</option>";
            }
            echo "</select>&#45;";
            echo "<select name='tahun'>";
            for ($i = 2016; $i <= 2020; $i++) {
                echo "<option value='$i'>$i</option>";
            }
            echo "</select>";
        ?><br>
        <label>Asal</label><br>
        <select id="roption" name="asal">
            <option value="Yogyakarta &#45; Stasiun Tugu">Yogyakarta &#45; Stasiun Tugu</option>
            <option value="Bandung &#45; Stasiun Hall">Bandung &#45; Stasiun Hall</option>
            <option value="Semarang &#45; Stasiun Semarang Tawang">Semarang &#45; Stasiun Semarang Tawang</option>
            <option value="Malang &#45; Stasiun Malang Kotabaru">Malang &#45; Stasiun Malang Kotabaru</option>
            <option value="Surabaya &#45; Stasiun Semut">Surabaya &#45; Stasiun Semut</option>
        </select><br>
        <label>Tujuan</label><br>
        <select id="roption" name="tujuan">
            <option value="Yogyakarta &#45; Stasiun Tugu">Yogyakarta &#45; Stasiun Tugu</option>
            <option value="Bandung &#45; Stasiun Hall">Bandung &#45; Stasiun Hall</option>
            <option value="Semarang &#45; Stasiun Semarang Tawang">Semarang &#45; Stasiun Semarang Tawang</option>
            <option value="Malang &#45; Stasiun Malang Kotabaru">Malang &#45; Stasiun Malang Kotabaru</option>
            <option value="Surabaya &#45; Stasiun Semut">Surabaya &#45; Stasiun Semut</option>
        </select><br>
        <button id="lbutton" type="submit" name="cari">Cari</button>
    </form>
</div>

<div id="menulogin2">
    <button id="cls">close</button>
    <header id="lheader">
        <h1>Login to TranSys</h1>
    </header>
    <center>
        <form id="lform" method="POST" action="proses/sesi_login.php">
            <input id="linput" type="text" name="username" placeholder="Username" /><br>
            <input id="linput" type="password" name="password" placeholder="Password" /><br>
            <button id="lbutton" type="submit" name="login">Login</button>
        </form>
    </center>
</div>

<article class="hasil">
    <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tgl = $_POST['tanggal'];
            $bln = $_POST['bulan'];
            $thn = $_POST['tahun'];
            $tujuan = $_POST['tujuan'];
            $asal = $_POST['asal'];

            $database = mysqli_connect("localhost", "root", "", "usertransys");

            if (!$database) {
                die("Database connection failed: " . mysqli_connect_error());
            }

            $get = mysqli_query($database, "SELECT * FROM KERETA WHERE tanggal='$thn-$bln-$tgl'");
            $cek = mysqli_num_rows($get);

            if ($cek == 0) {
                echo "<center><h1>Tidak ada jadwal yang tersedia</h1></center>";
            } else {
                echo "<center><table id='tbhasil'>
                      <th id='jdwl'>Nama Kereta</th>
                      <th id='jdwl'>Asal</th>
                      <th id='jdwl'>Tujuan</th>
                      <th id='jdwl'>Tanggal</th>
                      <th id='jdwl'>Jam Berangkat</th>
                      <th id='jdwl'>Jam Tiba</th>
                      <th id='jdwl'>Kelas</th>
                      <th id='jdwl'>Aksi</th>";
                while ($data = mysqli_fetch_array($get)) {
                    $id = $data['id'];
                    $get1 = mysqli_query($database, "SELECT * FROM ASAL WHERE id_kereta=$id AND nama_asal='$asal'");
                    $get2 = mysqli_query($database, "SELECT * FROM TUJUAN WHERE id_kereta=$id AND nama_tujuan='$tujuan'");
                    $data1 = mysqli_fetch_array($get1);
                    $data2 = mysqli_fetch_array($get2);
                    $tanggal = date("d-m-Y", strtotime($data['tanggal']));

                    if ($data1['nama_asal'] != null && $data2['nama_tujuan'] != null) {
                        echo "<tr>";
                        echo "<td id='isijdwl'>" . $data['nama_kereta'] . "</td>";
                        echo "<td id='isijdwl'>" . $data1['nama_asal'] . "</td>";
                        echo "<td id='isijdwl'>" . $data2['nama_tujuan'] . "</td>";
                        echo "<td id='isijdwl'>$tanggal</td>";
                        echo "<td align='center' id='isijdwl'>" . $data['jam_berangkat'] . "</td>";
                        echo "<td align='center' id='isijdwl'>" . $data['jam_tiba'] . "</td>";
                        echo "<td id='isijdwl'>" . $data['kelas'] . "</td>";

                        if ($data['status'] == 'Belum berangkat') {
                            echo "<td id='isijdwla'><a style='color: white;' href='detail.php?id=$id'>Detail</a></td>";
                        } else {
                            echo "<td id='isijdwla'><a style='color: white;' href='#'>Detail</a></td>";
                        }

                        echo "</tr>";
                    }
                }
                echo "</table></center>";
            }

            mysqli_close($database);
        }
    ?>
</article>
