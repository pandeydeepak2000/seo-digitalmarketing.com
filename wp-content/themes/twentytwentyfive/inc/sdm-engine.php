<?php
/**
 * SEO Digital Marketing (SDM) theme engine.
 *
 * - Assets (fonts, CSS, deferred JS) with real cache-busting versions
 * - SEO meta, Open Graph, Twitter cards, JSON-LD (BlogPosting, Breadcrumb, FAQPage, WebSite, Organization)
 * - Shortcodes used by the block templates: breadcrumbs, post meta, share bar, author box, related posts, CTA
 * - Reading-time badges on cards
 * - IndexNow pings (Bing, Yandex, Seznam, Naver…) whenever a post is published/updated
 * - Security hardening
 *
 * @package twentytwentyfive
 */

defined( 'ABSPATH' ) || exit;

const SDM_SITE_NAME = 'SEO Digital Marketing';

/* ------------------------------------------------------------------------
 * 1. Security hardening
 * --------------------------------------------------------------------- */
add_filter( 'xmlrpc_enabled', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// Block ?author=N username enumeration.
if ( ! is_admin() && isset( $_REQUEST['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	wp_safe_redirect( home_url( '/' ), 301 );
	exit;
}

// Hide the WordPress version from core asset URLs, but keep our own theme
// asset versions so browsers pick up CSS/JS changes after a deploy.
function sdm_strip_core_ver( $src ) {
	if ( strpos( $src, '?ver=' ) && false === strpos( $src, '/themes/' ) ) {
		$src = remove_query_arg( 'ver', $src );
	}
	return $src;
}
add_filter( 'style_loader_src', 'sdm_strip_core_ver', 9999 );
add_filter( 'script_loader_src', 'sdm_strip_core_ver', 9999 );

// Don't expose usernames in the XML sitemap or REST user list.
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

/* ------------------------------------------------------------------------
 * 2. Assets
 * --------------------------------------------------------------------- */
function sdm_asset_ver( $rel ) {
	$path = get_parent_theme_file_path( $rel );
	return file_exists( $path ) ? (string) filemtime( $path ) : '2.0.0';
}

function sdm_enqueue_assets() {
	wp_enqueue_style( 'sdm-fonts', 'https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'sdm-premium', get_parent_theme_file_uri( 'assets/css/sdm-premium.css' ), array( 'twentytwentyfive-style' ), sdm_asset_ver( 'assets/css/sdm-premium.css' ) );
	wp_enqueue_script(
		'sdm-app',
		get_parent_theme_file_uri( 'assets/js/sdm-app.js' ),
		array(),
		sdm_asset_ver( 'assets/js/sdm-app.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sdm_enqueue_assets', 99 );

function sdm_resource_hints() {
	echo "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n";
	echo "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n";
	echo "<link rel=\"preconnect\" href=\"https://www.googletagmanager.com\">\n";
	echo '<meta name="theme-color" content="#050914">' . "\n";
}
add_action( 'wp_head', 'sdm_resource_hints', 0 );

/* ------------------------------------------------------------------------
 * 3. Google Analytics 4 (G-KR15LDWH9J)
 * --------------------------------------------------------------------- */
function sdm_google_analytics_tracking() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) || is_user_logged_in() ) {
		return; // Don't pollute GA4 with dev or admin visits.
	}
	?>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-KR15LDWH9J"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-KR15LDWH9J');
</script>
	<?php
}
add_action( 'wp_head', 'sdm_google_analytics_tracking', 1 );

/* ------------------------------------------------------------------------
 * 4. Helpers
 * --------------------------------------------------------------------- */
function sdm_logo_url() {
	return home_url( '/wp-content/uploads/sdm-nav-logo.jpg' );
}

function sdm_default_og_image() {
	$url = get_option( 'sdm_og_default_url' );
	return $url ? $url : sdm_logo_url();
}

function sdm_reading_time( $post_id ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post_id ) ) );
	return max( 1, (int) ceil( $words / 220 ) );
}

function sdm_post_description( $post_id ) {
	$desc = get_post_meta( $post_id, '_sdm_meta_description', true );
	if ( ! $desc ) {
		$desc = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $post_id ) ) ), 28, '…' );
	}
	return trim( wp_strip_all_tags( $desc ) );
}

function sdm_primary_category( $post_id ) {
	$cats = get_the_category( $post_id );
	return $cats ? $cats[0] : null;
}

/* ------------------------------------------------------------------------
 * 5. SEO meta + JSON-LD
 * --------------------------------------------------------------------- */
