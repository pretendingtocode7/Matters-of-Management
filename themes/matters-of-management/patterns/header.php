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
<!-- wp:navigation-submenu {"label":"Services","url":"<?php echo $mom_link( '/services/' ); // phpcs:ignore ?>","kind":"custom","className":"mom-mega"} -->
<!-- wp:navigation-submenu {"label":"People \u0026 talent","url":"<?php echo $mom_link( '/services/#people' ); // phpcs:ignore ?>","kind":"custom","className":"mom-mega__group"} -->
<!-- wp:navigation-link {"label":"Fractional HR","url":"<?php echo $mom_link( '/services/fractional-hr/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Fractional COO","url":"<?php echo $mom_link( '/services/fractional-coo/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"People strategy","url":"<?php echo $mom_link( '/services/people-strategy/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"HR and talent advisory","url":"<?php echo $mom_link( '/services/hr-talent-advisory/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Recruiting","url":"<?php echo $mom_link( '/services/recruiting/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-submenu {"label":"Leadership \u0026 culture","url":"<?php echo $mom_link( '/services/#leadership' ); // phpcs:ignore ?>","kind":"custom","className":"mom-mega__group"} -->
<!-- wp:navigation-link {"label":"Leadership development and coaching","url":"<?php echo $mom_link( '/services/leadership-development/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Executive coaching","url":"<?php echo $mom_link( '/services/executive-coaching/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Partner retreats","url":"<?php echo $mom_link( '/services/partner-retreats/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Cultural alignment","url":"<?php echo $mom_link( '/services/cultural-alignment/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Board leadership","url":"<?php echo $mom_link( '/services/board-leadership/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-submenu {"label":"Strategy \u0026 growth","url":"<?php echo $mom_link( '/services/#growth' ); // phpcs:ignore ?>","kind":"custom","className":"mom-mega__group"} -->
<!-- wp:navigation-link {"label":"Strategic planning","url":"<?php echo $mom_link( '/services/strategic-planning/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Business development training","url":"<?php echo $mom_link( '/services/business-development-training/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Growth management","url":"<?php echo $mom_link( '/services/growth-management/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Value creation","url":"<?php echo $mom_link( '/services/value-creation/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Mergers, PE \u0026 integration","url":"<?php echo $mom_link( '/services/mergers-pe-integration/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-submenu {"label":"Change \u0026 AI","url":"<?php echo $mom_link( '/services/#change' ); // phpcs:ignore ?>","kind":"custom","className":"mom-mega__group"} -->
<!-- wp:navigation-link {"label":"Change management","url":"<?php echo $mom_link( '/services/change-management/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"AI strategy and integration","url":"<?php echo $mom_link( '/services/ai-strategy/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-link {"label":"All services","url":"<?php echo $mom_link( '/services/' ); // phpcs:ignore ?>","kind":"custom","className":"mom-mega__all"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-link {"label":"Who We Serve","url":"<?php echo $mom_link( '/who-we-serve/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Programs","url":"<?php echo $mom_link( '/programs/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Speaking","url":"<?php echo $mom_link( '/speaking/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-submenu {"label":"Insights","url":"<?php echo $mom_link( '/insights/' ); // phpcs:ignore ?>","kind":"custom"} -->
<!-- wp:navigation-link {"label":"Articles","url":"<?php echo $mom_link( '/insights/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Published works","url":"<?php echo $mom_link( '/published-works/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-submenu {"label":"Resources","url":"<?php echo $mom_link( '/ai-assessment/' ); // phpcs:ignore ?>","kind":"custom"} -->
<!-- wp:navigation-link {"label":"AI readiness assessment","url":"<?php echo $mom_link( '/ai-assessment/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"CPA HR People Leaders Collab","url":"<?php echo $mom_link( '/people-leaders-collab/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- /wp:navigation-submenu -->
<!-- wp:navigation-link {"label":"About","url":"<?php echo $mom_link( '/about/' ); // phpcs:ignore ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Let\u2019s Talk","url":"<?php echo $mom_link( '/contact/' ); // phpcs:ignore ?>","kind":"custom","className":"mom-nav__cta"} /-->
<!-- /wp:navigation --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->
