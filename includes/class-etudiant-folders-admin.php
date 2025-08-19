<?php 
// Empêche l'accès direct au fichier via l'URL
if ( ! defined( 'ABSPATH' ) ) exit;

// Déclaration de la classe principale du plugin
class Etudiant_Folders_Admin {

    public function __construct() {
        // Ajoute le sous-menu de gestion des fichiers dans l’admin
        add_action( 'admin_menu', array( $this, 'menu' ) );
        // Action pour traiter l’upload des fichiers
        add_action( 'admin_post_ef_upload', array( $this, 'handle_upload' ) );
        // Ajoute la metabox pour assigner des utilisateurs
        add_action( 'add_meta_boxes', array( $this, 'add_user_metabox' ) );
        // Sauvegarde des utilisateurs assignés au dossier
        add_action( 'save_post_etudiant_folder', array( $this, 'save_user_meta' ) );
        // Charge les styles CSS dans l’admin
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        // Restreint la liste des dossiers visibles dans l’admin
        add_action( 'pre_get_posts', array( $this, 'restrict_folders_list' ) );
        // Personnalise les capacités pour les professeurs
        add_filter( 'map_meta_cap', array( $this, 'customize_caps_for_professor' ), 10, 4 );
        // Si administrateur, ajoute la metabox pour assigner un professeur
        if ( current_user_can( 'administrator' ) ) {
            add_action( 'add_meta_boxes', array( $this, 'add_professeur_metabox' ) );
            add_action( 'save_post_etudiant_folder', array( $this, 'save_professeur_meta' ) );
        }
    }

    public function menu() {
        // Ajoute un sous-menu dans le menu "Dossiers Étudiants"
        add_submenu_page(
            'edit.php?post_type=etudiant_folder', // menu parent
            'Gestion des fichiers',               // titre page
            'Gestion fichiers',                   // titre menu
            'ef_manage_folders',                   // capacité requise
            'ef-upload',                           // slug de la page
            array( $this, 'render_page' )          // callback affichage
        );
    }

    public function enqueue_assets() {
        // Charge le fichier CSS pour l’admin
        wp_enqueue_style(
            'ef-style',
            plugins_url( '../assets/style.css', __FILE__ )
        );
    }

