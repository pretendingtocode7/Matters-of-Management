<?php
/**
 * Title: Site header
 * Slug: matters-of-management/header
 * Categories: matters-of-management
 * Inserter: no
 *
 * @package MattersOfManagement
 */

defined( 'ABSPATH' ) || exit;

$mom_link = static fn( string $path ): string => esc_url( home_url( $path ) );
?>
<!-- wp:group {"tagName":"header","align":"full","className":"mom-header","layout":{"type":"constrained","contentSize":"70rem"}} -->
<header class="wp-block-group alignfull mom-header"><!-- wp:group {"className":"mom-header__row","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group mom-header__row"><!-- wp:image {"className":"mom-logo","sizeSlug":"full","linkDestination":"custom"} -->
<figure class="wp-block-image size-full mom-logo"><a href="<?php echo $mom_link( '/' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in closure. ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo.png' ) ); ?>" alt="Matters of Management home" width="894" height="221"/></a></figure>
<!-- /wp:image -->

<!-- wp:navigation {"overlayMenu":"mobile","className":"mom-nav","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:navigation-link {"label":"Services","url":"<?php echo $mom_link( '/services/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Who We Serve","url":"<?php echo $mom_link( '/who-we-serve/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"About","url":"<?php echo $mom_link( '/about/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Events","url":"<?php echo $mom_link( '/speaking/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Insights","url":"<?php echo $mom_link( '/thought-leadership/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Let\u2019s Talk","url":"<?php echo $mom_link( '/contact/' ); // phpcs:ignore ?>","kind":"custom","className":"mom-nav__cta"} /-->
<!-- /wp:navigation --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->
