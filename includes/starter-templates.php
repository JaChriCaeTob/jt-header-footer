<?php
/**
 * JT Header/Footer — Ready-to-load Elementor Header & Footer Starter Templates.
 *
 * Design principles:
 * 1. Logo is ALWAYS a native Elementor `image` widget with its link pointing to `home_url('/')`.
 *    - If a Site Logo is configured in WordPress / Elementor Site Settings (`custom_logo` or active kit `site_logo`),
 *      that image attachment is used automatically.
 *    - If NO Site Logo is configured, NO placeholder image is set (`id => '', url => ''`) — just a clean `image`
 *      widget without a chosen image, with the link pointing to the home page.
 * 2. All typography, colours and button styles pull 100% from Elementor's active Standard Kit via `__globals__`.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the Site Logo from WordPress Site Identity (`custom_logo`) or Elementor Site Settings (`site_logo`).
 *
 * @return array{id:int,url:string}|null
 */
function jthf_resolve_site_logo(): ?array {
	$logo_id = (int) get_theme_mod( 'custom_logo', 0 );

	if ( ! $logo_id ) {
		$kit_id = (int) get_option( 'elementor_active_kit', 0 );
		if ( $kit_id > 0 ) {
			$meta = get_post_meta( $kit_id, '_elementor_page_settings', true );
			if ( is_array( $meta ) && ! empty( $meta['site_logo']['id'] ) ) {
				$logo_id = (int) $meta['site_logo']['id'];
			}
		}
	}

	if ( $logo_id > 0 ) {
		$url = wp_get_attachment_url( $logo_id );
		if ( $url ) {
			return [
				'id'  => $logo_id,
				'url' => (string) $url,
			];
		}
	}

	return null;
}

/**Generates a 7-char hex ID matching Elementor's native element ID format. */
function jthf_el_id(): string {
	return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
}

/**
 * Builds the native Elementor `image` widget for the Site Logo with link -> home_url('/').
 * If no site logo is set in Site Settings, `image` has `id => '', url => ''` (no chosen image, link still set).
 */
function jthf_logo_image_widget( ?array $logo, int $width_px = 160 ): array {
	$image_setting = $logo
		? [ 'id' => $logo['id'], 'url' => $logo['url'] ]
		: [ 'id' => '', 'url' => '' ];

	return [
		'id'         => jthf_el_id(),
		'elType'     => 'widget',
		'widgetType' => 'image',
		'settings'   => [
			'image'        => $image_setting,
			'image_size'   => 'full',
			'align'        => 'left',
			'width'        => [ 'unit' => 'px', 'size' => $width_px, 'sizes' => [] ],
			'width_mobile' => [ 'unit' => 'px', 'size' => min( 140, $width_px ), 'sizes' => [] ],
			'link_to'      => 'custom',
			'link'         => [
				'url'               => home_url( '/' ),
				'is_external'       => false,
				'nofollow'          => false,
				'custom_attributes' => '',
			],
		],
		'elements'   => [],
	];
}

/**
 * Collects top-level navigation items from the site's primary WP menu or top-level pages (with clean fallbacks).
 *
 * @return array<int,array{label:string,url:string}>
 */
function jthf_default_nav_links( int $max = 5 ): array {
	$links = [];
	$locs  = get_nav_menu_locations();
	$menu  = $locs['menu-1'] ?? ( $locs['primary'] ?? 0 );
	if ( ! $menu ) {
		$menus = wp_get_nav_menus();
		if ( ! empty( $menus[0]->term_id ) ) {
			$menu = (int) $menus[0]->term_id;
		}
	}
	if ( $menu ) {
		$items = wp_get_nav_menu_items( $menu );
		if ( is_array( $items ) ) {
			foreach ( $items as $it ) {
				if ( 0 === (int) $it->menu_item_parent && ! empty( $it->title ) && ! empty( $it->url ) ) {
					$links[] = [ 'label' => (string) $it->title, 'url' => (string) $it->url ];
					if ( count( $links ) >= $max ) {
						break;
					}
				}
			}
		}
	}

	if ( ! $links ) {
		$links[] = [ 'label' => 'Startseite', 'url' => home_url( '/' ) ];
		$pages   = get_pages( [ 'sort_column' => 'menu_order,post_title', 'parent' => 0, 'number' => $max ] );
		$front   = (int) get_option( 'page_on_front' );
		$legal   = array_filter( [ (int) get_option( 'wp_page_for_privacy_policy' ) ] );
		foreach ( $pages as $p ) {
			$pid   = (int) $p->ID;
			$slug  = strtolower( (string) $p->post_name );
			if ( $pid === $front || in_array( $pid, $legal, true ) || in_array( $slug, [ 'impressum', 'datenschutz', 'agb' ], true ) ) {
				continue;
			}
			$links[] = [ 'label' => (string) $p->post_title, 'url' => (string) get_permalink( $p ) ];
			if ( count( $links ) >= $max ) {
				break;
			}
		}
	}

	if ( count( $links ) < 2 ) {
		$links = [
			[ 'label' => 'Startseite', 'url' => home_url( '/' ) ],
			[ 'label' => 'Leistungen', 'url' => home_url( '/#leistungen' ) ],
			[ 'label' => 'Über uns', 'url' => home_url( '/#ueber-uns' ) ],
			[ 'label' => 'Kontakt', 'url' => home_url( '/kontakt/' ) ],
		];
	}

	return $links;
}

