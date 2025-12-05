<?php
// Tietokantataulujen luonti
function kilpailu_luo_tietokantataulu() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    $kilpailut_table = $wpdb->prefix . 'kilpailut';

    $sql = "CREATE TABLE $kilpailut_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        kilpailu_nimi varchar(255) NOT NULL,
        kilpailu_kuvaus text NOT NULL,
        alkamispaiva datetime NOT NULL,
        paattymispaiva datetime NOT NULL,
        taulun_nimi varchar(255) NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
register_activation_hook(__FILE__, 'kilpailu_luo_tietokantataulu');
