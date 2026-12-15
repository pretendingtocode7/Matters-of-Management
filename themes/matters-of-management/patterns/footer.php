<?php
/**
 * Title: Site footer
 * Slug: matters-of-management/footer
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
<!-- wp:group {"tagName":"footer","align":"full","className":"mom-footer","layout":{"type":"constrained","contentSize":"70rem"}} -->
<footer class="wp-block-group alignfull mom-footer"><!-- wp:shortcode -->
[mom_newsletter]
<!-- /wp:shortcode -->

<!-- wp:columns {"className":"mom-footer__cols"} -->
<div class="wp-block-columns mom-footer__cols"><!-- wp:column {"width":"30%"} -->
<div class="wp-block-column" style="flex-basis:30%"><!-- wp:image {"className":"mom-footer__logo","sizeSlug":"full","linkDestination":"custom"} -->
<figure class="wp-block-image size-full mom-footer__logo"><a href="<?php echo $mom_home; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-light.png' ) ); ?>" alt="Matters of Management home" width="894" height="221"/></a></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"30%"} -->
<div class="wp-block-column" style="flex-basis:30%"><!-- wp:paragraph {"className":"mom-footer__name"} -->
<p class="mom-footer__name">Matters of Management</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[mom_contact_details]
<!-- /wp:shortcode --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:list {"className":"mom-footer__list"} -->
<ul class="wp-block-list mom-footer__list"><!-- wp:list-item -->
<li><a href="<?php echo $mom_home; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>">Home</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/services/' ); // phpcs:ignore ?>">Services</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/who-we-serve/' ); // phpcs:ignore ?>">Who We Serve</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/about/' ); // phpcs:ignore ?>">About Rachel</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/programs/' ); // phpcs:ignore ?>">Programs &amp; Workshops</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/speaking/' ); // phpcs:ignore ?>">Events &amp; Speaking</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/insights/' ); // phpcs:ignore ?>">Insights</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:list {"className":"mom-footer__list"} -->
<ul class="wp-block-list mom-footer__list"><!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/published-works/' ); // phpcs:ignore ?>">Published works</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/people-leaders-collab/' ); // phpcs:ignore ?>">People Leaders Collab</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/ai-assessment/' ); // phpcs:ignore ?>">AI assessment</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/contact/' ); // phpcs:ignore ?>">Let’s connect ↗</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:paragraph {"className":"mom-footer__legal"} -->
<p class="mom-footer__legal">© <?php echo esc_html( gmdate( 'Y' ) ); ?> Matters of Management, LLC. All rights reserved.</p>
<!-- /wp:paragraph --></footer>
<!-- /wp:group -->
