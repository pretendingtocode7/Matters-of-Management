<?php
/**
 * One-time site setup: creates the standard pages and wires up the home page.
 *
 * Setup only ever adds. A page whose address is already taken is left exactly
 * as it is, so running setup again cannot overwrite edits.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages to create. Content comes from /content/{slug}.html.
 *
 * @return array<string, array{title:string,parent?:string}>
 */
function mom_seed_pages(): array {
	return array(
		'home'                 => array( 'title' => 'Home' ),
		'about'                => array( 'title' => 'About' ),
		'services'             => array( 'title' => 'Services' ),
		// One page per service, each a child of Services.
		'services/fractional-hr' => array( 'title' => 'Fractional HR' ),
		'services/fractional-coo' => array( 'title' => 'Fractional COO' ),
		'services/people-strategy' => array( 'title' => 'People strategy' ),
		'services/hr-talent-advisory' => array( 'title' => 'HR and talent advisory' ),
		'services/recruiting' => array( 'title' => 'Recruiting' ),
		'services/leadership-development' => array( 'title' => 'Leadership development and coaching' ),
		'services/executive-coaching' => array( 'title' => 'Executive coaching' ),
		'services/partner-retreats' => array( 'title' => 'Partner retreats' ),
		'services/cultural-alignment' => array( 'title' => 'Cultural alignment' ),
		'services/board-leadership' => array( 'title' => 'Board leadership' ),
		'services/strategic-planning' => array( 'title' => 'Strategic planning' ),
		'services/business-development-training' => array( 'title' => 'Business development training' ),
		'services/growth-management' => array( 'title' => 'Growth management' ),
		'services/value-creation' => array( 'title' => 'Value creation' ),
		'services/mergers-pe-integration' => array( 'title' => 'Mergers, PE & integration' ),
		'services/change-management' => array( 'title' => 'Change management and implementation' ),
		'services/ai-strategy' => array( 'title' => 'AI strategy, integration and implementation' ),
		'who-we-serve'         => array( 'title' => 'Who we serve' ),
		'speaking'             => array( 'title' => 'Speaking' ),
		'programs'             => array( 'title' => 'Programs & workshops' ),
		'insights'             => array( 'title' => 'Insights' ),
		'published-works'      => array( 'title' => 'Published works' ),
		'people-leaders-collab' => array( 'title' => 'CPA HR People Leaders Collab' ),
		'partner-network'      => array( 'title' => 'Partner network' ),
		'ai-assessment'        => array( 'title' => 'AI readiness assessment' ),
		'contact'              => array( 'title' => 'Contact' ),
	);
}

/**
 * Run setup and store a report of what happened.
 */
