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
?>
<!-- wp:group {"tagName":"footer","align":"full","className":"mom-footer","layout":{"type":"constrained","contentSize":"72rem"}} -->
<footer class="wp-block-group alignfull mom-footer"><!-- wp:columns {"className":"mom-footer__cols"} -->
<div class="wp-block-columns mom-footer__cols"><!-- wp:column {"width":"40%"} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:paragraph {"className":"mom-footer__name"} -->
<p class="mom-footer__name">Matters of Management</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>A people, leadership and growth partner for professional-services firms.</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[mom_contact_details]
<!-- /wp:shortcode --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3,"className":"mom-footer__heading"} -->
<h3 class="wp-block-heading mom-footer__heading">The firm</h3>
<!-- /wp:heading -->

<!-- wp:list {"className":"mom-footer__list"} -->
<ul class="wp-block-list mom-footer__list"><!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/about/' ); // phpcs:ignore ?>">About</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/services/' ); // phpcs:ignore ?>">Services</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/who-we-serve/' ); // phpcs:ignore ?>">Who we serve</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/contact/' ); // phpcs:ignore ?>">Contact</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3,"className":"mom-footer__heading"} -->
<h3 class="wp-block-heading mom-footer__heading">Ideas</h3>
<!-- /wp:heading -->

<!-- wp:list {"className":"mom-footer__list"} -->
<ul class="wp-block-list mom-footer__list"><!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/speaking/' ); // phpcs:ignore ?>">Speaking</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/insights/' ); // phpcs:ignore ?>">Insights</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/published-works/' ); // phpcs:ignore ?>">Published works</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/ai-assessment/' ); // phpcs:ignore ?>">AI assessment</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3,"className":"mom-footer__heading"} -->
<h3 class="wp-block-heading mom-footer__heading">Community</h3>
<!-- /wp:heading -->

<!-- wp:list {"className":"mom-footer__list"} -->
<ul class="wp-block-list mom-footer__list"><!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/people-leaders-collab/' ); // phpcs:ignore ?>">People Leaders Collab</a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="<?php echo $mom_link( '/partner-network/' ); // phpcs:ignore ?>">Partner network</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:paragraph {"className":"mom-footer__legal"} -->
<p class="mom-footer__legal">© <?php echo esc_html( gmdate( 'Y' ) ); ?> Matters of Management, LLC. All rights reserved.</p>
<!-- /wp:paragraph --></footer>
<!-- /wp:group -->
