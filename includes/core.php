<?php
/**
 * JT Header/Footer core (template post type, display conditions, rendering, Standard Kit menu shortcode).
 * Post type ehf_template and meta keys _ehf_* are kept for 100% backwards compatibility with existing templates.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function (): void {
	register_post_type( 'ehf_template', [
		'labels'              => [
			'name'          => 'Header/Footer Templates',
			'singular_name' => 'Header/Footer Template',
			'menu_name'     => 'JT Header/Footer',
			'all_items'     => 'Alle Templates',
			'add_new'       => 'Neues Template',
			'add_new_item'  => 'Neues Header/Footer Template',
			'edit_item'     => 'Header/Footer Template bearbeiten',
		],
		'menu_icon'           => 'dashicons-layout',
		'menu_position'       => 80,
		'public'              => true,
		'publicly_queryable'  => true,
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'show_in_admin_bar'   => true,
		'has_archive'         => false,
		'rewrite'             => false,
		'query_var'           => true,
		'capability_type'     => 'post',
		'supports'            => [ 'title', 'editor', 'thumbnail' ],
	] );

	add_post_type_support( 'ehf_template', 'elementor' );
} );

// SECURITY & SEO: Never expose ehf_template in XML sitemaps or to anonymous direct visitors.
add_filter( 'wp_sitemaps_post_types', static function ( array $post_types ): array {
	unset( $post_types['ehf_template'] );
	return $post_types;
} );
add_filter( 'wpseo_sitemap_exclude_post_type', static fn( $ex, $pt ) => 'ehf_template' === $pt ? true : $ex, 10, 2 );
add_filter( 'rank_math/sitemap/exclude_post_type', static fn( $ex, $pt ) => 'ehf_template' === $pt ? true : $ex, 10, 2 );

add_action( 'template_redirect', static function (): void {
	if ( is_singular( 'ehf_template' ) && ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) ) {
		global $wp_query;
		if ( $wp_query ) {
			$wp_query->set_404();
		}
		status_header( 404 );
		nocache_headers();
	}
}, 1 );

add_action( 'admin_init', static function (): void {
	$cpt_support = get_option( 'elementor_cpt_support' );

	if ( empty( $cpt_support ) ) {
		$cpt_support = [ 'post', 'page' ];
	} elseif ( ! is_array( $cpt_support ) ) {
		$cpt_support = (array) $cpt_support;
	}

	if ( ! in_array( 'ehf_template', $cpt_support, true ) ) {
		$cpt_support[] = 'ehf_template';
		update_option( 'elementor_cpt_support', $cpt_support );
	}
} );

// Ensure Elementor's active Standard Kit CSS (--e-global-*) is loaded whenever a custom Header or Footer renders.
add_action( 'wp_enqueue_scripts', static function (): void {
	if ( is_admin() || ehf_is_elementor_editing_context() ) {
		return;
	}
	if ( ! ehf_get_template_id_for_type( 'header' ) && ! ehf_get_template_id_for_type( 'footer' ) ) {
		return;
	}
	$kit_id = (int) get_option( 'elementor_active_kit', 0 );
	if ( $kit_id > 0 && class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
		try {
			$css = \Elementor\Core\Files\CSS\Post::create( $kit_id );
			if ( $css && method_exists( $css, 'enqueue' ) ) {
				$css->enqueue();
			}
		} catch ( \Throwable $e ) { // phpcs:ignore
		}
	}
}, 5 );

add_filter( 'hello_elementor_header_footer', static function ( $display ) {
	if ( is_admin() || ehf_is_elementor_editing_context() ) {
		return $display;
	}
	if ( ehf_get_template_id_for_type( 'header' ) || ehf_get_template_id_for_type( 'footer' ) ) {
		return false;
	}
	return $display;
}, 99 );

add_filter( 'body_class', static function ( $classes ) {
	if ( ! ehf_is_elementor_editing_context() && ehf_get_template_id_for_type( 'header' ) ) {
		$classes[] = 'ehf-has-custom-header';
	}
	if ( ! ehf_is_elementor_editing_context() && ehf_get_template_id_for_type( 'footer' ) ) {
		$classes[] = 'ehf-has-custom-footer';
	}
	return $classes;
} );

add_action( 'wp_head', static function (): void {
	if ( is_singular( 'ehf_template' ) ) {
		echo "<meta name=\"robots\" content=\"noindex, nofollow\">\n";
	}
	if ( ehf_is_elementor_editing_context() ) {
		return;
	}

	$has_header = (bool) ehf_get_template_id_for_type( 'header' );
	$has_footer = (bool) ehf_get_template_id_for_type( 'footer' );

	if ( ! $has_header && ! $has_footer ) {
		return;
	}
	?>
	<style id="ehf-theme-overrides">
		<?php if ( $has_header ) : ?>
		body.ehf-has-custom-header #page > #header,
		body.ehf-has-custom-header #page > #headerimg,
		body.ehf-has-custom-header > header#site-header,
		#page > #header[role="banner"] {
			display: none !important;
		}
		<?php endif; ?>

		<?php if ( $has_footer ) : ?>
		body.ehf-has-custom-footer #page > #footer,
		body.ehf-has-custom-footer #footer[role="contentinfo"],
		body.ehf-has-custom-footer > footer#site-footer,
		#page > #footer[role="contentinfo"] {
			display: none !important;
		}
		<?php endif; ?>
	</style>
	<?php
}, 99 );

/* ---------------------------------------------------------------- Admin List Columns & Meta Boxes */

