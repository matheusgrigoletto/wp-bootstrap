<?php
/**
 * SEO, Open Graph, Twitter Card, Schema.org (JSON-LD) e Favicons (front, wp-admin e login).
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Emite os links de favicon, apple-touch-icon, manifest e theme-color
 * no front-end, wp-admin e tela de login.
 */
function {{PHP_PREFIX}}_render_favicons(): void {
	$base = {{CONST_PREFIX}}_THEME_URI . '/assets/icons';
	$ver  = {{PHP_PREFIX}}_asset_version( 'assets/icons/favicon.svg' );

	echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( $base . '/favicon.svg?ver=' . $ver ) . '">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $base . '/favicon-32x32.png?ver=' . $ver ) . '">' . "\n";
	echo '<link rel="icon" type="image/png" sizes="16x16" href="' . esc_url( $base . '/favicon-16x16.png?ver=' . $ver ) . '">' . "\n";
	echo '<link rel="shortcut icon" href="' . esc_url( $base . '/favicon.ico?ver=' . $ver ) . '">' . "\n";
	echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $base . '/apple-touch-icon.png?ver=' . $ver ) . '">' . "\n";
	echo '<link rel="manifest" href="' . esc_url( $base . '/site.webmanifest?ver=' . $ver ) . '">' . "\n";
	echo '<meta name="theme-color" content="{{THEME_COLOR}}">' . "\n";
	echo '<meta name="msapplication-TileColor" content="{{THEME_COLOR}}">' . "\n";
}
add_action( 'wp_head', '{{PHP_PREFIX}}_render_favicons', 2 );
add_action( 'admin_head', '{{PHP_PREFIX}}_render_favicons', 2 );
add_action( 'login_head', '{{PHP_PREFIX}}_render_favicons', 2 );

/**
 * Resolve metadados SEO e Open Graph da página atual com fallbacks seguros.
 *
 * @return array<string, string>
 */
