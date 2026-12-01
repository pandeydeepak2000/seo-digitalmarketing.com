<?php
/**
 * Title: List of posts, 1 column
 * Slug: twentytwentyfive/template-query-loop
 * Categories: query
 * Block Types: core/query
 * Description: SDM animated card grid — featured first card + 3-column grid.
 */
?>
<!-- wp:query {"query":{"perPage":10,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":true,"taxQuery":null,"parents":[]},"align":"full","className":"sdm-query-wrap","layout":{"type":"default"}} -->
<div class="wp-block-query alignfull sdm-query-wrap">
	<!-- wp:post-template {"layout":{"type":"default"}} -->
		<div class="sdm-card-inner">
			<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","sizeSlug":"large"} /-->
			<div class="sdm-card-body">
				<!-- wp:post-terms {"term":"category","className":"sdm-post-category"} /-->
				<!-- wp:post-title {"level":2,"isLink":true} /-->
				<!-- wp:post-excerpt {"moreText":"Read guide","excerptLength":28} /-->
				<div class="sdm-card-footer">
					<!-- wp:post-author-name /-->
					<!-- wp:post-date {"format":"M j, Y","className":"sdm-card-date"} /-->
				</div>
			</div>
		</div>
	<!-- /wp:post-template -->

	<!-- wp:query-no-results -->
		<!-- wp:paragraph {"align":"center"} -->
		<p class="has-text-align-center">No guides found. Try another search term.</p>
		<!-- /wp:paragraph -->
	<!-- /wp:query-no-results -->

	<!-- wp:query-pagination {"paginationArrow":"arrow","layout":{"type":"flex","justifyContent":"center"}} -->
		<!-- wp:query-pagination-previous /-->
		<!-- wp:query-pagination-numbers /-->
		<!-- wp:query-pagination-next /-->
	<!-- /wp:query-pagination -->
</div>
<!-- /wp:query -->