function mom_run_setup(): void {
	$report = array();

	$theme_path = wp_make_link_relative( get_theme_root_uri( 'matters-of-management' ) . '/matters-of-management' );

	foreach ( mom_seed_pages() as $slug => $page ) {
		$content = mom_starter_content( $slug );

		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			$report[] = mom_refresh_seeded_page( $existing, $content )
				? sprintf( 'Updated "%s" (/%s/) to the current starter content. It had not been edited.', $existing->post_title, $slug )
				: sprintf( 'Kept existing page "%s" (/%s/).', $existing->post_title, $slug );
			continue;
		}

		// A slug such as services/recruiting is a child of the Services page.
		$parent_id = 0;
		if ( str_contains( $slug, '/' ) ) {
			$parent = get_page_by_path( dirname( $slug ), OBJECT, 'page' );
			if ( ! $parent ) {
				$report[] = sprintf( 'Skipped "%s": its parent page /%s/ does not exist.', $page['title'], dirname( $slug ) );
				continue;
			}
			$parent_id = $parent->ID;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => basename( $slug ),
				'post_parent'  => $parent_id,
				'post_title'   => $page['title'],
				'post_content' => wp_slash( $content ),
				'meta_input'   => array(
					'_wp_page_template' => 'insights' === $slug ? 'default' : 'page-landing',
					'_mom_seeded'       => MOM_CORE_VERSION,
				),
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			$report[] = sprintf( 'Could not create "%s": %s', $page['title'], $page_id->get_error_message() );
			continue;
		}
		update_post_meta( $page_id, '_mom_seed_hash', md5( (string) get_post_field( 'post_content', $page_id, 'raw' ) ) );
		$report[] = sprintf( 'Created page "%s" (/%s/).', $page['title'], $slug );
	}

	// Home page and Insights page, unless a static front page is already chosen.
	$home     = get_page_by_path( 'home', OBJECT, 'page' );
	$insights = get_page_by_path( 'insights', OBJECT, 'page' );
	$current  = (int) get_option( 'page_on_front' );
	if ( $home && ( 'page' !== get_option( 'show_on_front' ) || ! $current || ! get_post( $current ) ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home->ID );
		$report[] = 'Set "Home" as the front page.';
	}
	if ( $insights && ! (int) get_option( 'page_for_posts' ) ) {
		update_option( 'page_for_posts', $insights->ID );
		$report[] = 'Set "Insights" as the articles page.';
	}

	// Readable addresses such as /services/.
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		$report[] = 'Switched permalinks to post name.';
	}

	if ( in_array( (string) get_option( 'blogdescription' ), array( '', 'Just another WordPress site' ), true ) ) {
		update_option( 'blogdescription', 'People, leadership and growth for professional-services firms' );
	}

	// WordPress ships with a sample post and page. Unpublish them if nobody has edited them.
	foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $sample ) {
		$found = get_page_by_path( $sample[0], OBJECT, $sample[1] );
		if ( $found && 'publish' === $found->post_status && $found->post_date_gmt === $found->post_modified_gmt ) {
			wp_update_post(
				array(
					'ID'          => $found->ID,
					'post_status' => 'draft',
				)
			);
			$report[] = sprintf( 'Moved the WordPress sample %s "%s" to drafts.', $sample[1], $found->post_title );
		}
	}

	// Contact details shown in the footer, until the owner sets their own.
	if ( false === get_option( 'mom_settings' ) ) {
		update_option(
			'mom_settings',
			array(
				'address'      => 'Wayne, NJ 07470',
				'phone'        => '201-446-1236',
				'public_email' => 'info@mattersofmanagement.com',
			)
		);
		$report[] = 'Filled in the location, phone and public email under Settings.';
	}

	// Add the founder's LinkedIn profile once, if the owner has not set a link.
	$settings = get_option( 'mom_settings' );
	if ( is_array( $settings ) && empty( $settings['linkedin_url'] ) && ! get_option( 'mom_linkedin_seeded' ) ) {
		$settings['linkedin_url'] = 'https://www.linkedin.com/in/workplace-architect/';
		update_option( 'mom_settings', $settings );
		$report[] = 'Added the LinkedIn link under Settings.';
	}
	update_option( 'mom_linkedin_seeded', 1, false );

	foreach ( array( 'Books', 'Articles', 'Features and interviews', 'Reports' ) as $type ) {
		if ( ! term_exists( $type, 'mom_work_type' ) ) {
			wp_insert_term( $type, 'mom_work_type' );
		}
	}

	// Starter entries the owner supplied. Each is added once and can then be edited or deleted freely.
	$seeded = (array) get_option( 'mom_seeded_entries', array() );

	if ( empty( $seeded['collab-2026-12-01'] ) ) {
		$event_id = wp_insert_post(
			array(
				'post_type'   => 'mom_event',
				'post_status' => 'publish',
				'post_title'  => 'CPA firm people leaders session',
				'meta_input'  => array(
					'_mom_event_date'     => '2026-12-01',
					'_mom_event_time'     => '1:00 pm',
					'_mom_event_kind'     => 'collab',
					'_mom_event_session'  => 'Featuring Chelsea Summers, with results from the annual INSIDE Public Accounting survey on people, benefits, talent and leadership development.',
					'_mom_event_location' => 'Virtual, free',
				),
			)
		);
		if ( $event_id && ! is_wp_error( $event_id ) ) {
			$report[] = 'Added the December 1 People Leaders Collab session under Speaking.';
		}
		$seeded['collab-2026-12-01'] = 1;
	}

	if ( empty( $seeded['onedegree-podcast'] ) ) {
		$work_id = wp_insert_post(
			array(
				'post_type'    => 'mom_work',
				'post_status'  => 'publish',
				'post_title'   => 'What makes employees stay? Dr. Rachel Anevski on onedegree° with Mary Ardath',
				'post_excerpt' => 'A conversation about why people stay with a firm: investment in development and career growth, psychological safety, cultural alignment, access to leadership, and mentorship.',
				'meta_input'   => array(
					'_mom_work_source' => 'onedegree° podcast',
					'_mom_work_url'    => 'https://lnkd.in/e9SCeKf4',
				),
			)
		);
		if ( $work_id && ! is_wp_error( $work_id ) ) {
			wp_set_object_terms( $work_id, 'Features and interviews', 'mom_work_type' );
			$report[] = 'Added the onedegree° podcast episode under Published works.';
		}
		$seeded['onedegree-podcast'] = 1;
	}

	if ( empty( $seeded['book-accounting-for-times'] ) ) {
		$book_id = wp_insert_post(
			array(
				'post_type'    => 'mom_work',
				'post_status'  => 'publish',
				'post_title'   => 'Accounting For Times: Evolve or Dissolve',
				'post_excerpt' => MOM_BOOK_SUMMARY,
				'meta_input'   => array(
					'_mom_work_url'    => 'https://a.co/d/0ePGfGtR',
					'_mom_work_source' => 'Co-written with Dr. Jessica Levin, DBA, CAE, CMP',
					'_mom_work_year'   => '2024',
				),
			)
		);
		if ( $book_id && ! is_wp_error( $book_id ) ) {
			wp_set_object_terms( $book_id, 'Books', 'mom_work_type' );
			$report[] = 'Added the book "Accounting For Times: Evolve or Dissolve" under Published works.';
		}
		$seeded['book-accounting-for-times'] = 1;
	}

	if ( empty( $seeded['book-train-your-successor'] ) ) {
		$book_id = wp_insert_post(
			array(
				'post_type'    => 'mom_work',
				'post_status'  => 'publish',
				'post_title'   => 'Train Your Successor™: Strategies to Train and Retain Future Leaders in Public Accounting Firms',
				'post_excerpt' => 'Future firm leaders rarely appear by working their way up the ranks alone. Drawing on doctoral research and interviews with CPA firm leaders, this book sets out a deliberate way to train, mentor and keep the people who will run the firm next.',
				'meta_input'   => array(
					'_mom_work_url'  => 'https://www.amazon.com/dp/B0FTK3F8S1',
					'_mom_work_year' => '2025',
				),
			)
		);
		if ( $book_id && ! is_wp_error( $book_id ) ) {
			wp_set_object_terms( $book_id, 'Books', 'mom_work_type' );
			$report[] = 'Added the book "Train Your Successor" under Published works.';
		}
		$seeded['book-train-your-successor'] = 1;
	}

	// The Zoho CRM contact form, unless one has already been saved.
	if ( empty( $seeded['zoho-contact-form'] ) ) {
		$settings = (array) get_option( 'mom_settings', array() );
		if ( empty( $settings['zoho_form'] ) ) {
			$settings['zoho_form'] = 'formScript6286550000001557040 https://crm.zoho.com/crm/WebFormServeServlet?rid=22660880388085ccae8fe2200b82af805f82d3b4f2aa2beec775bf5bf5f22a0d156f47736e52024463edc9fe0c5fe033gid0cdc8b9f530892c112e86a72b5d02d01598a124553effbeccf1baeb6e6f1405f&script=$sYG';
			update_option( 'mom_settings', $settings );
			$report[] = 'The Contact page now uses the Zoho CRM form.';
		}
		$seeded['zoho-contact-form'] = 1;
	}

	// The Zoho CRM speaker booking form, unless one has already been saved.
	if ( empty( $seeded['zoho-speaker-form'] ) ) {
		$settings = (array) get_option( 'mom_settings', array() );
		if ( empty( $settings['zoho_speaker'] ) ) {
			$settings['zoho_speaker'] = 'formScript6286550000001608107 https://crm.zoho.com/crm/WebFormServeServlet?rid=e608ddcba342def7bc16e8e6563c3145b3f6119070adb54f8b03ca3585302cda7140ebc1ebd9d66dccb1c884f3873454gid607ed074badb3a2dde36fa21434aa3aa3642b6cb2d5025dd2d47d15ec7d373cd&script=$sYG';
			update_option( 'mom_settings', $settings );
			$report[] = 'The Speaking page now has the Zoho speaker booking form.';
		}
		$seeded['zoho-speaker-form'] = 1;
	}

	// Make the Home page the site's front page, once. After that the choice under Settings → Reading is left alone.
	if ( empty( $seeded['front-page-home'] ) ) {
		$home_page = get_page_by_path( 'home', OBJECT, 'page' );
		if ( $home_page && 'publish' === $home_page->post_status ) {
			if ( 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_on_front' ) !== $home_page->ID ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $home_page->ID );
				$report[] = 'Set "Home" as the front page, so the site address opens it.';
			}
			$seeded['front-page-home'] = 1;
		}
	}

	// The Partner network page is held back as a draft until there are partners to list. Done once; publishing it later sticks.
	if ( empty( $seeded['partner-network-draft'] ) ) {
		$partner_page = get_page_by_path( 'partner-network', OBJECT, 'page' );
		if ( $partner_page ) {
			if ( 'publish' === $partner_page->post_status ) {
				wp_update_post(
					array(
						'ID'          => $partner_page->ID,
						'post_status' => 'draft',
					)
				);
				$report[] = 'Set the Partner network page to draft.';
			}
			$seeded['partner-network-draft'] = 1;
		}
	}

	// The Insights overview page was folded into the article list. Hold the old page as a draft, once, if nobody edited it.
	if ( empty( $seeded['retire-thought-leadership'] ) ) {
		$old_page = get_page_by_path( 'thought-leadership', OBJECT, 'page' );
		if ( $old_page && 'publish' === $old_page->post_status && get_post_meta( $old_page->ID, '_mom_seeded', true ) ) {
			wp_update_post(
				array(
					'ID'          => $old_page->ID,
					'post_status' => 'draft',
				)
			);
			$report[] = 'Set the old "Thought leadership" overview page to draft. Its address now leads to Insights.';
		}
		$seeded['retire-thought-leadership'] = 1;
	}

	// Entries first added as drafts are made public, once, with their finished titles. Only drafts still carrying the original title are touched.
	if ( empty( $seeded['publish-first-drafts'] ) ) {
		$drafts = array(
			array( 'mom_work', 'LinkedIn post: why people fear giving others… (title to finish)', 'Delving into why people fear giving others…', 'LinkedIn post' ),
			array( 'mom_work', 'LinkedIn post by Alexander Lee, CPA about Dr. Rachel Anevski (title to finish)', 'Alexander Lee, CPA on Dr. Rachel Anevski', 'LinkedIn post' ),
			array( 'mom_work', 'Running the Modern Firm: The 2026 State of… (title to finish)', 'Running the Modern Firm: The 2026 State of…', 'INSIDE Public Accounting on LinkedIn' ),
			array( 'post', 'Whatever it takes: a change management roadmap for CPA firms', '', '' ),
		);
		foreach ( $drafts as $draft ) {
			$found = get_posts(
				array(
					'post_type'   => $draft[0],
					'post_status' => 'draft',
					'title'       => $draft[1],
					'numberposts' => 1,
				)
			);
			if ( ! $found ) {
				continue;
			}
			$change = array(
				'ID'          => $found[0]->ID,
				'post_status' => 'publish',
			);
			if ( '' !== $draft[2] ) {
				$change['post_title'] = $draft[2];
				$change['post_name']  = sanitize_title( $draft[2] );
			}
			wp_update_post( $change );
			if ( '' !== $draft[3] ) {
				update_post_meta( $found[0]->ID, '_mom_work_source', $draft[3] );
			}
			$report[] = sprintf( 'Published "%s".', '' !== $draft[2] ? $draft[2] : $draft[1] );
		}
		$seeded['publish-first-drafts'] = 1;
	}

	// Cover for Train Your Successor, from the image bundled with this plugin.
	if ( empty( $seeded['book-tys-cover'] ) ) {
		$books = get_posts(
			array(
				'post_type'   => 'mom_work',
				'post_status' => 'any',
				's'           => 'Train Your Successor',
				'numberposts' => 5,
			)
		);
		foreach ( $books as $book ) {
			if ( str_starts_with( $book->post_title, 'Train Your Successor' ) && ! has_post_thumbnail( $book ) ) {
				mom_attach_bundled_cover( $book->ID, 'train-your-successor-cover.png', 'Cover of Train Your Successor by Rachel Anevski' );
				$report[] = 'Added the cover to "Train Your Successor" under Published works.';
				break;
			}
		}
		$seeded['book-tys-cover'] = 1;
	}

	// Features, interviews and articles from elsewhere.
	$works = array(
		'work-cpatrendlines-disruptors' => array(
			'title'   => 'Rachel Anevski: Next Leaders Won’t Develop by Accident',
			'excerpt' => 'A conversation with Liz Farr on why firms can no longer wait for leaders to rise through the ranks, and how to train, mentor and keep them on purpose.',
			'source'  => 'CPA Trendlines, The Disruptors',
			'year'    => '2026',
			'url'     => 'https://cpatrendlines.com/2026/09/22/rachel-anevski-your-next-leader-will-not-develop-by-accident-the-disruptors/',
			'type'    => 'Features and interviews',
			'status'  => 'publish',
		),
		'work-datamatics-cpa-talk'      => array(
			'title'   => 'Culture & Capital: People Power in CPA Practice',
			'excerpt' => 'A panel on hybrid and remote teams, belonging, keeping talent through leadership development, and staying people-first through outsourcing and private equity.',
			'source'  => 'Datamatics CPA Talk Series (video)',
			'year'    => '2025',
			'url'     => 'https://www.youtube.com/watch?v=dmNmVBBU57c',
			'type'    => 'Features and interviews',
			'status'  => 'publish',
		),
		'work-ipa-future-leaders'       => array(
			'title'   => 'A Future Leaders Framework to Ensure Accounting Firm Succession',
			'excerpt' => 'Why technical skill alone no longer keeps a firm stable, and how belonging, empathy, structured mentorship, business acumen and ethical modeling build partner readiness.',
			'source'  => 'INSIDE Public Accounting, Perspectives from the Profession',
			'year'    => '2025',
			'url'     => 'https://insidepublicaccounting.com/2025/12/05/perspectives-from-the-profession-a-future-leaders-framework-to-ensure-accounting-firm-succession/',
			'type'    => 'Articles',
			'status'  => 'publish',
		),
		// LinkedIn posts. The titles are the opening words of each post.
		'work-linkedin-fear-giving'     => array(
			'title'   => 'Delving into why people fear giving others…',
			'excerpt' => '',
			'source'  => 'LinkedIn post',
			'year'    => '',
			'url'     => 'https://www.linkedin.com/posts/workplace-architect_delving-into-why-people-fear-giving-others-activity-7411076229233229824-Qdip',
			'type'    => 'Articles',
			'status'  => 'publish',
		),
		'work-linkedin-alexander-lee'   => array(
			'title'   => 'Alexander Lee, CPA on Dr. Rachel Anevski',
			'excerpt' => '',
			'source'  => 'LinkedIn post',
			'year'    => '',
			'url'     => 'https://www.linkedin.com/posts/alexander-lee-cpa_dr-rachel-anevski-dba-maob-phr-shrm-cp-activity-7393747325954793473-ZuZO',
			'type'    => 'Features and interviews',
			'status'  => 'publish',
		),
		'work-linkedin-ipa-modern-firm' => array(
			'title'   => 'Running the Modern Firm: The 2026 State of…',
			'excerpt' => '',
			'source'  => 'INSIDE Public Accounting on LinkedIn',
			'year'    => '2026',
			'url'     => 'https://www.linkedin.com/posts/ipainsider_running-the-modern-firm-the-2026-state-of-activity-7503135400308203520--rLo',
			'type'    => 'Features and interviews',
			'status'  => 'publish',
		),
	);
	foreach ( $works as $key => $work ) {
		if ( ! empty( $seeded[ $key ] ) ) {
			continue;
		}
		$work_id = wp_insert_post(
			array(
				'post_type'    => 'mom_work',
				'post_status'  => $work['status'],
				'post_title'   => $work['title'],
				'post_excerpt' => $work['excerpt'],
				'meta_input'   => array_filter(
					array(
						'_mom_work_source' => $work['source'],
						'_mom_work_year'   => $work['year'],
						'_mom_work_url'    => $work['url'],
					)
				),
			)
		);
		if ( $work_id && ! is_wp_error( $work_id ) ) {
			wp_set_object_terms( $work_id, $work['type'], 'mom_work_type' );
			$report[] = sprintf( 'Added "%s" under Published works%s.', $work['title'], 'draft' === $work['status'] ? ' as a draft' : '' );
		}
		$seeded[ $key ] = 1;
	}

	// Fuller book details: summary, co-author credit, Amazon link and cover. Only fields nobody has changed are touched.
	if ( empty( $seeded['book-details'] ) ) {
		$books = get_posts(
			array(
				'post_type'   => 'mom_work',
				'post_status' => 'any',
				'title'       => 'Accounting For Times: Evolve or Dissolve',
				'numberposts' => 1,
			)
		);
		if ( $books ) {
			$book = $books[0];
			if ( 'A book on change in the accounting profession, co-written with Dr. Jessica Leigh Levin.' === $book->post_excerpt ) {
				wp_update_post(
					array(
						'ID'           => $book->ID,
						'post_excerpt' => MOM_BOOK_SUMMARY,
					)
				);
			}
			if ( 'https://evolveordissolve.work/' === get_post_meta( $book->ID, '_mom_work_url', true ) ) {
				update_post_meta( $book->ID, '_mom_work_url', 'https://a.co/d/0ePGfGtR' );
			}
			if ( '' === (string) get_post_meta( $book->ID, '_mom_work_source', true ) ) {
				update_post_meta( $book->ID, '_mom_work_source', 'Co-written with Dr. Jessica Levin, DBA, CAE, CMP' );
			}
			if ( ! has_post_thumbnail( $book ) ) {
				mom_attach_book_cover( $book->ID );
			}
			$report[] = 'Filled in the book summary, co-author, Amazon link and cover under Published works.';
		}
		$seeded['book-details'] = 1;
	}

	if ( empty( $seeded['book-year'] ) ) {
		$books = get_posts(
			array(
				'post_type'   => 'mom_work',
				'post_status' => 'any',
				'title'       => 'Accounting For Times: Evolve or Dissolve',
				'numberposts' => 1,
			)
		);
		if ( $books && '' === (string) get_post_meta( $books[0]->ID, '_mom_work_year', true ) ) {
			update_post_meta( $books[0]->ID, '_mom_work_year', '2024' );
			$report[] = 'Set the book\'s publication year to 2024.';
		}
		$seeded['book-year'] = 1;
	}

	// The first copy of one starter article gave the book title loosely. Correct it if the article is untouched.
	if ( empty( $seeded['fix-book-title'] ) ) {
		$loose   = 'In the book Accounting for Times, Evolve or Dissolve,';
		$matches = get_posts(
			array(
				'post_type'   => 'post',
				'post_status' => 'any',
				'title'       => 'Is your vision for change in focus?',
				'numberposts' => 1,
			)
		);
		if ( $matches && $matches[0]->post_date_gmt === $matches[0]->post_modified_gmt && str_contains( $matches[0]->post_content, $loose ) ) {
			wp_update_post(
				array(
					'ID'           => $matches[0]->ID,
					'post_content' => wp_slash( str_replace( $loose, 'In the book <a href="https://evolveordissolve.work/">Accounting For Times: Evolve or Dissolve</a>,', $matches[0]->post_content ) ),
				)
			);
		}
		$seeded['fix-book-title'] = 1;
	}

	// Starter Insights articles. A draft is one that still needs something from the owner before it goes live.
	$articles = array(
		'post-business-development' => array(
			'title'   => 'If your best client called tomorrow, would you know who to bring in?',
			'excerpt' => 'Business development in public accounting starts with conversations many technically strong professionals hesitate to start. Here is how training makes them easier.',
			'status'  => 'publish',
		),
		'post-vision-for-change'    => array(
			'title'   => 'Is your vision for change in focus?',
			'excerpt' => 'Firms have exit, partnership and growth strategies. Few have a change strategy, and fewer still fund the people side of it.',
			'status'  => 'publish',
		),
		'post-whatever-it-takes'    => array(
			'title'   => 'Whatever it takes: a change management roadmap for CPA firms',
			'excerpt' => 'Why I enrolled in a change management certification after a doctorate, and a roadmap firms can use to make AI adoption stick.',
			'status'  => 'publish',
		),
	);
	foreach ( $articles as $key => $article ) {
		if ( ! empty( $seeded[ $key ] ) ) {
			continue;
		}
		$file = MOM_CORE_DIR . 'content/' . $key . '.html';
		$body = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
		if ( '' !== trim( $body ) ) {
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'post',
					'post_status'  => $article['status'],
					'post_title'   => $article['title'],
					'post_excerpt' => $article['excerpt'],
					'post_content' => wp_slash( $body ),
				)
			);
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				$report[] = sprintf( 'Added the Insights article "%s"%s.', $article['title'], 'draft' === $article['status'] ? ' as a draft' : '' );
			}
		}
		$seeded[ $key ] = 1;
	}

	// Switch on the AI Readiness Assessment plugin once, when it is installed. After that it is left alone.
	if ( empty( $seeded['assessment-plugin'] ) && file_exists( WP_PLUGIN_DIR . '/mom-ai-assessment/mom-ai-assessment.php' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( ! is_plugin_active( 'mom-ai-assessment/mom-ai-assessment.php' ) ) {
			$activated = activate_plugin( 'mom-ai-assessment/mom-ai-assessment.php' );
			$report[]  = is_wp_error( $activated )
				? 'Could not switch on the AI Readiness Assessment plugin: ' . $activated->get_error_message()
				: 'Switched on the AI Readiness Assessment plugin.';
		}
		$seeded['assessment-plugin'] = 1;
	}

	update_option( 'mom_seeded_entries', $seeded, false );

	update_option(
		'mom_setup_report',
		array(
			'time'  => time(),
			'lines' => $report,
		),
		false
	);
}

