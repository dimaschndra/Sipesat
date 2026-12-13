<?php
define('APP_NAME', 'SIPESAT');
define('BASE_URL', '');
$isServerless = (bool)(getenv('VERCEL') || getenv('VERCEL_ENV') || !is_writable(__DIR__ . '/../database'));
define('DB_PATH', $isServerless ? sys_get_temp_dir() . '/sipesat.sqlite' : __DIR__ . '/../database/sipesat.sqlite');
define('UPLOAD_PATH', $isServerless ? sys_get_temp_dir() . '/sipesat_uploads/' : __DIR__ . '/../storage/uploads/');
define('MAX_UPLOAD_SIZE', 3 * 1024 * 1024);

define('BANDAR_LAMPUNG_DISTRICTS', [
    'Bumi Waras',
    'Enggal',
    'Kedamaian',
    'Kedaton',
    'Kemiling',
    'Labuhan Ratu',
    'Langkapura',
    'Panjang',
    'Rajabasa',
    'Sukabumi',
    'Sukarame',
    'Tanjung Karang Barat',
    'Tanjung Karang Pusat',
    'Tanjung Karang Timur',
    'Tanjung Senang',
    'Teluk Betung Barat',
    'Teluk Betung Selatan',
    'Teluk Betung Timur',
    'Teluk Betung Utara',
    'Way Halim',
]);

define('WASTE_SOURCES', [
    'Rumah Tangga',
    'Pasar Tradisional',
    'Komersial / Pertokoan',
    'Fasilitas Umum',
    'Kawasan Industri',
]);