function sdm_json_ld( $data ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}

function sdm_inject_seo_meta() {
	$site_domain  = home_url( '/' );
	$default_desc = 'Practical SEO, AI search (GEO), local SEO, technical SEO and traffic-growth guides from SEO Digital Marketing — step-by-step playbooks to rank on Google, Google Maps, ChatGPT and beyond.';
	$out          = array();

	if ( is_search() || is_404() ) {
		echo '<meta name="robots" content="noindex, follow" />' . "\n";
		return;
	}
	echo '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />' . "\n";

	$publisher = array(
		'@type' => 'Organization',
		'name'  => SDM_SITE_NAME,
		'url'   => $site_domain,
		'logo'  => array(
			'@type' => 'ImageObject',
			'url'   => sdm_logo_url(),
		),
	);

	if ( is_singular() ) {
		$id        = get_queried_object_id();
		$title     = get_the_title( $id );
		$desc      = sdm_post_description( $id );
		$canonical = get_permalink( $id );
		$thumb_id  = get_post_thumbnail_id( $id );
		$img       = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'full' ) : null;
		$image_url = $img ? $img[0] : sdm_default_og_image();
		$cat       = sdm_primary_category( $id );
		$is_post   = is_singular( 'post' );

		$out = array(
			'description'         => $desc,
			'og:type'             => $is_post ? 'article' : 'website',
			'og:title'            => $title,
			'og:description'      => $desc,
			'og:url'              => $canonical,
			'og:image'            => $image_url,
			'og:image:width'      => $img ? $img[1] : '',
			'og:image:height'     => $img ? $img[2] : '',
			'og:image:alt'        => $thumb_id ? get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) : $title,
			'twitter:card'        => 'summary_large_image',
			'twitter:title'       => $title,
			'twitter:description' => $desc,
			'twitter:image'       => $image_url,
		);
		if ( $is_post ) {
			$out['article:published_time'] = get_the_date( 'c', $id );
			$out['article:modified_time']  = get_the_modified_date( 'c', $id );
			$out['article:section']        = $cat ? $cat->name : '';
		}
		sdm_print_meta( $canonical, $out );

		if ( $is_post ) {
			$tags = wp_get_post_tags( $id, array( 'fields' => 'names' ) );
			sdm_json_ld(
				array(
					'@context'         => 'https://schema.org',
					'@type'            => 'BlogPosting',
					'headline'         => $title,
					'description'      => $desc,
					'image'            => array( $image_url ),
					'datePublished'    => get_the_date( 'c', $id ),
					'dateModified'     => get_the_modified_date( 'c', $id ),
					'wordCount'        => str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $id ) ) ),
					'keywords'         => implode( ', ', $tags ),
					'articleSection'   => $cat ? $cat->name : '',
					'inLanguage'       => 'en',
					'mainEntityOfPage' => array(
						'@type' => 'WebPage',
						'@id'   => $canonical,
					),
					'author'           => array(
						'@type' => 'Organization',
						'name'  => 'SDM Editorial Team',
						'url'   => home_url( '/about-us/' ),
					),
					'publisher'        => $publisher,
				)
			);
			$crumbs = array(
				array(
					'@type'    => 'ListItem',
					'position' => 1,
					'name'     => 'Home',
					'item'     => $site_domain,
				),
			);
			if ( $cat ) {
				$crumbs[] = array(
					'@type'    => 'ListItem',
					'position' => 2,
					'name'     => $cat->name,
					'item'     => get_category_link( $cat ),
				);
			}
			$crumbs[] = array(
				'@type'    => 'ListItem',
				'position' => count( $crumbs ) + 1,
				'name'     => $title,
				'item'     => $canonical,
			);
			sdm_json_ld(
				array(
					'@context'        => 'https://schema.org',
					'@type'           => 'BreadcrumbList',
					'itemListElement' => $crumbs,
				)
			);

			$faq = json_decode( (string) get_post_meta( $id, '_sdm_faq', true ), true );
			if ( is_array( $faq ) && $faq ) {
				$items = array();
				foreach ( $faq as $f ) {
					if ( empty( $f['q'] ) || empty( $f['a'] ) ) {
						continue;
					}
					$items[] = array(
						'@type'          => 'Question',
						'name'           => $f['q'],
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $f['a'],
						),
					);
				}
				if ( $items ) {
					sdm_json_ld(
						array(
							'@context'   => 'https://schema.org',
							'@type'      => 'FAQPage',
							'mainEntity' => $items,
						)
					);
				}
			}
		}
		return;
	}

	// Home, categories, tags, other archives.
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	if ( is_category() || is_tag() ) {
		$term      = get_queried_object();
		$canonical = get_term_link( $term );
		$title     = $term->name . ' Guides | ' . SDM_SITE_NAME;
		$desc      = $term->description ? wp_strip_all_tags( $term->description ) : 'Expert ' . $term->name . ' guides, checklists and strategies from ' . SDM_SITE_NAME . '.';
	} else {
		$canonical = home_url( '/' );
		$title     = SDM_SITE_NAME . ' | SEO, AI Search & Organic Growth Guides';
		$desc      = $default_desc;
	}
	if ( $paged > 1 ) {
		$canonical = trailingslashit( $canonical ) . 'page/' . $paged . '/';
	}
	sdm_print_meta(
		$canonical,
		array(
			'description'         => $desc,
			'og:type'             => 'website',
			'og:title'            => $title,
			'og:description'      => $desc,
			'og:url'              => $canonical,
			'og:image'            => sdm_default_og_image(),
			'twitter:card'        => 'summary_large_image',
			'twitter:title'       => $title,
			'twitter:description' => $desc,
			'twitter:image'       => sdm_default_og_image(),
		)
	);

	if ( is_front_page() || is_home() ) {
		sdm_json_ld(
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'WebSite',
				'name'            => SDM_SITE_NAME,
				'url'             => $site_domain,
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => home_url( '/?s={search_term_string}' ),
					'query-input' => 'required name=search_term_string',
				),
			)
		);
		sdm_json_ld(
			array_merge(
				array( '@context' => 'https://schema.org' ),
				$publisher,
				array(
					'description' => $default_desc,
					'knowsAbout'  => array( 'Search Engine Optimization', 'Generative Engine Optimization', 'Local SEO', 'Technical SEO', 'Core Web Vitals', 'Link Building', 'Content Marketing' ),
				)
			)
		);
	}
}
add_action( 'wp_head', 'sdm_inject_seo_meta', 2 );