const MOM_BOOK_SUMMARY = 'Charts the history of accounting and law firms and makes the case for what survival requires next, drawing on two doctoral studies and two decades in professional services. It covers the talent crisis, culture as infrastructure, transformational leadership, and independence and succession. Also available as an audiobook on Audible.';

/**
 * Fetch the book cover from the authors' own site and set it as the entry's image.
 * If the download fails the entry simply has no cover; one can be added by hand.
 *
 * @param int $book_id Published-work post ID.
 */
function mom_attach_book_cover( int $book_id ): void {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// Never let a slow download hold up wp-admin for long.
	$quick = static fn(): int => 15;
	add_filter( 'http_request_timeout', $quick );

	$cover_id = media_sideload_image(
		'https://sevendegrees.co/wp-content/uploads/2024/07/Accounting-for-Times-Evolve-or-Dissolve-e1722528678179.jpg',
		$book_id,
		'Cover of Accounting For Times: Evolve or Dissolve',
		'id'
	);
	remove_filter( 'http_request_timeout', $quick );

	if ( $cover_id && ! is_wp_error( $cover_id ) ) {
		set_post_thumbnail( $book_id, (int) $cover_id );
		update_post_meta( (int) $cover_id, '_wp_attachment_image_alt', 'Cover of Accounting For Times: Evolve or Dissolve' );
	}
}

