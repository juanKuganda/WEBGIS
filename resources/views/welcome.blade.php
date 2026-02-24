<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>palbis</title>
    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <!-- Leaflet Heatmap -->
    <script src="https://unpkg.com/leaflet.heat/dist/leaflet-heat.js"></script>
    <!-- Leaflet Marker Cluster -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.Default.css" />
    <script src="https://unpkg.com/leaflet.markercluster/dist/leaflet.markercluster.js"></script>
    <!-- Leaflet Routing Machine -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.css" />
    <script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>
    @vite('resources/css/app.css')
</head>

<body>
    <center class="flex flex-col items-center justify-center h-screen">
        <h1 class="text-3xl font-bold">WebGIS Palang Bis Kota Palu</h1>
        <h2 class="text-4xl font-black">Peta Palang Bis di Kota Palu Pusat</h2>
        <!-- Form Pencarian -->
        <div class="mb-2 p-4 flex justify-center items-center gap-5">
            <div class="border rounded-lg flex items-center">
                <input type="text" id="searchName" placeholder="Cari Palang" class="p-1 rounded-lg px-3">
                <button onclick="searchFacilities()" class="text-[#848484] px-2 cursor-pointer"><svg
                        xmlns="http://www.w3.org/2000/svg" width="24" height="20" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" class="lucide lucide-search">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg></button>
            </div>
            <select id="searchType"
                class="border p-1 rounded-lg px-3 text-[#848484] [&>option]:text-black cursor-pointer">
                <option value="" class="text-black">Semua</option>
                <option value="Wali Kota">Wali Kota</option>
                <option value="Kartini">Kartini</option>
                <option value="Telkom">Telkom</option>
                <option value="SMPN 2">SMPN 2</option>
                <option value="Mongosidi">Mongosidi</option>
                <option value="Masomba">Masomba</option>
                <option value="Kejaksaan">Kejaksaan</option>
                <option value="Taman GOR">Taman GOR</option>
            </select>
            <button onclick="showUserRadius()"
                class="border p-1 rounded-lg text-[#848484] px-3 cursor-pointer">Tampilkan Radius 2KM</button>
            <button onclick="findRoute()" class="border p-1 rounded-lg text-[#848484] px-3 cursor-pointer">Temukan
                Rute</button>
        </div>
        <!-- Peta -->
        <div id="map" class="h-96 w-1/2 border rounded-lg"></div>
    </center>
    <script>
        var map = L.map('map').setView([-0.9022401987632533, 119.8830655466631], 15);
        // Tile Layer (Peta Dasar)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        // Layer untuk Marker Cluster
        var markers = L.markerClusterGroup();
        // Custom Icon
        var customIcon = L.icon({
            iconUrl: '/pin.png', // Ganti dengan path gambar Anda
            iconSize: [38, 38], // Ukuran ikon
            iconAnchor: [22, 38], // Titik anchor ikon
            popupAnchor: [-3, -38] // Titik anchor popup relatif terhadap ikon
        });
        var usercustomIcon = L.icon({
            iconUrl: '/org.png', // Ganti dengan path gambar Anda
            iconSize: [38, 38], // Ukuran ikon
            iconAnchor: [22, 38], // Titik anchor ikon
            popupAnchor: [-3, -38] // Titik anchor popup relatif terhadap ikon
        });
        // Ambil Data Fasilitas dan Tambahkan Marker
        fetch('{{ url('/api/facilities') }}')
            .then(response => response.json())
            .then(data => {
                data.forEach(facility => {
                    let marker = L.marker([facility.latitude, facility.longitude], {
                            icon: customIcon
                        })
                        .bindPopup(`<b>${facility.name}</b><br>${facility.address}`);
                    markers.addLayer(marker);
                });
                map.addLayer(markers);
            });
        // Heatmap Layer
        fetch('{{ url('/api/facilities/heatmap') }}')
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Error server: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                L.heatLayer(data, {
                    radius: 25,
                    blur: 15,
                    maxZoom: 17
                }).addTo(map);
            })
            .catch(error => {
                console.error("Error mengambil data heatmap:", error);
                // Opsional: Tampilkan pesan error yang mudah dipahami pengguna
            });
        // Pencarian Fasilitas
        function searchFacilities() {
            let name = document.getElementById("searchName").value.trim();
            let type = document.getElementById("searchType").value;
            let url = `{{ url('/api/facilities/search') }}?name=${name}&type=${type}`;
            fetch(url)
                .then(response => response.json())
                .then(data => {
                    console.log("Hasil pencarian:", data); // Debugging: Cek apakah data ditemukan
                    // Hapus semua marker sebelumnya
                    markers.clearLayers();
                    if (data.length === 0) {
                        alert("Fasilitas tidak ditemukan!");
                    } else {
                        data.forEach(facility => {
                            let marker = L.marker([facility.latitude,
                                    facility.longitude
                                ], {
                                    icon: customIcon
                                })
                                .bindPopup(
                                    `<b>${facility.name}</b><br>${facility.type}<br>${facility.address}`);
                            markers.addLayer(marker);
                        });
                        map.addLayer(markers);
                        map.fitBounds(markers.getBounds()); // Zoom ke hasil pencarian
                    }
                })
                .catch(error => console.error("Error:", error));
        }
        // Menampilkan Radius 2KM dari Lokasi Pengguna
        function showUserRadius() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(position => {
                    let userLat = -0.9022401987632533;
                    let userLng = 119.8830655466631;
                    let userMarker = L.marker([userLat, userLng], {
                            icon: usercustomIcon
                        }).addTo(map)
                        .bindPopup("Lokasi Anda");
                    let radiusCircle = L.circle([userLat, userLng], {
                        color: 'blue',
                        fillColor: '#30f',
                        fillOpacity: 0.2,
                        radius: 2000 // 2 KM
                    }).addTo(map);
                    map.setView([userLat, userLng], 14);
                });
            } else {
                alert("Geolocation tidak didukung oleh browser ini.");
            }
        }

        var routingControl = null;

        function findRoute() {
            // Hapus rute sebelumnya jika ada
            if (routingControl) {
                map.removeControl(routingControl);
                routingControl = null;
            }

            // Lokasi pengguna (default atau geolocation)
            let userLat = -0.9022401987632533;
            let userLng = 119.8830655466631;

            // Ambil tipe fasilitas yang dipilih
            let type = document.getElementById("searchType").value;

            // Panggil API untuk mendapatkan fasilitas terdekat
            fetch(`{{ url('/api/facilities/nearest') }}?lat=${userLat}&lng=${userLng}&type=${type}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Fasilitas tidak ditemukan');
                    }
                    return response.json();
                })
                .then(facility => {
                    // Tambahkan marker untuk lokasi pengguna
                    let userMarker = L.marker([userLat, userLng], {
                            icon: usercustomIcon
                        })
                        .addTo(map)
                        .bindPopup("Lokasi Anda")
                        .openPopup();

                    // Tambahkan marker untuk fasilitas terdekat
                    let facilityMarker = L.marker([facility.latitude, facility.longitude], {
                            icon: customIcon
                        })
                        .addTo(map)
                        .bindPopup(`<b>${facility.name}</b><br>${facility.type}<br>${facility.address}`)
                        .openPopup();

                    // Buat routing dari lokasi pengguna ke fasilitas
                    routingControl = L.Routing.control({
                        waypoints: [
                            L.latLng(userLat, userLng),
                            L.latLng(facility.latitude, facility.longitude)
                        ],
                        routeWhileDragging: true,
                        showAlternatives: true,
                        altLineOptions: {
                            styles: [{
                                    color: 'black',
                                    opacity: 0.15,
                                    weight: 9
                                },
                                {
                                    color: 'white',
                                    opacity: 0.8,
                                    weight: 6
                                },
                                {
                                    color: 'blue',
                                    opacity: 0.5,
                                    weight: 2
                                }
                            ]
                        },
                        createMarker: function() {
                            return null;
                        } // Tidak membuat marker baru karena kita sudah membuatnya
                    }).addTo(map);

                    // Zoom ke fit rute
                    let bounds = L.latLngBounds([
                        [userLat, userLng],
                        [facility.latitude, facility.longitude]
                    ]);
                    map.fitBounds(bounds, {
                        padding: [50, 50]
                    });

                    // Tampilkan informasi rute
                    routingControl.on('routesfound', function(e) {
                        let routes = e.routes;
                        let summary = routes[0].summary;
                        // Konversi waktu dari detik ke menit
                        let minutes = Math.round(summary.totalTime / 60);
                        // Konversi jarak dari meter ke kilometer
                        let kilometers = (summary.totalDistance / 1000).toFixed(2);

                        // Tambahkan informasi ke dalam popup
                        facilityMarker.setPopupContent(
                            `<b>${facility.name}</b><br>${facility.type}<br>${facility.address}<br>` +
                            `<b>Jarak:</b> ${kilometers} km<br>` +
                            `<b>Waktu tempuh:</b> ${minutes} menit`
                        );
                    });
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert("Tidak dapat menemukan rute: " + error.message);
                });
        }
    </script>
</body>

</html>
