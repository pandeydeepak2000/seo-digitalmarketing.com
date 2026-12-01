<?php
/**
 * Title: Header
 * Slug: twentytwentyfive/header
 * Categories: header
 * Block Types: core/template-part/header
 * Description: SEO Digital Marketing glass header with search overlay
 */
$logo_url = home_url( '/wp-content/uploads/sdm-nav-logo.jpg' );
$home_url = home_url( '/' );
$nav      = array(
	'ai-search-geo'     => 'AI Search',
	'technical-seo'     => 'Technical SEO',
	'local-seo'         => 'Local SEO',
	'content-marketing' => 'Keywords &amp; Content',
	'traffic-growth'    => 'Traffic Growth',
	'link-building'     => 'Link Building',
);
$current = '';
if ( is_category() ) {
	$current = get_queried_object()->slug;
} elseif ( is_single() ) {
	$cats    = get_the_category( get_queried_object_id() );
	$current = $cats ? $cats[0]->slug : '';
}
?>
<!-- wp:html -->
<header class="sdm-header">
	<div class="sdm-header-inner">
		<div class="sdm-brand">
			<a href="<?php echo esc_url( $home_url ); ?>" class="sdm-logo-link" aria-label="SEO Digital Marketing home">
				<img src="<?php echo esc_url( $logo_url ); ?>" alt="" class="sdm-logo-img" width="42" height="42" />
				<span class="sdm-brand-text">
					<span class="sdm-brand-title">SEO <span class="sdm-gradient-text">DIGITAL</span></span>
					<span class="sdm-brand-sub">SEARCH &amp; AI GROWTH LAB</span>
				</span>
			</a>
		</div>

		<nav class="sdm-nav" aria-label="Main navigation">
			<ul class="sdm-nav-list">
				<?php foreach ( $nav as $slug => $label ) : ?>
					<li><a href="<?php echo esc_url( $home_url . 'category/' . $slug . '/' ); ?>" class="sdm-nav-item<?php echo $current === $slug ? ' active' : ''; ?>"><?php echo $label; ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="sdm-header-actions">
			<button type="button" class="sdm-icon-btn" data-sdm-search aria-label="Search articles (press /)">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
			</button>
			<a href="<?php echo esc_url( $home_url . 'contact-us/' ); ?>" class="sdm-btn-cta">
				<span>Free <span class="sdm-cta-long">SEO </span>Audit</span> <span aria-hidden="true">&#8599;</span>
			</a>
			<button class="sdm-mobile-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
				<span class="sdm-bar"></span>
				<span class="sdm-bar"></span>
				<span class="sdm-bar"></span>
			</button>
		</div>
	</div>
</header>
<div class="sdm-search-overlay" role="dialog" aria-label="Search">
	<form role="search" method="get" action="<?php echo esc_url( $home_url ); ?>">
		<input type="search" name="s" placeholder="Search SEO guides… e.g. local SEO, schema, ChatGPT" aria-label="Search" />
		<button type="submit" class="sdm-btn-cta">Search</button>
	</form>
</div>
<!-- /wp:html -->
