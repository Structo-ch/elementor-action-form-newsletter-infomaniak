<?php
namespace InfomaniakDoubleOptin;

if (!defined('ABSPATH')) exit;

/**
 * Classe de gestion des paramètres d'administration
 */
class Admin_Settings {
    /**
     * Instance unique de la classe
     */
    private static $_instance = null;
    
    /**
     * Retourne l'instance unique de la classe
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
        // Ajouter le menu d'administration
        add_action('admin_menu', [$this, 'add_admin_menu']);
        
        // Enregistrer les paramètres
        add_action('admin_init', [$this, 'register_settings']);
    }
    
    /**
     * Ajoute le menu d'administration
     */
    public function add_admin_menu() {
        add_options_page(
            __('Infomaniak Double Opt-in', 'elementor-infomaniak-double-optin'),
            __('Infomaniak Double Opt-in', 'elementor-infomaniak-double-optin'),
            'manage_options',
            'infomaniak-double-optin',
            [$this, 'render_settings_page']
        );
    }
    
    /**
     * Enregistre les paramètres
     */
    public function register_settings() {
        register_setting(
            'infomaniak_doptin_settings',
            'infomaniak_doptin_settings',
            [$this, 'sanitize_settings']
        );
        
        // Section API
        add_settings_section(
            'infomaniak_doptin_api_section',
            __('Paramètres API Infomaniak', 'elementor-infomaniak-double-optin'),
            [$this, 'render_api_section'],
            'infomaniak-double-optin'
        );
        
        // Champ API Token
        add_settings_field(
            'api_token',
            __('Token API', 'elementor-infomaniak-double-optin'),
            [$this, 'render_api_token_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_api_section'
        );
        
        // Champ Domain ID
        add_settings_field(
            'infomaniak_domain',
            __('ID du Domaine', 'elementor-infomaniak-double-optin'),
            [$this, 'render_domain_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_api_section'
        );
        
        // Champ Groupes
        add_settings_field(
            'infomaniak_groups',
            __('Groupes', 'elementor-infomaniak-double-optin'),
            [$this, 'render_groups_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_api_section'
        );
        
        // Champ ID Liste
        add_settings_field(
            'list_id',
            __('ID de liste', 'elementor-infomaniak-double-optin'),
            [$this, 'render_list_id_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_api_section'
        );
        
        // Champs de mappage
        add_settings_field(
            'field_mapping',
            __('Mappage des champs', 'elementor-infomaniak-double-optin'),
            [$this, 'render_field_mapping_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_api_section'
        );
        
        // Section Email
        add_settings_section(
            'infomaniak_doptin_email_section',
            __('Paramètres Email', 'elementor-infomaniak-double-optin'),
            [$this, 'render_email_section'],
            'infomaniak-double-optin'
        );
        
        // Champ Nom de l'expéditeur
        add_settings_field(
            'sender_name',
            __('Nom de l\'expéditeur', 'elementor-infomaniak-double-optin'),
            [$this, 'render_sender_name_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_email_section'
        );
        
        // Champ Email de l'expéditeur
        add_settings_field(
            'sender_email',
            __('Email de l\'expéditeur', 'elementor-infomaniak-double-optin'),
            [$this, 'render_sender_email_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_email_section'
        );
        
        // Champ Sujet de l'email
        add_settings_field(
            'email_subject',
            __('Sujet de l\'email', 'elementor-infomaniak-double-optin'),
            [$this, 'render_email_subject_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_email_section'
        );
        
        // Champ Contenu de l'email
        add_settings_field(
            'email_content',
            __('Contenu de l\'email', 'elementor-infomaniak-double-optin'),
            [$this, 'render_email_content_field'],
            'infomaniak-double-optin',
            'infomaniak_doptin_email_section'
        );
    }
    
    /**
     * Nettoie les paramètres avant enregistrement
     */
    public function sanitize_settings($input) {
        $sanitized = [];
        
        if (isset($input['api_token'])) {
            $sanitized['api_token'] = sanitize_text_field($input['api_token']);
        }
        
        if (isset($input['infomaniak_domain'])) {
            $sanitized['infomaniak_domain'] = sanitize_text_field($input['infomaniak_domain']);
        }
        
        if (isset($input['infomaniak_groups'])) {
            $sanitized['infomaniak_groups'] = sanitize_text_field($input['infomaniak_groups']);
        }
        
        if (isset($input['list_id'])) {
            $sanitized['list_id'] = sanitize_text_field($input['list_id']);
        }
        
        if (isset($input['infomaniak_email_field'])) {
            $sanitized['infomaniak_email_field'] = sanitize_text_field($input['infomaniak_email_field']);
        }
        
        if (isset($input['infomaniak_firstname_field'])) {
            $sanitized['infomaniak_firstname_field'] = sanitize_text_field($input['infomaniak_firstname_field']);
        }
        
        if (isset($input['infomaniak_lastname_field'])) {
            $sanitized['infomaniak_lastname_field'] = sanitize_text_field($input['infomaniak_lastname_field']);
        }
        
        if (isset($input['infomaniak_validator_field'])) {
            $sanitized['infomaniak_validator_field'] = sanitize_text_field($input['infomaniak_validator_field']);
        }
        
        if (isset($input['sender_name'])) {
            $sanitized['sender_name'] = sanitize_text_field($input['sender_name']);
        }
        
        if (isset($input['sender_email'])) {
            $sanitized['sender_email'] = sanitize_email($input['sender_email']);
        }
        
        if (isset($input['email_subject'])) {
            $sanitized['email_subject'] = sanitize_text_field($input['email_subject']);
        }
        
        if (isset($input['email_content'])) {
            // Autoriser explicitement la balise <style> en plus des balises HTML standard
            $allowed_tags = wp_kses_allowed_html('post');
            $allowed_tags['style'] = [
                'type'  => true,
                'media' => true,
            ];
            $sanitized['email_content'] = wp_kses($input['email_content'], $allowed_tags);
        }
        
        return $sanitized;
    }
    
    /**
     * Affiche la page de paramètres
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('Paramètres Infomaniak Double Opt-in', 'elementor-infomaniak-double-optin'); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('infomaniak_doptin_settings');
                do_settings_sections('infomaniak-double-optin');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Affiche la description de la section API
     */
    public function render_api_section() {
        echo '<p>' . esc_html__('Configurez les paramètres de l\'API Infomaniak pour la vérification des inscriptions.', 'elementor-infomaniak-double-optin') . '</p>';
    }
    
    /**
     * Affiche le champ API Token
     */
    public function render_api_token_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $value = isset($options['api_token']) ? $options['api_token'] : '';
        
        echo '<input type="password" id="api_token" name="infomaniak_doptin_settings[api_token]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__('Votre token API Infomaniak. Vous pouvez le générer dans votre espace client Infomaniak.', 'elementor-infomaniak-double-optin') . '</p>';
    }
    
    /**
     * Affiche le champ Domain ID
     */
    public function render_domain_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $value = isset($options['infomaniak_domain']) ? $options['infomaniak_domain'] : '';
        
        echo '<input type="text" id="infomaniak_domain" name="infomaniak_doptin_settings[infomaniak_domain]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__('L\'ID du domaine Infomaniak pour la newsletter.', 'elementor-infomaniak-double-optin') . '</p>';
    }
    
    /**
     * Affiche le champ Groupes
     */
    public function render_groups_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $value = isset($options['infomaniak_groups']) ? $options['infomaniak_groups'] : '';
        
        echo '<input type="text" id="infomaniak_groups" name="infomaniak_doptin_settings[infomaniak_groups]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__('IDs des groupes séparés par des virgules (ex: 123,456).', 'elementor-infomaniak-double-optin') . '</p>';
    }
    
    /**
     * Affiche la description de la section Email
     */
    public function render_email_section() {
        echo '<p>' . esc_html__('Configurez l\'email de vérification envoyé aux utilisateurs.', 'elementor-infomaniak-double-optin') . '</p>';
    }
    
    /**
     * Affiche le champ Nom de l'expéditeur
     */
    public function render_sender_name_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $value = isset($options['sender_name']) ? $options['sender_name'] : get_bloginfo('name');
        
        echo '<input type="text" id="sender_name" name="infomaniak_doptin_settings[sender_name]" value="' . esc_attr($value) . '" class="regular-text" />';
    }
    
    /**
     * Affiche le champ Email de l'expéditeur
     */
    public function render_sender_email_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $value = isset($options['sender_email']) ? $options['sender_email'] : get_bloginfo('admin_email');
        
        echo '<input type="email" id="sender_email" name="infomaniak_doptin_settings[sender_email]" value="' . esc_attr($value) . '" class="regular-text" />';
    }
    
    /**
     * Affiche le champ ID Liste
     */
    public function render_list_id_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $value = isset($options['list_id']) ? $options['list_id'] : '';
        
        echo '<input type="text" id="list_id" name="infomaniak_doptin_settings[list_id]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__('ID de la liste Infomaniak où inscrire les abonnés.', 'elementor-infomaniak-double-optin') . '</p>';
    }
    
    /**
     * Affiche les champs de mappage des données
     */
    public function render_field_mapping_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $email_field = isset($options['infomaniak_email_field']) ? $options['infomaniak_email_field'] : 'email';
        $firstname_field = isset($options['infomaniak_firstname_field']) ? $options['infomaniak_firstname_field'] : '';
        $lastname_field = isset($options['infomaniak_lastname_field']) ? $options['infomaniak_lastname_field'] : '';
        
        echo '<div class="infomaniak-mapping-fields">';
        
        // Champ Email
        echo '<div class="mapping-field">';
        echo '<label for="infomaniak_email_field">' . esc_html__('Champ Email:', 'elementor-infomaniak-double-optin') . '</label>';
        echo '<input type="text" id="infomaniak_email_field" name="infomaniak_doptin_settings[infomaniak_email_field]" value="' . esc_attr($email_field) . '" class="regular-text" />';
        echo '</div>';
        
        // Champ Prénom
        echo '<div class="mapping-field">';
        echo '<label for="infomaniak_firstname_field">' . esc_html__('Champ Prénom:', 'elementor-infomaniak-double-optin') . '</label>';
        echo '<input type="text" id="infomaniak_firstname_field" name="infomaniak_doptin_settings[infomaniak_firstname_field]" value="' . esc_attr($firstname_field) . '" class="regular-text" />';
        echo '</div>';
        
        // Champ Nom
        echo '<div class="mapping-field">';
        echo '<label for="infomaniak_lastname_field">' . esc_html__('Champ Nom:', 'elementor-infomaniak-double-optin') . '</label>';
        echo '<input type="text" id="infomaniak_lastname_field" name="infomaniak_doptin_settings[infomaniak_lastname_field]" value="' . esc_attr($lastname_field) . '" class="regular-text" />';
        echo '</div>';
        
        // Champ Validator (optionnel - pour conditionner l'inscription)
        $validator_field = isset($options['infomaniak_validator_field']) ? $options['infomaniak_validator_field'] : '';
        echo '<div class="mapping-field" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">';
        echo '<label for="infomaniak_validator_field">' . esc_html__('Champ Validator:', 'elementor-infomaniak-double-optin') . '</label>';
        echo '<input type="text" id="infomaniak_validator_field" name="infomaniak_doptin_settings[infomaniak_validator_field]" value="' . esc_attr($validator_field) . '" class="regular-text" />';
        echo '<p class="description" style="margin-left: 120px;">' . esc_html__('Optionnel: ID du champ (checkbox) qui doit être coché pour activer l\'inscription. Si vide, l\'inscription se fait toujours.', 'elementor-infomaniak-double-optin') . '</p>';
        echo '</div>';
        
        echo '</div>';
        
        echo '<p class="description">' . esc_html__('Spécifiez les noms des champs de votre formulaire Elementor qui correspondent aux champs Infomaniak.', 'elementor-infomaniak-double-optin') . '</p>';
        
        // Ajouter un style pour l'affichage
        echo '<style>
            .infomaniak-mapping-fields .mapping-field { margin-bottom: 10px; }
            .infomaniak-mapping-fields label { display: inline-block; width: 120px; }
        </style>';
    }
    