/**
 * Resolves legal links (Impressum, Datenschutz, Cookie-Einstellungen) for footer templates.
 *
 * @return array<int,array{label:string,url:string}>
 */
function jthf_legal_links(): array {
	$privacy = get_privacy_policy_url() ?: home_url( '/datenschutz/' );
	$imprint = home_url( '/impressum/' );
	foreach ( get_pages( [ 'number' => 50 ] ) as $p ) {
		if ( in_array( strtolower( (string) $p->post_name ), [ 'impressum', 'imprint' ], true ) ) {
			$imprint = (string) get_permalink( $p );
			break;
		}
	}
	return [
		[ 'label' => 'Impressum', 'url' => $imprint ],
		[ 'label' => 'Datenschutz', 'url' => $privacy ],
		[ 'label' => 'Cookie-Einstellungen', 'url' => '#jtc-settings' ],
	];
}

/** Builds an Elementor `icon-list` navigation widget (without bullet icons) styled 100% via Standard Kit globals. */
function jthf_link_list_widget( array $links, bool $inline = true, string $align = 'center' ): array {
	$items = [];
	foreach ( $links as $l ) {
		$items[] = [
			'_id'           => jthf_el_id(),
			'text'          => $l['label'],
			'selected_icon' => [ 'value' => '', 'library' => '' ],
			'link'          => [
				'url'               => $l['url'],
				'is_external'       => false,
				'nofollow'          => false,
				'custom_attributes' => '',
			],
		];
	}

	return [
		'id'         => jthf_el_id(),
		'elType'     => 'widget',
		'widgetType' => 'icon-list',
		'settings'   => [
			'view'          => $inline ? 'inline' : 'traditional',
			'icon_list'     => $items,
			'align'         => $align,
			'space_between' => [ 'unit' => 'px', 'size' => $inline ? 28 : 10, 'sizes' => [] ],
			'__globals__'   => [
				'text_color'                 => 'globals/colors?id=text',
				'text_color_hover'           => 'globals/colors?id=accent',
				'icon_typography_typography' => 'globals/typography?id=text',
			],
		],
		'elements'   => [],
	];
}

/** Builds an Elementor `button` widget pulling 100% of its colours, font & radius from the Standard Kit. */
function jthf_kit_button_widget( string $text, string $url, string $align = 'right' ): array {
	return [
		'id'         => jthf_el_id(),
		'elType'     => 'widget',
		'widgetType' => 'button',
		'settings'   => [
			'text'        => $text,
			'align'       => $align,
			'link'        => [
				'url'               => $url,
				'is_external'       => false,
				'nofollow'          => false,
				'custom_attributes' => '',
			],
			'__globals__' => [
				'background_color'      => 'globals/colors?id=accent',
				'typography_typography' => 'globals/typography?id=accent',
			],
		],
		'elements'   => [],
	];
}

