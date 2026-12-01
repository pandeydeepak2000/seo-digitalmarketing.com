<?php
/**
 * SDM featured-image generator (run LOCALLY, not on the server).
 *
 * Reads every post in sdm-tools/content/posts/*.html, and draws a unique
 * 1200x675 JPG for it into sdm-tools/content/images/<slug>.jpg.
 * Each image gets its own palette, motif and layout seed from the slug.
 *
 * Usage:  php sdm-tools/generate-images.php [--force]
 * Needs:  PHP GD with FreeType + Windows fonts (C:/Windows/Fonts) or set SDM_FONT_DIR.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit;
}

const W  = 1200;
const H  = 675;
const SS = 2; // supersampling factor for smooth shapes

$root      = __DIR__;
$posts_dir = getenv( 'SDM_POSTS_DIR' ) ?: $root . '/content/posts';
$out_dir   = getenv( 'SDM_OUT_DIR' ) ?: $root . '/content/images';
$force     = in_array( '--force', $argv, true );
$font_dir  = getenv( 'SDM_FONT_DIR' ) ?: 'C:/Windows/Fonts';
$font_bold = $font_dir . '/segoeuib.ttf';
$font_reg  = $font_dir . '/segoeui.ttf';
$font_blk  = file_exists( $font_dir . '/seguibl.ttf' ) ? $font_dir . '/seguibl.ttf' : $font_bold;

foreach ( array( $font_bold, $font_reg ) as $f ) {
	if ( ! file_exists( $f ) ) {
		fwrite( STDERR, "Font not found: $f (set SDM_FONT_DIR)\n" );
		exit( 1 );
	}
}
if ( ! is_dir( $out_dir ) ) {
	mkdir( $out_dir, 0775, true );
}

// Curated dark palettes: [bg1, bg2, accent1, accent2, accent3].
$palettes = array(
	array( '061226', '0b3b4f', '10b981', '38bdf8', 'a7f3d0' ),
	array( '120a2a', '3b0f5c', 'c084fc', 'f472b6', 'fde68a' ),
	array( '0a1628', '1e3a8a', '60a5fa', '22d3ee', 'fbbf24' ),
	array( '1a0b0b', '5b1414', 'fb7185', 'fb923c', 'fde047' ),
	array( '04201a', '065f46', '34d399', 'a3e635', 'fef08a' ),
	array( '0f0f23', '312e81', '818cf8', '2dd4bf', 'f0abfc' ),
	array( '1c1206', '713f12', 'fbbf24', 'f97316', 'fef3c7' ),
	array( '021c2b', '0e7490', '22d3ee', '34d399', 'e0f2fe' ),
	array( '17051f', '701a75', 'e879f9', '60a5fa', 'fbcfe8' ),
	array( '0b1120', '334155', '38bdf8', 'f43f5e', 'e2e8f0' ),
	array( '06140f', '14532d', '4ade80', '2dd4bf', 'dcfce7' ),
	array( '1e0b36', '4c1d95', 'a78bfa', 'fb7185', 'fef9c3' ),
);

$motif_by_category = array(
	'ai-search-geo'     => 'neural',
	'local-seo'         => 'map',
	'technical-seo'     => 'code',
	'content-marketing' => 'search',
	'traffic-growth'    => 'growth',
	'link-building'     => 'links',
	'topical-authority' => 'cluster',
);

// Per-post overrides so posts in the same category still look different.
$motif_by_slug = array(
	'youtube-seo-rank-videos-guide'              => 'play',
	'ecommerce-seo-guide-product-category-pages' => 'cart',
	'google-search-console-guide-beginners'      => 'search',
	'schema-markup-structured-data-guide'        => 'cluster',
	'seo-for-small-business-guide'               => 'map',
);

$files = glob( $posts_dir . '/*.html' );
sort( $files );
foreach ( $files as $i => $file ) {
	$meta = sdm_read_meta( $file );
	if ( ! $meta ) {
		fwrite( STDERR, "Skip (no meta): $file\n" );
		continue;
	}
	$dest = $out_dir . '/' . $meta['slug'] . '.jpg';
	if ( file_exists( $dest ) && ! $force ) {
		echo "exists  {$meta['slug']}\n";
		continue;
	}
	$seed    = crc32( $meta['slug'] );
	$palette = $palettes[ ( $i + $seed ) % count( $palettes ) ];
	$motif   = $motif_by_slug[ $meta['slug'] ] ?? ( $motif_by_category[ $meta['category'] ] ?? 'growth' );
	sdm_draw_image( $dest, $meta, $palette, $motif, $seed );
	printf( "wrote   %s (%d KB, %s)\n", basename( $dest ), filesize( $dest ) / 1024, $motif );
}

// Default social-share image + light logo re-encode.
sdm_draw_image(
	$out_dir . '/sdm-og-default.jpg',
	array(
		'image_headline' => 'SEO, AI Search & Organic Growth Guides',
		'image_kicker'   => 'SEO DIGITAL MARKETING',
	),
	$palettes[0],
	'neural',
	42
);
echo "wrote   sdm-og-default.jpg\n";

/* ------------------------------------------------------------------ */

