<?php
/**
 * SDM content publisher — run on the server from the site root:
 *
 *   php sdm-tools/publish-posts.php                 # create missing posts/pages, upload images, ping IndexNow
 *   php sdm-tools/publish-posts.php --update        # also overwrite existing posts with the files' content
 *   php sdm-tools/publish-posts.php --email=hello@yourdomain.com   # contact address shown on Contact page
 *   php sdm-tools/publish-posts.php --no-ping       # skip IndexNow
 *
 * Safe to run many times: posts are matched by slug, images by source name.
 */

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 403 );
	exit( 'CLI only' );
}

$opts = array(
	'update' => in_array( '--update', $argv, true ),
	'ping'   => ! in_array( '--no-ping', $argv, true ),
	'email'  => 'contact@seo-digitalmarketing.com',
);
foreach ( $argv as $a ) {
	if ( 0 === strpos( $a, '--email=' ) ) {
		$opts['email'] = substr( $a, 8 );
	}
}

define( 'SDM_BULK_PUBLISH', true );
define( 'WP_USE_THEMES', false );
$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'seo-digitalmarketing.com';
$_SERVER['REQUEST_URI'] = '/';
require dirname( __DIR__ ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/post.php';

function out( $msg ) {
	fwrite( STDOUT, $msg . "\n" );
}

$content_dir = __DIR__ . '/content';

/* ---------------------------------------------------------------- user */
$admins = get_users(
	array(
		'role'    => 'administrator',
		'number'  => 1,
		'orderby' => 'ID',
	)
);
if ( ! $admins ) {
	exit( "No administrator user found.\n" );
}
$author = $admins[0];
wp_set_current_user( $author->ID ); // unfiltered_html: keep ids/tables intact.
if ( $author->display_name === $author->user_login ) {
	wp_update_user(
		array(
			'ID'           => $author->ID,
			'display_name' => 'SDM Editorial Team',
			'nickname'     => 'SDM Editorial Team',
		)
	);
	out( 'author   display name set to "SDM Editorial Team" (login name no longer shown publicly)' );
}

/* ---------------------------------------------------------- categories */
$categories = array(
	'ai-search-geo'     => array( 'AI Search & GEO', 'How to get your brand cited by Google AI Overviews, AI Mode, ChatGPT, Perplexity, Gemini and Copilot — generative engine optimization explained step by step.' ),
	'technical-seo'     => array( 'Technical SEO', 'Crawling, indexing, Core Web Vitals, schema markup, Search Console and on-page SEO — the technical foundations that let great content rank.' ),
	'local-seo'         => array( 'Local SEO', 'Rank in the Google Maps local pack: Google Business Profile optimization, reviews, citations and local landing pages for small businesses.' ),
	'content-marketing' => array( 'Keywords & Content', 'Keyword research, search intent and content strategy guides to find topics you can actually rank for and turn them into traffic.' ),
	'traffic-growth'    => array( 'Traffic Growth', 'Grow traffic beyond Google: YouTube, Pinterest, Reddit, newsletters, social and referral channels that compound over time.' ),
	'link-building'     => array( 'Link Building & Authority', 'White-hat link building and digital PR — earning editorial backlinks that build real authority without risky shortcuts.' ),
	'topical-authority' => array( 'Topical Authority', 'Topic clusters, internal linking and E-E-A-T — how to become the go-to source in your niche in Google’s eyes.' ),
);
$cat_ids    = array();
foreach ( $categories as $slug => $c ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( $term ) {
		wp_update_term(
			$term->term_id,
			'category',
			array(
				'name'        => $c[0],
				'description' => $c[1],
			)
		);
		$cat_ids[ $slug ] = (int) $term->term_id;
	} else {
		$r                = wp_insert_term(
			$c[0],
			'category',
			array(
				'slug'        => $slug,
				'description' => $c[1],
			)
		);
		$cat_ids[ $slug ] = is_wp_error( $r ) ? 0 : (int) $r['term_id'];
		out( "category created: {$c[0]}" );
	}
}

/* -------------------------------------------------------------- images */
function sdm_import_image( $file, $parent_id, $title, $alt ) {
	if ( ! file_exists( $file ) ) {
		return 0;
	}
	$source   = basename( $file );
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_sdm_source',
			'meta_value'  => $source,
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}
	$upload = wp_upload_bits( $source, null, file_get_contents( $file ) );
	if ( ! empty( $upload['error'] ) ) {
		out( '  ! image upload failed: ' . $upload['error'] );
		return 0;
	}
	$att_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $title,
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$parent_id
	);
	wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $upload['file'] ) );
	update_post_meta( $att_id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $att_id, '_sdm_source', $source );
	return (int) $att_id;
}

