# Elementor Infomaniak Double Opt-in

Ce plugin ajoute une fonctionnalité de double opt-in pour les inscriptions à la newsletter Infomaniak via les formulaires Elementor.

## Description

Le plugin "Elementor Infomaniak Double Opt-in" permet d'ajouter une étape de confirmation par email lors de l'inscription à une newsletter Infomaniak via les formulaires Elementor. Cette méthode, appelée double opt-in, garantit que l'adresse email appartient bien à la personne qui s'inscrit, ce qui améliore la qualité de votre liste d'abonnés et respecte les bonnes pratiques en matière de RGPD.

## Fonctionnalités

- Ajoute une action de formulaire Elementor dédiée à la double opt-in pour Infomaniak
- Stocke temporairement les inscriptions en attente de confirmation
- Génère un lien de confirmation unique avec une durée de validité paramétrable
- Personnalisation complète de l'email de confirmation avec éditeur WYSIWYG
- Personnalisation de l'expéditeur des emails (nom et adresse email)
- Support des champs personnalisés pour Infomaniak via un système de mapping
- Nettoyage automatique des inscriptions expirées
- Compatible avec les tags dynamiques d'Elementor

## Prérequis

- WordPress 5.0 ou supérieur
- Elementor Pro
- Plugin "Elementor Action Form Newsletter Infomaniak" (optionnel mais recommandé)

## Installation

1. Téléchargez le plugin et décompressez-le
2. Uploadez le dossier `elementor-infomaniak-double-optin` dans le répertoire `/wp-content/plugins/` de votre site WordPress
3. Activez le plugin via le menu 'Extensions' dans WordPress

## Utilisation

1. Créez un formulaire Elementor avec au moins un champ email
2. Dans les actions après soumission, ajoutez l'action "Newsletter Infomaniak (Double Opt-in)"
3. Configurez les paramètres Infomaniak (ID du domaine, token API, etc.)
4. Personnalisez les options de double opt-in selon vos besoins
5. Publiez votre formulaire

### Configuration

Dans les paramètres de l'action de formulaire, vous pouvez configurer :

#### Configuration API
- **ID du Domaine** : L'identifiant de votre domaine Infomaniak
- **Token API** : Votre token d'API Infomaniak (supporte les tags dynamiques)

#### Mapping des champs
- **Champ Email** : L'ID du champ email de votre formulaire
- **Champ Prénom** et **Champ Nom** : Les ID des champs correspondants (optionnels)

#### Champs personnalisés
- Possibilité d'ajouter des mappings entre les champs de votre formulaire et des champs personnalisés dans Infomaniak

#### Groupes
- **Groupes** : Les groupes auxquels ajouter l'abonné (séparés par une virgule, supporte les tags dynamiques)

#### Configuration du token
- **Expiration du lien** : Durée de validité du lien de confirmation (en heures)

#### Configuration de l'email
- **Nom de l'expéditeur** : Le nom qui apparaîtra comme expéditeur de l'email (par défaut : nom du site)
- **Email de l'expéditeur** : L'adresse email de l'expéditeur (par défaut : email admin du site)
- **Sujet de l'email** : Le sujet de l'email de confirmation (supporte les tags dynamiques)
- **Message de l'email** : Le contenu de l'email avec éditeur WYSIWYG (utilisez `[confirmation_url]` pour insérer le lien de confirmation)

#### Messages
- **Message de succès** : Message affiché après soumission du formulaire

## Sécurité

Le plugin utilise des tokens uniques et sécurisés pour les liens de confirmation, et les données sont stockées de manière sécurisée dans la base de données WordPress.

## Support

Pour toute question ou assistance, veuillez contacter le support.

## Licence

Ce plugin est distribué sous licence GPL v2 ou ultérieure.
