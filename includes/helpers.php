<?php
// CSV-tiedoston ensimmäisen sarakkeen lukeminen
function get_csv_first_column($file_path) {
    $first_column = array();
    if (!file_exists($file_path)) {
        error_log("Tiedostoa ei löydy: $file_path");
        return $first_column;
    }
    if (($handle = fopen($file_path, 'r')) !== false) {
        while (($data = fgetcsv($handle, 1000, ";")) !== false) {
            if (!empty($data[0])) {
                $first_column[] = $data[0];
            }
        }
        fclose($handle);
    }
    return $first_column;
}

// CSV-tiedoston toisen sarakkeen lukeminen
function get_cvs_second_column($file_path) {
    $second_column = array();
    if (($handle = fopen($file_path, 'r')) !== false) {
        while (($data = fgetcsv($handle, 1000, ";")) !== false) {
            if (!empty($data[1])) {
                $second_column[] = $data[1];
            }
        }
        fclose($handle);
    }
    return $second_column; 
}

// Hae tieteellinen nimi
function hae_tieteellinen_nimi($lintu) {
    $csv_file = plugin_dir_path(__FILE__) . 'linnut2.csv';
    $second_column = get_cvs_second_column($csv_file);
    $index = array_search($lintu, get_csv_first_column($csv_file));
    return $index !== false ? $second_column[$index] : null;
}