function sdm_read_meta( $file ) {
	$s = file_get_contents( $file );
	if ( ! preg_match( '/<!--SDM-META(.*?)SDM-META-->/s', $s, $m ) ) {
		return null;
	}
	return json_decode( trim( $m[1] ), true );
}

function hex( $im, $hex, $alpha = 0 ) {
	return imagecolorallocatealpha( $im, hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ), $alpha );
}

function lerp_hex( $a, $b, $t ) {
	$out = '';
	for ( $k = 0; $k < 3; $k++ ) {
		$x    = hexdec( substr( $a, $k * 2, 2 ) );
		$y    = hexdec( substr( $b, $k * 2, 2 ) );
		$out .= sprintf( '%02x', (int) round( $x + ( $y - $x ) * $t ) );
	}
	return $out;
}

/** Soft glow: concentric circles with rising opacity towards the centre. */
function glow( $im, $cx, $cy, $r, $hex, $max_opacity = 0.35 ) {
	$steps = 40;
	for ( $s = $steps; $s >= 1; $s-- ) {
		$rr      = (int) ( $r * $s / $steps );
		$opacity = $max_opacity / $steps * 1.6;
		$alpha   = (int) max( 0, min( 127, 127 - 127 * $opacity ) );
		imagefilledellipse( $im, $cx, $cy, $rr * 2, $rr * 2, hex( $im, $hex, $alpha ) );
	}
}

function thick_line( $im, $x1, $y1, $x2, $y2, $col, $w ) {
	imagesetthickness( $im, $w );
	imageline( $im, $x1, $y1, $x2, $y2, $col );
	imagesetthickness( $im, 1 );
}

function wrap_text( $text, $font, $size, $max_w ) {
	$words = preg_split( '/\s+/', trim( $text ) );
	$lines = array();
	$line  = '';
	foreach ( $words as $w ) {
		$try = $line === '' ? $w : $line . ' ' . $w;
		$box = imagettfbbox( $size, 0, $font, $try );
		if ( ( $box[2] - $box[0] ) > $max_w && $line !== '' ) {
			$lines[] = $line;
			$line    = $w;
		} else {
			$line = $try;
		}
	}
	if ( $line !== '' ) {
		$lines[] = $line;
	}
	return $lines;
}

