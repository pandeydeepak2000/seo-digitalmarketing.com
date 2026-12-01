<?php
/**
 * Title: Footer
 * Slug: twentytwentyfive/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Description: SEO Digital Marketing aurora footer
 */
$logo_url = home_url( '/wp-content/uploads/sdm-nav-logo.jpg' );
$home_url = home_url( '/' );
$latest   = get_posts(
	array(
		'numberposts'      => 4,
		'post_status'      => 'publish',
		'suppress_filters' => false,
	)
);
?>
<!-- wp:html -->
<footer class="sdm-footer">
	<div class="sdm-aurora" aria-hidden="true"><span></span><span></span><span></span></div>
	<div class="sdm-footer-inner">
		<div class="sdm-footer-cta">
			<div>
				<h3>Want more organic traffic in 2027?</h3>
				<p>Get a free, honest SEO audit of your website — technical fixes, content gaps and quick wins.</p>
			</div>
			<a href="<?php echo esc_url( $home_url . 'contact-us/' ); ?>" class="sdm-btn-cta">Request free audit <span aria-hidden="true">&#8594;</span></a>
		</div>

		<div class="sdm-footer-grid">
			<div class="sdm-footer-col sdm-footer-about">
				<a href="<?php echo esc_url( $home_url ); ?>" class="sdm-logo-link">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="" class="sdm-logo-img" width="42" height="42" loading="lazy" />
					<span class="sdm-brand-text">
						<span class="sdm-brand-title">SEO <span class="sdm-gradient-text">DIGITAL</span></span>
						<span class="sdm-brand-sub">SEARCH &amp; AI GROWTH LAB</span>
					</span>
				</a>
				<p class="sdm-footer-desc">
					Practical, no-hype guides on SEO, AI search (GEO), local SEO, technical SEO and traffic growth — written to help small businesses, bloggers and marketers win more organic visitors.
				</p>
			</div>

			<div class="sdm-footer-col">
				<h4 class="sdm-footer-heading">Topics</h4>
				<ul class="sdm-footer-links">
					<li><a href="<?php echo esc_url( $home_url . 'category/ai-search-geo/' ); ?>">AI Search &amp; GEO</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'category/technical-seo/' ); ?>">Technical SEO</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'category/local-seo/' ); ?>">Local SEO</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'category/content-marketing/' ); ?>">Keywords &amp; Content</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'category/traffic-growth/' ); ?>">Traffic Growth</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'category/link-building/' ); ?>">Link Building</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'category/topical-authority/' ); ?>">Topical Authority</a></li>
				</ul>
			</div>

			<div class="sdm-footer-col">
				<h4 class="sdm-footer-heading">Company</h4>
				<ul class="sdm-footer-links">
					<li><a href="<?php echo esc_url( $home_url . 'about-us/' ); ?>">About Us</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'contact-us/' ); ?>">Contact &amp; Free Audit</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'privacy-policy/' ); ?>">Privacy Policy</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'terms-of-service/' ); ?>">Terms of Service</a></li>
					<li><a href="<?php echo esc_url( $home_url . 'disclaimer/' ); ?>">Disclaimer</a></li>
				</ul>
			</div>

			<div class="sdm-footer-col">
				<h4 class="sdm-footer-heading">Latest Guides</h4>
				<ul class="sdm-footer-links">
					<?php foreach ( $latest as $p ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( wp_trim_words( get_the_title( $p ), 9, '…' ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>

		<div class="sdm-footer-bottom">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> SEO Digital Marketing. All rights reserved.</p>
			<p>
				<a href="<?php echo esc_url( $home_url . 'feed/' ); ?>">RSS Feed</a>
				<a href="<?php echo esc_url( $home_url . 'wp-sitemap.xml' ); ?>">XML Sitemap</a>
			</p>
		</div>
	</div>
</footer>
<!-- /wp:html -->