function sdm_print_meta( $canonical, $tags ) {
	// Core prints rel=canonical on singular pages; avoid a duplicate there.
	if ( ! is_singular() ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
	}
	echo '<meta property="og:locale" content="en_US" />' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( SDM_SITE_NAME ) . '" />' . "\n";
	foreach ( $tags as $key => $val ) {
		if ( '' === $val || null === $val ) {
			continue;
		}
		$attr = ( 0 === strpos( $key, 'og:' ) || 0 === strpos( $key, 'article:' ) ) ? 'property' : 'name';
		echo '<meta ' . $attr . '="' . esc_attr( $key ) . '" content="' . esc_attr( $val ) . '" />' . "\n"; // phpcs:ignore
	}
}

// Category <title> reads better with "Guides".
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_category() ) {
			$parts['title'] = single_cat_title( '', false ) . ' Guides';
		}
		if ( ( is_front_page() || is_home() ) && ! is_paged() ) {
			$parts['tagline'] = 'SEO, AI Search & Organic Growth Guides';
		}
		return $parts;
	}
);

/* ------------------------------------------------------------------------
 * 6. Cards: reading time next to the date
 * --------------------------------------------------------------------- */
add_filter(
	'render_block_core/post-date',
	function ( $html, $block, $instance ) {
		if ( empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'sdm-card-date' ) ) {
			return $html;
		}
		$pid = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID();
		$min = sdm_reading_time( $pid );
		return preg_replace( '#</div>\s*$#', '<span class="sdm-readtime">' . $min . ' min read</span></div>', $html, 1 );
	},
	10,
	3
);

/* ------------------------------------------------------------------------
 * 7. Shortcodes used by templates (expanded before blocks render, so they
 *    rely on the queried object rather than the loop's global $post).
 * --------------------------------------------------------------------- */
add_shortcode(
	'sdm_breadcrumbs',
	function () {
		$sep  = '<span aria-hidden="true">/</span>';
		$html = '<nav class="sdm-breadcrumbs" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">Home</a>';
		if ( is_singular( 'post' ) ) {
			$cat = sdm_primary_category( get_queried_object_id() );
			if ( $cat ) {
				$html .= $sep . '<a href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
			}
		} elseif ( is_page() ) {
			$html .= $sep . '<span style="margin:0">' . esc_html( get_the_title( get_queried_object_id() ) ) . '</span>';
		} elseif ( is_category() ) {
			$html .= $sep . '<span style="margin:0">Category</span>';
		}
		return $html . '</nav>';
	}
);

