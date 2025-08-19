<?php
/**
 * Plugin Name: Étudiant Folders                
 * Description: Gestion de dossiers et fichiers pour chaque abonné (subscriber).
 * Version: 1.0                                 
 * Author: Alioune GUEYE                        
 */

// Bloque l'accès direct au fichier (empêche l'appel via URL sans passer par WP)
if ( ! defined( 'ABSPATH' ) ) exit;

// ✅ Définit une constante contenant le chemin ABSOLU vers le dossier du plugin
// Exemple : /var/www/html/wp-content/plugins/etudiant-folders/
define( 'EF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

// Si le plugin utilise Composer et un autoloader, on le charge
if ( file_exists( EF_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
    require_once EF_PLUGIN_DIR . 'vendor/autoload.php'; 
}

// On inclut les fichiers PHP principaux du plugin
require_once EF_PLUGIN_DIR . 'includes/class-etudiant-folders-cpt.php';   // Déclare le Custom Post Type "etudiant_folder"
require_once EF_PLUGIN_DIR . 'includes/class-etudiant-folders-admin.php'; // Gère l’interface d’administration des dossiers/fichiers
require_once EF_PLUGIN_DIR . 'includes/class-etudiant-folders-front.php'; // Gère l’affichage côté frontend pour les abonnés
require_once EF_PLUGIN_DIR . 'includes/helpers.php';                      // Fonctions utilitaires réutilisables

// Ajoute les capacités nécessaires aux rôles "professeur" et "administrator"
add_action('init', function() {
    // Tableau des rôles à mettre à jour
    $roles_to_update = ['administrator', 'professeur'];

    // On boucle sur chaque rôle ciblé
    foreach ($roles_to_update as $role_slug) {
        $role = get_role($role_slug); // Récupère l’objet rôle
        if ($role) {
            // Capacités générales
            $role->add_cap('upload_files');             // Autorise l'upload de fichiers
            $role->add_cap('read');                     // Autorise la lecture dans WP
            $role->add_cap('ef_manage_folders');        // Capacité personnalisée de gestion des dossiers

            // ✅ Capacités spécifiques au CPT "etudiant_folder"
            $role->add_cap('read_etudiant_folder');             // Lire un dossier
            $role->add_cap('edit_etudiant_folder');             // Modifier un dossier
            $role->add_cap('edit_etudiant_folders');            // Modifier plusieurs dossiers
            $role->add_cap('edit_published_etudiant_folders');  // Modifier les dossiers publiés
            $role->add_cap('publish_etudiant_folders');         // Publier un dossier
            $role->add_cap('delete_etudiant_folder');           // Supprimer un dossier
            $role->add_cap('delete_published_etudiant_folders');// Supprimer un dossier publié

            // 🔹 Si administrateur → droits complets sur TOUS les dossiers (même ceux des autres)
            if ($role_slug === 'administrator') {
                $role->add_cap('edit_others_etudiant_folders');   // Modifier les dossiers d’autres utilisateurs
                $role->add_cap('delete_others_etudiant_folders'); // Supprimer les dossiers d’autres utilisateurs
            }
        }
    }
});

// Initialise les composants du plugin une fois que WordPress a tout chargé
add_action( 'plugins_loaded', function() {
    new Etudiant_Folders_Admin();  // Crée l’interface d’administration
    new Etudiant_Folders_Front();  // Active le shortcode et l’affichage frontend
});