add_filter( 'manage_ehf_template_posts_columns', static function ( array $cols ): array {
	$out = [];
	foreach ( $cols as $k => $v ) {
		$out[ $k ] = $v;
		if ( 'title' === $k ) {
			$out['ehf_type'] = 'Typ';
			$out['ehf_cond'] = 'Anzeigebedingung';
		}
	}
	return $out;
} );

add_action( 'manage_ehf_template_posts_custom_column', static function ( string $col, int $post_id ): void {
	if ( 'ehf_type' === $col ) {
		$t   = get_post_meta( $post_id, '_ehf_template_type', true ) ?: 'header';
		$lbl = 'footer' === $t ? 'Footer' : 'Header';
		$bg  = 'footer' === $t ? '#ede9fe;color:#4c1d95' : '#e0f2fe;color:#075985';
		echo '<span style="display:inline-block;padding:2px 9px;border-radius:99px;font-weight:600;font-size:12px;background:' . esc_attr( $bg ) . '">' . esc_html( $lbl ) . '</span>';
	} elseif ( 'ehf_cond' === $col ) {
		$show = get_post_meta( $post_id, '_ehf_show_on', true );
		$inc  = ehf_normalize_post_ids( get_post_meta( $post_id, '_ehf_include_posts', true ) );
		$exc  = ehf_normalize_post_ids( get_post_meta( $post_id, '_ehf_exclude_posts', true ) );
		if ( 'specific' === $show ) {
			echo esc_html( sprintf( 'Spezifisch (%d Seite/Beitrag)', count( $inc ) ) );
		} else {
			echo esc_html( 'Gesamte Website' . ( $exc ? sprintf( ' (außer %d)', count( $exc ) ) : '' ) );
		}
	}
}, 10, 2 );