/** Catalog of ready-to-load Header & Footer starter templates. */
function jthf_starter_catalog(): array {
	return [
		'header-classic'    => [
			'type'  => 'header',
			'title' => 'Header – Klassisch (Logo · Navigation · CTA)',
			'desc'  => 'Dreispaltiger Flexbox-Header: Website-Logo links (mit Startseiten-Link), horizontale Navigation mittig und Call-to-Action-Button rechts – komplett im Stil des Standard-Kits.',
		],
		'header-minimal'    => [
			'type'  => 'header',
			'title' => 'Header – Minimal (Logo links · Navigation rechts)',
			'desc'  => 'Schlanker, einzeiliger Header mit Website-Logo (Startseiten-Link) auf der linken Seite und klarer Navigation rechts.',
		],
		'header-responsive' => [
			'type'  => 'header',
			'title' => 'Header – Responsives WP-Menü & CTA (inkl. Mobil-Burger)',
			'desc'  => 'Nutzt das WordPress-Hauptmenü ([jthf_menu]) inkl. mobilem Hamburger-Menü, Website-Logo links und Standard-Kit-Button rechts. Funktioniert auch ohne Elementor Pro.',
		],
		'footer-3col'       => [
			'type'  => 'footer',
			'title' => 'Footer – 3 Spalten Klassisch (Logo · Navigation · Rechtliches)',
			'desc'  => 'Übersichtlicher 3-Spalten-Footer mit Website-Logo (Startseiten-Link) & Kurzbeschreibung, Seiten-Links, Rechtlichem (inkl. #jtc-settings Cookie-Link) und Copyright-Zeile.',
		],
		'footer-minimal'    => [
			'type'  => 'footer',
			'title' => 'Footer – Minimal Kompakt (Einzeilig)',
			'desc'  => 'Kompakter einzeiliger Footer mit Website-Logo (Startseiten-Link), Copyright und Links zu Impressum, Datenschutz & Cookie-Einstellungen.',
		],
		'footer-cta-4col'   => [
			'type'  => 'footer',
			'title' => 'Footer – Mit CTA-Banner & 4 Spalten',
			'desc'  => 'Conversion-starker Footer mit vorangestellter Call-to-Action-Box und vier strukturierten Footer-Spalten im Standard-Kit-Design.',
		],
	];
}