$og = sdm_import_image( $content_dir . '/images/sdm-og-default.jpg', 0, 'SEO Digital Marketing — SEO & AI Search Guides', 'SEO Digital Marketing guides' );
if ( $og ) {
	update_option( 'sdm_og_default_url', wp_get_attachment_image_url( $og, 'full' ) );
}

/* --------------------------------------------------------------- posts */
$files = glob( $content_dir . '/posts/*.html' );
// Publish order (newest first on the home page).
$order = array(
	'how-to-get-cited-by-chatgpt-perplexity-google-ai-mode',
	'local-seo-google-business-profile-ranking-guide',
	'keyword-research-low-competition-keywords-guide',
	'free-traffic-sources-beyond-google',
	'on-page-seo-checklist',
	'youtube-seo-rank-videos-guide',
	'google-search-console-guide-beginners',
	'seo-for-small-business-guide',
	'schema-markup-structured-data-guide',
	'ecommerce-seo-guide-product-category-pages',
);
usort(
	$files,
	function ( $a, $b ) use ( $order ) {
		$ia = array_search( basename( $a, '.html' ), $order, true );
		$ib = array_search( basename( $b, '.html' ), $order, true );
		return ( false === $ia ? 99 : $ia ) <=> ( false === $ib ? 99 : $ib );
	}
);

$now     = time();
$touched = array();
foreach ( $files as $i => $file ) {
	$raw = file_get_contents( $file );
	if ( ! preg_match( '/<!--SDM-META(.*?)SDM-META-->/s', $raw, $m ) ) {
		out( 'skip (no meta): ' . basename( $file ) );
		continue;
	}
	$meta = json_decode( trim( $m[1] ), true );
	if ( ! $meta || empty( $meta['slug'] ) ) {
		out( 'skip (bad meta JSON): ' . basename( $file ) );
		continue;
	}
	$body     = trim( str_replace( $m[0], '', $raw ) );
	$existing = get_page_by_path( $meta['slug'], OBJECT, 'post' );

	$postarr = array(
		'post_title'    => $meta['title'],
		'post_name'     => $meta['slug'],
		'post_content'  => $body,
		'post_excerpt'  => $meta['excerpt'],
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_author'   => $author->ID,
		'post_category' => array( $cat_ids[ $meta['category'] ] ?? 1 ),
		'tags_input'    => $meta['tags'] ?? array(),
	);

	if ( $existing && ! $opts['update'] ) {
		$post_id = $existing->ID;
		out( "exists   {$meta['slug']} (use --update to overwrite)" );
	} else {
		if ( $existing ) {
			$postarr['ID'] = $existing->ID;
		} else {
			// Space new posts 5 hours apart, newest first.
			$ts                       = $now - $i * 5 * HOUR_IN_SECONDS;
			$postarr['post_date']     = wp_date( 'Y-m-d H:i:s', $ts );
			$postarr['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', $ts );
		}
		$post_id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $post_id ) ) {
			out( "ERROR    {$meta['slug']}: " . $post_id->get_error_message() );
			continue;
		}
		out( ( $existing ? 'updated  ' : 'created  ' ) . $meta['slug'] );
	}

	update_post_meta( $post_id, '_sdm_meta_description', $meta['excerpt'] );
	update_post_meta( $post_id, '_sdm_focus_keyword', $meta['focus_keyword'] ?? '' );
	update_post_meta( $post_id, '_sdm_faq', wp_slash( wp_json_encode( $meta['faq'] ?? array(), JSON_UNESCAPED_UNICODE ) ) );

	if ( ! has_post_thumbnail( $post_id ) ) {
		$att = sdm_import_image( $content_dir . '/images/' . $meta['slug'] . '.jpg', $post_id, $meta['title'], $meta['image_alt'] ?? $meta['title'] );
		if ( $att ) {
			set_post_thumbnail( $post_id, $att );
			out( '         + featured image attached' );
		}
	}
	$touched[] = get_permalink( $post_id );
}