function sdm_draw_image( $dest, $meta, $p, $motif, $seed ) {
	global $font_bold, $font_reg, $font_blk;
	mt_srand( $seed );
	$w  = W * SS;
	$h  = H * SS;
	$im = imagecreatetruecolor( $w, $h );
	imagealphablending( $im, true );

	// Diagonal gradient background.
	$angle = mt_rand( 0, 1 );
	for ( $y = 0; $y < $h; $y += 2 ) {
		$t = $angle ? $y / $h : ( $y / $h ) * 0.6 + 0.2;
		imagefilledrectangle( $im, 0, $y, $w, $y + 1, hex( $im, lerp_hex( $p[0], $p[1], $t ) ) );
	}
	// Diagonal sheen.
	for ( $x = 0; $x < $w; $x += 4 ) {
		$t = abs( sin( ( $x / $w ) * M_PI ) );
		imagefilledrectangle( $im, $x, 0, $x + 3, $h, hex( $im, $p[0], (int) ( 90 + 37 * $t ) ) );
	}

	// Aurora glows (positions seeded => unique per post).
	glow( $im, (int) ( $w * ( 0.62 + mt_rand( 0, 25 ) / 100 ) ), (int) ( $h * mt_rand( 10, 45 ) / 100 ), (int) ( $h * 0.75 ), $p[2], 0.55 );
	glow( $im, (int) ( $w * mt_rand( 70, 100 ) / 100 ), (int) ( $h * mt_rand( 60, 100 ) / 100 ), (int) ( $h * 0.6 ), $p[3], 0.45 );
	glow( $im, (int) ( $w * mt_rand( 0, 25 ) / 100 ), (int) ( $h * mt_rand( 75, 110 ) / 100 ), (int) ( $h * 0.45 ), $p[3], 0.25 );

	// Subtle grid.
	$grid = hex( $im, 'ffffff', 118 );
	$step = 60 * SS;
	for ( $x = 0; $x < $w; $x += $step ) {
		imageline( $im, $x, 0, $x, $h, $grid );
	}
	for ( $y = 0; $y < $h; $y += $step ) {
		imageline( $im, 0, $y, $w, $y, $grid );
	}

	// Category motif on the right half.
	$ox = (int) ( $w * 0.60 );
	$oy = (int) ( $h * 0.10 );
	$ow = (int) ( $w * 0.36 );
	$oh = (int) ( $h * 0.80 );
	call_user_func( 'motif_' . $motif, $im, $ox, $oy, $ow, $oh, $p );

	// Sparkles.
	for ( $k = 0; $k < 26; $k++ ) {
		$sx = mt_rand( 0, $w );
		$sy = mt_rand( 0, $h );
		$sr = mt_rand( 2, 6 ) * SS;
		imagefilledellipse( $im, $sx, $sy, $sr, $sr, hex( $im, $p[4], mt_rand( 40, 100 ) ) );
	}

	// Left scrim so text is always readable.
	for ( $x = 0; $x < (int) ( $w * 0.68 ); $x += 4 ) {
		$t = $x / ( $w * 0.68 );
		imagefilledrectangle( $im, $x, 0, $x + 3, $h, hex( $im, $p[0], (int) ( 40 + 87 * $t ) ) );
	}

	$pad = 72 * SS;

	// Kicker pill.
	$kicker = strtoupper( $meta['image_kicker'] ?? 'SEO GUIDE' );
	$ks     = 17 * SS;
	$kb     = imagettfbbox( $ks, 0, $font_bold, $kicker );
	$kw     = $kb[2] - $kb[0];
	$py     = 70 * SS;
	imagefilledrectangle( $im, $pad + 18 * SS, $py, $pad + $kw + 40 * SS, $py + 46 * SS, hex( $im, $p[2], 20 ) );
	imagefilledellipse( $im, $pad + 18 * SS, $py + 23 * SS, 46 * SS, 46 * SS, hex( $im, $p[2], 20 ) );
	imagefilledellipse( $im, $pad + $kw + 40 * SS, $py + 23 * SS, 46 * SS, 46 * SS, hex( $im, $p[2], 20 ) );
	imagettftext( $im, $ks, 0, $pad + 28 * SS, $py + 32 * SS, hex( $im, $p[0] ), $font_bold, $kicker );

	// Headline (auto-fit up to 3 lines).
	$headline = $meta['image_headline'] ?? $meta['title'];
	$max_w    = (int) ( $w * 0.56 );
	$size     = 64 * SS;
	do {
		$lines = wrap_text( $headline, $font_blk, $size, $max_w );
		if ( count( $lines ) <= 3 ) {
			break;
		}
		$size -= 4 * SS;
	} while ( $size > 34 * SS );
	$lh   = (int) ( $size * 1.28 );
	$ty   = (int) ( $h * 0.50 - ( count( $lines ) * $lh ) / 2 + $size * 0.85 ) + 20 * SS;
	$shad = hex( $im, '000000', 80 );
	foreach ( $lines as $n => $line ) {
		$y = $ty + $n * $lh;
		imagettftext( $im, $size, 0, $pad + 3 * SS, $y + 4 * SS, $shad, $font_blk, $line );
		imagettftext( $im, $size, 0, $pad, $y, hex( $im, 'ffffff' ), $font_blk, $line );
	}

	// Accent underline (gradient).
	$uy = $ty + ( count( $lines ) - 1 ) * $lh + 34 * SS;
	for ( $x = 0; $x < 180 * SS; $x++ ) {
		imageline( $im, $pad + $x, $uy, $pad + $x, $uy + 8 * SS, hex( $im, lerp_hex( $p[2], $p[3], $x / ( 180 * SS ) ) ) );
	}

	// Brand footer.
	$by = $h - 62 * SS;
	imagefilledellipse( $im, $pad + 9 * SS, $by - 8 * SS, 18 * SS, 18 * SS, hex( $im, $p[2] ) );
	imagettftext( $im, 19 * SS, 0, $pad + 30 * SS, $by, hex( $im, 'e2e8f0' ), $font_bold, 'seo-digitalmarketing.com' );

	// Downsample for anti-aliasing and save.
	$out = imagecreatetruecolor( W, H );
	imagecopyresampled( $out, $im, 0, 0, 0, 0, W, H, $w, $h );
	imageinterlace( $out, true );
	imagejpeg( $out, $dest, 84 );
	imagedestroy( $im );
	imagedestroy( $out );
}