add_action( 'add_meta_boxes', static function (): void {
	add_meta_box( 'ehf_template_type', 'Template-Typ', static function ( $post ): void {
		$selected = get_post_meta( $post->ID, '_ehf_template_type', true ) ?: 'header';
		wp_nonce_field( 'ehf_save_template_type', 'ehf_template_type_nonce' );
		?>
		<select name="ehf_template_type" style="width:100%">
			<option value="header" <?php selected( $selected, 'header' ); ?>>Header</option>
			<option value="footer" <?php selected( $selected, 'footer' ); ?>>Footer</option>
		</select>
		<?php
	}, 'ehf_template', 'side' );

	add_meta_box( 'ehf_display_conditions', 'Anzeigebedingungen', static function ( $post ): void {
		$show_on         = get_post_meta( $post->ID, '_ehf_show_on', true );
		$include_posts   = ehf_normalize_post_ids( get_post_meta( $post->ID, '_ehf_include_posts', true ) );
		$exclude_posts   = ehf_normalize_post_ids( get_post_meta( $post->ID, '_ehf_exclude_posts', true ) );
		$condition_posts = ehf_get_condition_posts( array_merge( $include_posts, $exclude_posts ) );

		if ( ! in_array( $show_on, [ 'site_wide', 'specific' ], true ) ) {
			$show_on = 'site_wide';
		}
		?>
		<p>
			<label for="ehf_show_on"><strong>Anzeigen auf</strong></label>
			<select id="ehf_show_on" name="ehf_show_on" style="width: 100%;">
				<option value="site_wide" <?php selected( $show_on, 'site_wide' ); ?>>Gesamte Website (Site wide)</option>
				<option value="specific" <?php selected( $show_on, 'specific' ); ?>>Nur bestimmte Seiten / Beiträge</option>
			</select>
		</p>

		<p>
			<label for="ehf_include_posts"><strong>Bestimmte Seiten / Beiträge (Mehrfachauswahl mit Strg/Cmd)</strong></label>
			<select id="ehf_include_posts" name="ehf_include_posts[]" multiple size="8" style="width: 100%;">
				<?php foreach ( $condition_posts as $condition_post ) : ?>
					<option value="<?php echo esc_attr( (string) $condition_post->ID ); ?>" <?php selected( in_array( (int) $condition_post->ID, $include_posts, true ) ); ?>>
						<?php echo esc_html( ehf_get_condition_post_label( $condition_post ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="ehf_exclude_posts"><strong>Ausschließen auf</strong></label>
			<select id="ehf_exclude_posts" name="ehf_exclude_posts[]" multiple size="8" style="width: 100%;">
				<?php foreach ( $condition_posts as $condition_post ) : ?>
					<option value="<?php echo esc_attr( (string) $condition_post->ID ); ?>" <?php selected( in_array( (int) $condition_post->ID, $exclude_posts, true ) ); ?>>
						<?php echo esc_html( ehf_get_condition_post_label( $condition_post ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}, 'ehf_template', 'normal', 'default' );
} );

add_action( 'save_post_ehf_template', static function ( $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if (
		! isset( $_POST['ehf_template_type_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ehf_template_type_nonce'] ) ), 'ehf_save_template_type' )
	) {
		return;
	}

	if ( isset( $_POST['ehf_template_type'] ) ) {
		$template_type = sanitize_key( wp_unslash( $_POST['ehf_template_type'] ) );
		if ( in_array( $template_type, [ 'header', 'footer' ], true ) ) {
			update_post_meta( $post_id, '_ehf_template_type', $template_type );
		}
	}

	$show_on = isset( $_POST['ehf_show_on'] ) ? sanitize_key( wp_unslash( $_POST['ehf_show_on'] ) ) : 'site_wide';
	if ( ! in_array( $show_on, [ 'site_wide', 'specific' ], true ) ) {
		$show_on = 'site_wide';
	}

	update_post_meta( $post_id, '_ehf_show_on', $show_on );
	update_post_meta( $post_id, '_ehf_include_posts', ehf_sanitize_post_ids_from_request( 'ehf_include_posts' ) );
	update_post_meta( $post_id, '_ehf_exclude_posts', ehf_sanitize_post_ids_from_request( 'ehf_exclude_posts' ) );
} );

function ehf_get_condition_posts( array $must_include_ids = [] ) {
	$public_types = array_values( array_diff( get_post_types( [ 'public' => true ], 'names' ), [ 'attachment', 'ehf_template' ] ) );
	if ( ! $public_types ) {
		$public_types = [ 'page', 'post' ];
	}

	$posts = get_posts( [
		'post_type'        => $public_types,
		'post_status'      => [ 'publish', 'private', 'draft' ],
		'posts_per_page'   => 400,
		'orderby'          => 'title',
		'order'            => 'ASC',
		'no_found_rows'    => true,
		'suppress_filters' => false,
	] );

	$must_include_ids = ehf_normalize_post_ids( $must_include_ids );
	if ( $must_include_ids ) {
		$seen    = array_map( static fn( $p ) => (int) $p->ID, $posts );
		$missing = array_values( array_diff( $must_include_ids, $seen ) );
		if ( $missing ) {
			$extra = get_posts( [
				'post_type'      => $public_types,
				'post_status'    => [ 'publish', 'private', 'draft' ],
				'post__in'       => $missing,
				'posts_per_page' => count( $missing ),
				'no_found_rows'  => true,
			] );
			$posts = array_merge( $extra, $posts );
		}
	}

	return $posts;
}

function ehf_get_condition_post_label( $post ) {
	$post_type  = get_post_type_object( $post->post_type );
	$type_label = $post_type && isset( $post_type->labels->singular_name ) ? $post_type->labels->singular_name : $post->post_type;
	$title      = get_the_title( $post );

	if ( '' === $title ) {
		$title = '(ohne Titel #' . (int) $post->ID . ')';
	}

	return sprintf( '%s: %s', $type_label, $title );
}

function ehf_sanitize_post_ids_from_request( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in caller save_post_ehf_template
	if ( ! isset( $_POST[ $key ] ) ) {
		return [];
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
	$ids = wp_unslash( $_POST[ $key ] );
	if ( ! is_array( $ids ) ) {
		$ids = [ $ids ];
	}

	return ehf_normalize_post_ids( $ids );
}

function ehf_normalize_post_ids( $ids ) {
	if ( ! is_array( $ids ) ) {
		return [];
	}

	$ids = array_map( 'absint', $ids );
	$ids = array_filter( $ids );

	return array_values( array_unique( $ids ) );
}

function ehf_is_elementor_editing_context() {
	if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
		return true;
	}

	if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
		return true;
	}

	// SECURITY: Only treat Elementor preview query args as an editing context for authenticated editors.
	if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) ) {
			return true;
		}

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance ) ) {
			$elementor = \Elementor\Plugin::$instance;

			if (
				isset( $elementor->editor ) &&
				method_exists( $elementor->editor, 'is_edit_mode' ) &&
				$elementor->editor->is_edit_mode()
			) {
				return true;
			}

			if (
				isset( $elementor->preview ) &&
				method_exists( $elementor->preview, 'is_preview_mode' ) &&
				$elementor->preview->is_preview_mode()
			) {
				return true;
			}
		}
	}

	return is_singular( 'ehf_template' );
}

