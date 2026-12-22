<?php
require_once __DIR__ . '/komponen/auth.php';
requireLogin();
$judulHalaman = 'Craft — Rekap Keuangan Bulanan';
require_once __DIR__ . '/komponen/kepala.php';
require __DIR__ . '/template/desktop/rekap-keuangan.html';
