<?php
$judulHalaman = $judulHalaman ?? 'Craft';
$kepala = file_get_contents(__DIR__ . '/kepala.html');
$kepala = str_replace('{{judulHalaman}}', htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'), $kepala);
echo $kepala;
