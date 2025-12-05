<?php
/*
Plugin Name: Kilpailujen Hallinta ja Osallistuminen
Description: Lisäosa, joka mahdollistaa kilpailujen luomisen, hallinnan sekä käyttäjien osallistumisen.
Version: 2.2
Author: Valto, Salla ja Aatu
*/

register_activation_hook(__FILE__, 'kilpailu_luo_tietokantataulu');

// === Lomakkeiden käsittely ===
function kilpailu_kasittele_lomakkeet($kilpailut_table) {
    global $wpdb;

    if (isset($_POST['muokkaa_kilpailu'])) {
        $kilpailu_id = intval($_POST['kilpailu_id']);
        $wpdb->update($kilpailut_table, array(
            'kilpailu_nimi' => sanitize_text_field($_POST['kilpailu_nimi']),
            'kilpailu_kuvaus' => sanitize_textarea_field($_POST['kilpailu_kuvaus']),
            'alkamispaiva' => sanitize_text_field($_POST['alkamispaiva']),
            'paattymispaiva' => sanitize_text_field($_POST['paattymispaiva'])
        ), array('id' => $kilpailu_id));
        echo '<div class="updated"><p>Kilpailu päivitetty onnistuneesti!</p></div>';
    }

    if (isset($_POST['poista_kilpailu'])) {
        $kilpailu_id = intval($_POST['kilpailu_id']);
        kilpailu_poista($kilpailut_table, $kilpailu_id);
    }

    if (isset($_POST['luo_kilpailu'])) {
        kilpailu_luo_uusi($kilpailut_table);
    }
}

// === Kilpailun poistaminen ===
function kilpailu_poista($kilpailut_table, $kilpailu_id) {
    global $wpdb;
    $taulu = $wpdb->get_var($wpdb->prepare("SELECT taulun_nimi FROM $kilpailut_table WHERE id = %d", $kilpailu_id));
    $wpdb->query("DROP TABLE IF EXISTS $taulu");
    $wpdb->delete($kilpailut_table, array('id' => $kilpailu_id));
    echo '<div class="updated"><p>Kilpailu poistettu onnistuneesti!</p></div>';
}

// === Uuden kilpailun luominen ===
function kilpailu_luo_uusi($kilpailut_table) {
    global $wpdb;
    $kilpailu_nimi = sanitize_text_field($_POST['kilpailu_nimi']);
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $kilpailut_table WHERE kilpailu_nimi = %s",
        $kilpailu_nimi
    ));

    if ($exists > 0) {
        echo '<div class="error"><p>Saman niminen kilpailu on jo olemassa!</p></div>';
    } else {
        $taulun_nimi = kilpailu_muodosta_taulun_nimi($kilpailu_nimi);

        $collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE `".$taulun_nimi."` (
            `id` int(6) NOT NULL,
            `nimi` varchar(60) NOT NULL,
            PRIMARY KEY (`id`)
            ) ".$collate."";

        require_once (ABSPATH. "/wp-admin/includes/upgrade.php");

        dbDelta($sql); 

        $wpdb->insert($kilpailut_table, array(
            'kilpailu_nimi' => $kilpailu_nimi,
            'kilpailu_kuvaus' => sanitize_textarea_field($_POST['kilpailu_kuvaus']),
            'alkamispaiva' => sanitize_text_field($_POST['alkamispaiva']),
            'paattymispaiva' => sanitize_text_field($_POST['paattymispaiva']),
            'taulun_nimi' => $taulun_nimi
        ));
        echo '<div class="updated"><p>Kilpailu lisätty!</p></div>';
    }
}

// === Taulun nimen muodostaminen ===
function kilpailu_muodosta_taulun_nimi($kilpailu_nimi) {
    global $wpdb;
    $taulun_nimi = str_replace(
        array('ä', 'ö', 'å', 'Ä', 'Ö', 'Å', ' '),
        array('a', 'o', 'a', 'A', 'O', 'A', '_'),
        $kilpailu_nimi
    );
    return $wpdb->prefix . sanitize_key($taulun_nimi);
}

