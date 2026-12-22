<?php
require_once __DIR__ . '/komponen/auth.php';
requireLogin();
$judulHalaman = 'Craft — Detail & Edit Diary';
require_once __DIR__ . '/komponen/kepala.php';
require __DIR__ . '/template/desktop/detail-edit-diary.html';