add_shortcode(
	'sdm_post_meta',
	function () {
		$id       = get_queried_object_id();
		$pub      = get_the_date( 'M j, Y', $id );
		$mod      = get_the_modified_date( 'M j, Y', $id );
		$updated  = ( get_the_modified_date( 'U', $id ) - get_the_date( 'U', $id ) ) > DAY_IN_SECONDS;
		$dot      = '<span class="sdm-dot" aria-hidden="true"></span>';
		$html     = '<div class="sdm-meta">';
		$html    .= '<span><img src="' . esc_url( sdm_logo_url() ) . '" alt="" width="34" height="34" /> By <strong>SDM Editorial Team</strong></span>' . $dot;
		$html    .= '<span><time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( $pub ) . '</time></span>' . $dot;
		if ( $updated ) {
			$html .= '<span>Updated <time datetime="' . esc_attr( get_the_modified_date( 'c', $id ) ) . '">' . esc_html( $mod ) . '</time></span>' . $dot;
		}
		$html .= '<span>⏱ ' . sdm_reading_time( $id ) . ' min read</span>';
		return $html . '</div>';
	}
);

function sdm_svg( $name ) {
	$p = array(
		'wa'   => 'M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.3-.7.3-1.3.2-1.4-.1-.2-.3-.3-.6-.4zM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.5 0-3-.4-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2z',
		'x'    => 'M18.2 2.3h3.4l-7.4 8.4 8.7 11.5h-6.8l-5.3-7-6.1 7H1.3l7.9-9L.8 2.3h7l4.8 6.4 5.6-6.4zm-1.2 17.9h1.9L7.1 4.2H5.1L17 20.2z',
		'in'   => 'M20.5 2h-17A1.5 1.5 0 0 0 2 3.5v17A1.5 1.5 0 0 0 3.5 22h17a1.5 1.5 0 0 0 1.5-1.5v-17A1.5 1.5 0 0 0 20.5 2zM8 19H5v-9h3v9zM6.5 8.3a1.8 1.8 0 1 1 0-3.5 1.8 1.8 0 0 1 0 3.5zM19 19h-3v-4.4c0-1 0-2.4-1.5-2.4S12.8 13.4 12.8 14.5V19h-3v-9h2.9v1.2c.4-.7 1.4-1.5 2.9-1.5 3.1 0 3.6 2 3.6 4.7V19z',
		'fb'   => 'M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z',
		'tg'   => 'M21.9 4.3 18.7 19.4c-.2 1-.9 1.3-1.7.8l-4.8-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.9 8.9-8c.4-.3-.1-.5-.6-.2L6.5 13.2l-4.7-1.5c-1-.3-1-1 .2-1.5L20.5 3c.9-.3 1.6.2 1.4 1.3z',
		'rd'   => 'M22 12.1a2.2 2.2 0 0 0-3.7-1.6 10.8 10.8 0 0 0-5.8-1.8l1-4.6 3.2.7a1.6 1.6 0 1 0 .2-1l-3.6-.8a.5.5 0 0 0-.6.4l-1.1 5.3a10.8 10.8 0 0 0-5.9 1.8 2.2 2.2 0 1 0-2.4 3.6v.6c0 3.3 3.8 6 8.6 6s8.6-2.7 8.6-6v-.6a2.2 2.2 0 0 0 1.5-2zM7.5 13.6a1.6 1.6 0 1 1 3.2 0 1.6 1.6 0 0 1-3.2 0zm8.9 4.2a5.8 5.8 0 0 1-4.4 1.4 5.8 5.8 0 0 1-4.4-1.4.4.4 0 0 1 .6-.6 4.9 4.9 0 0 0 3.8 1.2 4.9 4.9 0 0 0 3.8-1.2.4.4 0 0 1 .6.6zm-.3-2.6a1.6 1.6 0 1 1 0-3.2 1.6 1.6 0 0 1 0 3.2z',
		'pin'  => 'M12 2a10 10 0 0 0-3.6 19.3c-.1-.8-.2-2 0-2.9l1.2-5s-.3-.6-.3-1.5c0-1.4.8-2.5 1.8-2.5.9 0 1.3.7 1.3 1.4 0 .9-.6 2.2-.9 3.4-.2 1 .5 1.9 1.6 1.9 1.9 0 3.3-2 3.3-4.8 0-2.5-1.8-4.3-4.4-4.3-3 0-4.8 2.3-4.8 4.6 0 .9.4 1.9.8 2.4l.1.4-.3 1.2c0 .2-.2.3-.4.2-1.4-.6-2.2-2.6-2.2-4.2 0-3.4 2.5-6.6 7.2-6.6 3.8 0 6.7 2.7 6.7 6.3 0 3.7-2.4 6.8-5.6 6.8-1.1 0-2.2-.6-2.5-1.3l-.7 2.6c-.2 1-.9 2.2-1.4 2.9A10 10 0 1 0 12 2z',
		'link' => 'M10.6 13.4a1 1 0 0 1 0-1.4l3.4-3.4a1 1 0 1 1 1.4 1.4L12 13.4a1 1 0 0 1-1.4 0zm-2.1 6.4a4.5 4.5 0 0 1-3.2-7.7l2.1-2.1a1 1 0 1 1 1.4 1.4l-2.1 2.1a2.5 2.5 0 0 0 3.5 3.5l2.1-2.1a1 1 0 1 1 1.4 1.4l-2.1 2.1a4.5 4.5 0 0 1-3.1 1.4zm8.1-6.4a1 1 0 0 1-.7-1.7l2.1-2.1a2.5 2.5 0 0 0-3.5-3.5l-2.1 2.1a1 1 0 1 1-1.4-1.4l2.1-2.1a4.5 4.5 0 0 1 6.4 6.4l-2.1 2.1a1 1 0 0 1-.8.2z',
	);
	return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $p[ $name ] . '"/></svg>';
}

