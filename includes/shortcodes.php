<?php
// Kilpailut-sivun shortcode
function kilpailut_sivulle_shortcode() {
       global $wpdb;
    $kilpailut_table = $wpdb->prefix . 'kilpailut';

    $kilpailut = $wpdb->get_results("SELECT * FROM $kilpailut_table ORDER BY alkamispaiva DESC");
    $current_time = current_time('mysql');
    $output = '<h1>Kilpailut</h1>';
    $ongoing_output = '';
    $expired_output = '<br><br><h1>Päättyneet kilpailut</h1>';

    foreach ($kilpailut as $kilpailu) {
        $alkamisaika = date_i18n('d.m.Y', strtotime($kilpailu->alkamispaiva));
        $paattymisaika = date_i18n('d.m.Y', strtotime($kilpailu->paattymispaiva));

        if ($current_time < $kilpailu->alkamispaiva) {
            // Tuleva kilpailu
            $ongoing_output .= '<div class="kilpailu-box">';
            $ongoing_output .= '<h3>' . esc_html($kilpailu->kilpailu_nimi) . '</h3>';
            $ongoing_output .= '<p>' . esc_html($kilpailu->kilpailu_kuvaus) . '</p>';
            $ongoing_output .= '<p><strong>Alkaa:</strong> ' . esc_html($alkamisaika) . '</p>';
            $ongoing_output .= '<p><strong>Päättyy:</strong> ' . esc_html($paattymisaika) . '</p>';
            $ongoing_output .= '<div style="display:inline-flex; gap:10px; align-items:center;">';
            $ongoing_output .= '<button type="button" onclick="window.location.href=\'' . esc_url(site_url('/?page_id=349&kilpailu_id=' . $kilpailu->id)) . '\'" class="button button-secondary">Näytä tulokset</button>';
            $ongoing_output .= '</div>';
            $ongoing_output .= '</div>';
            continue;
 
        } elseif ($current_time > $kilpailu->paattymispaiva) {
            // Päättynyt kilpailu
            $expired_output .= '<div class="kilpailu-box">';
            $expired_output .= '<h3>' . esc_html($kilpailu->kilpailu_nimi) . '</h3>';
            $expired_output .= '<p><strong>Alkaa:</strong> ' . esc_html($alkamisaika) . '</p>';
            $expired_output .= '<p><strong>Päättyy:</strong> ' . esc_html($paattymisaika) . '</p>';
            $expired_output .= '<div style="display:inline-flex; gap:10px; align-items:center;">';
            $expired_output .= '<button type="button" onclick="window.location.href=\'' . esc_url(site_url('/?page_id=349&kilpailu_id=' . $kilpailu->id)) . '\'" class="button button-secondary">Näytä tulokset</button>';
            $expired_output .= '</div>';
            $expired_output .= '</div>';
            continue;
 
        } else {
           
            // Käynnissä oleva kilpailu
            $ongoing_output .= '<div class="kilpailu-box">'; // Lisätty laatikon luokka
            $ongoing_output .= '<h3>' . esc_html($kilpailu->kilpailu_nimi) . '</h3>';
            $ongoing_output .= '<p>' . esc_html($kilpailu->kilpailu_kuvaus) . '</p>';
            $ongoing_output .= '<p><strong>Alkaa:</strong> ' . esc_html($alkamisaika) . '</p>';
            $ongoing_output .= '<p><strong>Päättyy:</strong> ' . esc_html($paattymisaika) . '</p>';
 
            $button_group  = '<div class="button-group">'; // Lisätty nappien ryhmän luokka
            $button_group .= '<button type="button" onclick="window.location.href=\'' . esc_url(site_url('/?page_id=349&kilpailu_id=' . $kilpailu->id)) . '\'" class="button button-secondary">Näytä tulokset</button>';
 
            if (is_user_logged_in()) {
                $user_id = get_current_user_id();
                $already_participated = $wpdb->get_var(
                    $wpdb->prepare("SELECT COUNT(*) FROM `{$kilpailu->taulun_nimi}` WHERE id = %d", $user_id)
                );
 
                if ($already_participated) {
                    $button_group .= '<button type="button" onclick="window.location.href=\'' . esc_url(site_url('/?page_id=343&kilpailu_id=' . $kilpailu->id)) . '\'" class="button button-primary">Lisää lintuja</button>';
                    $button_group .= '<form method="post" style="margin: 0;">';
                    $button_group .= '<input type="hidden" name="kilpailu_id" value="' . esc_attr($kilpailu->id) . '">';
                    $button_group .= '<input type="submit" name="peruuta_osallistuminen" value="Poistu kilpailusta" class="button button-danger">';
                    $button_group .= '</form>';
                } else {
                    $button_group .= '<form method="post" style="margin: 0;">';
                    $button_group .= '<input type="hidden" name="kilpailu_id" value="' . esc_attr($kilpailu->id) . '">';
                    $button_group .= '<input type="submit" name="osallistu_kilpailuun" value="Osallistu" class="button button-join">';
                    $button_group .= '</form>';
                }
            } else {
                $button_group .= '<p style="margin: 0; line-height: 40px;">Kirjaudu sisään osallistuaksesi.</p>';
            }
            $button_group .= '</div>';
 
            $ongoing_output .= $button_group;
            $ongoing_output .= '</div>'; // Suljetaan laatikko
        }
    }

    // Yhdistetään käynnissä olevat ja päättyneet kilpailut
    $output .= $ongoing_output;
    $output .= $expired_output;

    if ( is_user_logged_in() ) {
        if ( isset($_POST['kilpailu_id']) && !empty($_POST['kilpailu_id']) ) {
            $kilpailu_id = intval($_POST['kilpailu_id']);
            $taulu = $wpdb->get_var(
            $wpdb->prepare("SELECT taulun_nimi FROM $kilpailut_table WHERE id = %d", $kilpailu_id)
        );
        }
        
        $kayttaja_id = get_current_user_id();
        $poyta = $wpdb->prefix . 'linnut_' . $kayttaja_id;
        
        // Tallennetaan osallistuminen
        if ( isset($_POST['osallistu_kilpailuun']) ) {
            $exists = $wpdb->get_var(
                $wpdb->prepare("SELECT COUNT(*) FROM `{$taulu}` WHERE id = %d", $kayttaja_id)
            );
            if ( ! $exists ) {
                $wpdb->insert($taulu, array(
                    'id'    => $kayttaja_id,
                    'nimi'  => get_userdata($kayttaja_id)->display_name
                ));
              
                $charset_collate = $wpdb->get_charset_collate();
            
                
                $sql = "CREATE TABLE  $poyta (
                    `Kilpailu_id` INT(6) NOT NULL , 
                    `kayttaja_id` INT(6) NOT NULL , 
                    `linnun_nimi` VARCHAR(80) NOT NULL , 
                    `tieteellinen_nimi` VARCHAR(80) NOT NULL , 
                    `aika` DATE NOT NULL , 
                    `paikkakunta` VARCHAR(100) NOT NULL , 
                    `sponde` VARCHAR (10) NULL
                )$charset_collate;";

                require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
                dbDelta($sql);
            }
            wp_redirect($_SERVER['REQUEST_URI']);
            exit;
        }

    // Peruuta osallistuminen
    if (isset($_POST['peruuta_osallistuminen'])) {
        $kilpailu_id = intval($_POST['kilpailu_id']);
        $kayttaja_id = get_current_user_id();
        $taulu = $wpdb->get_var(
            $wpdb->prepare("SELECT taulun_nimi FROM $kilpailut_table WHERE id = %d", $kilpailu_id)
        );

      if ($taulu) {
            // Poista käyttäjä vain kyseisestä kilpailusta
            $wpdb->query(
                $wpdb->prepare("DELETE FROM `{$taulu}` WHERE id = %d", $kayttaja_id)
            );
        }

        wp_redirect($_SERVER['REQUEST_URI']);
        exit;
    }
    }

    $output .= '</div>';

    return $output;
}
add_shortcode('kilpailut_sivu', 'kilpailut_sivulle_shortcode');