/* ---------------------------- motifs ------------------------------ */

function motif_neural( $im, $x, $y, $w, $h, $p ) {
	$nodes = array();
	$cols  = 4;
	for ( $c = 0; $c < $cols; $c++ ) {
		$count = array( 3, 5, 5, 2 )[ $c ];
		for ( $r = 0; $r < $count; $r++ ) {
			$nodes[ $c ][] = array(
				$x + (int) ( $w * ( 0.08 + $c * 0.28 ) ) + mt_rand( -12, 12 ) * SS,
				$y + (int) ( $h * ( $r + 1 ) / ( $count + 1 ) ) + mt_rand( -14, 14 ) * SS,
			);
		}
	}
	for ( $c = 0; $c < $cols - 1; $c++ ) {
		foreach ( $nodes[ $c ] as $a ) {
			foreach ( $nodes[ $c + 1 ] as $b ) {
				if ( mt_rand( 0, 10 ) > 3 ) {
					thick_line( $im, $a[0], $a[1], $b[0], $b[1], hex( $im, mt_rand( 0, 1 ) ? $p[2] : $p[3], mt_rand( 70, 100 ) ), 2 * SS );
				}
			}
		}
	}
	foreach ( $nodes as $c => $col ) {
		foreach ( $col as $n ) {
			$r = ( $c === 3 ? 34 : mt_rand( 18, 26 ) ) * SS;
			imagefilledellipse( $im, $n[0], $n[1], $r * 2, $r * 2, hex( $im, $p[2], 95 ) );
			imagefilledellipse( $im, $n[0], $n[1], $r, $r, hex( $im, $c === 3 ? $p[4] : $p[3], 10 ) );
		}
	}
}

function motif_map( $im, $x, $y, $w, $h, $p ) {
	$cx = $x + (int) ( $w * 0.5 );
	$cy = $y + (int) ( $h * 0.62 );
	for ( $k = 5; $k >= 1; $k-- ) {
		imagesetthickness( $im, 3 * SS );
		imageellipse( $im, $cx, $cy, (int) ( $w * 0.22 * $k ), (int) ( $w * 0.08 * $k ), hex( $im, $p[3], 40 + $k * 14 ) );
	}
	imagesetthickness( $im, 1 );
	// Roads.
	for ( $k = 0; $k < 5; $k++ ) {
		thick_line( $im, $x + mt_rand( 0, $w ), $y + mt_rand( 0, $h ), $x + mt_rand( 0, $w ), $y + mt_rand( 0, $h ), hex( $im, 'ffffff', 105 ), 6 * SS );
	}
	// Pin.
	$pr = (int) ( $w * 0.17 );
	$py = $cy - (int) ( $pr * 2.0 );
	imagefilledpolygon( $im, array( $cx - (int) ( $pr * 0.82 ), $py + (int) ( $pr * 0.55 ), $cx + (int) ( $pr * 0.82 ), $py + (int) ( $pr * 0.55 ), $cx, $cy ), hex( $im, $p[2] ) );
	imagefilledellipse( $im, $cx, $py, $pr * 2, $pr * 2, hex( $im, $p[2] ) );
	imagefilledellipse( $im, $cx, $py, (int) ( $pr * 0.8 ), (int) ( $pr * 0.8 ), hex( $im, $p[0] ) );
	// Stars (reviews).
	for ( $s = 0; $s < 5; $s++ ) {
		star( $im, $x + (int) ( $w * 0.1 ) + $s * 46 * SS, $y + (int) ( $h * 0.08 ), 18 * SS, hex( $im, $p[4] ) );
	}
}

