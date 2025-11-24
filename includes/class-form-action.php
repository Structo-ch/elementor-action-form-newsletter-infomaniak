<?php
namespace InfomaniakDoubleOptin;

use ElementorPro\Modules\Forms\Classes\Action_Base;
use WP_Error;
use InfomaniakDoubleOptin\Plugin;

if (!defined('ABSPATH')) exit;

/**
 * Action de formulaire pour la double opt-in Infomaniak
 */
class Form_Action extends Action_Base {
    /**
     * Retourne le nom de l'action
     *
     * @since 1.0.0
     * @access public
     * @return string
     */
    public function get_name(): string {
        return 'infomaniak_double_optin';
    }
    
    /**
     * Retourne le label de l'action
     *
     * @since 1.0.0
     * @access public
     * @return string
     */
    public function get_label(): string {
        return esc_html__('Newsletter Infomaniak (Double Opt-in)', 'elementor-infomaniak-double-optin');
    }
    
    /**
     * Exécute l'action après soumission du formulaire
     *
     * @since 1.0.0
     * @access public
     * @param \ElementorPro\Modules\Forms\Classes\Form_Record $record
     * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler
     */
    public function run($record, $ajax_handler): void {
        // Le traitement de la double opt-in est géré globalement dans la classe Plugin
        // via le hook elementor_pro/forms/new_record.
    }
    
    /**
     * Récupère l'adresse IP du client
     * 
     * @return string L'adresse IP du client
     */
    private function get_client_ip() {
        $ip = '0.0.0.0';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return sanitize_text_field($ip);
    }
    
    /**
     * Valide le formulaire avant soumission
     * 
     * @param array $settings Paramètres du formulaire
     * @param array $fields Champs du formulaire
     * @return bool Validité du formulaire
     */
    private function validate_form($settings, $fields) {
        $domain_key = $this->get_control_id('domain');
        $token_key = $this->get_control_id('api_token');
        $email_field_key = $this->get_control_id('email_field');
        
        $required_keys = [$domain_key, $token_key, $email_field_key];
        
        foreach ($required_keys as $key) {
            if (empty($settings[$key])) {
                return false;
            }
        }
        
        return !empty($fields[$settings[$email_field_key]]);
    }
    
    /**
     * Envoie l'email de confirmation
     * 
     * @param string $email Adresse email du destinataire
     * @param string $token Token unique de validation
     * @param array $settings Paramètres du formulaire
     * @return bool Succès ou échec de l'envoi
     */
    private function send_confirmation_email($email, $token, $settings = []) {
        // Générer l'URL de confirmation - Définir une URL vers la racine avec des paramètres
        $confirmation_url = add_query_arg([
            'infomaniak_confirm' => 'subscribe',
            'email' => urlencode($email),
            'token' => $token
        ], home_url('/'));
        
        // Sujet de l'email
        $email_subject_key = $this->get_control_id('email_subject');
        $subject = !empty($settings[$email_subject_key]) 
            ? $settings[$email_subject_key] 
            : __('Confirmez votre inscription à notre newsletter', 'elementor-infomaniak-double-optin');
        
        // Contenu de l'email
        $email_content_key = $this->get_control_id('email_content');
        if (!empty($settings[$email_content_key])) {
            // Remplacer les placeholders dans le contenu personnalisé
            $message = $settings[$email_content_key];
            $message = str_replace('[verification_url]', $confirmation_url, $message);
            $message = str_replace('[site_name]', get_bloginfo('name'), $message);
        } else {
            // Message par défaut si aucun contenu personnalisé n'est fourni
            $message = sprintf(
                __('Bonjour,<br><br>Merci de vous être inscrit à notre newsletter. Pour confirmer votre inscription, veuillez cliquer sur le lien suivant :<br><br><a href="%s">Confirmer mon inscription</a><br><br>Ce lien est valide pendant 48 heures. Si vous n\'avez pas demandé cette inscription, vous pouvez ignorer cet email.<br><br>Cordialement,<br>L\'équipe %s', 'elementor-infomaniak-double-optin'),
                $confirmation_url,
                get_bloginfo('name')
            );
        }
        
        // En-têtes de l'email
        $headers = [
            'Content-Type: text/html; charset=UTF-8'
        ];
        
        $sender_name_key = $this->get_control_id('sender_name');
        $sender_name = !empty($settings[$sender_name_key]) 
            ? $settings[$sender_name_key] 
            : get_bloginfo('name');
            
        $sender_email_key = $this->get_control_id('sender_email');
        $sender_email = !empty($settings[$sender_email_key]) 
            ? $settings[$sender_email_key] 
            : get_bloginfo('admin_email');
        
        if (!empty($sender_name) && !empty($sender_email)) {
            $headers[] = 'From: ' . $sender_name . ' <' . $sender_email . '>';
        }
        
        // Envoyer l'email
        return wp_mail($email, $subject, $message, $headers);
    }
    
    /**
     * Génère un ID de contrôle préfixé
     * 
     * @param string $control_id ID du contrôle
     * @return string ID du contrôle préfixé
     */
    protected function get_control_id($control_id) {
        return 'infomaniak_' . $control_id;
    }
    
    /**
     * Enregistre les contrôles du formulaire
     *
     * @since 1.0.0
     * @access public
     * @param \Elementor\Widget_Base $widget
     */
    public function register_settings_section($widget): void {
        if (!method_exists($widget, 'start_controls_section')) {
            return;
        }

        $section_id = $this->get_control_id('section');
        if ($widget->get_controls($section_id)) {
            return;
        }

        $widget->start_controls_section(
            $this->get_control_id('section'),
            [
                'label' => esc_html__('Infomaniak (Double Opt-in)', 'elementor-infomaniak-double-optin'),
                'condition' => [
                    'submit_actions' => $this->get_name(),
                ],
            ]
        );

        $widget->add_control(
            $this->get_control_id('notice'),
            [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw'  => '<div class="elementor-panel-alert elementor-panel-alert-info">' .
                         __('Cette action active le processus de double opt-in Infomaniak. La configuration (API, groupes, mapping des champs, contenu de l\'email) se fait dans Réglages → Infomaniak Double Opt-in.', 'elementor-infomaniak-double-optin') .
                         '</div>',
            ]
        );

        $widget->end_controls_section();
    }
    
    /**
     * Nettoie les données sensibles lors de l'export
     *
     * @since 1.0.0
     * @access public
     * @param array $element
     * @return array
     */
    public function on_export($element): array {
        unset(
            $element['api_token'],
            $element['infomaniak_domain']
        );
        
        return $element;
    }

    /**
     * Récupère les champs du formulaire
     * Version simplifiée avec valeurs statiques pour éviter les erreurs
     * 
     * @param \Elementor\Widget_Base $widget Le widget de formulaire Elementor
     * @return array Liste des champs disponibles
     */
    private function get_form_fields($widget) {
        // Retourner des valeurs statiques pour simplifier
        return [
            '' => __('-- Sélectionnez un champ --', 'elementor-infomaniak-double-optin'),
            'email' => __('Email (id="email")', 'elementor-infomaniak-double-optin'),
            'name' => __('Nom (id="name")', 'elementor-infomaniak-double-optin'),
            'firstname' => __('Prénom (id="firstname")', 'elementor-infomaniak-double-optin'),
            'field_email' => __('Shortcode [field id="email"]', 'elementor-infomaniak-double-optin'),
            'field_name' => __('Shortcode [field id="name"]', 'elementor-infomaniak-double-optin'),
            'field_firstname' => __('Shortcode [field id="firstname"]', 'elementor-infomaniak-double-optin'),
        ];
    }
}