/**
 * Replace a starter page with newer starter content, but only if nobody has edited it.
 *
 * A page counts as untouched when its content still matches what setup last
 * wrote (or, for pages made by version 1.0.0, when it has never been saved since).
 *
 * @param WP_Post $page    Existing page.
 * @param string  $content New starter content.
 * @return bool Whether the page was updated.
 */
function mom_refresh_seeded_page( WP_Post $page, string $content ): bool {
	$seeded = (string) get_post_meta( $page->ID, '_mom_seeded', true );
	if ( '' === $seeded || MOM_CORE_VERSION === $seeded || '' === trim( $content ) ) {
		return false;
	}

	// Already the same text: nothing to do.
	if ( trim( $page->post_content ) === trim( $content ) ) {
		return false;
	}

	// With "Page content" ticked in settings, every release replaces the page, edited or not.
	if ( '1' !== mom_setting( 'pages_follow' ) ) {
		$hash      = (string) get_post_meta( $page->ID, '_mom_seed_hash', true );
		$untouched = '' !== $hash
			? md5( $page->post_content ) === $hash
			: $page->post_date_gmt === $page->post_modified_gmt;
		if ( ! $untouched ) {
			return false;
		}
	}

	$result = wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( $content ),
		),
		true
	);
	if ( is_wp_error( $result ) ) {
		return false;
	}

	update_post_meta( $page->ID, '_mom_seeded', MOM_CORE_VERSION );
	update_post_meta( $page->ID, '_mom_seed_hash', md5( (string) get_post_field( 'post_content', $page->ID, 'raw' ) ) );
	return true;
}

