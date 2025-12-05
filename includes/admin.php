<?php
// Admin-valikon lisääminen
function kilpailu_admin_valikko() {
    add_menu_page(
        'Kilpailut',
        'Kilpailut',
        'manage_options',
        'kilpailut',
        'kilpailu_hallinta_sivu',
        'dashicons-awards',
        3
    );
}
add_action('admin_menu', 'kilpailu_admin_valikko');

// Kilpailujen hallintasivu
function kilpailu_hallinta_sivu() {
    global $wpdb;
    $kilpailut_table = $wpdb->prefix . 'kilpailut';

    // Käsittele lomakkeet
    kilpailu_kasittele_lomakkeet($kilpailut_table);

    // Näytä hallintasivu
    kilpailu_nayta_hallintasivu($kilpailut_table);
}