    public function render_page() {
        // Prépare les arguments pour récupérer les dossiers
        $args = array(
            'post_type'   => 'etudiant_folder',
            'numberposts' => -1
        );

        // Si pas admin, ne récupérer que ses propres dossiers
        if ( ! current_user_can('administrator') ) {
            $args['author'] = get_current_user_id();
        }

        // Récupère les dossiers
        $folders = get_posts($args);
        ?>

        <div class="wrap">
            <h1>Gestion des fichiers étudiants</h1>

            <!-- Formulaire d’upload -->
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data">
                <?php wp_nonce_field( 'ef_upload_action', 'ef_upload_nonce' ); ?>
                <input type="hidden" name="action" value="ef_upload">
                <label>Dossier :
                    <select name="folder_id" required>
                        <?php foreach ( $folders as $f ) echo "<option value='{$f->ID}'>{$f->post_title}</option>"; ?>
                    </select>
                </label>
                <br><br>
                <input type="file" name="files[]" multiple required>
                <br><br>
                <button type="submit" class="button button-primary">Uploader</button>
            </form>

            <hr>
            <h2>Fichiers existants</h2>

            <?php
            // Inclut la classe de stockage local et l’instancie
            require_once EF_PLUGIN_DIR . 'includes/class-local-storage.php';
            $s3 = new Local_Storage();
            ?>

            <div class="ef-folders-container">
                <?php foreach ( $folders as $folder ) :
                    // Slug du dossier
                    $slug = sanitize_title( $folder->post_title );
                    // Liste des fichiers présents
                    $files = $s3->list_files($slug);
                ?>
                    <div class="ef-folder">
                        <h3><?php echo esc_html( $folder->post_title ); ?></h3>
                        <ul class="ef-file-list">
                            <?php if ( $files ) :
                                foreach ( $files as $file ) :
                                    // URL publique du fichier
                                    $url = $s3->get_public_url($slug, $file);
                                    echo "<li class='ef-file'>" . esc_html($file) . "</li>";
                                endforeach;
                            else : ?>
                                <li class="ef-file ef-empty">Aucun fichier</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    public function handle_upload() {
        // Vérifie la capacité
        if ( ! current_user_can( 'ef_manage_folders' ) ) {
            wp_die( 'Accès interdit' );
        }

        // Vérifie le nonce pour éviter les CSRF
        if ( ! isset($_POST['ef_upload_nonce']) || ! wp_verify_nonce($_POST['ef_upload_nonce'], 'ef_upload_action') ) {
            wp_die( 'Sécurité échouée (nonce).' );
        }

        // ID du dossier sélectionné
        $folder_id = intval( $_POST['folder_id'] );
        $folder = get_post($folder_id);

        if ( ! $folder ) {
            wp_die( 'Dossier introuvable.' );
        }

        // Si professeur, vérifie que c’est bien son dossier
        if ( ! current_user_can('administrator') && intval($folder->post_author) !== get_current_user_id() ) {
            wp_die( 'Vous ne pouvez pas ajouter des fichiers à un dossier qui ne vous appartient pas.' );
        }

        // Slug du dossier
        $folder_slug = sanitize_title( get_the_title( $folder_id ) );

        // Classe de stockage local
        require_once EF_PLUGIN_DIR . 'includes/class-local-storage.php';
        $s3 = new Local_Storage();

        // Types autorisés et taille max
        $allowed_types = ['pdf','docx','xlsx','jpg','png','zip'];
        $max_size = 10 * 1024 * 1024; // 10 Mo

        $errors = [];

        // Boucle sur chaque fichier uploadé
        foreach ($_FILES['files']['tmp_name'] as $i => $tmp) {
            $name = sanitize_file_name($_FILES['files']['name'][$i]);
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $size = $_FILES['files']['size'][$i];

            // Vérifie l’extension
            if (!in_array($ext, $allowed_types)) {
                $errors[] = "$name : extension non autorisée ($ext)";
                continue;
            }

            // Vérifie la taille
            if ($size > $max_size) {
                $errors[] = "$name : fichier trop volumineux (" . size_format($size) . ")";
                continue;
            }

            // Tente l’upload
            $ok = $s3->upload_file($tmp, $folder_slug, $name);
            if (!$ok) { 
                $errors[] = "$name : erreur lors de l'enregistrement sur le serveur."; 
            }
        }

        // Si erreurs → arrêt
        if (!empty($errors)) {
            wp_die('Erreurs d’upload :<br>' . implode('<br>', $errors));
        }

        // Redirection après succès
        wp_redirect(admin_url('edit.php?post_type=etudiant_folder&page=ef-upload&uploaded=1'));
        exit;
    }

    public function add_user_metabox() {
        // Ajoute la metabox pour assigner les utilisateurs (abonnés)
        add_meta_box(
            'ef_users',
            'Utilisateurs assignés',
            array( $this, 'render_user_metabox' ),
            'etudiant_folder',
            'side',
            'default'
        );
    }

    public function render_user_metabox( $post ) {
        // Récupère les abonnés
        $users    = get_users( array( 'role' => 'Subscriber' ) );
        // Récupère les utilisateurs déjà assignés
        $assigned = (array) get_post_meta( $post->ID, 'ef_assigned_users', true );

        // Affiche une case à cocher par abonné
        foreach ( $users as $user ) {
            $checked = in_array( $user->ID, $assigned ) ? 'checked' : '';
            echo "<label><input type='checkbox' name='ef_users[]' value='{$user->ID}' $checked> {$user->display_name}</label><br>";
        }
    }

    public function save_user_meta( $post_id ) {
        // Sauvegarde la liste des utilisateurs assignés
        if ( isset( $_POST['ef_users'] ) ) {
            update_post_meta( $post_id, 'ef_assigned_users', array_map( 'intval', $_POST['ef_users'] ) );
        } else {
            delete_post_meta( $post_id, 'ef_assigned_users' );
        }
    }

    public function restrict_folders_list( $query ) {
        // Agit uniquement dans l’admin et sur la requête principale
        if ( ! is_admin() || ! $query->is_main_query() ) {
            return;
        }

        global $pagenow;
        // Vérifie que l’on est sur la liste du CPT etudiant_folder
        if ( $pagenow !== 'edit.php' || $query->get('post_type') !== 'etudiant_folder' ) {
            return;
        }

        // Si pas admin, filtre pour ne voir que ses propres dossiers
        if ( ! current_user_can('administrator') ) {
            $query->set( 'author', get_current_user_id() );
        }
    }

    public function customize_caps_for_professor( $caps, $cap, $user_id, $args ) {
        // Capacités que l’on veut personnaliser
        $caps_to_modify = [
            'edit_etudiant_folder',
            'delete_etudiant_folder',
            'edit_published_etudiant_folders',
            'delete_published_etudiant_folders',
        ];

        // Si la capacité n’est pas concernée → retour normal
        if ( ! in_array( $cap, $caps_to_modify, true ) ) {
            return $caps;
        }

        $user = get_userdata( $user_id );

        // Si admin → accès total
        if ( in_array( 'administrator', (array) $user->roles, true ) ) {
            return ['do_not_check'];
        }

        // Ne traite que les professeurs
        if ( ! in_array( 'professeur', (array) $user->roles, true ) ) {
            return $caps;
        }

        // ID du post concerné
        $post_id = isset( $args[0] ) ? intval( $args[0] ) : 0;
        if ( ! $post_id ) {
            return $caps;
        }

        $post = get_post( $post_id );

        // Vérifie que c’est bien un dossier étudiant
        if ( ! $post || $post->post_type !== 'etudiant_folder' ) {
            return $caps;
        }

        // Autorise si le professeur est l’auteur
        if ( intval( $post->post_author ) === $user_id ) {
            return ['edit_posts'];
        }

        // Sinon refuse
        return ['do_not_allow'];
    }

    public function add_professeur_metabox() {
        // Seulement pour les administrateurs
        if ( ! current_user_can( 'administrator' ) ) {
            return;
        }

        // Metabox pour assigner un professeur
        add_meta_box(
            'ef_professeur',
            'Professeur assigné',
            array( $this, 'render_professeur_metabox' ),
            'etudiant_folder',
            'side',
            'default'
        );
    }

    public function render_professeur_metabox( $post ) {
        // Récupère les professeurs assignés
        $assigned_profs = (array) get_post_meta( $post->ID, 'ef_assigned_professeurs', true );

        // Liste des professeurs existants
        $profs = get_users( array( 'role' => 'professeur' ) );

        if ( empty( $profs ) ) {
            echo '<p>Aucun professeur disponible.</p>';
            return;
        }

        // Affiche une case à cocher par professeur
        foreach ( $profs as $prof ) {
            $checked = in_array( $prof->ID, $assigned_profs ) ? 'checked' : '';
            echo "<label><input type='checkbox' name='ef_assigned_professeurs[]' value='{$prof->ID}' {$checked}> {$prof->display_name}</label><br>";
        }
    }

    public function save_professeur_meta( $post_id ) {
        // Sauvegarde la liste des professeurs assignés
        if ( isset( $_POST['ef_assigned_professeurs'] ) && is_array( $_POST['ef_assigned_professeurs'] ) ) {
            $prof_ids = array_map( 'intval', $_POST['ef_assigned_professeurs'] );
            update_post_meta( $post_id, 'ef_assigned_professeurs', $prof_ids );
        } else {
            delete_post_meta( $post_id, 'ef_assigned_professeurs' );
        }
    }
}
?>
