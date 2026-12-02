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
		add_action( 'admin_post_lens_site_builder_run_setup', array( $this, 'handle_run_setup' ) );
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

			<p><?php esc_html_e( 'Run the standard setup tasks on a fresh WordPress installation. This includes initial cleanup, creating the homepage, installing and activating the Hello Elementor child theme, and removing other themes apart from Twenty Twenty-Five.', 'lens-site-builder' ); ?></p>
			<ul>
				<li><?php esc_html_e( 'Turn off comments, pingbacks and trackbacks for new content.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Remove the standard Hello World post and Sample Page, if present.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Create or reuse the Home page and set it as the static homepage.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Install the Hello Elementor theme and the Hello Elementor child theme from the Elementor GitHub repository.', 'lens-site-builder' ); ?></li>
				<li><?php esc_html_e( 'Activate the child theme and remove other installed themes, keeping Twenty Twenty-Five, Hello Elementor and the child theme.', 'lens-site-builder' ); ?></li>
			</ul>
			<p><?php esc_html_e( 'Existing Home page content is preserved. The setup can be run again safely; already installed themes and existing pages are reused.', 'lens-site-builder' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lens_site_builder_run_setup" />
				<?php wp_nonce_field( 'lens_site_builder_run_setup', 'lens_site_builder_setup_nonce' ); ?>
				<p>
					<label for="lens-site-builder-site-name"><strong><?php esc_html_e( 'Website name', 'lens-site-builder' ); ?></strong></label><br />
					<input type="text" id="lens-site-builder-site-name" name="lens_site_builder_site_name" class="regular-text" value="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" required />
					<span class="description"><?php esc_html_e( 'Used as the WordPress site title and the Hello Elementor child theme name.', 'lens-site-builder' ); ?></span>
				</p>
				<?php submit_button( __( 'Run website setup', 'lens-site-builder' ), 'primary', 'submit', false ); ?>
			</form>

			<?php if ( is_array( $build_summary ) ) : ?>
				<div class="notice notice-info inline">
					<p><strong><?php esc_html_e( 'Website setup results', 'lens-site-builder' ); ?></strong></p>
					<ul class="ul-disc">
						<?php foreach ( $build_summary as $message ) : ?>
							<li><?php echo esc_html( $message ); ?></li>
						<?php endforeach; ?>
					</ul>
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
	 * Run the standard website setup tasks from one button.
	 *
	 * @return void
	 */
	public function handle_run_setup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'lens-site-builder' ) );
		}

		check_admin_referer( 'lens_site_builder_run_setup', 'lens_site_builder_setup_nonce' );

		$site_name = isset( $_POST['lens_site_builder_site_name'] ) ? sanitize_text_field( wp_unslash( $_POST['lens_site_builder_site_name'] ) ) : '';
		if ( '' === $site_name ) {
			set_transient(
				'lens_site_builder_build_' . get_current_user_id(),
				array( __( 'Please enter a website name before running the setup.', 'lens-site-builder' ) ),
				5 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect( add_query_arg( 'page', 'lens-site-builder', admin_url( 'admin.php' ) ) );
			exit;
		}

		update_option( 'blogname', $site_name );
		$results = array();
		$results[] = sprintf( __( 'WordPress site title set to: %s.', 'lens-site-builder' ), $site_name );

		// Disable comments and pingbacks for new content.
		update_option( 'default_comment_status', 'closed' );
		update_option( 'default_ping_status', 'closed' );
		update_option( 'default_pingback_flag', 0 );
		$results[] = __( 'Comments, pingbacks and trackbacks disabled for new content.', 'lens-site-builder' );

		// Remove only the standard WordPress starter items, after checking exact titles.
		$defaults = array(
			'post' => array( 'slug' => 'hello-world', 'title' => 'Hello world!', 'label' => __( 'Hello World post', 'lens-site-builder' ) ),
			'page' => array( 'slug' => 'sample-page', 'title' => 'Sample Page', 'label' => __( 'Sample Page', 'lens-site-builder' ) ),
		);
		foreach ( $defaults as $post_type => $default ) {
			$item = get_page_by_path( $default['slug'], OBJECT, $post_type );
			if ( ! $item || $default['title'] !== $item->post_title ) {
				$results[] = sprintf( __( '%s not found; nothing was deleted.', 'lens-site-builder' ), $default['label'] );
				continue;
			}
			if ( wp_delete_post( $item->ID, true ) ) {
				$results[] = sprintf( __( '%s deleted.', 'lens-site-builder' ), $default['label'] );
			} else {
				$results[] = sprintf( __( 'Could not delete %s.', 'lens-site-builder' ), $default['label'] );
			}
		}

		// Create or reuse the Home page without replacing its content.
		$home_page = get_page_by_path( 'home', OBJECT, 'page' );
		if ( $home_page ) {
			$page_id = (int) $home_page->ID;
			$results[] = __( 'Existing Home page found and reused; its content was left unchanged.', 'lens-site-builder' );
			if ( 'publish' !== $home_page->post_status ) {
				$published = wp_update_post( array( 'ID' => $page_id, 'post_status' => 'publish' ), true );
				if ( is_wp_error( $published ) ) {
					$results[] = sprintf( __( 'Could not publish the Home page: %s', 'lens-site-builder' ), $published->get_error_message() );
					$page_id = 0;
				} else {
					$results[] = __( 'Existing Home page published.', 'lens-site-builder' );
				}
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
				$results[] = sprintf( __( 'Could not create the Home page: %s', 'lens-site-builder' ), $page_id->get_error_message() );
				$page_id = 0;
			} else {
				$results[] = __( 'New, published Home page created.', 'lens-site-builder' );
			}
		}
		if ( $page_id ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $page_id );
			$results[] = __( 'Home page set as the static homepage. The posts page setting was not changed.', 'lens-site-builder' );
		}

		// Install Hello Elementor and the official Elementor child theme.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		$hello_theme = wp_get_theme( 'hello-elementor' );
		if ( $hello_theme->exists() ) {
			$results[] = __( 'Hello Elementor theme is already installed.', 'lens-site-builder' );
		} else {
			$hello_upgrader = new Theme_Upgrader( new Automatic_Upgrader_Skin() );
			$installed = $hello_upgrader->install( 'https://downloads.wordpress.org/theme/hello-elementor.latest-stable.zip' );
			if ( is_wp_error( $installed ) ) {
				$results[] = sprintf( __( 'Could not install Hello Elementor: %s', 'lens-site-builder' ), $installed->get_error_message() );
			} elseif ( ! $installed ) {
				$results[] = __( 'Could not install Hello Elementor. Check the server connection and filesystem permissions.', 'lens-site-builder' );
			} else {
				$results[] = __( 'Hello Elementor theme installed.', 'lens-site-builder' );
			}
		}

		$child_stylesheet = $this->find_hello_child_theme();
		if ( $child_stylesheet ) {
			$results[] = __( 'Hello Elementor child theme is already installed.', 'lens-site-builder' );
		} elseif ( wp_get_theme( 'hello-elementor' )->exists() ) {
			$child_upgrader = new Theme_Upgrader( new Automatic_Upgrader_Skin() );
			$child_installed = $child_upgrader->install( 'https://github.com/elementor/hello-theme-child/archive/refs/heads/master.zip' );
			if ( is_wp_error( $child_installed ) ) {
				$results[] = sprintf( __( 'Could not install the Hello Elementor child theme: %s', 'lens-site-builder' ), $child_installed->get_error_message() );
			} elseif ( ! $child_installed ) {
				$results[] = __( 'Could not install the Hello Elementor child theme. Check the server connection and filesystem permissions.', 'lens-site-builder' );
			} else {
				$child_stylesheet = $this->find_hello_child_theme();
				if ( $child_stylesheet ) {
					$results[] = __( 'Hello Elementor child theme installed.', 'lens-site-builder' );
				} else {
					$results[] = __( 'The child theme package installed, but WordPress could not identify the theme folder.', 'lens-site-builder' );
				}
			}
		} else {
			$results[] = __( 'Child theme installation skipped because the Hello Elementor parent theme is not available.', 'lens-site-builder' );
		}

		// Apply the entered website name and Lens Digital author details to the child theme.
		if ( $child_stylesheet ) {
			if ( $this->customize_hello_child_theme( $child_stylesheet, $site_name ) ) {
				$results[] = __( 'Child theme details updated; author set to Lens Digital.', 'lens-site-builder' );
			} else {
				$results[] = __( 'Child theme details could not be updated. The existing theme files were left in place.', 'lens-site-builder' );
			}
		}

		// Only activate the child theme and remove other themes once both themes are available.
		if ( $child_stylesheet && wp_get_theme( 'hello-elementor' )->exists() ) {
			switch_theme( $child_stylesheet );
			$active_theme = wp_get_theme();
			if ( $child_stylesheet === $active_theme->get_stylesheet() ) {
				$results[] = __( 'Hello Elementor child theme activated.', 'lens-site-builder' );

				require_once ABSPATH . 'wp-admin/includes/theme.php';
				$keep_themes = array( 'twentytwentyfive', 'hello-elementor', $child_stylesheet );
				$themes = wp_get_themes();
				foreach ( $themes as $stylesheet => $theme ) {
					// Never delete any Hello Elementor child theme; it may contain client-specific work.
					if ( in_array( $stylesheet, $keep_themes, true ) || 'hello-elementor' === $theme->get( 'Template' ) ) {
						continue;
					}
					$deleted = delete_theme( $stylesheet );
					if ( is_wp_error( $deleted ) ) {
						$results[] = sprintf( __( 'Could not delete theme %1$s: %2$s', 'lens-site-builder' ), $theme->get( 'Name' ), $deleted->get_error_message() );
					} elseif ( $deleted ) {
						$results[] = sprintf( __( 'Removed theme: %s.', 'lens-site-builder' ), $theme->get( 'Name' ) );
					} else {
						$results[] = sprintf( __( 'Could not remove theme: %s.', 'lens-site-builder' ), $theme->get( 'Name' ) );
					}
				}
			} else {
				$results[] = __( 'The child theme could not be activated, so no other themes were deleted.', 'lens-site-builder' );
			}
		} else {
			$results[] = __( 'The child theme is not ready to activate, so no other themes were deleted.', 'lens-site-builder' );
		}

		set_transient( 'lens_site_builder_build_' . get_current_user_id(), $results, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'page', 'lens-site-builder', admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Find an installed Hello Elementor child theme.
	 *
	 * Prefer the currently active child theme, then use the first installed child.
	 * The theme name is deliberately not used as an identifier because client
	 * child themes are often renamed.
	 *
	 * @return string|false Stylesheet directory name, or false.
	 */
	private function find_hello_child_theme() {
		$active_stylesheet = get_stylesheet();
		$active_theme      = wp_get_theme( $active_stylesheet );

		if ( 'hello-elementor' === $active_theme->get( 'Template' ) ) {
			return $active_stylesheet;
		}

		$themes = wp_get_themes();
		foreach ( $themes as $stylesheet => $theme ) {
			if ( 'hello-elementor' === $theme->get( 'Template' ) ) {
				return $stylesheet;
			}
		}

		return false;
	}

	/**
	 * Set the website name and Lens Digital author details in a Hello Elementor child theme.
	 *
	 * @param string $stylesheet Child theme stylesheet directory.
	 * @param string $site_name Website name supplied in the Build form.
	 * @return bool Whether the theme stylesheet was updated.
	 */
	private function customize_hello_child_theme( $stylesheet, $site_name ) {
		global $wp_filesystem;

		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return false;
		}

		$style_file = trailingslashit( get_theme_root() ) . $stylesheet . '/style.css';
		$contents   = $wp_filesystem->get_contents( $style_file );

		if ( false === $contents || '' === $contents ) {
			return false;
		}

		$headers = array(
			'Theme Name'  => $site_name,
			'Description' => sprintf( 'Custom Hello Elementor child theme for %s.', $site_name ),
			'Author'      => 'Lens Digital',
			'Author URI'  => 'https://wearelens.co.uk',
		);

		foreach ( $headers as $header => $value ) {
			$pattern = '/^(\s*\*\s*' . preg_quote( $header, '/' ) . ':).*$/mi';
			$updated = preg_replace_callback(
				$pattern,
				static function ( $matches ) use ( $value ) {
					return $matches[1] . ' ' . $value;
				},
				$contents,
				1,
				$count
			);

			if ( 1 !== $count ) {
				return false;
			}
			$contents = $updated;
		}

		if ( ! $wp_filesystem->put_contents( $style_file, $contents, FS_CHMOD_FILE ) ) {
			return false;
		}

		wp_clean_themes_cache( true );
		return true;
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
 );
			$updated = preg_replace( $pattern, $replace, $contents, 1, $count );

			if ( 1 !== $count ) {
				return false;
			}
			$contents = $updated;
		}

		if ( ! $wp_filesystem->put_contents( $style_file, $contents, FS_CHMOD_FILE ) ) {
			return false;
		}

		wp_clean_themes_cache( true );
		return true;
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