/*
 * After the plugin files are updated, bring untouched starter pages and starter
 * entries up to date. This runs on the first page load of any kind, signed in or
 * not, so a refresh of the site is enough. The version is saved first, which
 * stops two visitors from running it at the same moment.
 */
add_action(
	'init',
	static function (): void {
		if ( MOM_CORE_VERSION === get_option( 'mom_core_version' ) || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		update_option( 'mom_core_version', MOM_CORE_VERSION );

		// The content comes from this plugin's own files, so it is saved exactly as written, whoever triggered the update.
		kses_remove_filters();
		mom_run_setup();
		kses_init();
	},
	20
);

/**
 * The current starter content for one page, ready to save.
 *
 * @param string $slug Page slug from mom_seed_pages().
 */
function mom_starter_content( string $slug ): string {
	// Child pages are stored with "--" in place of the slash: services/recruiting is services--recruiting.html.
	$file    = MOM_CORE_DIR . 'content/' . str_replace( '/', '--', $slug ) . '.html';
	$content = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
	$theme   = wp_make_link_relative( get_theme_root_uri( 'matters-of-management' ) . '/matters-of-management' );
	return str_replace( '{{theme}}', $theme, $content );
}

/**
 * List each starter page with whether it matches the current layout.
 * Pages that were edited by hand get a button to replace them on request.
 */
function mom_render_page_status(): void {
	echo '<table class="widefat striped" style="max-width:52rem"><thead><tr><th>Page</th><th>Status</th><th></th></tr></thead><tbody>';
	foreach ( mom_seed_pages() as $slug => $page ) {
		if ( 'insights' === $slug ) {
			continue;
		}
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		$current  = mom_starter_content( $slug );
		$button   = '';

		if ( ! $existing ) {
			$status = 'Missing. Run setup to create it.';
		} elseif ( trim( $existing->post_content ) === trim( $current ) ) {
			$status = 'Up to date with the latest layout.';
		} else {
			$status = 'Different from the latest layout. It was edited on this site, so updates leave it alone.';
			$button = sprintf(
				'<form method="post" action="%s"><input type="hidden" name="action" value="mom_reset_page" /><input type="hidden" name="mom_slug" value="%s" />%s<button type="submit" class="button">Replace with latest layout</button></form>',
				esc_url( admin_url( 'admin-post.php' ) ),
				esc_attr( $slug ),
				wp_nonce_field( 'mom_reset_page_' . $slug, '_wpnonce', true, false )
			);
		}

		printf(
			'<tr><td><strong>%s</strong><br /><code>/%s/</code></td><td>%s</td><td>%s</td></tr>',
			esc_html( $existing ? $existing->post_title : $page['title'] ),
			esc_html( $slug ),
			esc_html( $status ),
			$button // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
		);
	}
	echo '</tbody></table>';
	printf(
		'<form method="post" action="%s" style="margin-top:1rem"><input type="hidden" name="action" value="mom_reset_all_pages" />%s<button type="submit" class="button button-primary">Replace all pages with the latest layout</button></form>',
		esc_url( admin_url( 'admin-post.php' ) ),
		wp_nonce_field( 'mom_reset_all_pages', '_wpnonce', true, false ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
	);
	echo '<p class="description">Replacing a page overwrites its text with the latest starter version. The previous version stays in the page\'s revision history.</p>';
}

add_action(
	'admin_post_mom_reset_page',
	static function (): void {
		$slug = isset( $_POST['mom_slug'] ) ? (string) preg_replace( '~[^a-z0-9/_-]~', '', strtolower( sanitize_text_field( wp_unslash( $_POST['mom_slug'] ) ) ) ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! isset( mom_seed_pages()[ $slug ] ) ) {
			wp_die( 'You do not have permission to replace this page.', 403 );
		}
		check_admin_referer( 'mom_reset_page_' . $slug );

		$page    = get_page_by_path( $slug, OBJECT, 'page' );
		$content = mom_starter_content( $slug );
		if ( $page && '' !== trim( $content ) ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => wp_slash( $content ),
				)
			);
			update_post_meta( $page->ID, '_wp_page_template', 'page-landing' );
			update_post_meta( $page->ID, '_mom_seeded', MOM_CORE_VERSION );
			update_post_meta( $page->ID, '_mom_seed_hash', md5( (string) get_post_field( 'post_content', $page->ID, 'raw' ) ) );
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=mom-settings' ) );
		exit;
	}
);

/**
 * Overwrite one starter page with the current starter content.
 *
 * @param string $slug Page slug from mom_seed_pages().
 * @return bool Whether the page was changed.
 */
function mom_reset_page( string $slug ): bool {
	$page    = get_page_by_path( $slug, OBJECT, 'page' );
	$content = mom_starter_content( $slug );
	if ( ! $page || '' === trim( $content ) || trim( $page->post_content ) === trim( $content ) ) {
		return false;
	}
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( $content ),
		)
	);
	update_post_meta( $page->ID, '_mom_seeded', MOM_CORE_VERSION );
	update_post_meta( $page->ID, '_mom_seed_hash', md5( (string) get_post_field( 'post_content', $page->ID, 'raw' ) ) );
	return true;
}