function {{PHP_PREFIX}}_get_seo_context(): array {
	$front_id      = (int) get_option( 'page_on_front' );
	$site          = get_bloginfo( 'name' );
	$default_title = '{{CLIENT_NAME}}';
	$default_desc  = get_bloginfo( 'description' );
	$default_og    = set_url_scheme( {{CONST_PREFIX}}_THEME_URI . '/assets/brand/og-image.jpg' );
	$default_alt   = '{{CLIENT_NAME}}';

	$seo_title   = {{PHP_PREFIX}}_get_meta( $front_id, '_{{PHP_PREFIX}}_seo_title', $default_title );
	$description = {{PHP_PREFIX}}_get_meta( $front_id, '_{{PHP_PREFIX}}_meta_description', $default_desc );
	$og_title    = {{PHP_PREFIX}}_get_meta( $front_id, '_{{PHP_PREFIX}}_og_title', $seo_title );
	$og_desc     = {{PHP_PREFIX}}_get_meta( $front_id, '_{{PHP_PREFIX}}_og_description', $description );
	$og_image    = {{PHP_PREFIX}}_get_meta( $front_id, '_{{PHP_PREFIX}}_og_image', $default_og );
	$og_alt      = {{PHP_PREFIX}}_get_meta( $front_id, '_{{PHP_PREFIX}}_og_image_alt', $default_alt );
	$canonical   = home_url( '/' );
	$og_type     = 'website';

	if ( is_404() ) {
		$seo_title = sprintf( '%s · %s', __( 'Página não encontrada', '{{THEME_SLUG}}' ), $site );
		$og_title  = $seo_title;
		$canonical = '';
	} elseif ( is_home() && ! is_front_page() ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		$blog_title    = $posts_page_id ? get_the_title( $posts_page_id ) : __( 'Blog', '{{THEME_SLUG}}' );
		$seo_title     = sprintf( '%s · %s', $blog_title, $site );
		$og_title      = $seo_title;
		$canonical     = $posts_page_id ? (string) get_permalink( $posts_page_id ) : home_url( '/' );

		if ( $posts_page_id ) {
			$blog_excerpt = get_the_excerpt( $posts_page_id );
			if ( is_string( $blog_excerpt ) && '' !== trim( $blog_excerpt ) ) {
				$description = wp_strip_all_tags( $blog_excerpt );
				$og_desc     = $description;
			}
			$blog_thumb = get_the_post_thumbnail_url( $posts_page_id, 'full' );
			if ( is_string( $blog_thumb ) && '' !== $blog_thumb ) {
				$og_image = $blog_thumb;
			}
		}
	} elseif ( is_archive() ) {
		$archive_title = wp_strip_all_tags( get_the_archive_title() );
		$seo_title     = sprintf( '%s · %s', $archive_title, $site );
		$og_title      = $seo_title;

		$archive_desc = wp_strip_all_tags( get_the_archive_description() );
		if ( '' !== trim( $archive_desc ) ) {
			$description = trim( $archive_desc );
			$og_desc     = $description;
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term_link = get_term_link( get_queried_object() );
			$canonical = is_string( $term_link ) ? $term_link : '';
		} elseif ( is_post_type_archive() ) {
			$pt        = get_query_var( 'post_type' );
			$pt_slug   = is_array( $pt ) ? (string) reset( $pt ) : (string) $pt;
			$pt_link   = '' !== $pt_slug ? get_post_type_archive_link( $pt_slug ) : '';
			$canonical = is_string( $pt_link ) ? $pt_link : '';
		} elseif ( is_author() ) {
			$canonical = get_author_posts_url( get_queried_object_id() );
		} elseif ( is_day() ) {
			$canonical = get_day_link( (int) get_query_var( 'year' ), (int) get_query_var( 'monthnum' ), (int) get_query_var( 'day' ) );
		} elseif ( is_month() ) {
			$canonical = get_month_link( (int) get_query_var( 'year' ), (int) get_query_var( 'monthnum' ) );
		} elseif ( is_year() ) {
			$canonical = get_year_link( (int) get_query_var( 'year' ) );
		} else {
			$canonical = '';
		}
	} elseif ( ! is_front_page() && is_singular() ) {
		$post_id   = get_queried_object_id();
		$seo_title = sprintf( '%s · %s', get_the_title( $post_id ), $site );
		$og_title  = $seo_title;
		$canonical = (string) get_permalink( $post_id );
		$og_type   = 'article';

		$excerpt = get_the_excerpt( $post_id );
		if ( is_string( $excerpt ) && '' !== trim( $excerpt ) ) {
			$description = wp_strip_all_tags( $excerpt );
			$og_desc     = $description;
		}

		$thumb = get_the_post_thumbnail_url( $post_id, 'full' );
		if ( is_string( $thumb ) && '' !== $thumb ) {
			$og_image = $thumb;
			$thumb_id = get_post_thumbnail_id( $post_id );
			if ( $thumb_id ) {
				$thumb_alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
				if ( '' !== trim( $thumb_alt ) ) {
					$og_alt = trim( $thumb_alt );
				}
			}
		}
	}

	if ( is_string( $og_image ) && '' !== $og_image ) {
		$og_image = set_url_scheme( $og_image );
	}

	return array(
		'site_name'   => $site ? $site : '{{CLIENT_NAME}}',
		'title'       => (string) $seo_title,
		'description' => (string) $description,
		'og_title'    => (string) $og_title,
		'og_desc'     => (string) $og_desc,
		'og_image'    => (string) $og_image,
		'og_alt'      => (string) $og_alt,
		'og_type'     => $og_type,
		'canonical'   => (string) $canonical,
	);
}

/**
 * Controla a tag <title> na página inicial, blog, arquivos e 404.
 *
 * @param string $title Título atual.
 * @return string
 */
