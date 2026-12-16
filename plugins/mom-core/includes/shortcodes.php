<?php
/**
 * Front-end lists. Each one is placed on a page with a Shortcode block.
 *
 * [mom_events]            Upcoming and past speaking engagements.
 * [mom_works]             Published works grouped by type.
 * [mom_books]             Books only, with covers and a Get the book button.
 * [mom_partners]          Partner network.
 * [mom_assessment_link]   Button to the AI assessment.
 * [mom_newsletter]        Newsletter sign-up for the footer (Zoho Campaigns).
 * [mom_assessment]        The AI readiness assessment (from the AI Readiness Assessment plugin).
 * [mom_contact_details]   Email, phone and LinkedIn from Settings.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Today's date in the site time zone.
 */
function mom_today(): string {
	return wp_date( 'Y-m-d' );
}

/**
 * Query engagements on one side of today.
 *
 * @param string $when  "upcoming" or "past".
 * @param int    $limit Maximum number, -1 for all.
 * @param string $kind  "all", "collab" or "speaking".
 * @return WP_Post[]
 */
function mom_get_events( string $when, int $limit = -1, string $kind = 'all' ): array {
	$today    = mom_today();
	$upcoming = 'upcoming' === $when;

	// An engagement counts as upcoming until its end date (or its date) has passed.
	$query = new WP_Query(
		array(
			'post_type'      => 'mom_event',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'meta_key'       => '_mom_event_date', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small list.
			'orderby'        => 'meta_value',
			'order'          => $upcoming ? 'ASC' : 'DESC',
		)
	);

	$events = array_filter(
		$query->posts,
		static function ( WP_Post $event ) use ( $today, $upcoming, $kind ): bool {
			$is_collab = 'collab' === get_post_meta( $event->ID, '_mom_event_kind', true );
			if ( ( 'collab' === $kind && ! $is_collab ) || ( 'speaking' === $kind && $is_collab ) ) {
				return false;
			}
			$start = (string) get_post_meta( $event->ID, '_mom_event_date', true );
			$end   = (string) get_post_meta( $event->ID, '_mom_event_end_date', true );
			$last  = ( $end && $end > $start ) ? $end : $start;
			if ( '' === $last ) {
				return false;
			}
			return $upcoming ? $last >= $today : $last < $today;
		}
	);

	return $limit > 0 ? array_slice( array_values( $events ), 0, $limit ) : array_values( $events );
}

/**
 * One engagement as a list item.
 *
 * @param WP_Post $event Engagement.
 */
function mom_render_event( WP_Post $event ): string {
	$start    = (string) get_post_meta( $event->ID, '_mom_event_date', true );
	$end      = (string) get_post_meta( $event->ID, '_mom_event_end_date', true );
	$session  = (string) get_post_meta( $event->ID, '_mom_event_session', true );
	$location = (string) get_post_meta( $event->ID, '_mom_event_location', true );
	$url      = (string) get_post_meta( $event->ID, '_mom_event_url', true );
	$time     = mom_event_time( $event->ID );
	$start_ts = strtotime( $start . ' 12:00:00' );
	$last     = ( $end && $end > $start ) ? $end : $start;

	// Upcoming Collab sessions get a sign-up button: the event's own link, or the sign-up form.
	$signup = '';
	if ( 'collab' === get_post_meta( $event->ID, '_mom_event_kind', true ) && $last >= mom_today() ) {
		$signup = $url ? $url : home_url( '/people-leaders-collab/#sign-up' );
	}

	$range = wp_date( 'F j, Y', $start_ts );
	if ( $end && $end > $start ) {
		$end_ts = strtotime( $end . ' 12:00:00' );
		$range  = wp_date( 'Y-m', $start_ts ) === wp_date( 'Y-m', $end_ts )
			? wp_date( 'F j', $start_ts ) . '–' . wp_date( 'j, Y', $end_ts )
			: wp_date( 'F j', $start_ts ) . ' – ' . wp_date( 'F j, Y', $end_ts );
	}

	$title = esc_html( get_the_title( $event ) );
	if ( $url ) {
		$title = sprintf( '<a href="%s" rel="noopener">%s</a>', esc_url( $url ), $title );
	}

	$out  = '<li class="mom-event">';
	$out .= sprintf(
		'<time class="mom-event__date" datetime="%1$s"><span class="screen-reader-text">%5$s</span><span class="mom-event__month" aria-hidden="true">%2$s</span><span class="mom-event__day" aria-hidden="true">%3$s</span><span class="mom-event__year" aria-hidden="true">%4$s</span></time>',
		esc_attr( $start ),
		esc_html( wp_date( 'M', $start_ts ) ),
		esc_html( wp_date( 'j', $start_ts ) ),
		esc_html( wp_date( 'Y', $start_ts ) ),
		esc_html( wp_date( 'F j, Y', $start_ts ) . ' ' )
	);
	$out .= '<div class="mom-event__body">';
	$out .= '<h3 class="mom-event__title">' . $title . '</h3>';
	if ( $session ) {
		$out .= '<p class="mom-event__session">' . esc_html( $session ) . '</p>';
	}
	$meta = array_filter( array( $range, $time, $location ) );
	$out .= '<p class="mom-event__meta">' . esc_html( implode( ', ', $meta ) ) . '</p>';
	if ( $signup ) {
		$out .= '<p class="mom-event__action"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $signup ) . '">Sign up</a></p>';
	}
	$out .= '</div></li>';

	return $out;
}

