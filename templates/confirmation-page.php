<?php
/**
 * Template pour la page de confirmation d'inscription
 * 
 * Ce template est utilisé pour afficher une page de confirmation
 * lorsqu'un utilisateur clique sur le lien dans son email.
 */

if (!defined('ABSPATH')) exit; // Empêcher l'accès direct

// Déterminer la langue de l'utilisateur
// Vérifier la présence de Polylang ou WPML
$current_lang = get_locale(); // Par défaut, on utilise la locale WordPress

// Détection de Polylang - utiliser une variable fonction pour éviter les problèmes de namespace
if (function_exists('pll_current_language')) {
    $pll_func = 'pll_current_language';
    $current_lang = $pll_func();
} 
// Détection de WPML
elseif (defined('ICL_LANGUAGE_CODE')) {
    $current_lang = constant('ICL_LANGUAGE_CODE');
}

// $is_german = strpos($current_lang, 'de') === 0;
// $is_french = strpos($current_lang, 'fr') === 0;

// Messages selon la langue
// if ($is_german) {
//     // Allemand
//     $success_title = 'Anmeldung bestätigt';
//     $success_message = 'Vielen Dank! Ihre Anmeldung zum Newsletter wurde erfolgreich bestätigt.';
//     $error_title = 'Ungültiger Link';
//     $error_message = 'Der Bestätigungslink ist ungültig oder wurde bereits verwendet.';
//     $expired_title = 'Abgelaufener Link';
//     $expired_message = 'Der Bestätigungslink ist abgelaufen. Bitte melden Sie sich erneut an.';
//     $return_home = 'Zurück zur Startseite';
// } elseif ($is_french) {
//     // Français
//     $success_title = 'Inscription confirmée';
//     $success_message = 'Merci ! Votre inscription à notre newsletter a été confirmée avec succès.';
//     $error_title = 'Lien invalide';
//     $error_message = 'Le lien de confirmation est invalide ou a déjà été utilisé.';
//     $expired_title = 'Lien expiré';
//     $expired_message = 'Le lien de confirmation a expiré. Veuillez vous inscrire à nouveau.';
//     $return_home = 'Retourner à l\'accueil';
// } else {
    // English (fallback)
    $success_title = 'Subscription Confirmed';
    $success_message = 'Thank you! Your newsletter subscription has been successfully confirmed.';
    $error_title = 'Invalid Link';
    $error_message = 'The confirmation link is invalid or has already been used.';
    $expired_title = 'Expired Link';
    $expired_message = 'The confirmation link has expired. Please subscribe again.';
    $return_home = 'Return to Homepage';
// }

// Variables par défaut pour les messages
// Utiliser les valeurs status/title/message transmises par le controleur s'ils sont définis
if (!isset($status)) {
    // Par défaut, on considère que c'est un succès
    $status = 'success';
}

// Définir le titre et le message en fonction du statut si pas explicitement définis
if (!isset($title) || !isset($message)) {
    if ($status === 'error') {
        if (!isset($title)) {
            $title = $error_title;
        }
        if (!isset($message)) {
            $message = $error_message;
        }
    } elseif ($status === 'expired') {
        if (!isset($title)) {
            $title = $expired_title;
        }
        if (!isset($message)) {
            $message = $expired_message;
        }
    } else {
        if (!isset($title)) {
            $title = $success_title;
        }
        if (!isset($message)) {
            $message = $success_message;
        }
    }
}

// Générer la page directement sans utiliser get_header()/get_footer()
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($title); ?></title>
    <?php wp_head(); ?>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            background-color: #f7f7f7;
            margin: 0;
            padding: 0;
        }
        .infomaniak-confirmation-page {
            padding: 80px 20px;
            text-align: center;
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .infomaniak-container {
            max-width: 800px;
            margin: 0 auto;
            width: 100%;
        }
        .confirmation-box {
            background-color: #fff;
            border-radius: 8px;
            padding: 40px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        .confirmation-box h1 {
            margin-bottom: 30px;
            font-size: 32px;
            font-weight: 600;
            color: #333;
        }
        .confirmation-box .message {
            font-size: 18px;
            color: #555;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .confirmation-box.success {
            border-top: 5px solid #4CAF50;
        }
        .confirmation-box.error {
            border-top: 5px solid #F44336;
        }
        .confirmation-box.expired {
            border-top: 5px solid #FF9800;
        }
        .icon svg {
            margin: 20px 0;
            width: 80px;
            height: 80px;
        }
        .success-icon svg {
            color: #4CAF50;
        }
        .error-icon svg {
            color: #F44336;
        }
        .expired-icon svg {
            color: #FF9800;
        }
        .back-link {
            margin-top: 30px;
        }
        .back-link a {
            display: inline-block;
            color: #fff;
            background-color: #2196F3;
            text-decoration: none;
            font-weight: 500;
            padding: 12px 24px;
            border-radius: 4px;
            transition: background-color 0.3s ease;
        }
        .back-link a:hover {
            background-color: #0b7dda;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .confirmation-box {
            animation: fadeIn 0.5s ease-out forwards;
        }
        @media (max-width: 768px) {
            .infomaniak-confirmation-page {
                padding: 40px 15px;
            }
            .confirmation-box {
                padding: 30px 20px;
            }
            .confirmation-box h1 {
                font-size: 24px;
            }
            .confirmation-box .message {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>

<div class="infomaniak-confirmation-page">
    <div class="infomaniak-container">
        <div class="confirmation-box <?php echo esc_attr($status); ?>">
            <h1><?php echo esc_html($title); ?></h1>
            <div class="message">
                <p><?php echo esc_html($message); ?></p>
                
                <?php if ($status === 'success'): ?>
                    <div class="icon success-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                <?php elseif ($status === 'expired'): ?>
                    <div class="icon expired-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="6" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                <?php else: ?>
                    <div class="icon error-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                    </div>
                <?php endif; ?>
                
                <div class="back-link">
                    <a href="<?php echo esc_url(home_url()); ?>"><?php echo esc_html($return_home); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php wp_footer(); ?>
</body>
</html>