// Kilpailun tulokset -shortcode
function kilpailu_tulokset_sivu() {
    global $wpdb;
    $kilpailu_id = isset($_GET['kilpailu_id']) ? intval($_GET['kilpailu_id']) : 0;

    if ($kilpailu_id == 0) {
        return '<p>Virhe: Kilpailun ID puuttuu!</p>';
    }

    $kilpailut_table = $wpdb->prefix . 'kilpailut';
    $kilpailu = $wpdb->get_row($wpdb->prepare("SELECT * FROM $kilpailut_table WHERE id = %d", $kilpailu_id));

    if (!$kilpailu) {
        return '<p>Virhe: Kilpailua ei löydy!</p>';
    }
    
	$output = '<div class="kilpailu-taulukko-div">';
    $output .= '<h2>' . esc_html($kilpailu->kilpailu_nimi) . ' - Tulokset</h2>';
    $output .= '<p><strong>Alkamispäivä:</strong> ' . esc_html(date_i18n('d.m.Y', strtotime($kilpailu->alkamispaiva))) . '</p>';
    $output .= '<p><strong>Päättymispäivä:</strong> ' . esc_html(date_i18n('d.m.Y', strtotime($kilpailu->paattymispaiva))) . '</p>';
    
    // Näytä käyttäjien nimet ja havaintojen määrät
    $user_havainto_counts = [];

    // Hae kaikki kilpailuun osallistuneet käyttäjät
    $osallistujat = $wpdb->get_results($wpdb->prepare("SELECT id, nimi FROM `{$kilpailu->taulun_nimi}`"));

    foreach ($osallistujat as $osallistuja) {
        $user_table = $wpdb->prefix . 'linnut_' . $osallistuja->id;
        $count = 0;

        // Tarkista, onko käyttäjällä havaintoja
        if ($wpdb->get_var("SHOW TABLES LIKE '$user_table'") == $user_table) {
            $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $user_table WHERE kilpailu_id = %d", $kilpailu_id));
        }

        // Lisää käyttäjä tuloksiin, vaikka havaintoja ei olisi
        $user_havainto_counts[] = [
            'kayttaja_id' => $osallistuja->id,
            'kayttaja_nimi' => $osallistuja->nimi,
            'havainto_count' => $count
        ];
    }

    // Järjestä käyttäjät havaintojen määrän mukaan laskevassa järjestyksessä
    usort($user_havainto_counts, function ($a, $b) {
        return $b['havainto_count'] - $a['havainto_count'];
    });

    // Assign ranks with shared positions for the same observation count
    $rank = 1;
    $previous_count = null;
    foreach ($user_havainto_counts as $index => &$user_data) {
        if ($previous_count !== $user_data['havainto_count']) {
            $rank = $index + 1; // Update rank only if the count changes
        }
     
     $user_data['rank'] = $rank; // Assign rank to the user
        $previous_count = $user_data['havainto_count'];
    }
    unset($user_data); // Unset reference to avoid issues


    if (empty($user_havainto_counts)) {
        $output .= '<p>Ei osallistujia saatavilla.</p>';
    } else {
        // Flexbox-asettelu, jossa havainnot-palkki siirretään oikeaan reunaan
        $output .= '<div style="display: flex; justify-content: space-between; gap: 100px;">';

        // Ensimmäinen palkki: käyttäjien tulokset
        $output .= '<div style="flex: 1; min-width: 315px; max-width: 480px;">';
        $output .= '<table class="kilpailu-taulukko" border="1" cellpadding="5" cellspacing="0">';
        $output .= '<tr><th>Sija</th><th>Käyttäjän nimi</th><th>Pinnat</th></tr>';

        foreach ($user_havainto_counts as $user_data) {
            $output .= '<tr data-user-id="' . esc_attr($user_data['kayttaja_id']) . '" onclick="showUserObservations(' . esc_js($user_data['kayttaja_id']) . ', ' . esc_js($kilpailu_id) . ')">';
            $output .= '<td style="padding: 8px; white-space: nowrap;">' . esc_html($user_data['rank']) . '.</td>'; // Näytä sijoitus pisteen kanssa
            $output .= '<td style="padding: 8px; white-space: nowrap;">' . esc_html($user_data['kayttaja_nimi']) . '</td>'; // Käyttäjän nimi
            $output .= '<td style="padding: 8px;">' . esc_html($user_data['havainto_count']) . '</td>'; // Havaintojen määrä
            $output .= '</tr>';
        }

        $output .= '</table>';
        $output .= '</div>';

        // Toinen palkki: käyttäjän havainnot
        $output .= '<div class="taulukko" id="user-observations">';
        $output .= '<p>Valitse käyttäjä nähdäksesi havainnot.</p>';
        $output .= '</div>';

        $output .= '</div>';
    }
    
        // Uusi Lisäys 6.5
    if (current_user_can('manage_options')) {
        // Lisää latauspainike kilpailun tiedoille vain admin-käyttäjille
        $output .= '<form method="post" action="">';
        $output .= '<input type="hidden" name="download_competition_data" value="1">';
        $output .= '<input type="hidden" name="kilpailu_id" value="' . esc_attr($kilpailu_id) . '">';
        $output .= '<button type="submit" class="button button-primary">Lataa sijoitukset</button>';
        $output .= '</form>';
        
        // Lisää lomake kaikkien havaintojen lataamiseen
        $output .= '<form method="post" action="">';
        $output .= '<input type="hidden" name="download_all_data" value="1">';
        $output .= '<input type="hidden" name="kilpailu_id" value="' . esc_attr($kilpailu_id) . '">';
        $output .= '<button type="submit" class="button button-primary">Lataa kaikki tiedot</button>';
        $output .= '</form>';

        $nimi = str_replace(' ', '_', $kilpailu->kilpailu_nimi);

        // Tarkista, onko sijoitusten latauspyyntö tehty
        if (isset($_POST['download_competition_data']) && intval($_POST['kilpailu_id']) === $kilpailu_id && current_user_can('manage_options')) {
            // Tarkista, että $user_havainto_counts ei ole tyhjä
            if (empty($user_havainto_counts)) {
                wp_die('Virhe: Ei sijoituksia ladattavaksi.');
            }

            // Aseta oikeat otsikot tiedoston latausta varten
            if (!headers_sent()) {
                header('Content-Type: application/vnd.ms-excel; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $nimi . '_sijoitukset.csv"');
            } else {
                wp_die('Virhe: HTTP-otsikot on jo lähetetty. Tarkista, ettei ennen header()-kutsua ole tulostusta.');
            }

            // Lisää UTF-8 BOM-merkki, jotta Excel tunnistaa tiedoston oikein
            echo "\xEF\xBB\xBF";

            // Luo CSV-tiedosto
            $output_csv = fopen('php://output', 'w');

            // Lisää otsikkorivi
            fputcsv($output_csv, ['Sija', 'Käyttäjän nimi', 'Pisteet'], ';');

            // Lisää käyttäjien sijoitukset CSV-tiedostoon
            foreach ($user_havainto_counts as $user_data) {
                fputcsv($output_csv, [
                    $user_data['rank'], // Sija
                    $user_data['kayttaja_nimi'], // Käyttäjän nimi
                    $user_data['havainto_count'] // Pisteet
                ], ';');
            }

            fclose($output_csv);
            exit;
        }

        // Tarkista, onko kaikkien havaintojen latauspyyntö tehty
        if (isset($_POST['download_all_data']) && intval($_POST['kilpailu_id']) === $kilpailu_id && current_user_can('manage_options')) {
            // Aseta oikeat otsikot tiedoston latausta varten
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nimi . '_kaikki_havainnot.csv"');

            // Lisää UTF-8 BOM-merkki, jotta Excel tunnistaa tiedoston oikein
            echo "\xEF\xBB\xBF";

            // Luo CSV-tiedosto
            $output_csv = fopen('php://output', 'w');

            // Hae kaikki kilpailuun osallistuneet käyttäjät
            foreach ($user_havainto_counts as $user_data) {
                $user_table = $wpdb->prefix . 'linnut_' . $user_data['kayttaja_id'];

                // Tarkista, onko käyttäjällä havaintotaulukkoa
                if ($wpdb->get_var("SHOW TABLES LIKE '$user_table'") == $user_table) {
                    // Hae käyttäjän havainnot
                    $user_observations = $wpdb->get_results($wpdb->prepare(
                        "SELECT linnun_nimi, tieteellinen_nimi, aika, paikkakunta, sponde FROM $user_table WHERE kilpailu_id = %d",
                        $kilpailu_id
                    ));

                    fputcsv($output_csv, [
                        $user_data['rank'], // Sija
                        $user_data['kayttaja_nimi'], // Käyttäjän nimi
                        $user_data['havainto_count'] // Pisteet
                    ], ';');


                    // Lisää käyttäjän havainnot CSV-tiedostoon
                    foreach ($user_observations as $observation) {
                        fputcsv($output_csv, [
                            '', // Tyhjää ensimmäiseen sarakkeeseen
                            $observation->linnun_nimi,
                            $observation->tieteellinen_nimi,
                            $observation->aika,
                            $observation->paikkakunta,
                            $observation->sponde
                        ], ';');
                    }

                    fputcsv($output_csv, []); // Lisää tyhjää riviä käyttäjän havaintojen jälkeen
                }
            }

            fclose($output_csv);
            exit;
        }
    }


    return $output;
}
add_shortcode('kilpailun_tulokset', 'kilpailu_tulokset_sivu');