    /**
     * Affiche le champ Sujet de l'email
     */
    public function render_email_subject_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        $value = isset($options['email_subject']) ? $options['email_subject'] : __('Confirmez votre inscription à notre newsletter', 'elementor-infomaniak-double-optin');
        
        echo '<input type="text" id="email_subject" name="infomaniak_doptin_settings[email_subject]" value="' . esc_attr($value) . '" class="regular-text" />';
    }
    
    /**
     * Affiche le champ Contenu de l'email
     */
    public function render_email_content_field() {
        $options = get_option('infomaniak_doptin_settings', []);
        
        $default_content = __('<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Confirmation d\'inscription</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .button { display: inline-block; background-color: #4CAF50; color: white; text-decoration: none; padding: 10px 20px; border-radius: 5px; margin: 20px 0; }
        .footer { margin-top: 30px; font-size: 12px; color: #777; border-top: 1px solid #eee; padding-top: 20px; }
    </style>
</head>
<body>
    <h2>Confirmation de votre inscription</h2>
    <p>Bonjour,</p>
    <p>Merci de vous être inscrit à notre newsletter. Pour finaliser votre inscription, veuillez cliquer sur le bouton ci-dessous :</p>
    
    <a href="[verification_url]" class="button">Confirmer mon inscription</a>
    
    <p>Si le bouton ne fonctionne pas, vous pouvez copier et coller le lien suivant dans votre navigateur :</p>
    <p><small>[verification_url]</small></p>
    
    <p>Ce lien est valide pendant 24 heures. Si vous n\'avez pas demandé cette inscription, vous pouvez ignorer cet email.</p>
    
    <div class="footer">
        <p>Cordialement,<br>L\'équipe [site_name]</p>
    </div>
</body>
</html>', 'elementor-infomaniak-double-optin');
        
        $value = isset($options['email_content']) ? $options['email_content'] : $default_content;
        
        // Utiliser un éditeur de code pour le HTML plutôt qu'un éditeur visuel
        echo '<div class="email-template-editor">';
        echo '<textarea name="infomaniak_doptin_settings[email_content]" id="email_content" class="large-text code" rows="20" style="font-family: monospace;">' . esc_textarea($value) . '</textarea>';
        echo '</div>';
        
        echo '<div class="email-template-preview" style="margin-top: 15px;">';
        echo '<h3>' . esc_html__('Aperçu du modèle', 'elementor-infomaniak-double-optin') . '</h3>';
        echo '<p>' . esc_html__('Pour voir un aperçu de votre modèle d\'email, enregistrez les modifications puis testez l\'envoi d\'un formulaire.', 'elementor-infomaniak-double-optin') . '</p>';
        echo '</div>';
        
        echo '<p class="description">' . esc_html__('Vous pouvez utiliser les variables suivantes dans votre modèle :', 'elementor-infomaniak-double-optin') . '</p>';
        echo '<ul class="email-variables">';
        echo '<li><code>[verification_url]</code> - ' . esc_html__('L\'URL de vérification complète', 'elementor-infomaniak-double-optin') . '</li>';
        echo '<li><code>[site_name]</code> - ' . esc_html__('Le nom de votre site', 'elementor-infomaniak-double-optin') . '</li>';
        echo '</ul>';
    }
}