function star( $im, $cx, $cy, $r, $col ) {
	$pts = array();
	for ( $k = 0; $k < 10; $k++ ) {
		$rr    = $k % 2 ? $r * 0.45 : $r;
		$a     = -M_PI / 2 + $k * M_PI / 5;
		$pts[] = (int) ( $cx + cos( $a ) * $rr );
		$pts[] = (int) ( $cy + sin( $a ) * $rr );
	}
	imagefilledpolygon( $im, $pts, $col );
}

function motif_code( $im, $x, $y, $w, $h, $p ) {
	// Browser window with code lines + gauge.
	$wx = $x;
	$wy = $y + (int) ( $h * 0.05 );
	$ww = $w;
	$wh = (int) ( $h * 0.72 );
	imagefilledrectangle( $im, $wx, $wy, $wx + $ww, $wy + $wh, hex( $im, '020617', 30 ) );
	imagefilledrectangle( $im, $wx, $wy, $wx + $ww, $wy + 40 * SS, hex( $im, 'ffffff', 105 ) );
	foreach ( array( 'f87171', 'fbbf24', '4ade80' ) as $k => $c ) {
		imagefilledellipse( $im, $wx + ( 26 + $k * 26 ) * SS, $wy + 20 * SS, 14 * SS, 14 * SS, hex( $im, $c ) );
	}
	$ly = $wy + 70 * SS;
	while ( $ly < $wy + $wh - 30 * SS ) {
		$indent = mt_rand( 0, 3 ) * 28 * SS;
		$len    = mt_rand( 18, 60 ) / 100 * ( $ww - 80 * SS );
		$col    = array( $p[2], $p[3], $p[4], 'ffffff' )[ mt_rand( 0, 3 ) ];
		imagefilledrectangle( $im, $wx + 30 * SS + $indent, $ly, $wx + 30 * SS + $indent + (int) $len, $ly + 12 * SS, hex( $im, $col, mt_rand( 20, 70 ) ) );
		$ly += 30 * SS;
	}
	// Gauge (Core Web Vitals style).
	$gx = $x + (int) ( $w * 0.78 );
	$gy = $y + (int) ( $h * 0.86 );
	$gr = (int) ( $w * 0.36 );
	imagesetthickness( $im, 16 * SS );
	imagearc( $im, $gx, $gy, $gr, $gr, 180, 360, hex( $im, 'ffffff', 100 ) );
	imagearc( $im, $gx, $gy, $gr, $gr, 180, 180 + mt_rand( 140, 172 ), hex( $im, '4ade80' ) );
	imagesetthickness( $im, 1 );
}

function motif_search( $im, $x, $y, $w, $h, $p ) {
	// Bar chart + magnifier.
	$bars = 6;
	$bw   = (int) ( $w / ( $bars * 1.6 ) );
	$base = $y + (int) ( $h * 0.92 );
	for ( $b = 0; $b < $bars; $b++ ) {
		$bh = (int) ( $h * ( 0.15 + 0.11 * $b + mt_rand( 0, 10 ) / 100 ) );
		$bx = $x + $b * (int) ( $bw * 1.6 );
		imagefilledrectangle( $im, $bx, $base - $bh, $bx + $bw, $base, hex( $im, $b % 2 ? $p[3] : $p[2], 35 ) );
	}
	$mx = $x + (int) ( $w * 0.42 );
	$my = $y + (int) ( $h * 0.32 );
	$mr = (int) ( $w * 0.36 );
	imagefilledellipse( $im, $mx, $my, $mr, $mr, hex( $im, 'ffffff', 112 ) );
	imagesetthickness( $im, 18 * SS );
	imageellipse( $im, $mx, $my, $mr, $mr, hex( $im, $p[4] ) );
	imageline( $im, $mx + (int) ( $mr * 0.36 ), $my + (int) ( $mr * 0.36 ), $mx + (int) ( $mr * 0.72 ), $my + (int) ( $mr * 0.72 ), hex( $im, $p[4] ) );
	imagesetthickness( $im, 1 );
}