add_action(
	'admin_post_mom_reset_all_pages',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to replace these pages.', 403 );
		}
		check_admin_referer( 'mom_reset_all_pages' );
		foreach ( array_keys( mom_seed_pages() ) as $slug ) {
			if ( 'insights' !== $slug ) {
				mom_reset_page( $slug );
			}
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=mom-settings' ) );
		exit;
	}
);

/**
 * Print the last setup report on the settings screen.
 */
function mom_render_setup_report(): void {
	$report = get_option( 'mom_setup_report' );
	if ( ! is_array( $report ) || empty( $report['lines'] ) ) {
		echo '<p>Setup has not run yet.</p>';
		return;
	}
	printf( '<p><strong>Last run: %s</strong></p><ul class="ul-disc">', esc_html( wp_date( 'F j, Y g:i a', (int) $report['time'] ) ) );
	foreach ( (array) $report['lines'] as $line ) {
		echo '<li>' . esc_html( (string) $line ) . '</li>';
	}
	echo '</ul>';
}

add_action(
	'admin_post_mom_run_setup',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to run setup.', 403 );
		}
		check_admin_referer( 'mom_run_setup' );
		mom_run_setup();
		flush_rewrite_rules();
		wp_safe_redirect( admin_url( 'options-general.php?page=mom-settings' ) );
		exit;
	}
);

