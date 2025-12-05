<?php
// Lomakkeen näyttäminen
function kilpailu_nayta_lomake_html($bird_names, $message) {
    ob_start();

	echo '<div class="kilpailu-taulukko-div">';
    
    // Näytä vahvistusviesti, jos sellainen on
    if (!empty($message)) {
        echo '<div id="viestikentta">' . $message . '</div>';
    }


    echo '<form class="lintupeli-lomake" method="post" action="">';

    // Dropdown-valikko lintujen valintaan
    echo '<label for="lintu">Lintu:</label><br>';
    echo '<select id="lintu" name="lintu" required>';
    echo '<option value="">Valitse lintu</option>';
    foreach ($bird_names as $bird) {
        echo '<option value="' . esc_attr($bird) . '">' . esc_html($bird) . '</option>';
    }
    echo '</select><br><br>';

    echo '<label for="paikkakunta">Paikkakunta:</label><br>';
    echo '<input type="text" id="paikkakunta" name="paikkakunta"><br><br>';

    echo '<label for="spondet">Spondet:</label><br>';
    echo '<input type="radio" id="sponde_kylla" name="spondet" value="1">';
    echo '<label class="kylla" for="sponde_kylla">Kyllä</label>';
    echo '<input type="radio" id="sponde_ei" name="spondet" value="0" checked>';
    echo '<label for="sponde_ei">Ei</label><br><br>';

    echo '<label for="aika">Milloin näit linnun:</label><br>';
    echo '<input type="date" id="aika" name="aika" required><br><br>';

    echo '<input type="submit" name="lomake_submit" value="Lähetä" class="button button-primary">';

    echo '</form>';
    echo '</div>';
    
    return ob_get_clean();
}

// Lomakkeen shortcode
function kilpailu_lomake_shortcode() {
    global $wpdb;

    $message = ''; // Vahvistusviesti
    $kilpailu_id = isset($_GET['kilpailu_id']) ? intval($_GET['kilpailu_id']) : 0;
    $kayttaja_id = get_current_user_id();

    // Tarkista, onko lomake lähetetty
    if (isset($_POST['lomake_submit'])) {
        $lintu = sanitize_text_field($_POST['lintu']);
        $paikkakunta = sanitize_text_field($_POST['paikkakunta']);
        $spondet = sanitize_text_field($_POST['spondet']);
        $aika = sanitize_text_field($_POST['aika']);

        $sponde = $spondet == 1 ? "Kyllä" : "Ei";

        // Tarkista, onko lintu jo ilmoitettu
        $table_name = $wpdb->prefix . 'linnut_' . $kayttaja_id; // Käyttäjän oma taulu
        $exists = $wpdb->get_var(
            $wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE kilpailu_id = %d AND linnun_nimi = %s", $kilpailu_id, $lintu)
        );

        if ($exists) {
            $message = '<p class="virhe-viesti">Olet jo ilmoittanut tämän linnun.</p>';
        } else {
            $wpdb->insert($table_name, array(
                'kilpailu_id' => $kilpailu_id,
                'kayttaja_id' => $kayttaja_id,
                'linnun_nimi' => $lintu,
                'tieteellinen_nimi' => hae_tieteellinen_nimi($lintu),
                'aika' => $aika,
                'paikkakunta' => $paikkakunta,
                'sponde' => $sponde
            ));
            $message = '<p class="onnistumis-viesti">Kiitos! Lintu lisätty onnistuneesti.</p>';
        }
    }

    // Hakee lintulistan
    $csv_file = plugin_dir_path(__FILE__) . 'linnut2.csv';
    $bird_names = get_csv_first_column($csv_file);

    // Näytä lomake
    return kilpailu_nayta_lomake_html($bird_names, $message);
}
add_shortcode('kilpailu_lomake', 'kilpailu_lomake_shortcode');