function {{PHP_PREFIX}}_filter_document_title( $title ) {
	if ( is_front_page() || is_404() || is_home() || is_archive() ) {
		$seo = {{PHP_PREFIX}}_get_seo_context();
		return $seo['title'];
	}

	return $title;
}
add_filter( 'pre_get_document_title', '{{PHP_PREFIX}}_filter_document_title' );

/**
 * Emite SEO, Canonical, Open Graph, Twitter Card e Schema.org JSON-LD.
 */
function {{PHP_PREFIX}}_render_seo_tags(): void {
	$seo = {{PHP_PREFIX}}_get_seo_context();

	if ( '' !== $seo['description'] ) {
		echo '<meta name="description" content="' . esc_attr( $seo['description'] ) . '">' . "\n";
	}

	echo is_404()
		? '<meta name="robots" content="noindex, follow">' . "\n"
		: '<meta name="robots" content="index, follow, max-image-preview:large">' . "\n";

	if ( '' !== $seo['canonical'] ) {
		echo '<link rel="canonical" href="' . esc_url( $seo['canonical'] ) . '">' . "\n";
	}

	echo '<meta property="og:locale" content="pt_BR">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $seo['og_type'] ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $seo['site_name'] ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $seo['og_title'] ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $seo['og_desc'] ) . '">' . "\n";

	if ( '' !== $seo['canonical'] ) {
		echo '<meta property="og:url" content="' . esc_url( $seo['canonical'] ) . '">' . "\n";
	}

	if ( '' !== $seo['og_image'] ) {
		echo '<meta property="og:image" content="' . esc_url( $seo['og_image'] ) . '">' . "\n";
		echo '<meta property="og:image:width" content="1200">' . "\n";
		echo '<meta property="og:image:height" content="630">' . "\n";
		echo '<meta property="og:image:alt" content="' . esc_attr( $seo['og_alt'] ) . '">' . "\n";
	}

	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $seo['og_title'] ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $seo['og_desc'] ) . '">' . "\n";

	if ( '' !== $seo['og_image'] ) {
		echo '<meta name="twitter:image" content="' . esc_url( $seo['og_image'] ) . '">' . "\n";
		echo '<meta name="twitter:image:alt" content="' . esc_attr( $seo['og_alt'] ) . '">' . "\n";
	}

	if ( is_front_page() ) {
		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Organization',
			'name'        => $seo['site_name'],
			'url'         => home_url( '/' ),
			'logo'        => set_url_scheme( {{CONST_PREFIX}}_THEME_URI . '/assets/icons/icon-512.png' ),
			'image'       => $seo['og_image'],
			'description' => $seo['description'],
			'email'       => '{{CONTACT_EMAIL}}',
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	} elseif ( is_singular( 'post' ) ) {
		$post_id     = get_queried_object_id();
		$author_id   = (int) get_post_field( 'post_author', $post_id );
		$author_name = $author_id ? get_the_author_meta( 'display_name', $author_id ) : $seo['site_name'];
		$logo_url    = set_url_scheme( {{CONST_PREFIX}}_THEME_URI . '/assets/icons/icon-512.png' );

		$schema = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'headline'         => wp_strip_all_tags( get_the_title( $post_id ) ),
			'description'      => $seo['description'],
			'image'            => $seo['og_image'],
			'datePublished'    => get_the_date( DATE_W3C, $post_id ),
			'dateModified'     => get_the_modified_date( DATE_W3C, $post_id ),
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => $seo['canonical'],
			),
			'author'           => array(
				'@type' => 'Person',
				'name'  => '' !== trim( (string) $author_name ) ? (string) $author_name : $seo['site_name'],
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => $seo['site_name'],
				'logo'  => array(
					'@type' => 'ImageObject',
					'url'   => $logo_url,
				),
			),
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', '{{PHP_PREFIX}}_render_seo_tags', 1 );

remove_action( 'wp_head', 'rel_canonical' );