// === Kilpailujen hallintasivun näyttäminen ===
function kilpailu_nayta_hallintasivu($kilpailut_table) {
    global $wpdb;
    $kilpailut = $wpdb->get_results("SELECT * FROM $kilpailut_table ORDER BY id DESC");

    echo '<h1>Hallinnoi kilpailuja</h1>';
    echo '<h2>Luo uusi kilpailu</h2>';
    kilpailu_nayta_lomake();
    echo '<h2>Muokkaa tai poista kilpailuja</h2>';
    kilpailu_nayta_kilpailut_taulukko($kilpailut);

    // Handle the "edit" action
    if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
        $edit_id = intval($_GET['id']);
        $edit_kilpailu = $wpdb->get_row($wpdb->prepare("SELECT * FROM $kilpailut_table WHERE id = %d", $edit_id));

        if ($edit_kilpailu) {
            echo '<h2 id="nayta">Muokkaa kilpailua</h2>';
            echo '<form method="post" style="border: 1px solid #ddd; padding: 10px; margin-top: 20px;">';
            echo '<input type="hidden" name="kilpailu_id" value="' . esc_attr($edit_kilpailu->id) . '">';
            echo '<label for="kilpailu_nimi">Kilpailun nimi:</label><br>';
            echo '<input style="width: 20em;" type="text" name="kilpailu_nimi" value="' . esc_attr($edit_kilpailu->kilpailu_nimi) . '" required><br><br>';
            echo '<label for="kilpailu_kuvaus">Kilpailun kuvaus:</label><br>';
            echo '<textarea style="width: 20em; height: 150px;" name="kilpailu_kuvaus" required>' . esc_textarea($edit_kilpailu->kilpailu_kuvaus) . '</textarea><br><br>';
            echo '<label for="alkamispaiva">Alkamispäivä:</label><br>';
            echo '<input style="width: 20em;" type="datetime-local" name="alkamispaiva" value="' . esc_attr(str_replace(' ', 'T', $edit_kilpailu->alkamispaiva)) . '" required><br><br>';
            echo '<label for="paattymispaiva">Päättymispäivä:</label><br>';
            echo '<input style="width: 20em;" type="datetime-local" name="paattymispaiva" value="' . esc_attr(str_replace(' ', 'T', $edit_kilpailu->paattymispaiva)) . '" required><br><br>';
            echo '<input type="submit" name="muokkaa_kilpailu" value="Tallenna" class="button button-primary">';
            echo '</form>';
        } else {
            echo '<div class="error"><p>Kilpailua ei löydy.</p></div>';
        }
    }
}

// === Lomakkeen näyttäminen ===
function kilpailu_nayta_lomake() {
    echo '<form class="kilpailu" method="post">';
    echo '<label for="kilpailu_nimi">Kilpailun nimi:</label><br>';
    echo '<input style="width: 20em;" type="text" name="kilpailu_nimi" required><br><br>';
    echo '<label for="kilpailu_kuvaus">Kilpailun kuvaus:</label><br>';
    echo '<textarea style="width: 20em; height: 150px;" name="kilpailu_kuvaus" required></textarea><br><br>';
    echo '<label for="alkamispaiva">Alkamispäivä:</label><br>';
    echo '<input style="width: 20em;" type="datetime-local" name="alkamispaiva" required><br><br>';
    echo '<label for="paattymispaiva">Päättymispäivä:</label><br>';
    echo '<input style="width: 20em;" type="datetime-local" name="paattymispaiva" required><br><br>';
    echo '<input type="submit" name="luo_kilpailu" value="Luo kilpailu" class="button button-primary">';
    echo '</form>';
}

// === Kilpailujen taulukon näyttäminen ===
function kilpailu_nayta_kilpailut_taulukko($kilpailut) {
    echo '<table class="wp-table-list widefat fixed striped" style="width: 99%;">';
    echo '<thead><tr><th style="width: 5%;">ID</th><th>Nimi</th><th style="width: 40%;">Kuvaus</th><th>Alkamispäivä</th><th>Päättymispäivä</th><th>Toiminnot</th></tr></thead>';
    echo '<tbody>';
    foreach ($kilpailut as $kilpailu) {
        echo '<tr">';
        echo '<td>' . esc_html($kilpailu->id) . '</td>';
        echo '<td>' . esc_html($kilpailu->kilpailu_nimi) . '</td>';
        echo '<td>' . esc_html($kilpailu->kilpailu_kuvaus) . '</td>';
        echo '<td>' . esc_html($kilpailu->alkamispaiva) . '</td>';
        echo '<td>' . esc_html($kilpailu->paattymispaiva) . '</td>';
        echo '<td>';
        echo '<a href="' . admin_url('admin.php?page=kilpailut&action=edit&id=' . $kilpailu->id) . '#nayta" class="button button-primary">Muokkaa</a>';
        echo '<form method="post" style="display:inline-block;" onsubmit="return confirm(\'Oletko varma?\');">';
        echo '<input type="hidden" name="kilpailu_id" value="' . esc_attr($kilpailu->id) . '">';
        echo '<input type="submit" name="poista_kilpailu" value="Poista" class="button button-secondary" style="margin-left: 10px;">';
        echo '</form>';
        echo '</td>';
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
}

require_once plugin_dir_path(__FILE__) . 'includes/database.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes.php';
require_once plugin_dir_path(__FILE__) . 'includes/forms.php';
require_once plugin_dir_path(__FILE__) . 'includes/helpers.php';
require_once plugin_dir_path(__FILE__) . 'includes/assets.php';