// Fungsi untuk membuka sidebar
function openSidebar() {
    const sidebar = document.getElementById("sidebar");
    const mainContent = document.getElementById("mainContent");

    sidebar.style.width = "250px"; // Atur lebar sidebar
    mainContent.style.marginLeft = "250px";
}

// Fungsi untuk menutup sidebar
function closeSidebar() {
    const sidebar = document.getElementById("sidebar");
    const mainContent = document.getElementById("mainContent");

    sidebar.style.width = "90px"; // Tutup sidebar
    mainContent.style.marginLeft = "90px";
}