/** Builds the Elementor container/widget tree (`_elementor_data`) for a starter template slug. */
function jthf_build_starter_elements( string $slug ): array {
	$logo      = jthf_resolve_site_logo();
	$nav_links = jthf_default_nav_links( 5 );
	$legal     = jthf_legal_links();
	$site_name = get_bloginfo( 'name' ) ?: 'Website';
	$tagline   = get_bloginfo( 'description' ) ?: 'Ihr verlässlicher Partner – persönlich, transparent und kompetent.';
	$year      = gmdate( 'Y' );
	$cta_url   = home_url( '/kontakt/' );

	foreach ( $nav_links as $nl ) {
		if ( stripos( $nl['label'], 'kontakt' ) !== false ) {
			$cta_url = $nl['url'];
			break;
		}
	}

	$heading_widget = static fn( string $text, string $tag = 'h4' ): array => [
		'id'         => jthf_el_id(),
		'elType'     => 'widget',
		'widgetType' => 'heading',
		'settings'   => [
			'title'       => $text,
			'header_size' => $tag,
			'__globals__' => [
				'title_color'           => 'globals/colors?id=primary',
				'typography_typography' => 'globals/typography?id=primary',
			],
		],
		'elements'   => [],
	];

	$text_widget = static fn( string $html, string $align = 'left' ): array => [
		'id'         => jthf_el_id(),
		'elType'     => 'widget',
		'widgetType' => 'text-editor',
		'settings'   => [
			'editor'      => $html,
			'align'       => $align,
			'__globals__' => [
				'text_color'            => 'globals/colors?id=text',
				'typography_typography' => 'globals/typography?id=text',
			],
		],
		'elements'   => [],
	];

	$col = static fn( int $width_pct, array $children, array $extra = [] ): array => [
		'id'       => jthf_el_id(),
		'elType'   => 'container',
		'isInner'  => true,
		'settings' => array_merge( [
			'content_width'        => 'full',
			'width'                => [ 'unit' => '%', 'size' => $width_pct, 'sizes' => [] ],
			'width_mobile'         => [ 'unit' => '%', 'size' => 100, 'sizes' => [] ],
			'flex_direction'       => 'column',
			'flex_gap'             => [ 'unit' => 'px', 'size' => 12, 'column' => '12', 'row' => '12', 'isLinked' => true ],
			'padding'              => [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ],
		], $extra ),
		'elements' => $children,
	];

	switch ( $slug ) {
		case 'header-classic':
			return [
				[
					'id'       => jthf_el_id(),
					'elType'   => 'container',
					'isInner'  => false,
					'settings' => [
						'content_width'          => 'boxed',
						'flex_direction'         => 'row',
						'flex_direction_mobile'  => 'row',
						'flex_wrap_mobile'       => 'wrap',
						'flex_justify_content'   => 'space-between',
						'flex_align_items'       => 'center',
						'flex_gap'               => [ 'unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '14', 'isLinked' => false ],
						'padding'                => [ 'unit' => 'px', 'top' => '18', 'right' => '24', 'bottom' => '18', 'left' => '24', 'isLinked' => false ],
						'border_border'          => 'solid',
						'border_width'           => [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '1', 'left' => '0', 'isLinked' => false ],
						'border_color'           => '#E5E7EB',
						'html_tag'               => 'header',
					],
					'elements' => [
						$col( 22, [ jthf_logo_image_widget( $logo, 155 ) ], [ 'width_mobile' => [ 'unit' => '%', 'size' => 50, 'sizes' => [] ] ] ),
						$col( 56, [ jthf_link_list_widget( $nav_links, true, 'center' ) ], [ 'flex_align_items' => 'center' ] ),
						$col( 22, [ jthf_kit_button_widget( 'Kontakt', $cta_url, 'right' ) ], [ 'flex_align_items' => 'flex-end', 'width_mobile' => [ 'unit' => '%', 'size' => 50, 'sizes' => [] ] ] ),
					],
				],
			];

		case 'header-minimal':
			return [
				[
					'id'       => jthf_el_id(),
					'elType'   => 'container',
					'isInner'  => false,
					'settings' => [
						'content_width'        => 'boxed',
						'flex_direction'       => 'row',
						'flex_wrap_mobile'     => 'wrap',
						'flex_justify_content' => 'space-between',
						'flex_align_items'     => 'center',
						'flex_gap'             => [ 'unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '14', 'isLinked' => false ],
						'padding'              => [ 'unit' => 'px', 'top' => '20', 'right' => '24', 'bottom' => '20', 'left' => '24', 'isLinked' => false ],
						'html_tag'             => 'header',
					],
					'elements' => [
						$col( 30, [ jthf_logo_image_widget( $logo, 160 ) ] ),
						$col( 70, [ jthf_link_list_widget( $nav_links, true, 'right' ) ], [ 'flex_align_items' => 'flex-end' ] ),
					],
				],
			];

		case 'header-responsive':
			return [
				[
					'id'       => jthf_el_id(),
					'elType'   => 'container',
					'isInner'  => false,
					'settings' => [
						'content_width'         => 'boxed',
						'flex_direction'        => 'row',
						'flex_direction_mobile' => 'row',
						'flex_justify_content'  => 'space-between',
						'flex_align_items'      => 'center',
						'flex_gap'              => [ 'unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '12', 'isLinked' => false ],
						'padding'               => [ 'unit' => 'px', 'top' => '18', 'right' => '24', 'bottom' => '18', 'left' => '24', 'isLinked' => false ],
						'border_border'         => 'solid',
						'border_width'          => [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '1', 'left' => '0', 'isLinked' => false ],
						'border_color'          => '#E5E7EB',
						'html_tag'              => 'header',
					],
					'elements' => [
						$col( 25, [ jthf_logo_image_widget( $logo, 155 ) ], [ 'width_mobile' => [ 'unit' => '%', 'size' => 60, 'sizes' => [] ] ] ),
						$col( 55, [
							[
								'id'         => jthf_el_id(),
								'elType'     => 'widget',
								'widgetType' => 'shortcode',
								'settings'   => [ 'shortcode' => '[jthf_menu align="right"]' ],
								'elements'   => [],
							],
						], [ 'flex_align_items' => 'flex-end', 'width_mobile' => [ 'unit' => '%', 'size' => 40, 'sizes' => [] ] ] ),
						$col( 20, [ jthf_kit_button_widget( 'Anfragen', $cta_url, 'right' ) ], [ 'flex_align_items' => 'flex-end', 'hide_mobile' => 'hidden-mobile' ] ),
					],
				],
			];

		case 'footer-minimal':
			return [
				[
					'id'       => jthf_el_id(),
					'elType'   => 'container',
					'isInner'  => false,
					'settings' => [
						'content_width'        => 'boxed',
						'flex_direction'       => 'row',
						'flex_wrap_mobile'     => 'wrap',
						'flex_justify_content' => 'space-between',
						'flex_align_items'     => 'center',
						'flex_gap'             => [ 'unit' => 'px', 'size' => 24, 'column' => '24', 'row' => '16', 'isLinked' => false ],
						'padding'              => [ 'unit' => 'px', 'top' => '32', 'right' => '24', 'bottom' => '32', 'left' => '24', 'isLinked' => false ],
						'border_border'        => 'solid',
						'border_width'         => [ 'unit' => 'px', 'top' => '1', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ],
						'border_color'         => '#E5E7EB',
						'html_tag'             => 'footer',
					],
					'elements' => [
						$col( 25, [ jthf_logo_image_widget( $logo, 140 ) ] ),
						$col( 35, [ $text_widget( '<p>© ' . esc_html( $year . ' ' . $site_name ) . '</p>', 'center' ) ] ),
						$col( 40, [ jthf_link_list_widget( $legal, true, 'right' ) ], [ 'flex_align_items' => 'flex-end' ] ),
					],
				],
			];

		case 'footer-cta-4col':
			return [
				[
					'id'       => jthf_el_id(),
					'elType'   => 'container',
					'isInner'  => false,
					'settings' => [
						'content_width'  => 'boxed',
						'flex_direction' => 'column',
						'flex_gap'       => [ 'unit' => 'px', 'size' => 44, 'column' => '44', 'row' => '44', 'isLinked' => true ],
						'padding'        => [ 'unit' => 'px', 'top' => '56', 'right' => '24', 'bottom' => '32', 'left' => '24', 'isLinked' => false ],
						'border_border'  => 'solid',
						'border_width'   => [ 'unit' => 'px', 'top' => '1', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ],
						'border_color'   => '#E5E7EB',
						'html_tag'       => 'footer',
					],
					'elements' => [
						[
							'id'       => jthf_el_id(),
							'elType'   => 'container',
							'isInner'  => true,
							'settings' => [
								'content_width'        => 'full',
								'flex_direction'       => 'row',
								'flex_wrap_mobile'     => 'wrap',
								'flex_justify_content' => 'space-between',
								'flex_align_items'     => 'center',
								'padding'              => [ 'unit' => 'px', 'top' => '32', 'right' => '32', 'bottom' => '32', 'left' => '32', 'isLinked' => true ],
								'border_border'        => 'solid',
								'border_width'         => [ 'unit' => 'px', 'top' => '1', 'right' => '1', 'bottom' => '1', 'left' => '1', 'isLinked' => true ],
								'border_color'         => '#E5E7EB',
								'border_radius'        => [ 'unit' => 'px', 'top' => '12', 'right' => '12', 'bottom' => '12', 'left' => '12', 'isLinked' => true ],
							],
							'elements' => [
								$col( 70, [
									$heading_widget( 'Bereit für Ihr nächstes Projekt?', 'h3' ),
									$text_widget( '<p>Sprechen Sie uns unverbindlich an – wir beraten Sie gerne persönlich.</p>' ),
								] ),
								$col( 30, [ jthf_kit_button_widget( 'Jetzt Kontakt aufnehmen', $cta_url, 'right' ) ], [ 'flex_align_items' => 'flex-end' ] ),
							],
						],
						[
							'id'       => jthf_el_id(),
							'elType'   => 'container',
							'isInner'  => true,
							'settings' => [
								'content_width'        => 'full',
								'flex_direction'       => 'row',
								'flex_wrap_mobile'     => 'wrap',
								'flex_justify_content' => 'space-between',
								'flex_gap'             => [ 'unit' => 'px', 'size' => 28, 'column' => '28', 'row' => '28', 'isLinked' => true ],
							],
							'elements' => [
								$col( 34, [ jthf_logo_image_widget( $logo, 150 ), $text_widget( '<p>' . esc_html( $tagline ) . '</p>' ) ] ),
								$col( 22, [ $heading_widget( 'Navigation', 'h4' ), jthf_link_list_widget( $nav_links, false, 'left' ) ] ),
								$col( 22, [ $heading_widget( 'Kontakt', 'h4' ), $text_widget( '<p>' . esc_html( get_option( 'admin_email' ) ) . '</p>' ) ] ),
								$col( 22, [ $heading_widget( 'Rechtliches', 'h4' ), jthf_link_list_widget( $legal, false, 'left' ) ] ),
							],
						],
						$col( 100, [ $text_widget( '<p>© ' . esc_html( $year . ' ' . $site_name ) . ' · Alle Rechte vorbehalten.</p>' ) ] ),
					],
				],
			];

		case 'footer-3col':
		default:
			return [
				[
					'id'       => jthf_el_id(),
					'elType'   => 'container',
					'isInner'  => false,
					'settings' => [
						'content_width'  => 'boxed',
						'flex_direction' => 'column',
						'flex_gap'       => [ 'unit' => 'px', 'size' => 36, 'column' => '36', 'row' => '36', 'isLinked' => true ],
						'padding'        => [ 'unit' => 'px', 'top' => '52', 'right' => '24', 'bottom' => '28', 'left' => '24', 'isLinked' => false ],
						'border_border'  => 'solid',
						'border_width'   => [ 'unit' => 'px', 'top' => '1', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ],
						'border_color'   => '#E5E7EB',
						'html_tag'       => 'footer',
					],
					'elements' => [
						[
							'id'       => jthf_el_id(),
							'elType'   => 'container',
							'isInner'  => true,
							'settings' => [
								'content_width'        => 'full',
								'flex_direction'       => 'row',
								'flex_wrap_mobile'     => 'wrap',
								'flex_justify_content' => 'space-between',
								'flex_gap'             => [ 'unit' => 'px', 'size' => 32, 'column' => '32', 'row' => '28', 'isLinked' => false ],
							],
							'elements' => [
								$col( 40, [
									jthf_logo_image_widget( $logo, 155 ),
									$text_widget( '<p>' . esc_html( $tagline ) . '</p>' ),
								] ),
								$col( 30, [
									$heading_widget( 'Navigation', 'h4' ),
									jthf_link_list_widget( $nav_links, false, 'left' ),
								] ),
								$col( 30, [
									$heading_widget( 'Rechtliches', 'h4' ),
									jthf_link_list_widget( $legal, false, 'left' ),
								] ),
							],
						],
						[
							'id'       => jthf_el_id(),
							'elType'   => 'container',
							'isInner'  => true,
							'settings' => [
								'content_width'  => 'full',
								'flex_direction' => 'row',
								'padding'        => [ 'unit' => 'px', 'top' => '18', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ],
								'border_border'  => 'solid',
								'border_width'   => [ 'unit' => 'px', 'top' => '1', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ],
								'border_color'   => '#E5E7EB',
							],
							'elements' => [
								$col( 100, [ $text_widget( '<p>© ' . esc_html( $year . ' ' . $site_name ) . '</p>' ) ] ),
							],
						],
					],
				],
			];
	}
}

/**
 * Creates a new `ehf_template` post from a starter template slug and configures Elementor metadata.
 */
function jthf_create_from_starter( string $slug, string $status = 'draft' ): int {
	$catalog = jthf_starter_catalog();
	if ( ! isset( $catalog[ $slug ] ) ) {
		return 0;
	}
	$def      = $catalog[ $slug ];
	$elements = jthf_build_starter_elements( $slug );
	$status   = 'publish' === $status ? 'publish' : 'draft';

	$post_id = wp_insert_post( [
		'post_type'   => 'ehf_template',
		'post_title'  => $def['title'],
		'post_status' => $status,
	], true );

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		return 0;
	}

	$el_version = defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.25.0';

	update_post_meta( $post_id, '_ehf_template_type', $def['type'] );
	update_post_meta( $post_id, '_ehf_show_on', 'site_wide' );
	update_post_meta( $post_id, '_ehf_include_posts', [] );
	update_post_meta( $post_id, '_ehf_exclude_posts', [] );
	update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $post_id, '_elementor_template_type', 'wp-post' );
	update_post_meta( $post_id, '_elementor_version', $el_version );
	update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $elements, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );

	if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
		try {
			$css = \Elementor\Core\Files\CSS\Post::create( $post_id );
			if ( $css && method_exists( $css, 'update' ) ) {
				$css->update();
			}
		} catch ( \Throwable $e ) { // phpcs:ignore
		}
	}

	return (int) $post_id;
}

