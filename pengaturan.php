<?php
require_once __DIR__ . '/komponen/auth.php';
requireLogin();
$judulHalaman = 'Craft — Pengaturan & Pengingat';
require_once __DIR__ . '/komponen/kepala.php';
require __DIR__ . '/template/desktop/pengaturan-pengingat.html';
