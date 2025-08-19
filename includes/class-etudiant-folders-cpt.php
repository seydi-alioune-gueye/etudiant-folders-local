<?php
// Sécurité : empêche l'accès direct au fichier via l'URL
if ( ! defined( 'ABSPATH' ) ) exit;

// Déclaration de la classe qui enregistre le Custom Post Type (CPT)
class Etudiant_Folders_CPT {

    // Méthode statique appelée pour enregistrer le CPT
    public static function register() {

        // Enregistrement d'un nouveau post type appelé "etudiant_folder"
        register_post_type( 'etudiant_folder', array(

            // Définition des libellés affichés dans l'interface admin
            'labels' => array(
                'name'               => 'Dossiers',                      // Nom pluriel affiché
                'singular_name'      => 'Dossier',                       // Nom singulier
                'add_new'            => 'Ajouter un dossier',            // Bouton "Ajouter" dans l’admin
                'add_new_item'       => 'Ajouter un nouveau dossier',    // Titre sur la page d’ajout
                'edit_item'          => 'Modifier le dossier',           // Titre sur la page d’édition
                'new_item'           => 'Nouveau dossier',               // Texte pour un nouveau dossier
                'view_item'          => 'Voir le dossier',               // Bouton pour voir
                'search_items'       => 'Rechercher des dossiers',       // Champ de recherche
                'not_found'          => 'Aucun dossier trouvé',          // Message si vide
                'not_found_in_trash' => 'Aucun dossier dans la corbeille',// Message si corbeille vide
                'all_items'          => 'Tous les dossiers',             // Menu "Tous"
                'menu_name'          => 'Dossiers Étudiants',            // Nom affiché dans le menu admin
                'name_admin_bar'     => 'Dossier',                       // Nom dans la barre admin
            ),

            // Options du CPT
            'public'          => false,                 // Non visible sur le front-end
            'show_ui'         => true,                  // Visible dans l'interface admin
            'menu_icon'       => 'dashicons-portfolio', // Icône du menu
            'menu_position'   => 9,                     // Position dans le menu admin
            'supports'        => array( 'title' ),      // Champs pris en charge (ici uniquement le titre)

            // ✅ Capacités personnalisées (pour gérer les droits)
            'capability_type' => array( 'etudiant_folder', 'etudiant_folders' ), // Singulier / pluriel
            'map_meta_cap'    => true, // Active le mapping automatique des capacités
        ));
    }
}

// Ajoute une action sur le hook 'init' pour enregistrer le CPT au démarrage de WordPress
add_action( 'init', array( 'Etudiant_Folders_CPT', 'register' ) );
