<?php
// Bloque l'accès direct au fichier (sécurité WordPress)
if ( ! defined( 'ABSPATH' ) ) exit;

// Classe responsable du stockage local des fichiers (sur le serveur)
class Local_Storage {

    // Répertoires de base : chemin serveur (filesystem) et URL publique
    private $base_dir;
    private $base_url;

    public function __construct() {
        // Récupère les chemins/URLs du dossier uploads de WordPress (année/mois, etc.)
        // $upload_dir['basedir'] = chemin disque, $upload_dir['baseurl'] = URL correspondante
        $upload_dir = wp_upload_dir();

        // Dossier physique où seront stockés les fichiers : /wp-content/uploads/etudiant-folders
        $this->base_dir = $upload_dir['basedir'] . '/etudiant-folders';

        // URL publique vers ce dossier (pour les liens de téléchargement)
        $this->base_url = $upload_dir['baseurl'] . '/etudiant-folders';

        // Si le dossier n'existe pas encore, on le crée (wp_mkdir_p crée récursivement)
        if ( ! file_exists( $this->base_dir ) ) {
            wp_mkdir_p( $this->base_dir );
        }
    }

    /** Upload fichier */
    public function upload_file($tmp_path, $folder_slug, $filename) {
        // Chemin complet du sous-dossier du dossier d'un étudiant (par slug)
        $folder_path = $this->base_dir . '/' . $folder_slug;

        // Crée le sous-dossier s'il n'existe pas
        if ( ! file_exists( $folder_path ) ) {
            wp_mkdir_p( $folder_path );
        }

        // Chemin final du fichier à enregistrer
        $dest = $folder_path . '/' . $filename;

        // Déplace le fichier temporaire (provenant d'un upload HTTP) vers sa destination
        // Retourne true/false selon le succès
        return move_uploaded_file($tmp_path, $dest);
    }

    /** Liste les fichiers */
    public function list_files($folder_slug) {
        // Chemin du sous-dossier à lister
        $folder_path = $this->base_dir . '/' . $folder_slug;

        // Si le dossier n'existe pas, on retourne un tableau vide
        if ( ! file_exists( $folder_path ) ) {
            return [];
        }

        // Récupère la liste brute des éléments (fichiers + . et ..)
        // array_diff supprime '.' et '..' de la liste
        $files = array_diff( scandir( $folder_path ), array('.', '..') );

        // Réindexe proprement les clés (0..n) et renvoie la liste des fichiers
        return array_values($files);
    }

    /** URL publique */
    public function get_public_url($folder_slug, $filename) {
        // Construit l'URL d'accès public au fichier (encodage des segments pour sécurité/compatibilité)
        return $this->base_url . '/' . rawurlencode($folder_slug) . '/' . rawurlencode($filename);
    }
}