// Lintupeli-sivun shortcode
function lintupeli_shortcode() {
        global $wpdb;
    
    // Hae URL-parametri kilpailu_id (muunna kokonaisluvuksi)
    $kilpailu_id = isset($_GET['kilpailu_id']) ? intval($_GET['kilpailu_id']) : 0;
    
    if ($kilpailu_id > 0) {
        $kilpailut_table = $wpdb->prefix . 'kilpailut';
        // Hae kilpailu tietokannasta käyttäen kilpailu_id:tä
        $kilpailu = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $kilpailut_table WHERE id = %d", $kilpailu_id)
        );
        // Jos kilpailua löytyy, käytä sen nimeä; muuten oletusotsikko
        $otsikko = $kilpailu ? esc_html($kilpailu->kilpailu_nimi) : 'Lintupeli';
    } else {
        $otsikko = 'Lintupeli';
    }
    $output  = '<div class="kilpailu-taulukko-div">';
    $output .= '<div class="lintupeli-sivu">';
    $output .= '<h2>' . $otsikko . '</h2>';
    $output .= '<p>Tervetuloa lintupeli-sivulle! Tässä voit kerätä lintuja ja nauttia pelistä.</p>';
    $output .= '</div>';
    $output .= '</div>';
    
    return $output;
}
add_shortcode('lintupeli', 'lintupeli_shortcode');