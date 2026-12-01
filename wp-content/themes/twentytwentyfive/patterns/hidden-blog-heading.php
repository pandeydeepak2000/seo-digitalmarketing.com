<?php
/**
 * Title: Blog heading
 * Slug: twentytwentyfive/hidden-blog-heading
 * Categories: hidden
 * Inserter: no
 * Description: Animated aurora hero, topic marquee and section heading for the blog home.
 */
$home_url   = home_url( '/' );
$post_count = (int) wp_count_posts()->publish;
$cats       = get_categories(
	array(
		'hide_empty' => true,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
$words      = 0;
$ids        = get_posts(
	array(
		'numberposts' => 50,
		'fields'      => 'ids',
	)
);
foreach ( $ids as $pid ) {
	$words += str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $pid ) ) );
}
$icons = array(
	'ai-search-geo'     => '🤖',
	'technical-seo'     => '⚙️',
	'local-seo'         => '📍',
	'content-marketing' => '🔎',
	'traffic-growth'    => '📈',
	'link-building'     => '🔗',
	'topical-authority' => '🧠',
);
$chips = '';
foreach ( $cats as $c ) {
	$chips .= '<a class="sdm-chip" href="' . esc_url( get_category_link( $c ) ) . '"><span aria-hidden="true">' . ( $icons[ $c->slug ] ?? '✨' ) . '</span>' . esc_html( $c->name ) . '</a>';
}
$extra = array( 'Google AI Overviews', 'ChatGPT Search', 'Core Web Vitals', 'Google Business Profile', 'Schema Markup', 'YouTube SEO', 'Search Console', 'E-E-A-T', 'IndexNow', 'Pinterest Traffic' );
foreach ( $extra as $e ) {
	$chips .= '<a class="sdm-chip" href="' . esc_url( add_query_arg( 's', rawurlencode( $e ), $home_url ) ) . '"><span aria-hidden="true">#</span>' . esc_html( $e ) . '</a>';
}
?>
<!-- wp:html -->
<section class="sdm-hero" aria-labelledby="sdm-hero-title">
	<div class="sdm-aurora" aria-hidden="true"><span></span><span></span><span></span></div>
	<div class="sdm-hero-grid" aria-hidden="true"></div>
	<div class="sdm-hero-content">
		<div class="sdm-hero-badge"><span class="sdm-pulse"></span><b>NEW</b> Updated SEO playbooks for 2027</div>
		<h1 class="sdm-hero-title" id="sdm-hero-title">
			Rank higher on<br />
			<span class="sdm-rotator" aria-label="Google, ChatGPT, Google Maps, Perplexity, YouTube">
				<span class="is-active">Google</span><span>ChatGPT</span><span>Google Maps</span><span>Perplexity</span><span>YouTube</span>
			</span>
		</h1>
		<p class="sdm-hero-desc">
			Step-by-step SEO, AI search and traffic-growth guides you can actually apply — technical SEO, local SEO, keyword research, link building and getting cited by AI answers.
		</p>
		<form class="sdm-hero-search" role="search" method="get" action="<?php echo esc_url( $home_url ); ?>">
			<input type="search" name="s" placeholder="What do you want to rank for?" aria-label="Search guides" />
			<button type="submit" class="sdm-btn-cta">Search</button>
		</form>
		<div class="sdm-hero-ctas">
			<a class="sdm-btn-cta" href="#latest">Read the latest guides <span aria-hidden="true">&#8595;</span></a>
			<a class="sdm-btn-ghost" href="<?php echo esc_url( $home_url . 'contact-us/' ); ?>">Get a free SEO audit</a>
		</div>
		<div class="sdm-stats">
			<div class="sdm-stat"><strong data-count="<?php echo esc_attr( $post_count ); ?>">0</strong><span>In-depth guides</span></div>
			<div class="sdm-stat"><strong data-count="<?php echo esc_attr( count( $cats ) ); ?>">0</strong><span>SEO topics</span></div>
			<div class="sdm-stat"><strong data-count="<?php echo esc_attr( round( $words / 1000 ) ); ?>" data-suffix="K+">0</strong><span>Words of how-to</span></div>
			<div class="sdm-stat"><strong>100%</strong><span>Free to read</span></div>
		</div>
	</div>
</section>
<div class="sdm-marquee" aria-label="Popular topics">
	<div class="sdm-marquee-track">
		<?php echo $chips; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>
		<span aria-hidden="true" style="display:contents"><?php echo str_replace( '<a ', '<a tabindex="-1" ', $chips ); // phpcs:ignore ?></span>
	</div>
</div>
<div class="sdm-section-head" id="latest">
	<div>
		<span class="sdm-eyebrow">Fresh from the lab</span>
		<h2>Latest SEO &amp; growth guides</h2>
	</div>
	<p>New tactics for Google, AI search engines, Maps and social — explained step by step.</p>
</div>
<!-- /wp:html -->