function motif_growth( $im, $x, $y, $w, $h, $p ) {
	// Rising line chart with area + arrow.
	$pts = array();
	$n   = 8;
	$val = 0.15;
	for ( $k = 0; $k < $n; $k++ ) {
		$val  += mt_rand( 4, 14 ) / 100 * ( mt_rand( 0, 5 ) ? 1 : -0.6 );
		$pts[] = array( $x + (int) ( $w * $k / ( $n - 1 ) ), $y + $h - (int) ( $h * min( 0.95, $val ) ) );
	}
	$poly = array();
	foreach ( $pts as $pt ) {
		$poly[] = $pt[0];
		$poly[] = $pt[1];
	}
	$poly[] = $x + $w;
	$poly[] = $y + $h;
	$poly[] = $x;
	$poly[] = $y + $h;
	imagefilledpolygon( $im, $poly, hex( $im, $p[2], 95 ) );
	for ( $k = 0; $k < $n - 1; $k++ ) {
		thick_line( $im, $pts[ $k ][0], $pts[ $k ][1], $pts[ $k + 1 ][0], $pts[ $k + 1 ][1], hex( $im, $p[2] ), 8 * SS );
		imagefilledellipse( $im, $pts[ $k ][0], $pts[ $k ][1], 22 * SS, 22 * SS, hex( $im, $p[4] ) );
	}
	$last = end( $pts );
	imagefilledpolygon( $im, array( $last[0] - 10 * SS, $last[1] - 40 * SS, $last[0] + 34 * SS, $last[1] - 4 * SS, $last[0] - 22 * SS, $last[1] + 18 * SS ), hex( $im, $p[3] ) );
	// Channel bubbles.
	for ( $k = 0; $k < 4; $k++ ) {
		$bx = $x + mt_rand( 0, (int) ( $w * 0.6 ) );
		$by = $y + mt_rand( 0, (int) ( $h * 0.35 ) );
		$br = mt_rand( 40, 70 ) * SS;
		imagefilledellipse( $im, $bx, $by, $br, $br, hex( $im, array( $p[3], $p[4], $p[2] )[ $k % 3 ], 55 ) );
	}
}

function motif_links( $im, $x, $y, $w, $h, $p ) {
	$cx = $x + (int) ( $w / 2 );
	$cy = $y + (int) ( $h / 2 );
	imagesetthickness( $im, 22 * SS );
	for ( $k = -1; $k <= 1; $k++ ) {
		$ex = $cx + $k * (int) ( $w * 0.28 );
		$ey = $cy + $k * (int) ( $h * 0.18 );
		imageellipse( $im, $ex, $ey, (int) ( $w * 0.42 ), (int) ( $w * 0.24 ), hex( $im, $k ? $p[2] : $p[3] ) );
	}
	imagesetthickness( $im, 1 );
}

function motif_cluster( $im, $x, $y, $w, $h, $p ) {
	$cx = $x + (int) ( $w / 2 );
	$cy = $y + (int) ( $h / 2 );
	$n  = 7;
	for ( $k = 0; $k < $n; $k++ ) {
		$a  = 2 * M_PI * $k / $n + mt_rand( 0, 30 ) / 100;
		$r  = $w * 0.42;
		$nx = (int) ( $cx + cos( $a ) * $r );
		$ny = (int) ( $cy + sin( $a ) * $r * 0.9 );
		thick_line( $im, $cx, $cy, $nx, $ny, hex( $im, $p[3], 50 ), 4 * SS );
		imagefilledellipse( $im, $nx, $ny, 56 * SS, 56 * SS, hex( $im, $p[3], 30 ) );
	}
	imagefilledellipse( $im, $cx, $cy, 130 * SS, 130 * SS, hex( $im, $p[2] ) );
	imagefilledellipse( $im, $cx, $cy, 60 * SS, 60 * SS, hex( $im, $p[4] ) );
}