/**
 * An event's time with the site's time zone added, e.g. "1:00 pm ET".
 *
 * The zone is added only when the time was typed without one, so "1:00 pm PT" is left as it is.
 *
 * @param int $event_id Event post ID.
 */
function mom_event_time( int $event_id ): string {
	$time = trim( (string) get_post_meta( $event_id, '_mom_event_time', true ) );
	if ( '' === $time ) {
		return '';
	}
	$zone = mom_setting( 'event_timezone' );
	if ( '' === $zone ) {
		$zone = 'ET';
	}
	// Ends in a clock time (digits, or am/pm): no zone was given.
	if ( preg_match( '/(\d|[ap]\.?m\.?)$/i', $time ) ) {
		$time .= ' ' . $zone;
	}
	return $time;
}

add_shortcode(
	'mom_events',
	static function ( $atts ): string {
		$atts = shortcode_atts(
			array(
				'show'    => 'all',
				'limit'   => '0',
				'kind'    => 'all',
				'heading' => '',
			),
			$atts,
			'mom_events'
		);
		$kind  = in_array( $atts['kind'], array( 'all', 'collab', 'speaking' ), true ) ? $atts['kind'] : 'all';
		$show  = in_array( $atts['show'], array( 'all', 'upcoming', 'past' ), true ) ? $atts['show'] : 'all';
		$limit = absint( $atts['limit'] );
		$out   = '<div class="mom-events">';

		if ( 'past' !== $show ) {
			$upcoming = mom_get_events( 'upcoming', $limit ? $limit : -1, $kind );
			$heading  = sanitize_text_field( $atts['heading'] );
			if ( $upcoming ) {
				if ( '' !== $heading ) {
					$out .= '<h2 class="mom-events__heading">' . esc_html( $heading ) . '</h2>';
				}
				$out .= '<ol class="mom-event-list">' . implode( '', array_map( 'mom_render_event', $upcoming ) ) . '</ol>';
			} elseif ( 'collab' === $kind ) {
				$out .= '<p class="mom-empty">The next session date is being confirmed. Sign up below and we will send it to you.</p>';
			} elseif ( '' === $heading ) {
				$out .= '<p class="mom-empty">No public engagements are on the calendar right now. New dates are added here as soon as they are confirmed.</p>';
			}
			// With a heading set and nothing upcoming, the whole upcoming block is left out.
		}

		if ( 'upcoming' !== $show ) {
			$past = mom_get_events( 'past', $limit ? $limit : 12, $kind );
			if ( $past ) {
				if ( 'all' === $show ) {
					$out .= '<h2 class="mom-events__past-heading">' . ( 'collab' === $kind ? 'Past sessions' : 'Past engagements' ) . '</h2>';
				}
				$out .= '<ol class="mom-event-list mom-event-list--past">' . implode( '', array_map( 'mom_render_event', $past ) ) . '</ol>';
			} elseif ( 'past' === $show ) {
				$out .= '<p class="mom-empty">Past engagements will be listed here.</p>';
			}
		}

		return $out . '</div>';
	}
);

