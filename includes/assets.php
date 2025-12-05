<?php
// Lisää AJAX-toiminto käyttäjän havaintojen hakemiseen
function get_user_observations() {
    global $wpdb;
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    $kilpailu_id = isset($_GET['kilpailu_id']) ? intval($_GET['kilpailu_id']) : 0;

    if ($user_id > 0 && $kilpailu_id > 0) {
        $user_table = $wpdb->prefix . 'linnut_' . $user_id;
        $havainnot = $wpdb->get_results($wpdb->prepare("SELECT * FROM $user_table WHERE kilpailu_id = %d", $kilpailu_id));

        $user_info = get_userdata($user_id);
        $user_name = trim($user_info->first_name . ' ' . $user_info->last_name);

        if (empty($havainnot)) {
            wp_send_json(array(
                'error' => 'Ei havaintoja saatavilla tälle käyttäjälle.',
                'user_name' => $user_name
            ));
        } else {
            $html = '<table class="joku" border="1" cellpadding="5" cellspacing="0">';
            $html .= '<tr><th>Linnun nimi</th><th>Tieteellinen nimi</th><th>Aika</th><th>Paikkakunta</th><th>Sponde</th></tr>';

            foreach ($havainnot as $havainto) {
                $html .= '<tr>';
                $html .= '<td>' . esc_html($havainto->linnun_nimi) . '</td>';
                $html .= '<td>' . esc_html($havainto->tieteellinen_nimi) . '</td>';
                $html .= '<td>' . esc_html($havainto->aika) . '</td>';
                $html .= '<td>' . esc_html($havainto->paikkakunta) . '</td>';
                $html .= '<td>' . ($havainto->sponde) . '</td>';
                $html .= '</tr>';
            }

            $html .= '</table>';

            wp_send_json(array(
                'user_name' => $user_name,
                'html' => $html
            ));
        }
    } else {
        wp_send_json(array(
            'error' => 'Virhe: Käyttäjän tai kilpailun ID puuttuu.'
        ));
    }

    wp_die();
}
add_action('wp_ajax_get_user_observations', 'get_user_observations');
add_action('wp_ajax_nopriv_get_user_observations', 'get_user_observations');

// Select2-kirjaston lataaminen
function kilpailu_enqueue_select2() {
    wp_enqueue_style('select2-css', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
    wp_enqueue_script('select2-js', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'), null, true);
}
add_action('wp_enqueue_scripts', 'kilpailu_enqueue_select2');

// Select2-initialisointi
function kilpailu_initialize_select2() {
    ?>
    <script>
        jQuery(document).ready(function($) {
            $('#lintu').select2({
                placeholder: "Valitse tai hae lintu",
                allowClear: true,
                matcher: function(params, data) {
                    // Jos ei ole hakusanaa, näytä kaikki vaihtoehdot
                    if ($.trim(params.term) === '') {
                        return data;
                    }

                    // Tarkista, alkaako vaihtoehto hakusanalla
                    if (data.text.toLowerCase().startsWith(params.term.toLowerCase())) {
                        return data;
                    }

                    // Muut vaihtoehdot piilotetaan
                    return null;
                }
            });
        });
    </script>
    <?php
}
add_action('wp_footer', 'kilpailu_initialize_select2');

// Custom-tyylien lataaminen
function kilpailu_enqueue_custom_styles() {
    wp_enqueue_style(
        'pinnakisa-plugin-styles',
        plugin_dir_url(__FILE__) . 'css/pinnakisa_style.css',
        array(),
        '1.0.0'
    );
}
add_action('wp_enqueue_scripts', 'kilpailu_enqueue_custom_styles');

function kilpailu_enqueue_scripts() {
    // if (is_page(14)) { // Tarkista, onko sivu kilpailut-sivu

    // Enqueue the main plugin JavaScript file
    wp_enqueue_script(
        'pinnakisa-plugin-scripts', // Handle for the script
        plugin_dir_url(__FILE__) . 'js/scripts.js', // Path to the JavaScript file
        array('jquery'), // Dependencies (e.g., jQuery)
        '1.0.0', // Version number
        true // Load in the footer
    );

    // Pass the `ajaxurl` variable to the script for AJAX requests
    wp_localize_script(
        'pinnakisa-plugin-scripts', // Handle for the script
        'ajaxurl', // JavaScript variable name
        admin_url('admin-ajax.php') // Value to pass
    );
}
add_action('wp_enqueue_scripts', 'kilpailu_enqueue_scripts');