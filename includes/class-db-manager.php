<?php
namespace InfomaniakDoubleOptin;

if (!defined('ABSPATH')) exit;

/**
 * Gestionnaire de base de données pour le plugin Double Opt-in
 */
class DB_Manager {
    /**
     * Nom de la table pour stocker les inscriptions en attente
     */
    private $pending_table;
    
    /**
     * Constructeur
     */
    public function __construct() {
        global $wpdb;
        $this->pending_table = $wpdb->prefix . 'infomaniak_pending_subscriptions';
    }
    
    /**
     * Crée les tables nécessaires pour le plugin
     */
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $this->pending_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            email varchar(100) NOT NULL,
            token varchar(64) NOT NULL,
            data longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            expires_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY token (token)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Stocke une inscription en attente dans la base de données
     * 
     * @param string $email Adresse email de l'utilisateur
     * @param string $token Token unique de validation
     * @param array $data Données à stocker (settings et fields)
     * @param int $expiration_hours Nombre d'heures avant expiration
     * @return bool Succès ou échec de l'opération
     */
    public function store_pending_subscription($email, $token, $data, $expiration_hours = 48) {
        global $wpdb;
        
        // Définir la date d'expiration
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiration_hours} hours"));
        
        // Vérifier si la table existe
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$this->pending_table'");
        if (!$table_exists) {
            error_log("Infomaniak Double Opt-in : La table $this->pending_table n'existe pas");
            // Tenter de créer la table
            $this->create_tables();
        }
        
        // Essayer d'insérer
        $result = $wpdb->insert(
            $this->pending_table,
            [
                'email' => $email,
                'token' => $token,
                'data' => json_encode($data),
                'expires_at' => $expires_at
            ]
        );
        
        // Log le résultat
        if ($result === false) {
            error_log("Infomaniak Double Opt-in : Erreur lors de l'insertion dans la base de données");
            error_log("Infomaniak Double Opt-in : Erreur SQL : " . $wpdb->last_error);
        }
        
        return $result;
    }
    
    /**
     * Récupère une inscription en attente par son token
     * 
     * @param string $token Token unique de validation
     * @return object|null Données de l'inscription ou null si non trouvée
     */
    public function get_pending_subscription($token) {
        global $wpdb;
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $this->pending_table WHERE token = %s",
                $token
            )
        );
    }
    
    /**
     * Supprime une inscription en attente
     * 
     * @param string $token Token unique de validation
     * @return bool Succès ou échec de l'opération
     */
    public function delete_pending_subscription($token) {
        global $wpdb;
        
        return $wpdb->delete(
            $this->pending_table,
            ['token' => $token]
        );
    }
    
    /**
     * Nettoie les inscriptions expirées
     * 
     * @return int Nombre d'inscriptions supprimées
     */
    public function clean_expired_subscriptions() {
        global $wpdb;
        
        return $wpdb->query(
            "DELETE FROM $this->pending_table WHERE expires_at < NOW()"
        );
    }
}