add_shortcode(
	'mom_works',
	static function (): string {
		$works = get_posts(
			array(
				'post_type'   => 'mom_work',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		if ( ! $works ) {
			return '<p class="mom-empty">Books, articles and features are being added to this page.</p>';
		}

		$groups = array();
		foreach ( $works as $work ) {
			$terms = get_the_terms( $work, 'mom_work_type' );
			$type  = ( is_array( $terms ) && $terms ) ? $terms[0]->name : 'Other';
			$groups[ $type ][] = $work;
		}

		// Fixed order for the standard types, then anything custom alphabetically.
		$order = array( 'Books', 'Articles', 'Features and interviews', 'Reports' );
		uksort(
			$groups,
			static function ( string $a, string $b ) use ( $order ): int {
				$ia = array_search( $a, $order, true );
				$ib = array_search( $b, $order, true );
				$ia = false === $ia ? 99 : $ia;
				$ib = false === $ib ? 99 : $ib;
				return $ia === $ib ? strcasecmp( $a, $b ) : $ia <=> $ib;
			}
		);

		$out = '<div class="mom-works">';
		foreach ( $groups as $type => $items ) {
			usort(
				$items,
				static fn( WP_Post $a, WP_Post $b ): int => strcmp(
					(string) get_post_meta( $b->ID, '_mom_work_year', true ),
					(string) get_post_meta( $a->ID, '_mom_work_year', true )
				)
			);
			$out .= '<section class="mom-works__group"><h2 class="mom-works__type">' . esc_html( $type ) . '</h2><ul class="mom-work-list">';
			foreach ( $items as $work ) {
				$url    = (string) get_post_meta( $work->ID, '_mom_work_url', true );
				$source = (string) get_post_meta( $work->ID, '_mom_work_source', true );
				$year   = (string) get_post_meta( $work->ID, '_mom_work_year', true );
				$title  = esc_html( get_the_title( $work ) );
				if ( $url ) {
					$title = sprintf( '<a href="%s" rel="noopener">%s</a>', esc_url( $url ), $title );
				}
				$out .= '<li class="mom-work">';
				if ( has_post_thumbnail( $work ) ) {
					$out .= get_the_post_thumbnail( $work, 'medium', array( 'class' => 'mom-work__cover' ) );
				}
				$out .= '<div class="mom-work__body"><h3 class="mom-work__title">' . $title . '</h3>';
				$meta = array_filter( array( $source, $year ) );
				if ( $meta ) {
					$out .= '<p class="mom-work__meta">' . esc_html( implode( ', ', $meta ) ) . '</p>';
				}
				if ( has_excerpt( $work ) ) {
					$out .= '<p class="mom-work__summary">' . esc_html( get_the_excerpt( $work ) ) . '</p>';
				}
				$out .= '</div></li>';
			}
			$out .= '</ul></section>';
		}
		return $out . '</div>';
	}
);

add_shortcode(
	'mom_books',
	static function (): string {
		$books = get_posts(
			array(
				'post_type'   => 'mom_work',
				'post_status' => 'publish',
				'numberposts' => 6,
				'meta_key'    => '_mom_work_year', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a handful of posts.
				'orderby'     => 'meta_value',
				'order'       => 'DESC',
				'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- a handful of posts.
					array(
						'taxonomy' => 'mom_work_type',
						'field'    => 'name',
						'terms'    => 'Books',
					),
				),
			)
		);
		if ( ! $books ) {
			return '';
		}
		// One line per book for the home page. Other books fall back to their summary.
		$lines = array(
			'Accounting For Times: Evolve or Dissolve' => 'With Dr. Jessica Levin. How accounting and law firms got here, and what they must change to last.',
			'Train Your Successor'                     => 'A practical guide to training and keeping the future leaders of public accounting firms.',
		);
		$out = '<ul class="mom-books">';
		foreach ( $books as $book ) {
			$name = get_the_title( $book );
			$url  = (string) get_post_meta( $book->ID, '_mom_work_url', true );
			$text = has_excerpt( $book ) ? get_the_excerpt( $book ) : '';
			foreach ( $lines as $match => $line ) {
				if ( 0 === stripos( $name, $match ) ) {
					$text = $line;
				}
			}
			$out .= '<li class="mom-book">';
			if ( has_post_thumbnail( $book ) ) {
				$out .= get_the_post_thumbnail( $book, 'medium', array( 'class' => 'mom-book__cover' ) );
			}
			$out .= '<div class="mom-book__body"><h3 class="mom-book__title">' . esc_html( $name ) . '</h3>';
			if ( '' !== $text ) {
				$out .= '<p>' . esc_html( $text ) . '</p>';
			}
			if ( '' !== $url ) {
				$out .= '<p><a class="wp-element-button" href="' . esc_url( $url ) . '" rel="noopener">Get the book<span class="screen-reader-text">: ' . esc_html( $name ) . '</span></a></p>';
			}
			$out .= '</div></li>';
		}
		return $out . '</ul>';
	}
);

add_shortcode(
	'mom_partners',
	static function (): string {
		$partners = get_posts(
			array(
				'post_type'   => 'mom_partner',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		if ( ! $partners ) {
			return '<p class="mom-empty">Partner profiles are being added to this page.</p>';
		}

		$out = '<ul class="mom-partner-list">';
		foreach ( $partners as $partner ) {
			$url       = (string) get_post_meta( $partner->ID, '_mom_partner_url', true );
			$specialty = (string) get_post_meta( $partner->ID, '_mom_partner_specialty', true );
			$out      .= '<li class="mom-partner">';
			if ( has_post_thumbnail( $partner ) ) {
				$out .= get_the_post_thumbnail( $partner, 'medium', array( 'class' => 'mom-partner__logo' ) );
			}
			if ( $specialty ) {
				$out .= '<p class="mom-partner__specialty">' . esc_html( $specialty ) . '</p>';
			}
			$out .= '<h3 class="mom-partner__name">' . esc_html( get_the_title( $partner ) ) . '</h3>';
			if ( has_excerpt( $partner ) ) {
				$out .= '<p class="mom-partner__summary">' . esc_html( get_the_excerpt( $partner ) ) . '</p>';
			}
			if ( $url ) {
				$host = wp_parse_url( $url, PHP_URL_HOST );
				$out .= sprintf(
					'<p class="mom-partner__link"><a href="%s" rel="noopener">%s</a></p>',
					esc_url( $url ),
					esc_html( $host ? preg_replace( '/^www\./', '', $host ) : 'Visit website' )
				);
			}
			$out .= '</li>';
		}
		return $out . '</ul>';
	}
);

add_shortcode(
	'mom_assessment_link',
	static function ( $atts ): string {
		$atts = shortcode_atts( array( 'text' => 'Take the AI assessment' ), $atts, 'mom_assessment_link' );
		$url  = mom_setting( 'assessment_url' );
		if ( '' === $url ) {
			$url = home_url( '/ai-assessment/#assessment' );
		}
		return sprintf(
			'<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="%s" rel="noopener">%s</a></div></div>',
			esc_url( $url ),
			esc_html( $atts['text'] )
		);
	}
);

/*
 * The assessment itself comes from the separate AI Readiness Assessment plugin.
 * If that plugin is off, the page shows a short note in place of a raw shortcode.
 */
add_action(
	'init',
	static function (): void {
		if ( shortcode_exists( 'mom_assessment' ) ) {
			return;
		}
		add_shortcode(
			'mom_assessment',
			static function (): string {
				return '<p class="mom-coming-soon">The assessment is being updated. <a href="' . esc_url( home_url( '/contact/' ) ) . '">Contact us</a> and we will send it to you.</p>';
			}
		);
	},
	20
);

add_shortcode(
	'mom_newsletter',
	static function (): string {
		$file = MOM_CORE_DIR . 'templates/newsletter-form.html';
		if ( '1' === mom_setting( 'newsletter_off' ) || ! is_readable( $file ) ) {
			return '';
		}
		// The form is Zoho Campaigns' own embed code, kept as a file in this plugin and shown exactly as Zoho supplies it.
		$form = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.

		return '<div class="mom-newsletter"><div class="mom-newsletter__intro"><p class="mom-newsletter__title">Matters of Management newsletter</p>'
			. '<p class="mom-newsletter__text">People, leadership and growth ideas for professional-services firms, sent by email.</p></div>'
			. '<div class="mom-newsletter__form">' . $form . '</div></div>';
	}
);

add_shortcode(
	'mom_contact_details',
	static function (): string {
		$address  = mom_setting( 'address' );
		$email    = mom_setting( 'public_email' );
		$phone    = mom_setting( 'phone' );
		$linkedin = mom_setting( 'linkedin_url' );
		$items    = array();

		if ( $address ) {
			$items[] = '<li>' . esc_html( $address ) . '</li>';
		}
		if ( $phone ) {
			$items[] = '<li><span class="mom-contact__label">T:</span> <a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></li>';
		}
		if ( $email ) {
			$safe    = antispambot( $email );
			$items[] = '<li><span class="mom-contact__label">E:</span> <a href="' . esc_url( 'mailto:' . $safe ) . '">' . esc_html( $safe ) . '</a></li>';
		}
		if ( $linkedin ) {
			$items[] = '<li><a href="' . esc_url( $linkedin ) . '" rel="noopener">Connect on LinkedIn</a></li>';
		}

		return $items ? '<ul class="mom-contact-details">' . implode( '', $items ) . '</ul>' : '';
	}
);

/*
 * WordPress only expands shortcodes in page content. This makes the shortcodes
 * above also work in the header, footer and other theme templates. It is
 * limited to this plugin's own shortcodes.
 */
add_filter(
	'render_block_core/shortcode',
	static function ( $html ) {
		if ( ! is_string( $html ) || ! str_contains( $html, '[mom_' ) ) {
			return $html;
		}
		$tags  = array( 'mom_events', 'mom_works', 'mom_partners', 'mom_assessment_link', 'mom_contact_details', 'mom_contact_form', 'mom_signup_form', 'mom_speaker_form', 'mom_books', 'mom_proof', 'mom_assessment', 'mom_newsletter' );
		$regex = get_shortcode_regex( $tags );
		return (string) preg_replace_callback( "/$regex/", 'do_shortcode_tag', shortcode_unautop( $html ) );
	}
);