add_shortcode(
	'sdm_share',
	function () {
		$id    = get_queried_object_id();
		$url   = get_permalink( $id );
		$title = get_the_title( $id );
		$img   = get_the_post_thumbnail_url( $id, 'full' );
		$u     = rawurlencode( $url );
		$t     = rawurlencode( $title );
		$nets  = array(
			array( 'wa', 'WhatsApp', 'https://api.whatsapp.com/send?text=' . $t . '%20' . $u ),
			array( 'x', 'X (Twitter)', 'https://twitter.com/intent/tweet?text=' . $t . '&url=' . $u ),
			array( 'in', 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u ),
			array( 'fb', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $u ),
			array( 'tg', 'Telegram', 'https://t.me/share/url?url=' . $u . '&text=' . $t ),
			array( 'rd', 'Reddit', 'https://www.reddit.com/submit?url=' . $u . '&title=' . $t ),
			array( 'pin', 'Pinterest', 'https://pinterest.com/pin/create/button/?url=' . $u . '&media=' . rawurlencode( (string) $img ) . '&description=' . $t ),
		);
		$html = '<div class="sdm-share" aria-label="Share this article"><span class="sdm-share-label">SHARE</span>';
		foreach ( $nets as $n ) {
			$html .= '<a class="s-' . $n[0] . '" data-network="' . esc_attr( strtolower( $n[1] ) ) . '" href="' . esc_url( $n[2] ) . '" target="_blank" rel="noopener nofollow" aria-label="Share on ' . esc_attr( $n[1] ) . '" title="Share on ' . esc_attr( $n[1] ) . '">' . sdm_svg( $n[0] ) . '</a>';
		}
		$html .= '<button type="button" class="s-copy" data-url="' . esc_url( $url ) . '" aria-label="Copy link" title="Copy link">' . sdm_svg( 'link' ) . '</button>';
		return $html . '</div>';
	}
);

add_shortcode(
	'sdm_author_box',
	function () {
		return '<div class="sdm-author-box"><img src="' . esc_url( sdm_logo_url() ) . '" alt="" width="72" height="72" loading="lazy" />'
			. '<div><h4>Written by the SDM Editorial Team</h4><p>We research, test and document practical SEO, AI search and growth tactics. Every guide is reviewed against Google\'s official documentation and updated when search changes. <a href="' . esc_url( home_url( '/about-us/' ) ) . '">About us →</a></p></div></div>';
	}
);

