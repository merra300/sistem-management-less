
<div class="col-md-3 col-lg-2 bg-success text-white min-vh-100 p-4">

    <h4 class="fw-bold mb-1">Ruang Nada</h4>
    <p class="small mb-5">ADMIN PANEL</p>

    <nav class="nav flex-column gap-2">

        <a href="<?= $baseUrl; ?>admin/dashboard_admin.php"
           class="nav-link text-white">
            Dashboard
        </a>

        <a href="<?= $baseUrl; ?>admin/data_siswa/data_siswa.php"
           class="nav-link text-white">
            Data Siswa
        </a>

        <a href="<?= $baseUrl; ?>admin/jadwal_les/jadwal_les.php"
           class="nav-link text-white">
            Jadwal Les
        </a>

        <a href="<?= $baseUrl; ?>admin/absensi/absensi.php"
           class="nav-link text-white">
            Absensi
        </a>

        <a href="<?= $baseUrl; ?>admin/pembayaran/pembayaran.php"
           class="nav-link text-white">
            Pembayaran
        </a>

        <a href="<?= $baseUrl; ?>admin/progres_belajar/progres_belajar.php"
           class="nav-link text-white">
            Progress Belajar
        </a>

        <a href="<?= $baseUrl; ?>admin/pembukuan/pembukuan.php"
           class="nav-link text-white">
            Pembukuan
        </a>

        <a href="<?= $baseUrl; ?>admin/landing_page/landing_page.php"
           class="nav-link text-white">
            Landing Page
        </a>

    </nav>

    <hr class="border-light">

    <a href="<?= $baseUrl; ?>logout.php"
       class="nav-link text-white bg-danger rounded"
       onclick="return confirm('Yakin ingin keluar?');">
        Logout
    </a>

</div>