function motif_play( $im, $x, $y, $w, $h, $p ) {
	// Video player card with play button + progress bar + thumbnails.
	$cw = $w;
	$ch = (int) ( $w * 0.58 );
	$cy = $y + (int) ( $h * 0.12 );
	imagefilledrectangle( $im, $x, $cy, $x + $cw, $cy + $ch, hex( $im, '020617', 25 ) );
	$cx = $x + (int) ( $cw / 2 );
	$my = $cy + (int) ( $ch / 2 );
	$r  = (int) ( $cw * 0.13 );
	imagefilledellipse( $im, $cx, $my, $r * 2, $r * 2, hex( $im, $p[2] ) );
	imagefilledpolygon( $im, array( $cx - (int) ( $r * 0.35 ), $my - (int) ( $r * 0.5 ), $cx + (int) ( $r * 0.55 ), $my, $cx - (int) ( $r * 0.35 ), $my + (int) ( $r * 0.5 ) ), hex( $im, 'ffffff' ) );
	$by = $cy + $ch - 26 * SS;
	imagefilledrectangle( $im, $x + 20 * SS, $by, $x + $cw - 20 * SS, $by + 8 * SS, hex( $im, 'ffffff', 100 ) );
	imagefilledrectangle( $im, $x + 20 * SS, $by, $x + 20 * SS + (int) ( ( $cw - 40 * SS ) * mt_rand( 45, 75 ) / 100 ), $by + 8 * SS, hex( $im, $p[3] ) );
	$ty = $cy + $ch + 24 * SS;
	$tw = (int) ( ( $cw - 2 * 18 * SS ) / 3 );
	for ( $k = 0; $k < 3; $k++ ) {
		$tx = $x + $k * ( $tw + 18 * SS );
		imagefilledrectangle( $im, $tx, $ty, $tx + $tw, $ty + (int) ( $tw * 0.56 ), hex( $im, array( $p[2], $p[3], $p[4] )[ $k ], 70 ) );
	}
}

function motif_cart( $im, $x, $y, $w, $h, $p ) {
	// Shopping bag + product tiles + price tag.
	$bx = $x + (int) ( $w * 0.18 );
	$by = $y + (int) ( $h * 0.28 );
	$bw = (int) ( $w * 0.64 );
	$bh = (int) ( $h * 0.62 );
	imagesetthickness( $im, 14 * SS );
	imagearc( $im, $bx + (int) ( $bw / 2 ), $by, (int) ( $bw * 0.5 ), (int) ( $bw * 0.5 ), 180, 360, hex( $im, $p[4] ) );
	imagesetthickness( $im, 1 );
	imagefilledrectangle( $im, $bx, $by, $bx + $bw, $by + $bh, hex( $im, $p[2], 10 ) );
	imagefilledrectangle( $im, $bx, $by, $bx + $bw, $by + (int) ( $bh * 0.16 ), hex( $im, $p[3], 20 ) );
	for ( $k = 0; $k < 3; $k++ ) {
		star( $im, $bx + (int) ( $bw * 0.25 ) + $k * (int) ( $bw * 0.25 ), $by + (int) ( $bh * 0.55 ), 26 * SS, hex( $im, 'ffffff', 15 ) );
	}
	// Price tag.
	$tx = $x + (int) ( $w * 0.74 );
	$ty = $y + (int) ( $h * 0.12 );
	imagefilledpolygon( $im, array( $tx, $ty, $tx + 120 * SS, $ty, $tx + 150 * SS, $ty + 40 * SS, $tx + 120 * SS, $ty + 80 * SS, $tx, $ty + 80 * SS ), hex( $im, $p[4] ) );
	imagefilledellipse( $im, $tx + 118 * SS, $ty + 40 * SS, 16 * SS, 16 * SS, hex( $im, $p[0] ) );
}
