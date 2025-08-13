<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kalkulator Progress Produksi</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/normalize/8.0.1/normalize.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

    <h2>Kalkulator Progress Produksi </h2>
    <div class="button-container">
        <button class="button" id="tambahBaris">+ Tambah Produk</button>
    </div>

    <table>
        <thead>
            <tr>
                <th>Nama Produk</th>
                <th>Order</th>
                <th>WW</th>
                <th>Finishing</th>
                <th>Packing</th>
                <th>Progress</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody id="tabelProduk">
            @foreach($items as $produk)
                <tr>
                    <td><input value="{{ $produk['name'] }}" class="namaProduk" placeholder="Nama Produk"></td>
                    <td><input type="number" value="{{ $produk['order'] }}" class="jumlahOrder" min="0"></td>
                    <td><input type="number" value="{{ $produk['ww'] }}" class="jumlahWW" min="0"></td>
                    <td><input type="number" value="{{ $produk['finishing'] }}" class="jumlahFinishing" min="0"></td>
                    <td><input type="number" value="{{ $produk['packing'] }}" class="jumlahPacking" min="0"></td>
                    <td class="persenProgress">0%</td>
                    <td><button class="btn-delete">Hapus</button></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" class="text-right">Progress Keseluruhan</th>
                <th id="totalProgress">0%</th>
            </tr>
        </tfoot>
    </table>

    <div id="daftarPeringatan" class="alert-container"></div>

    <script>
        const tokenCSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const tabelProduk = document.getElementById('tabelProduk');
        const totalProgress = document.getElementById('totalProgress');
        const daftarPeringatan = document.getElementById('daftarPeringatan');
        const tombolTambahBaris = document.getElementById('tambahBaris');

        function ambilDataProduk() {
            return Array.from(tabelProduk.querySelectorAll('tr')).map(baris => ({
                name: baris.querySelector('.namaProduk').value || '',
                order: +baris.querySelector('.jumlahOrder').value || 0,
                ww: +baris.querySelector('.jumlahWW').value || 0,
                finishing: +baris.querySelector('.jumlahFinishing').value || 0,
                packing: +baris.querySelector('.jumlahPacking').value || 0
            }));
        }

        async function hitungProgress() {
            try {
                const response = await fetch('{{ route('progress.calculate') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': tokenCSRF
                    },
                    body: JSON.stringify({ items: ambilDataProduk() })
                });

                if (!response.ok) {
                    throw new Error('Gagal menghitung progress. Status: ' + response.status);
                }

                const hasil = await response.json();

                const kolomPersen = tabelProduk.querySelectorAll('.persenProgress');
                hasil.items.forEach((produk, index) => {
                    if (kolomPersen[index]) {
                        kolomPersen[index].textContent = produk.percent.toFixed(2) + '%';
                    }
                });

                totalProgress.textContent = hasil.overall.toFixed(2) + '%';

                daftarPeringatan.innerHTML = '';
                hasil.warnings.forEach(teksPeringatan => {
                    const div = document.createElement('div');
                    div.classList.add('alert');
                    div.textContent = teksPeringatan;
                    daftarPeringatan.appendChild(div);
                });
            } catch (error) {
                console.error('Error:', error);
            }
        }

        function tambahBaris() {
            const barisBaru = document.createElement('tr');
            barisBaru.innerHTML = `
                <td><input class="namaProduk" placeholder="Nama Produk"></td>
                <td><input type="number" class="jumlahOrder" value="0" min="0"></td>
                <td><input type="number" class="jumlahWW" value="0" min="0"></td>
                <td><input type="number" class="jumlahFinishing" value="0" min="0"></td>
                <td><input type="number" class="jumlahPacking" value="0" min="0"></td>
                <td class="persenProgress">0%</td>
                <td><button class="btn-delete">Hapus</button></td>
            `;
            tabelProduk.appendChild(barisBaru);
            hitungProgress();
        }

        function hapusBaris(event) {
            if (event.target.classList.contains('btn-delete')) {
                event.target.closest('tr').remove();
                hitungProgress();
            }
        }

        tabelProduk.addEventListener('input', hitungProgress);
        tombolTambahBaris.addEventListener('click', tambahBaris);
        tabelProduk.addEventListener('click', hapusBaris);

        hitungProgress();
    </script>
</body>
</html>