/**
 * Updates logo `image` widgets (those pointing to `home_url('/')`) across existing Header/Footer templates
 * with the current Site Settings logo (or clears if none is set).
 */
function jthf_sync_logo_to_existing_templates(): int {
	$logo    = jthf_resolve_site_logo();
	$home    = untrailingslashit( home_url( '/' ) );
	$updated = 0;

	$ids = get_posts( [
		'post_type'      => 'ehf_template',
		'post_status'    => [ 'publish', 'draft', 'private' ],
		'posts_per_page' => 100,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	] );

	$walk = static function ( array &$els ) use ( &$walk, $logo, $home, &$changed ): void {
		foreach ( $els as &$el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( ( $el['widgetType'] ?? '' ) === 'image' ) {
				$link_url = untrailingslashit( (string) ( $el['settings']['link']['url'] ?? '' ) );
				if ( $link_url === $home || '' === $link_url && ( $el['settings']['link_to'] ?? '' ) === 'custom' ) {
					$el['settings']['image']   = $logo ? [ 'id' => $logo['id'], 'url' => $logo['url'] ] : [ 'id' => '', 'url' => '' ];
					$el['settings']['link_to'] = 'custom';
					$el['settings']['link']['url'] = home_url( '/' );
					$changed = true;
				}
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$walk( $el['elements'] );
			}
		}
		unset( $el );
	};

	foreach ( $ids as $post_id ) {
		$raw = get_post_meta( (int) $post_id, '_elementor_data', true );
		$els = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( ! is_array( $els ) ) {
			continue;
		}
		$changed = false;
		$walk( $els );
		if ( $changed ) {
			update_post_meta( (int) $post_id, '_elementor_data', wp_slash( wp_json_encode( $els, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				try {
					\Elementor\Core\Files\CSS\Post::create( (int) $post_id )->update();
				} catch ( \Throwable $e ) { // phpcs:ignore
				}
			}
			$updated++;
		}
	}

	return $updated;
}

/* ---------------------------------------------------------------- Admin UI: "Vorlagen laden" */

add_action( 'admin_menu', static function (): void {
	add_submenu_page(
		'edit.php?post_type=ehf_template',
		'Header/Footer Vorlagen laden',
		'Vorlagen laden',
		'edit_posts',
		'jthf-starters',
		'jthf_render_starters_page'
	);
} );

add_action( 'admin_post_jthf_load_starter', static function (): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'Forbidden', 403 );
	}
	check_admin_referer( 'jthf_load_starter' );

	$slug = sanitize_key( wp_unslash( $_POST['starter'] ?? '' ) );
	$mode = sanitize_key( wp_unslash( $_POST['mode'] ?? 'draft' ) );

	if ( 'sync_logo' === $mode ) {
		$n = jthf_sync_logo_to_existing_templates();
		wp_safe_redirect( admin_url( 'edit.php?post_type=ehf_template&page=jthf-starters&jthf_msg=synced&n=' . $n ) );
		exit;
	}

	$status  = 'publish' === $mode ? 'publish' : 'draft';
	$post_id = jthf_create_from_starter( $slug, $status );
	if ( ! $post_id ) {
		wp_safe_redirect( admin_url( 'edit.php?post_type=ehf_template&page=jthf-starters&jthf_msg=error' ) );
		exit;
	}

	if ( 'elementor' === $mode && did_action( 'elementor/loaded' ) ) {
		wp_safe_redirect( admin_url( 'post.php?post=' . $post_id . '&action=elementor' ) );
		exit;
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=ehf_template&page=jthf-starters&jthf_msg=created&post_id=' . $post_id ) );
	exit;
} );

