<?php
/**
 * CSV page import functionality.
 *
 * @package Lens_Site_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lens_Site_Builder_CSV_Import {

	/**
	 * Import pages from an uploaded CSV file.
	 *
	 * Expected headers: URL, Title.
	 *
	 * @param string $file_path Temporary uploaded file path.
	 * @return array Import summary.
	 */
	public function import( $file_path ) {
		$summary = array(
			'created' => array(),
			'skipped' => array(),
			'failed'  => array(),
		);

		if ( ! is_readable( $file_path ) ) {
			$summary['failed'][] = __( 'The uploaded CSV file could not be read.', 'lens-site-builder' );
			return $summary;
		}

		$handle = fopen( $file_path, 'r' );
		if ( false === $handle ) {
			$summary['failed'][] = __( 'The uploaded CSV file could not be opened.', 'lens-site-builder' );
			return $summary;
		}

		$headers = fgetcsv( $handle );
		if ( ! is_array( $headers ) ) {
			fclose( $handle );
			$summary['failed'][] = __( 'The CSV file is empty or has no header row.', 'lens-site-builder' );
			return $summary;
		}

		$headers[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $headers[0] );
		$headers    = array_map(
			static function ( $header ) {
				return strtolower( trim( (string) $header ) );
			},
			$headers
		);

		$url_index   = array_search( 'url', $headers, true );
		$title_index = array_search( 'title', $headers, true );

		if ( false === $url_index || false === $title_index ) {
			fclose( $handle );
			$summary['failed'][] = __( 'The CSV must contain columns named URL and Title.', 'lens-site-builder' );
			return $summary;
		}

		$row_number = 1;
		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			++$row_number;

			$url   = isset( $row[ $url_index ] ) ? trim( (string) $row[ $url_index ] ) : '';
			$title = isset( $row[ $title_index ] ) ? sanitize_text_field( $row[ $title_index ] ) : '';

			if ( '' === $url && '' === $title ) {
				continue;
			}

			$segments = $this->get_path_segments( $url );
			if ( is_wp_error( $segments ) ) {
				$summary['failed'][] = sprintf(
					/* translators: 1: CSV row number, 2: validation message */
					__( 'Row %1$d: %2$s', 'lens-site-builder' ),
					$row_number,
					$segments->get_error_message()
				);
				continue;
			}

			if ( '' === $title ) {
				$summary['failed'][] = sprintf(
					/* translators: %d: CSV row number */
					__( 'Row %d: the Title value is missing.', 'lens-site-builder' ),
					$row_number
				);
				continue;
			}

			$result = $this->create_path( $segments, $title );
			if ( is_wp_error( $result ) ) {
				$summary['failed'][] = sprintf(
					/* translators: 1: CSV row number, 2: error message */
					__( 'Row %1$d (%2$s): %3$s', 'lens-site-builder' ),
					$row_number,
					$url,
					$result->get_error_message()
				);
			} elseif ( 'skipped' === $result['status'] ) {
				$summary['skipped'][] = $result['path'];
			} else {
				foreach ( $result['created'] as $created_path ) {
					$summary['created'][] = $created_path;
				}
			}
		}

		fclose( $handle );

		$summary['created'] = array_values( array_unique( $summary['created'] ) );
		$summary['skipped'] = array_values( array_unique( $summary['skipped'] ) );

		return $summary;
	}

	/**
	 * Validate a relative URL and return its path segments.
	 *
	 * @param string $url CSV URL value.
	 * @return array|WP_Error
	 */
	private function get_path_segments( $url ) {
		$url = trim( $url );

		if ( '' === $url || false !== strpos( $url, '://' ) || 0 === strpos( $url, '//' ) ) {
			return new WP_Error( 'invalid_url', __( 'URL must be a relative path, such as /services/web-design/.', 'lens-site-builder' ) );
		}

		if ( false !== strpos( $url, '?' ) || false !== strpos( $url, '#' ) ) {
			return new WP_Error( 'invalid_url', __( 'URL paths must not contain query strings or fragments.', 'lens-site-builder' ) );
		}

		$path     = trim( $url, '/' );
		$segments = array_filter( explode( '/', $path ), 'strlen' );

		if ( empty( $segments ) ) {
			return new WP_Error( 'invalid_url', __( 'The homepage path cannot be imported as a page.', 'lens-site-builder' ) );
		}

		$clean_segments = array();
		foreach ( $segments as $segment ) {
			$segment = sanitize_title( rawurldecode( $segment ) );
			if ( '' === $segment || '.' === $segment || '..' === $segment ) {
				return new WP_Error( 'invalid_url', __( 'The URL contains an invalid path segment.', 'lens-site-builder' ) );
			}
			$clean_segments[] = $segment;
		}

		return $clean_segments;
	}

	/**
	 * Create missing pages in the requested hierarchy.
	 *
	 * @param array  $segments URL path segments.
	 * @param string $final_title Title for the final page.
	 * @return array|WP_Error
	 */
	private function create_path( $segments, $final_title ) {
		$parent_id = 0;
		$path      = '';
		$created   = array();
		$last      = count( $segments ) - 1;

		foreach ( $segments as $index => $slug ) {
			$path = '' === $path ? $slug : $path . '/' . $slug;
			$existing = get_page_by_path( $path, OBJECT, 'page' );

			if ( $existing instanceof WP_Post ) {
				$parent_id = (int) $existing->ID;
				if ( $index === $last ) {
					return array(
						'status' => 'skipped',
						'path'   => '/' . $path . '/',
					);
				}
				continue;
			}

			$page_title = ( $index === $last ) ? $final_title : $this->title_from_slug( $slug );

			$page_id = wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'draft',
					'post_title'     => $page_title,
					'post_name'      => $slug,
					'post_parent'    => $parent_id,
					'post_content'   => '',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				return $page_id;
			}

			$this->set_elementor_page_settings( $page_id );
			$parent_id = (int) $page_id;
			$created[] = '/' . $path . '/';
		}

		return array(
			'status'  => 'created',
			'created' => $created,
		);
	}

	/**
	 * Configure a newly created page for Elementor and its Full Width layout.
	 *
	 * @param int $page_id WordPress page ID.
	 * @return void
	 */
	private function set_elementor_page_settings( $page_id ) {
		update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $page_id, '_elementor_data', wp_slash( '[]' ) );
		update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );

		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $page_id, '_elementor_version', ELEMENTOR_VERSION );
		}
	}

	/**
	 * Turn a URL slug into a readable parent page title.
	 *
	 * @param string $slug Page slug.
	 * @return string
	 */
	private function title_from_slug( $slug ) {
		return ucwords( str_replace( array( '-', '_' ), ' ', $slug ) );
	}
}
