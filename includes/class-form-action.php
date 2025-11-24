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
        $settings = $record->get('form_settings');
        $fields = $record->get('fields');
        
        // Vérifier que les paramètres requis sont présents
        $domain_key = $this->get_control_id('domain');
        $token_key = $this->get_control_id('api_token');
        $email_field_key = $this->get_control_id('email_field');
        
        if (empty($settings[$domain_key]) || empty($settings[$token_key]) || empty($settings[$email_field_key])) {
            $missing = [];
            if (empty($settings[$domain_key])) $missing[] = 'ID du Domaine';
            if (empty($settings[$token_key])) $missing[] = 'Token API';
            if (empty($settings[$email_field_key])) $missing[] = 'Champ Email';
            
            $message = __('Configuration incomplète pour l\'action Infomaniak Double Opt-in. Paramètres manquants : ', 'elementor-infomaniak-double-optin') . implode(', ', $missing);
            $ajax_handler->add_error_message($message);
            return;
        }
        
        try {
            // Récupérer l'email
            $email_field = $settings[$email_field_key];
            
            // Gérer les shortcodes et les IDs directs
            if (strpos($email_field, 'field_') === 0) {
                // C'est un shortcode, extraire l'ID réel
                $real_field_id = str_replace('field_', '', $email_field);
                if (empty($fields[$real_field_id])) {
                    $ajax_handler->add_error_message(__('Le champ email est vide.', 'elementor-infomaniak-double-optin'));
                    return;
                }
                
                // Vérifier si c'est un tableau avec une clé 'value'
                if (is_array($fields[$real_field_id]) && isset($fields[$real_field_id]['value'])) {
                    $email = sanitize_email($fields[$real_field_id]['value']);
                } else {
                    $email = sanitize_email($fields[$real_field_id]);
                }
            } else {
                // C'est un ID direct
                if (empty($fields[$email_field])) {
                    $ajax_handler->add_error_message(__('Le champ email est vide.', 'elementor-infomaniak-double-optin'));
                    return;
                }
                
                // Vérifier si c'est un tableau avec une clé 'value'
                if (is_array($fields[$email_field]) && isset($fields[$email_field]['value'])) {
                    $email = sanitize_email($fields[$email_field]['value']);
                } else {
                    $email = sanitize_email($fields[$email_field]);
                }
            }
            
            // Récupérer le prénom et le nom (optionnels)
            $firstname = '';
            $lastname = '';
            
            $firstname_field_key = $this->get_control_id('firstname_field');
            if (!empty($settings[$firstname_field_key])) {
                $firstname_field = $settings[$firstname_field_key];
                if (strpos($firstname_field, 'field_') === 0) {
                    $real_field_id = str_replace('field_', '', $firstname_field);
                    if (!empty($fields[$real_field_id])) {
                        if (is_array($fields[$real_field_id]) && isset($fields[$real_field_id]['value'])) {
                            $firstname = sanitize_text_field($fields[$real_field_id]['value']);
                        } else {
                            $firstname = sanitize_text_field($fields[$real_field_id]);
                        }
                    }
                } else {
                    if (!empty($fields[$firstname_field])) {
                        if (is_array($fields[$firstname_field]) && isset($fields[$firstname_field]['value'])) {
                            $firstname = sanitize_text_field($fields[$firstname_field]['value']);
                        } else {
                            $firstname = sanitize_text_field($fields[$firstname_field]);
                        }
                    }
                }
            }
            
            $lastname_field_key = $this->get_control_id('lastname_field');
            if (!empty($settings[$lastname_field_key])) {
                $lastname_field = $settings[$lastname_field_key];
                if (strpos($lastname_field, 'field_') === 0) {
                    $real_field_id = str_replace('field_', '', $lastname_field);
                    if (!empty($fields[$real_field_id])) {
                        if (is_array($fields[$real_field_id]) && isset($fields[$real_field_id]['value'])) {
                            $lastname = sanitize_text_field($fields[$real_field_id]['value']);
                        } else {
                            $lastname = sanitize_text_field($fields[$real_field_id]);
                        }
                    }
                } else {
                    if (!empty($fields[$lastname_field])) {
                        if (is_array($fields[$lastname_field]) && isset($fields[$lastname_field]['value'])) {
                            $lastname = sanitize_text_field($fields[$lastname_field]['value']);
                        } else {
                            $lastname = sanitize_text_field($fields[$lastname_field]);
                        }
                    }
                }
            }
            
            if (!is_email($email)) {
                $ajax_handler->add_error_message(__('L\'adresse email est invalide.', 'elementor-infomaniak-double-optin'));
                return;
            }
        } catch (\Exception $e) {
            $ajax_handler->add_error_message(__('Une erreur est survenue lors du traitement du formulaire.', 'elementor-infomaniak-double-optin'));
            return;
        }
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
        // Vérification pour éviter les erreurs JavaScript
        if (!method_exists($widget, 'start_controls_section')) {
            return;
        }
        
        // Vérifier si la section existe déjà pour éviter la redéclaration
        $section_id = $this->get_control_id('section');
        if ($widget->get_controls($section_id)) {
            return;
        }
        
        // Section principale
        $widget->start_controls_section(
            $this->get_control_id('section'),
            [
                'label' => esc_html__('Infomaniak (Double Opt-in)', 'elementor-infomaniak-double-optin'),
                'condition' => [
                    'submit_actions' => $this->get_name(),
                ],
            ]
        );
        
        // Notice d'information
        $widget->add_control(
            $this->get_control_id('notice'),
            [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => '<div class="elementor-panel-alert elementor-panel-alert-info">' .
                         __('Cette action permet d\'ajouter un système de double opt-in à vos inscriptions newsletter Infomaniak.', 'elementor-infomaniak-double-optin') .
                         '</div>',
            ]
        );
        
        // Configuration API - Titre de section
        $widget->add_control(
            $this->get_control_id('api_heading'),
            [
                'label' => __('Configuration API Infomaniak', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        
        // ID du Domaine
        $widget->add_control(
            $this->get_control_id('domain'),
            [
                'label' => __('ID du Domaine', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'placeholder' => '123456',
                'label_block' => true,
                // Suppression de render_type none pour améliorer la visibilité
            ]
        );
        

        
        // Token API
        $widget->add_control(
            $this->get_control_id('api_token'),
            [
                'label' => __('Token API', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '',
                'placeholder' => 'votre-token-api',
                'label_block' => true,
                // Suppression de render_type none pour améliorer la visibilité
                'description' => __('Vous pouvez générer un token API dans votre espace client Infomaniak.', 'elementor-infomaniak-double-optin'),
            ]
        );
        

        
        // Mapping des champs - Titre de section
        $widget->add_control(
            $this->get_control_id('fields_heading'),
            [
                'label' => __('Mapping des champs', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        
        // Champ Email
        $widget->add_control(
            $this->get_control_id('email_field'),
            [
                'label' => __('Champ Email', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => $this->get_form_fields($widget),
                'default' => 'email',
                'render_type' => 'none',
                'description' => __('Sélectionnez le champ qui contient l\'adresse email.', 'elementor-infomaniak-double-optin'),
            ]
        );
        
        // Champ Prénom
        $widget->add_control(
            $this->get_control_id('firstname_field'),
            [
                'label' => __('Champ Prénom', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => array_merge(['' => __('-- Aucun --', 'elementor-infomaniak-double-optin')], $this->get_form_fields($widget)),
                'default' => '',
                'render_type' => 'none',
                'description' => __('Sélectionnez le champ qui contient le prénom (optionnel).', 'elementor-infomaniak-double-optin'),
            ]
        );
        
        // Champ Nom
        $widget->add_control(
            $this->get_control_id('lastname_field'),
            [
                'label' => __('Champ Nom', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => array_merge(['' => __('-- Aucun --', 'elementor-infomaniak-double-optin')], $this->get_form_fields($widget)),
                'default' => '',
                // Suppression de render_type none pour améliorer la visibilité
                'description' => __('Sélectionnez le champ qui contient le nom (optionnel).', 'elementor-infomaniak-double-optin'),
            ]
        );
        
        // Configuration de l'email de confirmation - Titre de section
        $widget->add_control(
            $this->get_control_id('email_heading'),
            [
                'label' => __('Configuration de l\'email de confirmation', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        
        // Sujet de l'email
        $widget->add_control(
            $this->get_control_id('email_subject'),
            [
                'label' => __('Sujet de l\'email', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('Confirmez votre inscription à notre newsletter', 'elementor-infomaniak-double-optin'),
                'placeholder' => __('Confirmez votre inscription à notre newsletter', 'elementor-infomaniak-double-optin'),
                'label_block' => true,
            ]
        );
        
        // Contenu de l'email
        $widget->add_control(
            $this->get_control_id('email_content'),
            [
                'label' => __('Contenu de l\'email', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => __('Bonjour,<br><br>Merci de vous être inscrit à notre newsletter. Pour confirmer votre inscription, veuillez cliquer sur le lien suivant :<br><br><a href="[verification_url]">Confirmer mon inscription</a><br><br>Ce lien est valide pendant 48 heures. Si vous n\'avez pas demandé cette inscription, vous pouvez ignorer cet email.<br><br>Cordialement,<br>L\'équipe [site_name]', 'elementor-infomaniak-double-optin'),
                'placeholder' => __('Contenu de l\'email de confirmation...', 'elementor-infomaniak-double-optin'),
                'description' => __('Vous pouvez utiliser les variables suivantes : [verification_url], [site_name]', 'elementor-infomaniak-double-optin'),
                'rows' => 10,
            ]
        );
        
        // Expéditeur de l'email
        $widget->add_control(
            $this->get_control_id('sender_name'),
            [
                'label' => __('Nom de l\'expéditeur', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => get_bloginfo('name'),
                'placeholder' => get_bloginfo('name'),
            ]
        );
        
        // Email de l'expéditeur
        $widget->add_control(
            $this->get_control_id('sender_email'),
            [
                'label' => __('Email de l\'expéditeur', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => get_bloginfo('admin_email'),
                'placeholder' => get_bloginfo('admin_email'),
            ]
        );
        
        // Groupes
        $widget->add_control(
            'infomaniak_groups',
            [
            'label' => __('Groupes', 'elementor-infomaniak-double-optin'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'label_block' => true,
            'description' => __('Identifiants des groupes séparés par des virgules (ex: 123,456).', 'elementor-infomaniak-double-optin'),
            'dynamic' => [
                'active' => true,
            ],
        ]);
        
        // Section pour les champs personnalisés
        $widget->add_control('custom_fields_heading', [
            'label' => __('Champs personnalisés', 'elementor-infomaniak-double-optin'),
            'type' => \Elementor\Controls_Manager::HEADING,
            'separator' => 'before',
        ]);
        
        $widget->add_control(
            'custom_fields_notice',
            [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => '<div class="elementor-panel-alert elementor-panel-alert-info">' .
                         __('Mappez des champs supplémentaires de votre formulaire vers des champs personnalisés dans Infomaniak.', 'elementor-infomaniak-double-optin') .
                         '</div>',
            ]
        );
        
        $repeater = new \Elementor\Repeater();
        
        $repeater->add_control(
            'form_field',
            [
                'label' => __('Champ du formulaire', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => $this->get_form_fields($widget),
                'label_block' => true,
            ]
        );
        
        $repeater->add_control(
            'infomaniak_field',
            [
                'label' => __('Champ Infomaniak', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => 'custom_field_name',
                'label_block' => true,
                'description' => __('Nom du champ personnalisé dans Infomaniak', 'elementor-infomaniak-double-optin'),
            ]
        );
        
        $widget->add_control(
            'additional_fields',
            [
                'label' => __('Champs additionnels', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'title_field' => '{{{ form_field }}} → {{{ infomaniak_field }}}',
                'prevent_empty' => false,
            ]
        );
        
        // Configuration de la double opt-in
        $widget->add_control(
            $this->get_control_id('double_optin_settings_heading'),
            [
                'label' => __('Configuration Double Opt-in', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        
        $widget->add_control(
            $this->get_control_id('double_optin_notice'),
            [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => '<div class="elementor-panel-alert elementor-panel-alert-info">' .
                         __('Ces paramètres contrôlent le comportement du processus de double opt-in.', 'elementor-infomaniak-double-optin') .
                         '</div>',
            ]
        );
        
        $widget->add_control(
            $this->get_control_id('expiration_hours'),
            [
                'label' => __('Expiration du lien (heures)', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 48,
                'min' => 1,
                'max' => 168, // 7 jours
                'step' => 1,
                'description' => __('Durée de validité du lien de confirmation en heures.', 'elementor-infomaniak-double-optin'),
            ]
        );
        
        $widget->add_control(
            $this->get_control_id('success_message'),
            [
                'label' => __('Message de succès', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => __('Merci pour votre inscription ! Un email de confirmation vous a été envoyé.', 'elementor-infomaniak-double-optin'),
                'label_block' => true,
                'dynamic' => [
                    'active' => true,
                ],
                'description' => __('Message affiché après soumission du formulaire.', 'elementor-infomaniak-double-optin'),
            ]
        );
        
        // Options pour personnaliser l'email de confirmation
        $widget->add_control(
            $this->get_control_id('confirmation_email_heading'),
            [
                'label' => __('Email de confirmation', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        

        
        $widget->add_control(
            $this->get_control_id('email_template_notice'),
            [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => '<div class="elementor-panel-alert elementor-panel-alert-info">' .
                         __('Personnalisez l\'email de confirmation envoyé à l\'utilisateur.', 'elementor-infomaniak-double-optin') .
                         '</div>',
            ]
        );
        
        $widget->add_control(
            $this->get_control_id('email_subject'),
            [
                'label' => __('Sujet de l\'email', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('Confirmez votre inscription à notre newsletter', 'elementor-infomaniak-double-optin'),
                'label_block' => true,
                'dynamic' => [
                    'active' => true,
                ],
            ]
        );
        
        $widget->add_control(
            $this->get_control_id('email_content'),
            [
                'label' => __('Contenu de l\'email', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'rows' => 10,
                'description' => __('Utilisez [verification_url] pour insérer le lien de confirmation et [site_name] pour le nom du site.', 'elementor-infomaniak-double-optin'),
                'default' => __('<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Confirmation d\'inscription</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .button { display: inline-block; background-color: #4CAF50; color: white !important; text-decoration: none; padding: 10px 20px; border-radius: 5px; margin: 20px 0; }
        .footer { margin-top: 30px; font-size: 12px; color: #777; border-top: 1px solid #eee; padding-top: 20px; }
        a { color: #4CAF50; }
    </style>
</head>
<body>
    <h2>Confirmation de votre inscription</h2>
    <p>Bonjour,</p>
    <p>Merci de vous être inscrit à notre newsletter. Pour finaliser votre inscription, veuillez cliquer sur le bouton ci-dessous :</p>
    
    <table width="100%" border="0" cellspacing="0" cellpadding="0">
      <tr>
        <td>
          <table border="0" cellspacing="0" cellpadding="0">
            <tr>
              <td align="center" bgcolor="#4CAF50" style="border-radius: 5px;"><a href="[verification_url]" target="_blank" style="font-size: 16px; font-family: Arial, sans-serif; color: #ffffff; text-decoration: none; border-radius: 5px; padding: 12px 25px; border: 1px solid #4CAF50; display: inline-block; background-color: #4CAF50;">Confirmer mon inscription</a></td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
    
    <p style="margin-top: 20px;">Si le bouton ne fonctionne pas, vous pouvez copier et coller le lien suivant dans votre navigateur :</p>
    <p style="word-break: break-all;"><a href="[verification_url]" target="_blank">[verification_url]</a></p>
    
    <p>Ce lien est valide pendant 24 heures. Si vous n\'avez pas demandé cette inscription, vous pouvez ignorer cet email.</p>
    
    <div class="footer">
        <p>Cordialement,<br>L\'équipe [site_name]</p>
    </div>
</body>
</html>', 'elementor-infomaniak-double-optin'),
            ]
        );
        
        $widget->add_control(
            $this->get_control_id('sender_name'),
            [
                'label' => __('Nom de l\'expéditeur', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => get_bloginfo('name'),
                'label_block' => true,
                'dynamic' => [
                    'active' => true,
                ],
            ]
        );
        
        $widget->add_control(
            $this->get_control_id('sender_email'),
            [
                'label' => __('Email de l\'expéditeur', 'elementor-infomaniak-double-optin'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => get_bloginfo('admin_email'),
                'label_block' => true,
                'dynamic' => [
                    'active' => true,
                ],
            ]
        );
        
        $widget->end_controls_section();
    }
    
    /**
     * Gère l'exportation des données
     */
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
}
