<?php
namespace InfomaniakDoubleOptin;

use WP_Error;

if (!defined('ABSPATH')) exit;

/**
 * Classe principale du plugin Double Opt-in
 */
class Plugin {
    /**
     * Instance unique du plugin
     */
    private static $_instance = null;
    
    /**
     * Retourne l'instance unique du plugin
     */
    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }
    
    /**
     * Constructeur
     */
    public function __construct() {
        // Enregistrer l'action de formulaire avec une priorité plus élevée
        add_action('elementor_pro/forms/actions/register', [$this, 'register_form_action'], 20);
        add_action('init', [$this, 'register_confirmation_endpoint']);
        add_action('template_redirect', [$this, 'handle_verification']);
        
        // Ajouter le handler pour les formulaires Elementor après exécution des actions
        add_action('elementor_pro/forms/new_record', [$this, 'after_form_submit'], 10, 2);
        
        // Charger les styles pour la page de confirmation
        add_action('wp_enqueue_scripts', [$this, 'enqueue_styles']);
    }
    
    /**
     * Enregistre l'action de formulaire
     * 
     * @param \ElementorPro\Modules\Forms\Registrars\Form_Actions_Registrar $form_actions_registrar
     */
    public function register_form_action($form_actions_registrar) {
        require_once plugin_dir_path(__FILE__) . 'class-form-action.php';
        
        // Utiliser la méthode du registrar pour enregistrer l'action
        $form_action = new Form_Action();
        $form_actions_registrar->register($form_action);
    }
    
    /**
     * Enregistre l'endpoint pour la confirmation via token stateless
     */
    public function register_confirmation_endpoint() {
        // Endpoint qui accepte email, token et expiration en paramètres
        add_rewrite_rule(
            '^verify-newsletter/?$',
            'index.php?verify_newsletter=1',
            'top'
        );
        
        add_rewrite_tag('%verify_newsletter%', '([^&]+)');
    }
    
    /**
     * Gestion de la confirmation d'inscription
     */
    public function handle_confirmation() {
        // Ancienne logique de confirmation basée sur la base de données neutralisée.
        // La vérification est désormais gérée exclusivement par handle_verification().
        return;
    }
    
    /**
     * Gère la vérification de l'email avec token sans stockage en base de données
     */
    public function handle_verification() {
        if (!get_query_var('verify_newsletter')) {
            return;
        }

        $template_path = plugin_dir_path(dirname(__FILE__)) . 'templates/confirmation-page.php';
        // Paramètres manquants
        if (!isset($_GET['data'], $_GET['sig'])) {
            $status = 'error';
            if (file_exists($template_path)) {
                include $template_path;
                exit;
            }

            wp_die(
                __('Le lien de vérification est invalide ou a expiré.', 'elementor-infomaniak-double-optin'),
                __('Lien invalide', 'elementor-infomaniak-double-optin'),
                ['response' => 403]
            );
        }

        $data = sanitize_text_field(wp_unslash($_GET['data']));
        $sig  = sanitize_text_field(wp_unslash($_GET['sig']));

        // Vérifier la signature du payload
        $secret_key = defined('AUTH_KEY') ? AUTH_KEY : wp_salt('auth');
        $expected_sig = hash_hmac('sha256', $data, $secret_key);

        if (!hash_equals($expected_sig, $sig)) {
            $status = 'error';
            if (file_exists($template_path)) {
                include $template_path;
                exit;
            }

            wp_die(
                __('Le lien de vérification est invalide ou a expiré.', 'elementor-infomaniak-double-optin'),
                __('Lien invalide', 'elementor-infomaniak-double-optin'),
                ['response' => 403]
            );
        }

        // Décoder le payload
        $json = base64_decode(strtr($data, '-_', '+/'));
        $payload = json_decode($json, true);

        if (empty($payload) || !is_array($payload) || empty($payload['email'])) {
            $status = 'error';
            if (file_exists($template_path)) {
                include $template_path;
                exit;
            }

            wp_die(
                __('Le lien de vérification est invalide ou a expiré.', 'elementor-infomaniak-double-optin'),
                __('Lien invalide', 'elementor-infomaniak-double-optin'),
                ['response' => 403]
            );
        }

        $email      = sanitize_email($payload['email']);
        $expires_at = !empty($payload['expires']) ? intval($payload['expires']) : 0;
        $firstname  = !empty($payload['firstname']) ? sanitize_text_field($payload['firstname']) : '';
        $lastname   = !empty($payload['lastname']) ? sanitize_text_field($payload['lastname']) : '';

        if (!is_email($email)) {
            $status = 'error';
            if (file_exists($template_path)) {
                include $template_path;
                exit;
            }

            wp_die(
                __('L\'adresse email fournie est invalide.', 'elementor-infomaniak-double-optin'),
                __('Email invalide', 'elementor-infomaniak-double-optin'),
                ['response' => 400]
            );
        }

        // Vérifier l'expiration du lien (24h par défaut)
        if (empty($expires_at) || time() > $expires_at) {
            $status = 'expired';
            if (file_exists($template_path)) {
                include $template_path;
                exit;
            }

            wp_die(
                __('Le lien de vérification a expiré. Veuillez vous inscrire à nouveau pour recevoir un nouveau lien.', 'elementor-infomaniak-double-optin'),
                __('Lien expiré', 'elementor-infomaniak-double-optin'),
                ['response' => 410]
            );
        }

        // Le token est valide, on peut ajouter l'email à Infomaniak
        $settings = $this->get_default_settings();
        $fields   = [
            'email'     => $email,
            'firstname' => $firstname,
            'lastname'  => $lastname,
        ];

        // Récupérer les paramètres depuis les options si disponibles
        $saved_settings = get_option('infomaniak_doptin_settings', []);
        if (!empty($saved_settings)) {
            $settings = array_merge($settings, $saved_settings);
        }

        // Envoyer les données à Infomaniak
        $result = $this->send_to_infomaniak($settings, $fields);

        if (is_wp_error($result)) {
            // En cas d'erreur API, conserver un message détaillé via wp_die
            wp_die(
                __('Une erreur est survenue lors de l\'inscription à la newsletter: ', 'elementor-infomaniak-double-optin') . $result->get_error_message(),
                __('Erreur d\'inscription', 'elementor-infomaniak-double-optin'),
                ['response' => 500]
            );
        }

        // Succès : afficher la page de confirmation stylée
        $status = 'success';
        if (file_exists($template_path)) {
            include $template_path;
            exit;
        }

        // Fallback si le template n'existe pas
        wp_die(
            __('Votre inscription à la newsletter a été confirmée. Merci !', 'elementor-infomaniak-double-optin'),
            __('Inscription confirmée', 'elementor-infomaniak-double-optin'),
            ['response' => 200]
        );
    }
    
    /**
     * Envoie les données à l'API Infomaniak
     * 
     * @param array $settings Paramètres de configuration
     * @param array $fields Champs du formulaire
     * @return bool|WP_Error Succès ou erreur
     */
    public function send_to_infomaniak($settings = [], $fields = []) {
        try {
            // Si pas de paramètres, utiliser les valeurs par défaut
            if (empty($settings)) {
                $settings = $this->get_default_settings();
            }
            
            // Fusionner les paramètres par défaut avec ceux fournis
            $default_settings = $this->get_default_settings();
            error_log('Infomaniak Debug - Paramètres par défaut: ' . print_r($default_settings, true));
            
            $settings = array_merge($default_settings, $settings);
            
            // Récupérer explicitement les constantes si définies
            if (defined('INFOMANIAK_DOMAIN') && constant('INFOMANIAK_DOMAIN')) {
                $settings['infomaniak_domain'] = constant('INFOMANIAK_DOMAIN');
                error_log('Infomaniak Debug - Domaine récupéré depuis constante: ' . constant('INFOMANIAK_DOMAIN'));
            }
            
            if (defined('INFOMANIAK_API_TOKEN') && constant('INFOMANIAK_API_TOKEN')) {
                $settings['api_token'] = constant('INFOMANIAK_API_TOKEN');
                error_log('Infomaniak Debug - Token API récupéré depuis constante');
            }
            
            if (defined('INFOMANIAK_LIST_ID') && constant('INFOMANIAK_LIST_ID')) {
                $settings['list_id'] = constant('INFOMANIAK_LIST_ID');
                error_log('Infomaniak Debug - List ID récupéré depuis constante: ' . constant('INFOMANIAK_LIST_ID'));
            }
            
            error_log('Infomaniak Debug - Paramètres après fusion et récupération des constantes: ' . print_r($settings, true));
            
            // Vérifier les paramètres requis
            if (empty($settings['infomaniak_domain']) || empty($settings['api_token'])) {
                $error = new WP_Error('missing_parameters', __('Paramètres API manquants: domaine ou token', 'elementor-infomaniak-double-optin'));
                error_log('Infomaniak Debug - Erreur paramètres manquants: ' . $error->get_error_message());
                return $error;
            }
            
            // Construire l'URL de l'API - format simple comme dans curl
            $api_url = "https://api.infomaniak.com/1/newsletters/{$settings['infomaniak_domain']}/subscribers";
            
            // Récupérer l'email directement depuis les champs
            $email = '';
            if (is_array($fields) && isset($fields['email'])) {
                $email = $fields['email'];
            } else if (!empty($settings['infomaniak_email_field']) && isset($fields[$settings['infomaniak_email_field']])) {
                $email = $fields[$settings['infomaniak_email_field']];
            }
            
            if (empty($email)) {
                return new WP_Error('missing_email', __('Email non trouvé dans les champs', 'elementor-infomaniak-double-optin'));
            }
            
            // Debug des données reçues
            error_log('Infomaniak Debug - Début du process send_to_infomaniak');
            error_log('Infomaniak Debug - Fields reçus: ' . print_r($fields, true));
            
            // S'assurer que l'email est une chaîne de caractères
            if (is_array($email)) {
                error_log('Infomaniak Debug - Email is an array: ' . print_r($email, true));
                // Si c'est un tableau, essayer de récupérer une valeur utilisable
                if (isset($email['email']) && is_string($email['email'])) {
                    $email = $email['email'];
                    error_log('Infomaniak Debug - Email extrait via clé email: ' . $email);
                } else if (!empty($email) && is_string(reset($email))) {
                    $email = reset($email); // Premier élément du tableau
                    error_log('Infomaniak Debug - Email extrait via premier élément: ' . $email);
                } else {
                    error_log('Infomaniak Debug - Cannot extract valid email from array: ' . print_r($email, true));
                    return new WP_Error('invalid_email_data', __('Impossible d\'extraire un email valide des données', 'elementor-infomaniak-double-optin'));
                }
            }
            
            // Valider que l'email est au bon format
            if (!is_string($email) || !is_email($email)) {
                error_log('Infomaniak Debug - Invalid email format: ' . (is_string($email) ? $email : print_r($email, true)));
                return new WP_Error('invalid_email', __('Format d\'email invalide', 'elementor-infomaniak-double-optin'));
            }
            
            // Sanitize pour s'assurer qu'il n'y a pas d'espaces indésirables
            $email = sanitize_email($email);
            
            // Debug
            error_log('Infomaniak Debug - Email: ' . $email);
            error_log('Infomaniak Debug - API URL: ' . $api_url);
            
            // Préparer les données pour l'API - format minimal comme dans curl
            $body = [
                'email' => $email
            ];

            // Ajouter les métadonnées si disponibles (firstname, lastname)
            $metas = [];
            if (isset($fields['firstname']) && $fields['firstname'] !== '') {
                $metas['firstname'] = sanitize_text_field($fields['firstname']);
            }

            if (isset($fields['lastname']) && $fields['lastname'] !== '') {
                $metas['lastname'] = sanitize_text_field($fields['lastname']);
            }

            if (!empty($metas)) {
                $body['fields'] = $metas;
            }
            
            // Ajouter les groupes si configurés
            if (!empty($settings['infomaniak_groups'])) {
                $groups_raw = explode(',', $settings['infomaniak_groups']);
                $groups = [];
                foreach ($groups_raw as $group_value) {
                    $group_value = trim($group_value);
                    if ($group_value === '') {
                        continue;
                    }
                    // Convertir les valeurs numériques en entiers, laisser les autres en chaîne (nom de groupe)
                    if (ctype_digit($group_value)) {
                        $groups[] = (int) $group_value;
                    } else {
                        $groups[] = $group_value;
                    }
                }

                if (!empty($groups)) {
                    $body['groups'] = $groups;
                }
            }
            
            // Debug final du body
            error_log('Infomaniak Debug - Body: ' . json_encode($body));
            
            // Envoyer la requête à l'API Infomaniak
            $response = wp_remote_post($api_url, [
                'body' => json_encode($body),
                'headers' => [
                    'Authorization' => 'Bearer ' . $settings['api_token'],
                    'Content-Type'  => 'application/json'
                ],
                'timeout' => 15,
                'sslverify' => true
            ]);

            // Gérer la réponse
            if (is_wp_error($response)) {
                $error_message = $response->get_error_message();
                error_log('Erreur API Infomaniak : ' . $error_message);
                return $response;
            }

            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);
            
            // Logger les headers pour débogage
            $response_headers = wp_remote_retrieve_headers($response);
            error_log('Infomaniak Debug - Réponse HTTP Code: ' . $response_code);
            error_log('Infomaniak Debug - Réponse Headers: ' . print_r($response_headers, true));
            error_log('Infomaniak Debug - Réponse Body brut: ' . $response_body);
            
            $response_data = json_decode($response_body, true);
            error_log('Infomaniak Debug - Réponse décodée: ' . print_r($response_data, true));

            // Vérifier si la requête a réussi
            if ($response_code < 200 || $response_code >= 300) {
                // Extraire le message d'erreur avec plus de détails
                $error_message = 'Erreur inconnue';
                
                if (isset($response_data['message']) && is_string($response_data['message'])) {
                    $error_message = $response_data['message'];
                } else if (isset($response_data['error'])) {
                    if (is_string($response_data['error'])) {
                        $error_message = $response_data['error'];
                        // Si l'erreur contient des détails, les ajouter
                        if (isset($response_data['error_description']) && is_string($response_data['error_description'])) {
                            $error_message .= ': ' . $response_data['error_description'];
                        }
                    } else if (is_array($response_data['error'])) {
                        $error_message = 'Erreur de validation: ' . json_encode($response_data['error']);
                    }
                } else if (isset($response_data['errors'])) {
                    // Format commun pour les API REST avec validation
                    if (is_array($response_data['errors'])) {
                        // Si c'est un tableau d'erreurs, essayer d'extraire la première description
                        if (!empty($response_data['errors'][0]['description'])) {
                            $error_message = 'Erreur de validation: ' . $response_data['errors'][0]['description'];
                        } else {
                            $error_message = 'Erreurs de validation: ' . json_encode($response_data['errors']);
                        }
                    } else {
                        $error_message = 'Erreurs de validation: ' . json_encode($response_data['errors']);
                    }
                }
                
                error_log('Erreur API Infomaniak (' . $response_code . '): ' . $error_message);
                return new WP_Error('api_error', $error_message);
            }

            return true;
        } catch (\Exception $e) {
            return new WP_Error('infomaniak_api_exception', $e->getMessage());
        }
    }
    
    /**
     * Nettoie les inscriptions expirées
     */
    public function clean_expired_subscriptions() {
        // Plus de stockage en base : aucune action nécessaire ici.
    }
    
    /**
     * Génère un token de vérification pour un email donné
     * en incluant une date d'expiration (timestamp Unix)
     * 
     * @param string $email      L'adresse email à vérifier
     * @param int    $expires_at Timestamp Unix d'expiration
     * @return string Le token de vérification
     */
    public function generate_verification_token($email, $expires_at) {
        // Utiliser une clé secrète unique au site pour générer le token
        $secret_key = defined('AUTH_KEY') ? AUTH_KEY : wp_salt('auth');

        // Combiner l'email et la date d'expiration pour limiter la validité du token
        $data = $email . '|' . intval($expires_at);

        // Générer le token en utilisant HMAC pour sécuriser la génération
        return hash_hmac('sha256', $data, $secret_key);
    }
    
    /**
     * Enregistre les feuilles de style CSS du plugin
     */
    public function enqueue_styles() {
        // Vérifier si nous sommes sur la page de confirmation
        if (get_query_var('verify_newsletter')) {
            // Chemin vers le fichier CSS
            $css_file = plugin_dir_url(dirname(__FILE__)) . 'assets/css/confirmation-page.css';
            
            // Enregistrer et charger la feuille de style
            wp_enqueue_style(
                'infomaniak-doptin-confirmation', 
                $css_file,
                [], 
                filemtime(plugin_dir_path(dirname(__FILE__)) . 'assets/css/confirmation-page.css')
            );
        }
    }
    
    /**
     * Récupère les paramètres pour l'API Infomaniak
     * La clé API est prioritairement récupérée depuis wp-config.php
     * Le reste des paramètres est récupéré depuis les options
     * 
     * @return array Paramètres configurés
     */
    public function get_default_settings() {
        // Récupérer les paramètres de la base de données
        $saved_settings = get_option('infomaniak_doptin_settings', []);
        
        // Valeurs par défaut si non définies
        $default_settings = [
            'api_token' => '',
            'infomaniak_domain' => '',
            'list_id' => '',
            'sender_email' => '',
            'infomaniak_email_field' => 'email',
            'infomaniak_firstname_field' => '',
            'infomaniak_lastname_field' => '',
            'infomaniak_groups' => ''
        ];
        
        // Fusionner les paramètres sauvegardés avec les valeurs par défaut
        $settings = array_merge($default_settings, $saved_settings);
        
        // Remplacer la clé API par la constante si définie
        if (defined('INFOMANIAK_API_TOKEN')) {
            $settings['api_token'] = \INFOMANIAK_API_TOKEN;
        }
        
        return $settings;
    }
    
    /**
     * Action exécutée après la soumission d'un formulaire Elementor
     * 
     * @param \ElementorPro\Modules\Forms\Classes\Form_Record $record Les données du formulaire
     * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler Le gestionnaire AJAX
     */
    public function after_form_submit($record, $ajax_handler) {
        try {
            
            // Récupérer les paramètres du formulaire
            $form_settings = $record->get('form_settings');
            
            // Si l'action n'est pas activée pour ce formulaire, on ne fait rien
            if (empty($form_settings['submit_actions']) || !in_array('infomaniak_double_optin', $form_settings['submit_actions'])) {
                return;
            }
            
            // Récupérer les champs du formulaire
            $fields = $record->get('fields');
            // Trouver le champ email dans les champs disponibles
            $email = '';
            foreach ($fields as $field_id => $field) {
                if (!empty($field['type']) && $field['type'] === 'email') {
                    $email = sanitize_email($field['value']);
                    break;
                }
            }
            
            // Si aucun champ email n'est trouvé, essayer de trouver un champ avec 'email' dans son ID
            if (empty($email)) {
                foreach ($fields as $field_id => $field) {
                    if (strpos(strtolower($field_id), 'email') !== false) {
                        $email = sanitize_email($field['value']);
                        break;
                    }
                }
            }
            
            // Vérifier que l'email est valide
            if (!is_email($email)) {
                return;
            }

            // Récupérer les paramètres depuis les options si disponibles (mapping et contenu d'email)
            $saved_settings = get_option('infomaniak_doptin_settings', []);

            // Vérifier le champ validator si configuré (permet de conditionner l'inscription à une checkbox)
            if (!empty($saved_settings['infomaniak_validator_field'])) {
                $validator_field_id = $saved_settings['infomaniak_validator_field'];
                $validator_value = '';
                
                // Chercher la valeur du champ validator
                if (!empty($fields[$validator_field_id])) {
                    $value = (is_array($fields[$validator_field_id]) && isset($fields[$validator_field_id]['value']))
                        ? $fields[$validator_field_id]['value']
                        : $fields[$validator_field_id];
                    $validator_value = trim($value);
                }
                
                // Si le champ validator est vide, ne pas procéder à l'inscription
                if (empty($validator_value)) {
                    return;
                }
            }

            // Récupérer le prénom et le nom à partir du mappage global si disponible
            $firstname = '';
            $lastname  = '';

            if (!empty($saved_settings['infomaniak_firstname_field'])) {
                $fname_id = $saved_settings['infomaniak_firstname_field'];
                if (!empty($fields[$fname_id])) {
                    $value = (is_array($fields[$fname_id]) && isset($fields[$fname_id]['value']))
                        ? $fields[$fname_id]['value']
                        : $fields[$fname_id];
                    $firstname = sanitize_text_field($value);
                }
            }

            if (!empty($saved_settings['infomaniak_lastname_field'])) {
                $lname_id = $saved_settings['infomaniak_lastname_field'];
                if (!empty($fields[$lname_id])) {
                    $value = (is_array($fields[$lname_id]) && isset($fields[$lname_id]['value']))
                        ? $fields[$lname_id]['value']
                        : $fields[$lname_id];
                    $lastname = sanitize_text_field($value);
                }
            }

            // Définir la durée de validité du lien (24 heures)
            $expiration_hours = 24;
            $expires_at       = time() + (HOUR_IN_SECONDS * $expiration_hours);

            // Construire le payload stateless contenant les informations nécessaires
            $payload = [
                'email'     => $email,
                'firstname' => $firstname,
                'lastname'  => $lastname,
                'expires'   => $expires_at,
            ];

            // Signer le payload
            $secret_key = defined('AUTH_KEY') ? AUTH_KEY : wp_salt('auth');
            $json       = wp_json_encode($payload);
            $data       = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
            $sig        = hash_hmac('sha256', $data, $secret_key);

            // Générer l'URL de vérification
            $verification_url = add_query_arg([
                'data' => $data,
                'sig'  => $sig,
            ], home_url('/verify-newsletter/'));

            // Envoyer l'email de vérification
            $email_sent = $this->send_verification_email($email, $verification_url, $saved_settings);
            
            // Ajouter un message de succès
            $success_message = !empty($saved_settings['success_message']) 
                ? $saved_settings['success_message'] 
                : __('Merci pour votre inscription ! Un email de confirmation vous a été envoyé.', 'elementor-infomaniak-double-optin');
                
            $ajax_handler->add_success_message($success_message);
            
        } catch (\Exception $e) {
        }
    }
    
    /**
     * Envoie un email de vérification à l'utilisateur
     * 
     * @param string $email L'adresse email du destinataire
     * @param string $verification_url L'URL de vérification
     * @param array $settings Les paramètres du formulaire ou de configuration
     * @return bool Succès ou échec de l'envoi
     */
    private function send_verification_email($email, $verification_url, $settings = []) {
        try {
            
            // Déterminer le sujet de l'email
            $subject = '';
            
            // Essayer d'abord les paramètres du formulaire
            if (!empty($settings['infomaniak_double_optin_email_subject'])) {
                $subject = $settings['infomaniak_double_optin_email_subject'];
            } else {
                $global_settings = get_option('infomaniak_doptin_settings', []);
                if (!empty($global_settings['email_subject'])) {
                    $subject = $global_settings['email_subject'];
                } else {
                    $subject = __('Confirmez votre inscription à notre newsletter', 'elementor-infomaniak-double-optin');
                }
            }
            
            // Contenu de l'email
            $message = '';
            
            // Essayer d'abord les paramètres du formulaire
            if (!empty($settings['infomaniak_double_optin_email_content'])) {
                $message = $settings['infomaniak_double_optin_email_content'];
            } 
            // Sinon, essayer les paramètres globaux
            else {
                $global_settings = get_option('infomaniak_doptin_settings', []);
                if (!empty($global_settings['email_content'])) {
                    $message = $global_settings['email_content'];
                } else {
                    $message = __('<!DOCTYPE html>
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
    
    <!-- Utilisation d\'une URL complète et explicite pour éviter les problèmes avec Apple Mail -->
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
</html>', 'elementor-infomaniak-double-optin');
                }
            }
            
            // Remplacer les variables dans le message avec des URLs absolues et complètes
            // Assurer que l'URL est absolue et complète pour éviter les problèmes avec Apple Mail
            $absolute_url = esc_url($verification_url);
            
            
            // Utiliser des URLs absolues et explicites
            $site_name = get_bloginfo('name');
            
            // Remplacer toutes les variables possibles
            $message = str_replace(
                ['[verification_url]', '[confirmation_url]', '[site_name]'],
                [$absolute_url, $absolute_url, $site_name],
                $message
            );
            
            // En-têtes de l'email - Assurer que le format HTML est correctement défini
            $headers = [
                'Content-Type: text/html; charset=UTF-8'
            ];
            
            // Déterminer l'expéditeur
            $sender_name = '';
            $sender_email = '';
            
            // Essayer d'abord les paramètres du formulaire
            if (!empty($settings['infomaniak_double_optin_sender_name'])) {
                $sender_name = $settings['infomaniak_double_optin_sender_name'];
            } else {
                $global_settings = get_option('infomaniak_doptin_settings', []);
                if (!empty($global_settings['sender_name'])) {
                    $sender_name = $global_settings['sender_name'];
                } else {
                    $sender_name = get_bloginfo('name');
                }
            }
            
            if (!empty($settings['infomaniak_double_optin_sender_email'])) {
                $sender_email = $settings['infomaniak_double_optin_sender_email'];
            } else {
                $global_settings = get_option('infomaniak_doptin_settings', []);
                if (!empty($global_settings['sender_email'])) {
                    $sender_email = $global_settings['sender_email'];
                } else {
                    $sender_email = get_bloginfo('admin_email');
                }
            }
            
            if (!empty($sender_name) && !empty($sender_email)) {
                $headers[] = 'From: ' . $sender_name . ' <' . $sender_email . '>';
            }
            
            // Envoyer l'email
            $result = wp_mail($email, $subject, $message, $headers);
            
            return $result;
        } catch (\Exception $e) {
            return false;
        }
    }
}