// Point new admins at the report once, right after activation.
add_action(
	'admin_notices',
	static function (): void {
		$report = get_option( 'mom_setup_report' );
		if ( ! is_array( $report ) || ! empty( $report['seen'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$report['seen'] = true;
		update_option( 'mom_setup_report', $report, false );
		printf(
			'<div class="notice notice-success is-dismissible"><p>Matters of Management setup finished. <a href="%s">See what it created</a>.</p></div>',
			esc_url( admin_url( 'options-general.php?page=mom-settings' ) )
		);
	}
);

/**
 * Set a published work's image from a file bundled in this plugin's content folder.
 *
 * @param int    $post_id Published-work post ID.
 * @param string $file    File name inside content/.
 * @param string $alt     Alternative text.
 */
function mom_attach_bundled_cover( int $post_id, string $file, string $alt ): void {
	$source = MOM_CORE_DIR . 'content/' . basename( $file );
	if ( ! is_readable( $source ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// media_handle_sideload() moves the file, so hand it a copy.
	$tmp = wp_tempnam( $file );
	if ( ! $tmp || ! copy( $source, $tmp ) ) {
		return;
	}
	$cover_id = media_handle_sideload(
		array(
			'name'     => basename( $file ),
			'tmp_name' => $tmp,
		),
		$post_id,
		$alt
	);
	if ( is_wp_error( $cover_id ) ) {
		wp_delete_file( $tmp );
		return;
	}
	set_post_thumbnail( $post_id, (int) $cover_id );
	update_post_meta( (int) $cover_id, '_wp_attachment_image_alt', $alt );
}

/*
 * Old addresses that no longer have a page of their own lead somewhere useful.
 * Only applies when the address would otherwise be "not found".
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( ! is_404() ) {
			return;
		}
		$moved = array(
			'thought-leadership' => '/insights/',
		);
		$path  = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
		$home  = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $home && str_starts_with( $path, $home ) ) {
			$path = trim( substr( $path, strlen( $home ) ), '/' );
		}
		if ( isset( $moved[ $path ] ) ) {
			wp_safe_redirect( home_url( $moved[ $path ] ), 301 );
			exit;
		}
	}
);
