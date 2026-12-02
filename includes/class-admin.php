<?php
/**
 * Admin screens and CSV upload handling.
 *
 * @package Lens_Site_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lens_Site_Builder_Admin {

	/**
	 * CSV importer instance.
	 *
	 * @var Lens_Site_Builder_CSV_Import
	 */
	private $importer;

	/**
	 * Constructor.
	 *
	 * @param Lens_Site_Builder_CSV_Import $importer Importer.
	 */
	public function __construct( $importer ) {
		$this->importer = $importer;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_lens_site_builder_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_lens_site_builder_initial_cleanup', array( $this, 'handle_initial_cleanup' ) );
		add_action( 'admin_post_lens_site_builder_create_homepage', array( $this, 'handle_create_homepage' ) );
	}

	/**
	 * Add plugin menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Lens Site Builder', 'lens-site-builder' ),
			__( 'Site Builder', 'lens-site-builder' ),
			'manage_options',
			'lens-site-builder',
			array( $this, 'render_page' ),
			'dashicons-admin-tools',
			58
		);
	}

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$build_summary = get_transient( 'lens_site_builder_build_' . get_current_user_id() );
		if ( $build_summary ) {
			delete_transient( 'lens_site_builder_build_' . get_current_user_id() );
		}

		$homepage_summary = get_transient( 'lens_site_builder_homepage_' . get_current_user_id() );
		if ( $homepage_summary ) {
			delete_transient( 'lens_site_builder_homepage_' . get_current_user_id() );
		}

		$summary = get_transient( 'lens_site_builder_import_' . get_current_user_id() );
		if ( $summary ) {
			delete_transient( 'lens_site_builder_import_' . get_current_user_id() );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Lens Site Builder', 'lens-site-builder' ); ?></h1>
			<p><?php esc_html_e( 'Tools to set up and populate WordPress websites.', 'lens-site-builder' ); ?></p>

			<h2><?php esc_html_e( 'Build', 'lens-site-builder' ); ?></h2>
			<p><?php esc_html_e( 'Work through the setup steps below on a fresh WordPress installation. The first step disables comments and removes the standard default content only.', 'lens-site-builder' ); ?></p>

			<h3><?php esc_html_e( 'Initial cleanup', 'lens-site-builder' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Turn off commenting and pingbacks.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Delete the default Hello World post, if it exists.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Delete the default Sample Page, if it exists.', 'lens-site-builder' ); ?></li>
			</ul>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lens_site_builder_initial_cleanup" />
				<?php wp_nonce_field( 'lens_site_builder_initial_cleanup', 'lens_site_builder_cleanup_nonce' ); ?>
				<?php submit_button( __( 'Run initial cleanup', 'lens-site-builder' ), 'primary', 'submit', false ); ?>
			</form>

			<?php if ( is_array( $build_summary ) ) : ?>
				<div class="notice notice-info inline"><p><strong><?php esc_html_e( 'Initial cleanup results', 'lens-site-builder' ); ?></strong></p>
					<ul><?php foreach ( $build_summary as $message ) : ?><li><?php echo esc_html( $message ); ?></li><?php endforeach; ?></ul>
				</div>
			<?php endif; ?>


			<h3><?php esc_html_e( 'Create homepage', 'lens-site-builder' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Create a Home page if one does not already exist.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Publish the page and set it as the static homepage.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Keep any existing page content unchanged.', 'lens-site-builder' ); ?></li>
			</ul>
			<p><?php esc_html_e( 'If a page with the Home URL already exists, it will be reused rather than duplicated. A draft Home page will be published so it can appear as the homepage.', 'lens-site-builder' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lens_site_builder_create_homepage" />
				<?php wp_nonce_field( 'lens_site_builder_create_homepage', 'lens_site_builder_homepage_nonce' ); ?>
				<?php submit_button( __( 'Create and set homepage', 'lens-site-builder' ), 'primary', 'submit', false ); ?>
			</form>

			<?php if ( is_array( $homepage_summary ) ) : ?>
				<div class="notice notice-info inline"><p><strong><?php esc_html_e( 'Homepage results', 'lens-site-builder' ); ?></strong></p>
					<ul><?php foreach ( $homepage_summary as $message ) : ?><li><?php echo esc_html( $message ); ?></li><?php endforeach; ?></ul>
				</div>
			<?php endif; ?>

			<hr />

			<h2><?php esc_html_e( 'Populate pages from CSV', 'lens-site-builder' ); ?></h2>
			<p><?php esc_html_e( 'Upload a CSV with URL and Title columns. Missing pages are created as drafts. Existing pages are left untouched.', 'lens-site-builder' ); ?></p>
			<p><?php esc_html_e( 'For nested paths, parent pages are created automatically. For example, /services/web-design/ creates Services as the parent of Web Design.', 'lens-site-builder' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="lens_site_builder_import" />
				<?php wp_nonce_field( 'lens_site_builder_import', 'lens_site_builder_nonce' ); ?>
				<input type="file" name="lens_site_builder_csv" accept=".csv,text/csv" required />
				<?php submit_button( __( 'Import pages', 'lens-site-builder' ), 'primary', 'submit', false ); ?>
			</form>

			<h3><?php esc_html_e( 'CSV format', 'lens-site-builder' ); ?></h3>
			<pre>URL,Title
/about-us/,About Us
/services/,Services
/services/web-design/,Web Design</pre>

			<?php if ( is_array( $summary ) ) : ?>
				<hr />
				<h2><?php esc_html_e( 'Import results', 'lens-site-builder' ); ?></h2>
				<p><strong><?php esc_html_e( 'Created:', 'lens-site-builder' ); ?></strong> <?php echo esc_html( count( $summary['created'] ) ); ?></p>
				<?php if ( ! empty( $summary['created'] ) ) : ?>
					<ul><?php foreach ( $summary['created'] as $path ) : ?><li><?php echo esc_html( $path ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
				<p><strong><?php esc_html_e( 'Skipped (already existed):', 'lens-site-builder' ); ?></strong> <?php echo esc_html( count( $summary['skipped'] ) ); ?></p>
				<?php if ( ! empty( $summary['skipped'] ) ) : ?>
					<ul><?php foreach ( $summary['skipped'] as $path ) : ?><li><?php echo esc_html( $path ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
				<p><strong><?php esc_html_e( 'Failed:', 'lens-site-builder' ); ?></strong> <?php echo esc_html( count( $summary['failed'] ) ); ?></p>
				<?php if ( ! empty( $summary['failed'] ) ) : ?>
					<ul><?php foreach ( $summary['failed'] as $message ) : ?><li><?php echo esc_html( $message ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}


	/**
	 * Disable comments and remove only the standard WordPress starter content.
	 *
	 * @return void
	 */
	public function handle_initial_cleanup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'lens-site-builder' ) );
		}

		check_admin_referer( 'lens_site_builder_initial_cleanup', 'lens_site_builder_cleanup_nonce' );

		$results = array();

		update_option( 'default_comment_status', 'closed' );
		update_option( 'default_ping_status', 'closed' );
		update_option( 'default_pingback_flag', 0 );
		$results[] = __( 'Comments, pingbacks and trackbacks disabled for new content.', 'lens-site-builder' );

		$defaults = array(
			'post' => array(
				'slug'  => 'hello-world',
				'title' => 'Hello world!',
				'label' => __( 'Hello World post', 'lens-site-builder' ),
			),
			'page' => array(
				'slug'  => 'sample-page',
				'title' => 'Sample Page',
				'label' => __( 'Sample Page', 'lens-site-builder' ),
			),
		);

		foreach ( $defaults as $post_type => $default ) {
			$item = get_page_by_path( $default['slug'], OBJECT, $post_type );

			if ( ! $item || $default['title'] !== $item->post_title ) {
				$results[] = sprintf(
					/* translators: %s: default WordPress content item. */
					__( '%s not found; nothing was deleted.', 'lens-site-builder' ),
					$default['label']
				);
				continue;
			}

			$deleted = wp_delete_post( $item->ID, true );

			if ( $deleted ) {
				$results[] = sprintf(
					/* translators: %s: default WordPress content item. */
					__( '%s deleted.', 'lens-site-builder' ),
					$default['label']
				);
			} else {
				$results[] = sprintf(
					/* translators: %s: default WordPress content item. */
					__( 'Could not delete %s.', 'lens-site-builder' ),
					$default['label']
				);
			}
		}

		set_transient( 'lens_site_builder_build_' . get_current_user_id(), $results, MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'page', 'lens-site-builder', admin_url( 'admin.php' ) ) );
		exit;
	}


	/**
	 * Create or reuse the Home page and assign it as the static homepage.
	 *
	 * @return void
	 */
	public function handle_create_homepage() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'lens-site-builder' ) );
		}

		check_admin_referer( 'lens_site_builder_create_homepage', 'lens_site_builder_homepage_nonce' );

		$results = array();
		$home_page = get_page_by_path( 'home', OBJECT, 'page' );

		if ( $home_page ) {
			$page_id = (int) $home_page->ID;
			$results[] = sprintf(
				/* translators: %d: existing page ID. */
				__( 'An existing page using the Home URL was found (page ID %d); it has been reused and its content was left unchanged.', 'lens-site-builder' ),
				$page_id
			);

			if ( 'publish' !== $home_page->post_status ) {
				$updated = wp_update_post(
					array(
						'ID'          => $page_id,
						'post_status' => 'publish',
					),
					true
				);

				if ( is_wp_error( $updated ) ) {
					$results[] = sprintf(
						/* translators: %s: error message. */
						__( 'Could not publish the existing Home page: %s', 'lens-site-builder' ),
						$updated->get_error_message()
					);
					set_transient( 'lens_site_builder_homepage_' . get_current_user_id(), $results, MINUTE_IN_SECONDS );
					wp_safe_redirect( add_query_arg( 'page', 'lens-site-builder', admin_url( 'admin.php' ) ) );
					exit;
				}
				$results[] = __( 'The existing Home page was published.', 'lens-site-builder' );
			}
		} else {
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_title'   => 'Home',
					'post_name'    => 'home',
					'post_content' => '',
					'post_status'  => 'publish',
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				$results[] = sprintf(
					/* translators: %s: error message. */
					__( 'Could not create the Home page: %s', 'lens-site-builder' ),
					$page_id->get_error_message()
				);
				set_transient( 'lens_site_builder_homepage_' . get_current_user_id(), $results, MINUTE_IN_SECONDS );
				wp_safe_redirect( add_query_arg( 'page', 'lens-site-builder', admin_url( 'admin.php' ) ) );
				exit;
			}
			$results[] = __( 'A new, published Home page was created.', 'lens-site-builder' );
		}

		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_id );
		$results[] = __( 'The Home page is now set as the static homepage. The posts page setting was not changed.', 'lens-site-builder' );

		set_transient( 'lens_site_builder_homepage_' . get_current_user_id(), $results, MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'page', 'lens-site-builder', admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Handle the CSV upload and import.
	 *
	 * @return void
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'lens-site-builder' ) );
		}

		check_admin_referer( 'lens_site_builder_import', 'lens_site_builder_nonce' );

		if ( empty( $_FILES['lens_site_builder_csv']['tmp_name'] ) ) {
			$summary = array(
				'created' => array(),
				'skipped' => array(),
				'failed'  => array( __( 'Please choose a CSV file to upload.', 'lens-site-builder' ) ),
			);
		} else {
			$file = $_FILES['lens_site_builder_csv'];
			$extension = isset( $file['name'] ) ? strtolower( pathinfo( sanitize_file_name( $file['name'] ), PATHINFO_EXTENSION ) ) : '';

			if ( 'csv' !== $extension || ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
				$summary = array(
					'created' => array(),
					'skipped' => array(),
					'failed'  => array( __( 'The upload must be a valid CSV file.', 'lens-site-builder' ) ),
				);
			} else {
				$summary = $this->importer->import( $file['tmp_name'] );
			}
		}

		set_transient( 'lens_site_builder_import_' . get_current_user_id(), $summary, MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'page', 'lens-site-builder', admin_url( 'admin.php' ) ) );
		exit;
	}
}
