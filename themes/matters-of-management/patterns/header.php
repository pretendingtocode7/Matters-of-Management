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

// The logo goes to the Home page, wherever that page lives (/home/ when another page is set as the front page).
$mom_home_page = get_page_by_path( 'home', OBJECT, 'page' );
$mom_home      = esc_url( $mom_home_page && 'publish' === $mom_home_page->post_status ? get_permalink( $mom_home_page ) : home_url( '/' ) );
?>
<!-- wp:group {"tagName":"header","align":"full","className":"mom-header","layout":{"type":"constrained","contentSize":"70rem"}} -->
<header class="wp-block-group alignfull mom-header"><!-- wp:group {"className":"mom-header__row","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group mom-header__row"><!-- wp:image {"className":"mom-logo","sizeSlug":"full","linkDestination":"custom"} -->
<figure class="wp-block-image size-full mom-logo"><a href="<?php echo $mom_home; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo.png' ) ); ?>" alt="Matters of Management home" width="894" height="221"/></a></figure>
<!-- /wp:image -->

<!-- wp:navigation {"overlayMenu":"mobile","className":"mom-nav","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:navigation-submenu {"label":"Services","url":"<?php echo $mom_link( '/services/' ); // phpcs:ignore ?>","kind":"custom"} -->
<!-- wp:navigation-link {"label":"All services","url":"<?php echo $mom_link( '/services/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"AI readiness assessment","url":"<?php echo $mom_link( '/ai-assessment/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-link {"label":"Who We Serve","url":"<?php echo $mom_link( '/who-we-serve/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-submenu {"label":"About","url":"<?php echo $mom_link( '/about/' ); // phpcs:ignore ?>","kind":"custom"} -->
<!-- wp:navigation-link {"label":"About Rachel","url":"<?php echo $mom_link( '/about/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Partner network","url":"<?php echo $mom_link( '/partner-network/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-submenu {"label":"Events","url":"<?php echo $mom_link( '/speaking/' ); // phpcs:ignore ?>","kind":"custom"} -->
<!-- wp:navigation-link {"label":"Events \u0026 speaking","url":"<?php echo $mom_link( '/speaking/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"People Leaders Collab","url":"<?php echo $mom_link( '/people-leaders-collab/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-submenu {"label":"Insights","url":"<?php echo $mom_link( '/thought-leadership/' ); // phpcs:ignore ?>","kind":"custom"} -->
<!-- wp:navigation-link {"label":"Articles","url":"<?php echo $mom_link( '/insights/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Published works","url":"<?php echo $mom_link( '/published-works/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-link {"label":"Let\u2019s Talk","url":"<?php echo $mom_link( '/contact/' ); // phpcs:ignore ?>","kind":"custom","className":"mom-nav__cta"} /-->
<!-- /wp:navigation --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->
