<?php
/**
 * Plugin Name: Elementor Infomaniak Double Opt-in
 * Description: Ajoute une fonctionnalité de double opt-in pour les inscriptions à la newsletter Infomaniak via Elementor.
 * Version: 1.0.0
 * Author: Eric Monnier
 * Text Domain: elementor-infomaniak-double-optin
 */

if (!defined('ABSPATH')) exit; // Sécurité

define('ELEMENTOR_INFOMANIAK_DOPTIN_FILE', __FILE__);
define('ELEMENTOR_INFOMANIAK_DOPTIN_PATH', plugin_dir_path(__FILE__));
define('ELEMENTOR_INFOMANIAK_DOPTIN_URL', plugin_dir_url(__FILE__));

/**
 * Charge le plugin après Elementor
 */
function elementor_infomaniak_doptin_load() {
    load_plugin_textdomain('elementor-infomaniak-double-optin');

    if (!did_action('elementor/loaded')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>' . esc_html__('Elementor doit être activé pour utiliser ce plugin.', 'elementor-infomaniak-double-optin') . '</p></div>';
        });
        return;
    }

    if (!defined('ELEMENTOR_PRO_VERSION') || version_compare(ELEMENTOR_PRO_VERSION, '3.5.0', '<')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>' . esc_html__('Elementor Pro 3.5.0+ est requis pour utiliser ce plugin.', 'elementor-infomaniak-double-optin') . '</p></div>';
        });
        return;
    }

    // Vérifier si le plugin Elementor Action Form Newsletter Infomaniak est actif (optionnel)
    if (!class_exists('InfomaniakNewsletter\\Plugin')) {
        add_action('admin_notices', function() {
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__('Note: Le plugin Elementor Action Form Newsletter Infomaniak n\'est pas activé. Le plugin Double Opt-in fonctionnera quand même de manière autonome.', 'elementor-infomaniak-double-optin') . '</p></div>';
        });
        // Continuer le chargement du plugin même si l'autre plugin n'est pas actif
    }

    // Charger les fichiers principaux
    require_once ELEMENTOR_INFOMANIAK_DOPTIN_PATH . 'includes/class-double-optin.php';
    require_once ELEMENTOR_INFOMANIAK_DOPTIN_PATH . 'includes/class-admin-settings.php';
    
    // Initialiser le plugin
    \InfomaniakDoubleOptin\Plugin::instance();
    
    // Initialiser la page d'administration
    if (is_admin()) {
        \InfomaniakDoubleOptin\Admin_Settings::instance();
    }
}
add_action('plugins_loaded', 'elementor_infomaniak_doptin_load');

// Activation du plugin
register_activation_hook(__FILE__, function() {
    // Vider le cache des règles de réécriture
    flush_rewrite_rules();
});

// Désactivation du plugin
register_deactivation_hook(__FILE__, function() {
    // Vider le cache des règles de réécriture
    flush_rewrite_rules();
});
