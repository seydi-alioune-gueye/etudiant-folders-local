<?php
// Sécurité : empêche l'accès direct au fichier via l'URL
if ( ! defined( 'ABSPATH' ) ) exit;

// Classe qui gère l’affichage frontend des dossiers pour l’utilisateur connecté
class Etudiant_Folders_Front {

    // Constructeur : enregistre les shortcodes et les styles nécessaires
    public function __construct() {
        // Shortcode pour l'étudiant : [etudiant_folders]
        add_shortcode( 'etudiant_folders', array( $this, 'render' ) );

        // Ajoute les fichiers CSS sur le frontend
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // Shortcode pour le professeur : [dossiers_professeur]
        add_shortcode( 'dossiers_professeur', array( $this, 'render_professeur_folders' ) );
    }

    // Charge la feuille de style du plugin
    public function enqueue_assets() {
        wp_enqueue_style(
            'ef-front-style',                                  // ID du style
            plugins_url( '../assets/style.css', __FILE__ ),    // Chemin vers le CSS
            array(),                                           // Pas de dépendances
            '1.0'                                              // Version
        );
    }

    // Affichage du shortcode [etudiant_folders]
    public function render() {
        // Vérifie si l'utilisateur est connecté
        if ( ! is_user_logged_in() ) return '<p>Veuillez vous connecter.</p>';

        // Récupère l’ID de l’utilisateur
        $user_id = get_current_user_id();

        // Récupère les dossiers assignés à cet utilisateur
        $folders = ef_get_user_folders( $user_id );

        // Commence à capturer le HTML
        ob_start();

        // Utilisation de la classe locale (anciennement S3)
        require_once EF_PLUGIN_DIR . 'includes/class-local-storage.php';
        $s3 = new Local_Storage();

        // Conteneur principal
        echo '<div class="ef-folders-container">';

        // Boucle sur chaque dossier
        foreach ( $folders as $folder ) {
            $slug = sanitize_title( $folder->post_title );   // Slug sécurisé
            $files = $s3->list_files($slug);                 // Liste des fichiers du dossier

            echo '<div class="ef-folder">';
            echo '<h3 class="ef-folder-title">' . esc_html( $folder->post_title ) . '</h3>';
            echo '<ul class="ef-file-list">';

            if ( $files ) {
                foreach ( $files as $file ) {
                    $url = $s3->get_public_url($slug, $file);
                    echo "<li class='ef-file'><a href='" . esc_url($url) . "'>" . esc_html($file) . "</a></li>";
                }
            } else {
                echo "<li class='ef-file ef-empty'>Aucun fichier</li>";
            }

            echo '</ul>';
            echo '</div>';
        }

        echo '</div>';

        // Retourne le HTML complet
        return ob_get_clean();
    }

    // Affichage du shortcode [dossiers_professeur]
    public function render_professeur_folders() {
        // Vérifie la connexion
        if ( ! is_user_logged_in() ) {
            return '<p>Veuillez vous connecter.</p>';
        }

        $user_id = get_current_user_id();
        $user = wp_get_current_user();

        // Vérifie si l’utilisateur est professeur ou admin
        if ( ! in_array( 'professeur', (array) $user->roles, true ) && ! in_array( 'administrator', (array) $user->roles, true ) ) {
            return '<p>Accès réservé aux professeurs.</p>';
        }

        // Récupère les dossiers assignés au professeur via un champ meta
        $args = array(
            'post_type'      => 'etudiant_folder',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
            'meta_query'     => array(
                array(
                    'key'     => 'ef_assigned_professeurs',  // Meta qui stocke la liste des professeurs
                    'value'   => 'i:' . $user_id . ';',      // Recherche dans le tableau sérialisé
                    'compare' => 'LIKE'
                )
            )
        );

        $folders = get_posts( $args );

        // Aucun dossier trouvé
        if ( empty( $folders ) ) {
            return '<p>Aucun dossier attribué.</p>';
        }

        // Classe de stockage local
        require_once EF_PLUGIN_DIR . 'includes/class-local-storage.php';
        $s3 = new Local_Storage();

        ob_start();
        echo '<div class="ef-folders-container">';

        // Boucle sur chaque dossier attribué
        foreach ( $folders as $folder ) {
            $slug  = sanitize_title( $folder->post_title );
            $files = $s3->list_files( $slug );

            echo '<div class="ef-folder">';
            echo '<h3 class="ef-folder-title">' . esc_html( $folder->post_title ) . '</h3>';
            echo '<ul class="ef-file-list">';

            if ( $files ) {
                foreach ( $files as $file ) {
                    $url = $s3->get_public_url( $slug, $file );
                    echo "<li class='ef-file'><a href='" . esc_url( $url ) . "' target='_blank'>" . esc_html( $file ) . "</a></li>";
                }
            } else {
                echo "<li class='ef-file ef-empty'>Aucun fichier</li>";
            }

            echo '</ul>';
            echo '</div>';
        }

        echo '</div>';

        return ob_get_clean();
    }
}