/* --------------------------------------------------------------- pages */
$email = sanitize_email( $opts['email'] );
$home  = home_url( '/' );
$pages = array(
	'about-us'         => array(
		'About Us',
		'<p class="lead">SEO Digital Marketing is an independent publication and growth lab that helps small businesses, bloggers and marketing teams win more organic traffic — from Google, Google Maps, YouTube and the new AI search engines.</p>
<h2 id="what-we-do">What we do</h2>
<p>We research, test and document practical SEO tactics, then turn them into step-by-step guides you can apply the same day. Our main topics are:</p>
<ul>
<li><strong>AI search &amp; GEO</strong> — getting cited by Google AI Overviews, ChatGPT, Perplexity and Gemini.</li>
<li><strong>Technical SEO</strong> — Core Web Vitals, indexing, schema markup and Search Console.</li>
<li><strong>Local SEO</strong> — Google Business Profile, reviews and the Maps local pack.</li>
<li><strong>Keywords, content &amp; traffic growth</strong> — finding winnable topics and promoting them across channels.</li>
</ul>
<h2 id="editorial-standards">Our editorial standards</h2>
<ul>
<li>We check advice against official documentation from Google Search Central, Bing Webmaster Guidelines and Schema.org.</li>
<li>We don\'t publish invented statistics or promise guaranteed rankings — nobody can honestly guarantee a #1 position.</li>
<li>We update guides when search engines change, and show the last-updated date on every article.</li>
<li>We only recommend white-hat techniques that comply with search engine spam policies.</li>
</ul>
<h2 id="work-with-us">Work with us</h2>
<p>Want a second pair of eyes on your website? <a href="' . $home . 'contact-us/">Request a free SEO audit</a> and we\'ll send you a prioritised list of fixes.</p>',
	),
	'contact-us'       => array(
		'Contact Us & Free SEO Audit',
		'<p class="lead">Have a question about a guide, a partnership idea, or want a free SEO audit of your website? We read every message.</p>
<div class="sdm-key-takeaways"><h2>Request a free SEO audit</h2><ul>
<li>Email us at <a href="mailto:' . $email . '?subject=Free%20SEO%20audit%20request">' . $email . '</a></li>
<li>Include your website URL and your main goal (more leads, local calls, sales or traffic).</li>
<li>Tell us your top 3 competitors or the keywords you want to rank for.</li>
<li>You\'ll get a prioritised list of technical fixes, content gaps and quick wins — no obligation.</li>
</ul></div>
<h2 id="other-enquiries">Other enquiries</h2>
<p>For corrections, content suggestions or collaboration, write to <a href="mailto:' . $email . '">' . $email . '</a>. We usually reply within 2 business days.</p>
<p>Prefer to learn first? Start with our <a href="' . $home . 'seo-for-small-business-guide/">SEO guide for small businesses</a> or the <a href="' . $home . 'on-page-seo-checklist/">on-page SEO checklist</a>.</p>',
	),
	'privacy-policy'   => array(
		'Privacy Policy',
		'<p class="lead">This Privacy Policy explains what information SEO Digital Marketing (seo-digitalmarketing.com) collects when you visit the site and how it is used.</p>
<h2 id="information-we-collect">Information we collect</h2>
<ul>
<li><strong>Analytics data:</strong> we use Google Analytics 4 to understand which pages are read, how visitors arrive and which devices they use. GA4 uses cookies and collects data such as approximate location, browser, device and pages viewed. It does not give us your name or email.</li>
<li><strong>Emails you send us:</strong> if you contact us, we receive your email address and whatever you include in your message, and use it only to reply.</li>
<li><strong>Server logs:</strong> our hosting provider keeps standard technical logs (IP address, browser, time of request) for security and troubleshooting.</li>
</ul>
<h2 id="cookies">Cookies</h2>
<p>Google Analytics sets first-party cookies (such as <code>_ga</code>) to distinguish visitors. You can block or delete cookies in your browser settings, or install the <a href="https://tools.google.com/dlpage/gaoptout" target="_blank" rel="noopener">Google Analytics opt-out add-on</a>.</p>
<h2 id="third-parties">Third parties</h2>
<p>When you use a share button, you are taken to that network (WhatsApp, X, LinkedIn, Facebook, Telegram, Reddit or Pinterest), which handles your data under its own privacy policy. Fonts are loaded from Google Fonts.</p>
<h2 id="your-rights">Your rights</h2>
<p>You can ask us to access or delete any personal information you have sent us by emailing <a href="mailto:' . $email . '">' . $email . '</a>.</p>
<h2 id="changes">Changes to this policy</h2>
<p>We may update this policy from time to time. The latest version is always on this page.</p>',
	),
	'terms-of-service' => array(
		'Terms of Service',
		'<p class="lead">By using seo-digitalmarketing.com you agree to these terms.</p>
<h2 id="use-of-content">Use of content</h2>
<p>All articles, images and graphics are owned by SEO Digital Marketing unless stated otherwise. You may quote short excerpts with a clear link back to the original article. Republishing full articles without written permission is not allowed.</p>
<h2 id="no-guarantees">No guarantees</h2>
<p>Our guides are for educational purposes. Search engine algorithms change frequently and results depend on many factors outside our control, so we cannot guarantee any specific ranking, traffic or revenue outcome.</p>
<h2 id="external-links">External links</h2>
<p>We link to third-party websites for reference. We are not responsible for their content or practices.</p>
<h2 id="contact">Contact</h2>
<p>Questions about these terms? Email <a href="mailto:' . $email . '">' . $email . '</a>.</p>',
	),
	'disclaimer'       => array(
		'Disclaimer',
		'<p class="lead">The information on SEO Digital Marketing is published in good faith for general educational purposes only.</p>
<p>While we check our guides against official documentation, search engines change their systems often. Always test changes on your own website and consult a qualified professional for decisions with significant business impact.</p>
<p>Any tools or services mentioned are referenced because we find them useful; mentions are not paid endorsements unless clearly labelled. Product names and trademarks such as Google, ChatGPT, YouTube and Bing belong to their respective owners, and this site is not affiliated with them.</p>',
	),
);
foreach ( $pages as $slug => $pg ) {
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	$arr      = array(
		'post_title'   => $pg[0],
		'post_name'    => $slug,
		'post_content' => $pg[1],
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_author'  => $author->ID,
	);
	if ( $existing ) {
		$is_thin = strlen( wp_strip_all_tags( $existing->post_content ) ) < 200;
		if ( ! $opts['update'] && ! $is_thin && 'publish' === $existing->post_status ) {
			out( "exists   page /$slug/" );
			continue;
		}
		$arr['ID'] = $existing->ID;
	}
	$pid = wp_insert_post( wp_slash( $arr ), true );
	out( is_wp_error( $pid ) ? "ERROR    page $slug: " . $pid->get_error_message() : ( $existing ? 'updated  ' : 'created  ' ) . "page /$slug/" );
	if ( 'privacy-policy' === $slug && ! is_wp_error( $pid ) ) {
		update_option( 'wp_page_for_privacy_policy', $pid );
	}
}
// Hide the default thin "Sample Page" from search engines.
$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
if ( $sample && 'publish' === $sample->post_status ) {
	wp_update_post(
		array(
			'ID'          => $sample->ID,
			'post_status' => 'draft',
		)
	);
	out( 'drafted  page /sample-page/ (thin content)' );
}