add_action( 'admin_notices', static function (): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-ehf_template' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px"><p style="margin:0"><strong>Fertige Header- &amp; Footer-Vorlagen:</strong> Mit einem Klick laden – Farben &amp; Schriften kommen direkt aus dem Elementor Standard-Kit, das Logo automatisch aus den Website-Einstellungen.</p><a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=ehf_template&page=jthf-starters' ) ) . '">Vorlagen laden →</a></div>';
} );

function jthf_render_starters_page(): void {
	$logo    = jthf_resolve_site_logo();
	$catalog = jthf_starter_catalog();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$msg     = sanitize_key( $_GET['jthf_msg'] ?? '' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$created = absint( $_GET['post_id'] ?? 0 );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$synced  = absint( $_GET['n'] ?? 0 );
	?>
	<div class="wrap">
		<h1>JT Header/Footer – Vorlagen laden</h1>
		<p style="max-width:760px;color:#50575e;font-size:14px">
			Jede Vorlage übernimmt <strong>alle Farben, Schriften und Button-Stile aus dem aktiven Elementor Standard-Kit</strong>.
			Das Logo ist immer ein normales <strong>Elementor Bild-Element mit Link zur Startseite</strong> (<code><?php echo esc_html( home_url( '/' ) ); ?></code>) und zieht das Bild aus den Website-Einstellungen.
		</p>

		<?php if ( 'created' === $msg && $created ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				Vorlage angelegt: <strong><?php echo esc_html( get_the_title( $created ) ); ?></strong>.
				<?php if ( did_action( 'elementor/loaded' ) ) : ?>
					<a class="button button-small button-primary" style="margin-left:8px" href="<?php echo esc_url( admin_url( 'post.php?post=' . $created . '&action=elementor' ) ); ?>">Mit Elementor bearbeiten</a>
				<?php endif; ?>
				<a class="button button-small" style="margin-left:4px" href="<?php echo esc_url( admin_url( 'post.php?post=' . $created . '&action=edit' ) ); ?>">Anzeigebedingungen</a>
			</p></div>
		<?php elseif ( 'synced' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p>Website-Logo in <?php echo (int) $synced; ?> bestehenden Template(s) aktualisiert.</p></div>
		<?php elseif ( 'error' === $msg ) : ?>
			<div class="notice notice-error is-dismissible"><p>Vorlage konnte nicht erstellt werden.</p></div>
		<?php endif; ?>

		<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 18px;margin:16px 0 22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;max-width:1120px">
			<div style="display:flex;align-items:center;gap:14px">
				<?php if ( $logo ) : ?>
					<img src="<?php echo esc_url( $logo['url'] ); ?>" alt="" style="max-height:42px;max-width:140px;object-fit:contain;background:#f6f7f7;padding:6px;border-radius:6px;border:1px solid #e2e4e7">
					<div>
						<strong>✓ Website-Logo erkannt</strong><br>
						<span style="color:#50575e;font-size:13px">Wird beim Laden automatisch in das Bild-Element eingesetzt (Link → Startseite).</span>
					</div>
				<?php else : ?>
					<div>
						<strong>Kein Website-Logo in den Website-Einstellungen gesetzt</strong><br>
						<span style="color:#50575e;font-size:13px">Es wird ein leeres Bild-Element (ohne gewähltes Bild) mit gesetztem Link zur Startseite eingefügt.</span>
					</div>
				<?php endif; ?>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0">
				<input type="hidden" name="action" value="jthf_load_starter">
				<input type="hidden" name="mode" value="sync_logo">
				<?php wp_nonce_field( 'jthf_load_starter' ); ?>
				<button type="submit" class="button">Logo in bestehenden Templates aktualisieren</button>
			</form>
		</div>

		<?php foreach ( [ 'header' => 'Header-Vorlagen', 'footer' => 'Footer-Vorlagen' ] as $group_type => $group_label ) : ?>
			<h2 style="margin-top:24px"><?php echo esc_html( $group_label ); ?></h2>
			<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:16px;max-width:1120px">
				<?php foreach ( $catalog as $slug => $item ) : ?>
					<?php if ( $item['type'] !== $group_type ) continue; ?>
					<div style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px 20px;display:flex;flex-direction:column;justify-content:space-between;gap:14px">
						<div>
							<span style="display:inline-block;padding:2px 9px;border-radius:99px;font-size:11px;font-weight:600;text-transform:uppercase;background:<?php echo 'header' === $group_type ? '#e0f2fe;color:#075985' : '#ede9fe;color:#4c1d95'; ?>">
								<?php echo esc_html( $group_type ); ?>
							</span>
							<h3 style="margin:10px 0 6px;font-size:15px"><?php echo esc_html( $item['title'] ); ?></h3>
							<p style="margin:0;color:#50575e;font-size:13px;line-height:1.5"><?php echo esc_html( $item['desc'] ); ?></p>
						</div>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;flex-wrap:wrap;gap:8px;margin:0">
							<input type="hidden" name="action" value="jthf_load_starter">
							<input type="hidden" name="starter" value="<?php echo esc_attr( $slug ); ?>">
							<?php wp_nonce_field( 'jthf_load_starter' ); ?>
							<button type="submit" name="mode" value="draft" class="button">Als Entwurf laden</button>
							<?php if ( did_action( 'elementor/loaded' ) ) : ?>
								<button type="submit" name="mode" value="elementor" class="button button-primary">Laden &amp; in Elementor öffnen</button>
							<?php else : ?>
								<button type="submit" name="mode" value="publish" class="button button-primary">Laden &amp; aktivieren</button>
							<?php endif; ?>
						</form>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}
