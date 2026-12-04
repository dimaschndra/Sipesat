<?php require __DIR__ . '/../layouts/app.php'; ?>
<div class="form-center-wrap">
    <div class="panel form-panel">
        <div class="panel-head">
            <div>
                <h3>Formulir Laporan Sampah Masyarakat</h3>
                <p>Lengkapi seluruh kolom bertanda (*) dengan jelas dan tandai lokasi sampah pada peta GIS Kota Bandar Lampung.</p>
            </div>
            <span class="pill">Alur 1 · Masyarakat</span>
        </div>
        <form method="post" action="<?= BASE_URL ?>/laporan/simpan" enctype="multipart/form-data" class="form-grid" id="report-form">
            <div class="field full">
                <label>Judul Laporan *</label>
                <input name="title" required value="<?= htmlspecialchars($old['title'] ?? '') ?>" placeholder="Contoh: Tumpukan sampah liar di pinggir Jalan Teuku Umar">
            </div>
            <div class="field">
                <label>Kategori Sampah *</label>
                <select name="category_id" required>
                    <option value="">-- Pilih kategori sampah --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string)($old['category_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Kecamatan (Bandar Lampung) *</label>
                <select name="district" required>
                    <option value="">-- Pilih kecamatan --</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= htmlspecialchars($d) ?>" <?= ($old['district'] ?? '') === $d ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full">
                <label>Alamat / Lokasi Detail *</label>
                <input name="address" required value="<?= htmlspecialchars($old['address'] ?? '') ?>" placeholder="Nama jalan, nomor/patokan lokasi, kelurahan">
            </div>
            <div class="field full">
                <label>Tandai Titik Koordinat di Peta GIS * <small class="muted">(klik langsung pada peta untuk menentukan lokasi)</small></label>
                <div id="picker-map" class="map" style="height:290px;"></div>
                <div style="margin-top:8px;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                    <button type="button" id="btn-default-coord" class="btn light" style="min-height:34px;padding:6px 12px;font-size:12px;">Gunakan Titik Tengah Bandar Lampung</button>
                    <small class="muted">Koordinat wajib ditandai sebelum laporan dikirim.</small>
                </div>
            </div>
            <div class="field">
                <label>Latitude *</label>
                <input id="lat-input" name="latitude" type="number" step="any" required value="<?= htmlspecialchars($old['latitude'] ?? '') ?>" placeholder="-5.397100">
            </div>
            <div class="field">
                <label>Longitude *</label>
                <input id="lng-input" name="longitude" type="number" step="any" required value="<?= htmlspecialchars($old['longitude'] ?? '') ?>" placeholder="105.266800">
            </div>
            <div class="field full">
                <label>Foto Kondisi Sampah * (maks. 3 MB, format JPG / PNG / WEBP)</label>
                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" required data-preview-target="create-photo-preview">
                <div class="photo-preview-wrap" id="create-photo-preview">
                    <img src="" alt="Preview foto laporan">
                </div>
            </div>
            <div class="field full">
                <label>Deskripsi Kondisi Sampah *</label>
                <textarea name="description" rows="4" required placeholder="Jelaskan kondisi timbunan sampah, perkiraan volume, bau/dampak, dan akses kendaraan..."><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
            </div>
            <div class="field full form-actions">
                <a class="btn light" href="<?= BASE_URL ?>/laporan">Batal</a>
                <button type="submit" class="btn primary">Kirim Laporan &amp; Buat Nomor Tiket →</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