add_shortcode(
	'sdm_related',
	function () {
		$id   = get_queried_object_id();
		$cat  = sdm_primary_category( $id );
		$args = array(
			'post__not_in'        => array( $id ),
			'posts_per_page'      => 3,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		if ( $cat ) {
			$args['cat'] = $cat->term_id;
		}
		$posts = get_posts( $args );
		if ( count( $posts ) < 3 ) {
			$more  = get_posts(
				array(
					'post__not_in'   => array_merge( array( $id ), wp_list_pluck( $posts, 'ID' ) ),
					'posts_per_page' => 3 - count( $posts ),
					'orderby'        => 'rand',
				)
			);
			$posts = array_merge( $posts, $more );
		}
		if ( ! $posts ) {
			return '';
		}
		$html = '<section class="sdm-related"><h3>Keep reading</h3><div class="sdm-related-grid">';
		foreach ( $posts as $p ) {
			$c     = sdm_primary_category( $p->ID );
			$html .= '<a class="sdm-related-card" href="' . esc_url( get_permalink( $p ) ) . '">'
				. get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) )
				. '<span class="sdm-rc-body"><small>' . esc_html( $c ? $c->name : 'Guide' ) . ' · ' . sdm_reading_time( $p->ID ) . ' min</small>'
				. '<strong>' . esc_html( get_the_title( $p ) ) . '</strong></span></a>';
		}
		return $html . '</div></section>';
	}
);

add_shortcode(
	'sdm_cta',
	function () {
		return '<div class="sdm-cta-band"><div><h3>Want this done for your website?</h3><p>Get a free SEO audit with clear, prioritised fixes — no obligation.</p></div>'
			. '<a class="sdm-btn-cta" href="' . esc_url( home_url( '/contact-us/' ) ) . '">Request free audit →</a></div>';
	}
);

/* ------------------------------------------------------------------------
 * 8. RSS: include the featured image so feed readers and aggregators
 *    (Feedly, Flipboard, IFTTT/Zapier auto-posting) show a picture.
 * --------------------------------------------------------------------- */
function sdm_feed_image( $content ) {
	if ( has_post_thumbnail() ) {
		$content = '<p>' . get_the_post_thumbnail( null, 'large' ) . '</p>' . $content;
	}
	return $content;
}
add_filter( 'the_excerpt_rss', 'sdm_feed_image' );
add_filter( 'the_content_feed', 'sdm_feed_image' );

/* ------------------------------------------------------------------------
 * 9. IndexNow — instantly notify Bing, Yandex, Seznam, Naver & Yep when a
 *    post is published or updated. The key file is created by
 *    sdm-tools/publish-posts.php (option: sdm_indexnow_key).
 * --------------------------------------------------------------------- */
function sdm_indexnow_submit( array $urls ) {
	$key = get_option( 'sdm_indexnow_key' );
	if ( ! $key || ! $urls || ! file_exists( ABSPATH . $key . '.txt' ) ) {
		return false;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$res  = wp_remote_post(
		'https://api.indexnow.org/indexnow',
		array(
			'timeout'  => 10,
			'blocking' => defined( 'WP_CLI' ) || PHP_SAPI === 'cli',
			'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'     => wp_json_encode(
				array(
					'host'        => $host,
					'key'         => $key,
					'keyLocation' => home_url( '/' . $key . '.txt' ),
					'urlList'     => array_values( array_unique( $urls ) ),
				)
			),
		)
	);
	return is_wp_error( $res ) ? $res->get_error_message() : wp_remote_retrieve_response_code( $res );
}

add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'publish' !== $new || 'post' !== $post->post_type || wp_is_post_revision( $post ) || defined( 'SDM_BULK_PUBLISH' ) ) {
			return;
		}
		sdm_indexnow_submit( array( get_permalink( $post ), home_url( '/' ) ) );
	},
	10,
	3
);

/*
 * Give every <h2> in a single post an id, so older posts (written before the
 * redesign) also get the "On this page" table of contents and #anchor links.
 */
function sdm_heading_ids( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || false === stripos( $content, '<h2' ) ) {
		return $content;
	}
	$used = array();
	preg_match_all( '/\sid=["\']([^"\']+)["\']/i', $content, $existing );
	foreach ( $existing[1] as $id ) {
		$used[ $id ] = true;
	}
	return preg_replace_callback(
		'/<h2(\s[^>]*)?>(.*?)<\/h2>/is',
		function ( $m ) use ( &$used ) {
			$attrs = isset( $m[1] ) ? $m[1] : '';
			if ( preg_match( '/\sid\s*=/i', $attrs ) ) {
				return $m[0];
			}
			$base = sanitize_title( wp_strip_all_tags( $m[2] ) );
			$base = '' !== $base ? $base : 'section';
			$id   = $base;
			for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
				$id = $base . '-' . $i;
			}
			$used[ $id ] = true;
			return '<h2' . $attrs . ' id="' . esc_attr( $id ) . '">' . $m[2] . '</h2>';
		},
		$content
	);
}
add_filter( 'the_content', 'sdm_heading_ids', 20 );