function ehf_render_template( $type ) {
	static $is_rendering = false;

	if ( $is_rendering || ehf_is_elementor_editing_context() ) {
		return;
	}

	if ( ! in_array( $type, [ 'header', 'footer' ], true ) ) {
		return;
	}

	if ( ehf_template_was_rendered( $type ) ) {
		return;
	}

	$template_id = ehf_get_template_id_for_type( $type );

	if ( ! $template_id ) {
		return;
	}

	$is_rendering = true;
	ehf_mark_template_rendered( $type );

	if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->frontend ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $template_id, true );
	} else {
		$template = get_post( $template_id );

		if ( $template instanceof WP_Post ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo apply_filters( 'the_content', $template->post_content );
		}
	}

	$is_rendering = false;
}

function ehf_get_template_id_for_type( $type ) {
	if ( ! in_array( $type, [ 'header', 'footer' ], true ) ) {
		return 0;
	}

	static $cache = [];
	$cache_key    = $type . ':' . ehf_get_current_condition_post_id();
	if ( array_key_exists( $cache_key, $cache ) ) {
		return $cache[ $cache_key ];
	}

	$ids = get_posts( [
		'post_type'              => 'ehf_template',
		'post_status'            => 'publish',
		'meta_key'               => '_ehf_template_type',
		'meta_value'             => $type,
		'posts_per_page'         => 50,
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	] );

	$cache[ $cache_key ] = ehf_get_matching_template_id( $ids );
	return $cache[ $cache_key ];
}

function ehf_get_matching_template_id( $template_ids ) {
	$site_wide_match = 0;

	foreach ( $template_ids as $template_id ) {
		$template_id = (int) $template_id;

		if ( ! ehf_template_matches_conditions( $template_id ) ) {
			continue;
		}

		if ( 'specific' === get_post_meta( $template_id, '_ehf_show_on', true ) ) {
			return $template_id;
		}

		if ( ! $site_wide_match ) {
			$site_wide_match = $template_id;
		}
	}

	return $site_wide_match;
}

function ehf_template_was_rendered( $type ) {
	return ! empty( $GLOBALS['ehf_rendered_templates'][ $type ] );
}

function ehf_mark_template_rendered( $type ) {
	if ( ! isset( $GLOBALS['ehf_rendered_templates'] ) || ! is_array( $GLOBALS['ehf_rendered_templates'] ) ) {
		$GLOBALS['ehf_rendered_templates'] = [];
	}

	$GLOBALS['ehf_rendered_templates'][ $type ] = true;
}

function ehf_render_and_disable_elementor_location( $location_manager, $type ) {
	if ( ! in_array( $type, [ 'header', 'footer' ], true ) ) {
		return;
	}

	$template_id = ehf_get_template_id_for_type( $type );

	if ( ! $template_id ) {
		return;
	}

	ehf_render_template( $type );
	ehf_clear_elementor_location_queue( $location_manager, $type );
}