/* ------------------------------------------------------------- options */
if ( ! get_option( 'blogdescription' ) ) {
	update_option( 'blogdescription', 'SEO, AI Search & Organic Growth Guides' );
}
update_option( 'posts_per_page', 10 );
update_option( 'blog_public', 1 );
flush_rewrite_rules( false );
wp_cache_flush();

/* ------------------------------------------------------------ IndexNow */
$key = get_option( 'sdm_indexnow_key' );
if ( ! $key ) {
	$key = bin2hex( random_bytes( 16 ) );
	update_option( 'sdm_indexnow_key', $key );
}
if ( ! file_exists( ABSPATH . $key . '.txt' ) ) {
	file_put_contents( ABSPATH . $key . '.txt', $key );
	out( "indexnow key file written: /$key.txt" );
}

if ( $opts['ping'] && function_exists( 'sdm_indexnow_submit' ) ) {
	$urls = array_merge( array( $home ), $touched );
	foreach ( get_posts(
		array(
			'numberposts' => 50,
			'fields'      => 'ids',
		)
	) as $pid ) {
		$urls[] = get_permalink( $pid );
	}
	foreach ( $cat_ids as $tid ) {
		if ( $tid ) {
			$urls[] = get_category_link( $tid );
		}
	}
	foreach ( array_keys( $pages ) as $slug ) {
		$urls[] = $home . $slug . '/';
	}
	$code = sdm_indexnow_submit( $urls );
	out( 'indexnow submitted ' . count( array_unique( $urls ) ) . ' URLs -> response: ' . var_export( $code, true ) . ' (200/202 = accepted)' );
} elseif ( $opts['ping'] ) {
	out( 'indexnow skipped: theme engine not loaded (is the twentytwentyfive theme active?)' );
}

out( "\nDone. Sitemap: {$home}wp-sitemap.xml" );
