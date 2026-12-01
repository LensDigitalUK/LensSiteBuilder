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

		$summary = get_transient( 'lens_site_builder_import_' . get_current_user_id() );
		if ( $summary ) {
			delete_transient( 'lens_site_builder_import_' . get_current_user_id() );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Lens Site Builder', 'lens-site-builder' ); ?></h1>
			<p><?php esc_html_e( 'Tools to set up and populate WordPress websites.', 'lens-site-builder' ); ?></p>

			<h2><?php esc_html_e( 'Build', 'lens-site-builder' ); ?></h2>
			<p><?php esc_html_e( 'Build tools will be added here in a future version.', 'lens-site-builder' ); ?></p>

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