function ehf_clear_elementor_location_queue( $location_manager, $location ) {
	if ( ! is_object( $location_manager ) || ! in_array( $location, [ 'header', 'footer' ], true ) ) {
		return;
	}

	try {
		$reflection = new ReflectionClass( $location_manager );

		if ( ! $reflection->hasProperty( 'locations_queue' ) ) {
			return;
		}

		$property = $reflection->getProperty( 'locations_queue' );
		$property->setAccessible( true );
		$locations_queue = $property->getValue( $location_manager );

		if ( empty( $locations_queue[ $location ] ) || ! is_array( $locations_queue[ $location ] ) ) {
			return;
		}

		foreach ( array_keys( $locations_queue[ $location ] ) as $document_id ) {
			if ( method_exists( $location_manager, 'remove_doc_from_location' ) ) {
				$location_manager->remove_doc_from_location( $location, $document_id );
			} else {
				unset( $locations_queue[ $location ][ $document_id ] );
			}
		}

		if ( ! method_exists( $location_manager, 'remove_doc_from_location' ) ) {
			$property->setValue( $location_manager, $locations_queue );
		}
	} catch ( Exception $exception ) {
		return;
	}
}

function ehf_template_matches_conditions( $template_id ) {
	$current_id    = ehf_get_current_condition_post_id();
	$exclude_posts = ehf_normalize_post_ids( get_post_meta( $template_id, '_ehf_exclude_posts', true ) );

	if ( $current_id && in_array( $current_id, $exclude_posts, true ) ) {
		return false;
	}

	$show_on = get_post_meta( $template_id, '_ehf_show_on', true );

	if ( 'specific' === $show_on ) {
		$include_posts = ehf_normalize_post_ids( get_post_meta( $template_id, '_ehf_include_posts', true ) );

		return $current_id > 0 && in_array( $current_id, $include_posts, true );
	}

	return true;
}

function ehf_get_current_condition_post_id() {
	if ( is_singular() && ! is_singular( 'ehf_template' ) ) {
		return (int) get_queried_object_id();
	}

	if ( is_home() ) {
		return (int) get_option( 'page_for_posts' );
	}

	return 0;
}

function ehf_render_header_footer_fallback() {
	if ( ehf_template_was_rendered( 'header' ) || ehf_is_elementor_editing_context() || ! ehf_get_template_id_for_type( 'header' ) ) {
		return;
	}
	?>
	<div id="ehf-header-fallback">
		<?php ehf_render_template( 'header' ); ?>
	</div>
	<script data-jtc-skip>
		(function() {
			var header = document.getElementById('ehf-header-fallback');
			if (!header || !document.body) return;
			var first = document.body.firstElementChild;
			if (first && first.id === 'wpadminbar') first = first.nextElementSibling;
			if (first && first !== header) document.body.insertBefore(header, first);
		}());
	</script>
	<?php
}

