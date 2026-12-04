document.addEventListener('DOMContentLoaded', () => {
    // 1. Public / Dashboard GIS Map with teardrop pin markers
    const mapEl = document.getElementById('map');
    if (mapEl && window.L) {
        const map = L.map(mapEl).setView([-5.3971, 105.2668], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const statusColors = {
            'Selesai': '#239b56',
            'Diproses / Petugas Ditugaskan': '#2874a6',
            'Menunggu Verifikasi': '#e09a26',
            'Ditolak': '#c0392b'
        };

        function createPinIcon(color) {
            return L.divIcon({
                className: 'custom-pin',
                html: `<svg width="26" height="36" viewBox="0 0 26 36" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13 0C5.82 0 0 5.82 0 13c0 9.75 13 23 13 23s13-13.25 13-23C26 5.82 20.18 0 13 0z" fill="${color}" stroke="#ffffff" stroke-width="2"/>
                    <circle cx="13" cy="13" r="4.5" fill="#ffffff"/>
                </svg>`,
                iconSize: [26, 36],
                iconAnchor: [13, 36],
                popupAnchor: [0, -32]
            });
        }

        const points = window.reportPoints || [];
        const bounds = [];
        points.forEach(r => {
            if (r.latitude !== null && r.longitude !== null) {
                const lat = parseFloat(r.latitude);
                const lng = parseFloat(r.longitude);
                if (isNaN(lat) || isNaN(lng)) return;
                const color = statusColors[r.status] || '#e09a26';
                const marker = L.marker([lat, lng], { icon: createPinIcon(color) }).addTo(map);
                const districtInfo = r.district ? `Kec. ${escapeHtml(r.district)}` : '';
                const officerInfo = r.officer ? `<br>Petugas: ${escapeHtml(r.officer)}` : '';
                marker.bindPopup(
                    `<div style="font-size:12px;line-height:1.45">
                        <b>${escapeHtml(r.code)}</b><br>
                        ${escapeHtml(r.title)}<br>
                        <small>${districtInfo}</small><br>
                        Status: <b style="color:${color}">${escapeHtml(r.status)}</b>
                        ${officerInfo}
                    </div>`
                );
                bounds.push([lat, lng]);
            }
        });
        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [30, 30], maxZoom: 13 });
        }
    }

    // 2. Interactive Coordinate Picker on Buat Laporan page
    const pickerEl = document.getElementById('picker-map');
    if (pickerEl && window.L) {
        const latInput = document.getElementById('lat-input');
        const lngInput = document.getElementById('lng-input');
        const initLat = parseFloat(latInput.value) || -5.3971;
        const initLng = parseFloat(lngInput.value) || 105.2668;

        const pickerMap = L.map(pickerEl).setView([initLat, initLng], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(pickerMap);

        let marker = null;
        if (latInput.value && lngInput.value) {
            marker = L.marker([initLat, initLng]).addTo(pickerMap);
        }

        function setCoord(lat, lng) {
            const latFixed = parseFloat(lat).toFixed(6);
            const lngFixed = parseFloat(lng).toFixed(6);
            latInput.value = latFixed;
            lngInput.value = lngFixed;
            if (marker) {
                marker.setLatLng([latFixed, lngFixed]);
            } else {
                marker = L.marker([latFixed, lngFixed]).addTo(pickerMap);
            }
        }

        pickerMap.on('click', (e) => {
            setCoord(e.latlng.lat, e.latlng.lng);
        });

        const defaultBtn = document.getElementById('btn-default-coord');
        if (defaultBtn) {
            defaultBtn.addEventListener('click', () => {
                setCoord(-5.3971, 105.2668);
                pickerMap.setView([-5.3971, 105.2668], 13);
            });
        }
    }

    // 3. Chart.js: Aktivitas Status Laporan
    const statusCanvas = document.getElementById('status-chart');
    if (statusCanvas && window.Chart && window.statusChartData) {
        const d = window.statusChartData;
        new Chart(statusCanvas, {
            data: {
                labels: d.labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Jumlah Laporan',
                        data: d.values,
                        backgroundColor: ['#e09a26', '#2b73b8', '#149e77', '#d9534f'],
                        borderRadius: 6,
                        barPercentage: 0.48
                    },
                    {
                        type: 'line',
                        label: 'Tren Distribusi',
                        data: d.values,
                        borderColor: '#0b4631',
                        backgroundColor: '#0b4631',
                        borderWidth: 2,
                        tension: 0.35,
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2ef' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 4. Chart.js: Dashboard Data Terstandar (Timbulan vs Tertangani)
    const wasteCanvas = document.getElementById('waste-chart');
    if (wasteCanvas && window.Chart && window.wasteChartData) {
        const w = window.wasteChartData;
        new Chart(wasteCanvas, {
            type: 'bar',
            data: {
                labels: w.labels,
                datasets: [
                    {
                        label: 'Volume Timbulan (ton/hari)',
                        data: w.generation,
                        backgroundColor: '#e89545',
                        borderRadius: 5
                    },
                    {
                        label: 'Volume Tertangani (ton/hari)',
                        data: w.handled,
                        backgroundColor: '#149e77',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#eef2ef' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 5. Image Upload Preview Micro-Interaction
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach(input => {
        input.addEventListener('change', () => {
            const targetId = input.getAttribute('data-preview-target');
            const wrap = document.getElementById(targetId);
            if (!wrap) return;
            const img = wrap.querySelector('img');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    img.src = ev.target.result;
                    wrap.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                wrap.style.display = 'none';
            }
        });
    });
});

function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[c]));
}
