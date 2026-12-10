const API = "../backend/api.php";
const tarifLayanan = {
    "Cuci": 15000,
    "Kering": 7000,
    "Setrika": 10000,
    "Cuci dan Setrika": 25000
};

function formatRupiah(jumlah) {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0
    }).format(jumlah);
}

const formPesanan = document.getElementById("formPesanan");
const estimasiPembayaran = document.getElementById("estimasiPembayaran");

function perbaruiEstimasi() {
    const layanan = formPesanan.elements.layanan.value;
    const berat = Number(formPesanan.elements.berat.value);

    if (!tarifLayanan[layanan] || !berat) {
        estimasiPembayaran.textContent =
            "Pilih layanan dan masukkan berat untuk melihat estimasi biaya.";
        return;
    }

    estimasiPembayaran.textContent =
        "Estimasi biaya: " + formatRupiah(Math.round(tarifLayanan[layanan] * berat));
}

formPesanan.elements.layanan.addEventListener("change", perbaruiEstimasi);
formPesanan.elements.berat.addEventListener("input", perbaruiEstimasi);

// Mengirim pesanan
formPesanan.addEventListener("submit", async function(e) {
    e.preventDefault();
    const hasilPesan = document.getElementById("hasilPesan");
    const hasilNota = document.getElementById("hasilNota");

    try {
        const response = await fetch(API + "?aksi=pesan", {
            method: "POST",
            body: new FormData(this)
        });
        const result = await response.json();

        if (!response.ok || !result.berhasil) {
            throw new Error(result.pesan || "Pesanan gagal dikirim.");
        }

        hasilPesan.textContent = result.pesan;
        tampilkanNota(hasilNota, result.nota);
        this.reset();
        perbaruiEstimasi();
    } catch (error) {
        hasilPesan.textContent = error.message ||
            "Tidak dapat menghubungi server. Pastikan Laragon aktif.";
    }
});

function tampilkanNota(container, nota) {
    const judul = document.createElement("h3");
    judul.textContent = "Nota Pembayaran";

    const rincian = document.createElement("p");
    rincian.textContent = [
        "Nomor nota: " + nota.nomor,
        "Layanan: " + nota.layanan,
        "Berat: " + Number(nota.berat).toFixed(1) + " kg",
        "Estimasi total: " + formatRupiah(Number(nota.total)),
        "Metode: " + nota.metode,
        "Status: " + nota.status
    ].join("\n");

    const instruksi = document.createElement("p");
    instruksi.textContent =
        "Konfirmasi total akhir dan rekening tujuan kepada admin sebelum transfer.";

    const tombolCetak = document.createElement("button");
    tombolCetak.type = "button";
    tombolCetak.textContent = "Cetak Nota";
    tombolCetak.addEventListener("click", function() {
        window.print();
    });

    container.replaceChildren(judul, rincian, instruksi, tombolCetak);
}


// Mencari laundry terdekat
async function cariLaundry() {
    if (!navigator.geolocation) {
        alert("Browser tidak mendukung lokasi");
        return;
    }

    navigator.geolocation.getCurrentPosition(
        async function(pos) {
            const hasilLaundry = document.getElementById("hasilLaundry");
            const params = new URLSearchParams({
                aksi: "terdekat",
                lat: pos.coords.latitude,
                lon: pos.coords.longitude
            });

            try {
                const response = await fetch(API + "?" + params);
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.pesan || "Gagal mencari laundry.");
                }

                hasilLaundry.replaceChildren();

                if (data.length === 0) {
                    hasilLaundry.textContent =
                        "Belum ada data lokasi laundry di database.";
                    return;
                }

                data.forEach(item => {
                    const card = document.createElement("div");
                    const nama = document.createElement("h3");
                    const alamat = document.createElement("p");
                    const jarak = document.createElement("b");

                    card.className = "card";
                    nama.textContent = item.nama;
                    alamat.textContent = item.alamat;
                    jarak.textContent =
                        "Jarak: " + Number(item.jarak).toFixed(2) + " km";

                    card.append(nama, alamat, jarak);
                    hasilLaundry.appendChild(card);
                });
            } catch (error) {
                hasilLaundry.textContent = error.message ||
                    "Tidak dapat menghubungi server. Pastikan Laragon aktif.";
            }
        },

        function() {
            alert("Izinkan akses lokasi terlebih dahulu");
        }
    );
}