add_filter( 'template_include', static function ( $template ) {
	if (
		is_singular( 'ehf_template' ) &&
		defined( 'ELEMENTOR_PATH' ) &&
		file_exists( ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php' )
	) {
		return ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
	}

	return $template;
}, 99 );

add_action( 'wp_body_open', static function (): void { ehf_render_template( 'header' ); } );
add_action( 'wp_footer', 'ehf_render_header_footer_fallback', 0 );
add_action( 'wp_footer', static function (): void { ehf_render_template( 'footer' ); } );
add_action( 'elementor/theme/before_do_header', static function ( $location_manager ): void { ehf_render_and_disable_elementor_location( $location_manager, 'header' ); }, 0 );
add_action( 'elementor/theme/before_do_footer', static function ( $location_manager ): void { ehf_render_and_disable_elementor_location( $location_manager, 'footer' ); }, 0 );

/* ---------------------------------------------------------------- Responsive Standard-Kit Menu Shortcode [jthf_menu] */

add_shortcode( 'jthf_menu', static function ( $atts ): string {
	$a   = shortcode_atts( [ 'menu' => '', 'align' => 'right' ], $atts );
	$uid = 'jthf-nav-' . wp_rand( 1000, 9999 );

	$args = [
		'echo'        => false,
		'container'   => false,
		'menu_class'  => 'jthf-nav__list',
		'fallback_cb' => static function (): string {
			$pages = get_pages( [ 'sort_column' => 'menu_order,post_title', 'parent' => 0, 'number' => 6 ] );
			$items = '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Startseite', 'jt-header-footer' ) . '</a></li>';
			foreach ( $pages as $p ) {
				if ( (int) $p->ID === (int) get_option( 'page_on_front' ) ) {
					continue;
				}
				$items .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></li>';
			}
			return '<ul class="jthf-nav__list">' . $items . '</ul>';
		},
	];
	if ( ! empty( $a['menu'] ) ) {
		$args['menu'] = sanitize_text_field( (string) $a['menu'] );
	} else {
		$locs = get_nav_menu_locations();
		if ( ! empty( $locs['menu-1'] ) ) {
			$args['theme_location'] = 'menu-1';
		} elseif ( ! empty( $locs['primary'] ) ) {
			$args['theme_location'] = 'primary';
		}
	}

	$menu_html = (string) wp_nav_menu( $args );
	$justify   = 'left' === $a['align'] ? 'flex-start' : ( 'center' === $a['align'] ? 'center' : 'flex-end' );

	static $css_printed = false;
	$style = '';
	if ( ! $css_printed ) {
		$css_printed = true;
		// 100% Standard Kit variables (--e-global-typography-*, --e-global-color-*), zero hardcoded brand colours.
		$style = '<style id="jthf-kit-nav">' .
			'.jthf-nav{position:relative;display:flex;align-items:center;font-family:var(--e-global-typography-text-font-family,inherit);font-weight:var(--e-global-typography-accent-font-weight,var(--e-global-typography-text-font-weight,500));}' .
			'.jthf-nav__list{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;align-items:center;gap:28px;}' .
			'.jthf-nav__list li{position:relative;margin:0;padding:0;}' .
			'.jthf-nav__list a{color:var(--e-global-color-text,inherit);text-decoration:none;padding:6px 0;display:inline-block;transition:color .2s;}' .
			'.jthf-nav__list a:hover,.jthf-nav__list .current-menu-item>a{color:var(--e-global-color-accent,var(--e-global-color-primary,inherit));}' .
			'.jthf-nav__list .sub-menu{display:none;position:absolute;top:100%;left:0;min-width:210px;list-style:none;margin:0;padding:10px 0;background:var(--jtc-bg,#fff);border:1px solid color-mix(in srgb,var(--e-global-color-primary,#111) 12%,transparent);border-radius:8px;box-shadow:0 12px 32px rgba(0,0,0,.1);z-index:999;}' .
			'.jthf-nav__list li:hover>.sub-menu,.jthf-nav__list li:focus-within>.sub-menu{display:block;}' .
			'.jthf-nav__list .sub-menu a{display:block;padding:8px 18px;}' .
			'.jthf-nav__toggle{display:none;appearance:none;background:transparent;border:1px solid color-mix(in srgb,var(--e-global-color-primary,currentColor) 22%,transparent);color:var(--e-global-color-primary,inherit);border-radius:6px;width:42px;height:42px;align-items:center;justify-content:center;cursor:pointer;padding:0;}' .
			'@media(max-width:767px){' .
			'.jthf-nav__toggle{display:inline-flex;}' .
			'.jthf-nav__panel{display:none;position:absolute;top:calc(100% + 12px);right:0;min-width:250px;max-width:90vw;padding:16px 20px;background:var(--jtc-bg,#fff);border:1px solid color-mix(in srgb,var(--e-global-color-primary,#111) 14%,transparent);border-radius:10px;box-shadow:0 16px 40px rgba(0,0,0,.14);z-index:1000;}' .
			'.jthf-nav.is-open .jthf-nav__panel{display:block;}' .
			'.jthf-nav__list{flex-direction:column;align-items:flex-start;gap:12px;}' .
			'.jthf-nav__list .sub-menu{position:static;display:block;border:0;box-shadow:none;padding:6px 0 0 14px;}' .
			'}' .
			'</style>';
	}

	return $style .
		'<nav class="jthf-nav" id="' . esc_attr( $uid ) . '" style="justify-content:' . esc_attr( $justify ) . '" aria-label="Navigation">' .
		'<button type="button" class="jthf-nav__toggle" aria-expanded="false" aria-label="Menü öffnen">' .
		'<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M3 6h18v2H3V6Zm0 5h18v2H3v-2Zm0 5h18v2H3v-2Z"/></svg>' .
		'</button>' .
		'<div class="jthf-nav__panel">' . $menu_html . '</div>' .
		'</nav>' .
		'<script data-jtc-skip>(function(){var n=document.getElementById(' . wp_json_encode( $uid ) . ');if(!n)return;var b=n.querySelector(".jthf-nav__toggle");if(!b)return;b.addEventListener("click",function(){var o=n.classList.toggle("is-open");b.setAttribute("aria-expanded",o?"true":"false");});})();</script>';
} );
