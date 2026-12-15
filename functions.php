<?php

/**
 * wpopt Theme Functions
 *
 * @package wpopt
 * @since 1.0.0
 */

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Theme setup
 */
function wpopt_setup()
{
	// Add theme support
	add_theme_support('post-thumbnails');
	add_theme_support('title-tag');
	add_theme_support('automatic-feed-links');
	add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption'));
	add_theme_support('responsive-embeds');
	add_theme_support('editor-styles');
	add_editor_style('style.css');

	// Block editor support
	add_theme_support('wp-block-styles');
	add_theme_support('align-wide');
	add_theme_support('editor-font-sizes', array());
	add_theme_support('editor-color-palette', array());

	// Register Narrow Container Block Style for core/group
	register_block_style('core/group', array(
		'name'  => 'narrow',
		'label' => __('Narrow Container', 'wpopt'),
	));
}
add_action('after_setup_theme', 'wpopt_setup');

/**
 * Enqueue scripts and styles
 */
function wpopt_enqueue_assets()
{
	// Enqueue compiled SCSS styles (uses 0ms local system font stack for 100% GDPR compliance)
	$css_file = get_template_directory() . '/assets/css/style.css';
	if (file_exists($css_file)) {
		wp_enqueue_style(
			'wpopt-styles',
			get_template_directory_uri() . '/assets/css/style.css',
			array(),
			filemtime($css_file)
		);
	}
	
	// Smooth scroll script (lightweight native anchor handling)
	$smooth_scroll_file = get_template_directory() . '/assets/js/smooth-scroll.js';
	wp_enqueue_script(
		'wpopt-smooth-scroll',
		get_template_directory_uri() . '/assets/js/smooth-scroll.js',
		array(),
		file_exists($smooth_scroll_file) ? (string) filemtime($smooth_scroll_file) : '1.1.0',
		true
	);

	// Paddle Billing scripts paused until merchant verification is completed
	/*
	wp_enqueue_script(
		'paddle-v2',
		'https://cdn.paddle.com/paddle/v2/paddle.js',
		array(),
		null,
		array('strategy' => 'defer', 'in_footer' => true)
	);

	wp_enqueue_script(
		'wpopt-paddle-checkout',
		get_template_directory_uri() . '/assets/js/paddle-checkout.js',
		array('paddle-v2'),
		filemtime(get_template_directory() . '/assets/js/paddle-checkout.js'),
		array('strategy' => 'defer', 'in_footer' => true)
	);
	*/
}
add_action('wp_enqueue_scripts', 'wpopt_enqueue_assets');

// Disable external Gravatars for 100% True Zero-Cookie Shield compliance
add_filter('pre_get_avatar', '__return_empty_string');

/**
 * Strip core bloat for sub-50ms execution and 100% GDPR compliance
 */
function wpopt_cleanup_head()
{
	// Remove emoji scripts & styles (saves ~10KB and unblocks rendering)
	remove_action('wp_head', 'print_emoji_detection_script', 7);
	remove_action('admin_print_scripts', 'print_emoji_detection_script');
	remove_action('wp_print_styles', 'print_emoji_styles');
	remove_action('admin_print_styles', 'print_emoji_styles');
	remove_filter('the_content_feed', 'wp_staticize_emoji');
	remove_filter('comment_text_rss', 'wp_staticize_emoji');
	remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
	add_filter('tiny_mce_plugins', function ($plugins) {
		return is_array($plugins) ? array_diff($plugins, array('wpemoji')) : array();
	});

	// Remove RSD, WLW, generator, shortlink
	remove_action('wp_head', 'rsd_link');
	remove_action('wp_head', 'wlwmanifest_link');
	remove_action('wp_head', 'wp_generator');
	remove_action('wp_head', 'wp_shortlink_wp_head');
	remove_action('wp_head', 'adjacent_posts_rel_link_wp_head');

	// Dequeue wp-embed
	wp_deregister_script('wp-embed');
}
add_action('init', 'wpopt_cleanup_head');

// Disable XML-RPC for performance & security
add_filter('xmlrpc_enabled', '__return_false');

/**
 * Register block patterns category
 */
function wpopt_register_patterns()
{
	// Register pattern category early
	if (function_exists('register_block_pattern_category')) {
		register_block_pattern_category('wpopt', array('label' => __('WP Optimize', 'wpopt')));
	}

	// Ensure patterns are discovered - WordPress should auto-discover from /patterns directory
	// But we can help by ensuring the category exists first
}
add_action('init', 'wpopt_register_patterns', 5);

/**
 * Force pattern refresh on theme switch
 */
function wpopt_refresh_patterns()
{
	// Clear any pattern cache
	if (function_exists('wp_get_block_patterns')) {
		wp_get_block_patterns();
	}
}
add_action('after_switch_theme', 'wpopt_refresh_patterns');

/**
 * Create pages on theme activation
 */
function wpopt_create_pages_on_activation()
{
	$pages = array(
		'home' => array(
			'title' => 'Home',
			'template' => 'templates/front-page.html',
		),
		'services' => array(
			'title' => 'Services',
			'template' => 'templates/page-services.html',
		),
		'pricing' => array(
			'title' => 'Pricing',
			'template' => 'templates/page-pricing.html',
		),
		'case-studies' => array(
			'title' => 'Case Studies',
			'template' => 'templates/page-case-studies.html',
		),
		'intake' => array(
			'title' => 'Website Intake',
			'template' => 'templates/page-intake.html',
		),
		'contact' => array(
			'title' => 'Contact',
			'template' => 'templates/page-contact.html',
		),
		'about' => array(
			'title' => 'About',
			'template' => 'templates/page-about.html',
		),
		'diagnostic-intake' => array(
			'title' => 'Diagnostic Kickoff & Intake',
			'template' => 'page-diagnostic-intake',
		),
		'woocommerce-speed-optimization' => array(
			'title' => 'WooCommerce Speed Optimization',
			'template' => 'page-woocommerce',
		),
		'case-studies/coaching-businesses' => array(
			'title' => 'Coaching Businesses Case Study',
			'template' => 'page-case-study-coaching',
		),
		'case-studies/nancy-zein' => array(
			'title' => 'Nancy Zein Sanctuary Platform & 98/100 Performance Case Study',
			'template' => 'page-case-study-nancy-zein',
		),
	);

	foreach ($pages as $slug => $page_data) {
		$existing = get_page_by_path($slug);

		if (! $existing) {
			$page_id = wp_insert_post(array(
				'post_title' => $page_data['title'],
				'post_name' => $slug,
				'post_status' => 'publish',
				'post_type' => 'page',
				'post_content' => '',
			));

			if ($page_id && ! is_wp_error($page_id)) {
				update_post_meta($page_id, '_wp_page_template', $page_data['template']);
			}
		} else {
			update_post_meta($existing->ID, '_wp_page_template', $page_data['template']);
		}
	}

	// Set homepage
	$home_page = get_page_by_path('home');
	if ($home_page) {
		update_option('show_on_front', 'page');
		update_option('page_on_front', $home_page->ID);
	}
}
add_action('after_switch_theme', 'wpopt_create_pages_on_activation');

/**
 * Add SEO meta tags
 */
function wpopt_seo_meta()
{
	$description = 'Fast WordPress sites that turn visitors into booked clients. Native FSE builds, Core Web Vitals optimization, and zero-cookie care for EU, Egypt, and GCC.';
	$keywords = 'WordPress speed optimization, WooCommerce speed optimization, Core Web Vitals, improve LCP WordPress, Redis Object Cache, WordPress performance, EU, Egypt, GCC';

	if (is_page('services')) {
		$description = 'Comprehensive WordPress and WooCommerce speed services: Core Web Vitals remediation, Redis Object Cache indexing, database query tuning, and bespoke block theme engineering.';
		$keywords = 'WordPress speed services, WooCommerce speed optimization, Redis cache WordPress, Core Web Vitals audit, database query tuning';
	} elseif (is_page('pricing')) {
		$description = 'Transparent WordPress speed pricing: €140 Diagnostic (100% credited), custom FSE builds from €980, and managed edge hosting from €70/mo for EU, EG, and GCC.';
		$keywords = 'WordPress optimization pricing, WooCommerce speed pricing, WordPress retainer, Core Web Vitals cost, performance diagnostic';
	} elseif (is_page('case-studies')) {
		$description = 'Empirical WordPress and WooCommerce speed results across Medical Clinics, Coaching Businesses, High-Concurrency Stores, and Global NGO portals.';
		$keywords = 'WordPress case studies, WooCommerce speed results, NGO website speed, clinic website optimization, coaching business website';
	} elseif (is_page('contact')) {
		$description = 'Consult with Principal Systems Engineer Alex Seif. Inquire about bespoke WordPress speed engineering, performance diagnostics, and monthly retainers.';
		$keywords = 'contact WordPress engineer, WordPress speed consultation, WooCommerce performance architect';
	} elseif (is_page('diagnostic-intake')) {
		$description = 'Submit your target URL and technical parameters to initiate your WordPress Performance Diagnostic audit.';
		$keywords = 'WordPress diagnostic kickoff, performance intake, speed audit submission';
	} elseif (is_page('privacy-policy')) {
		$description = 'WordPress Optimize Privacy Policy. Strict True Zero-Cookie Shield standard, zero third-party tracking cookies, and Paddle Merchant of Record compliance.';
		$keywords = 'privacy policy, zero cookie WordPress, GDPR compliant speed, Paddle merchant of record';
	} elseif (is_page('terms')) {
		$description = 'WordPress Optimize Terms and Conditions. Technical deliverables, 48-hour diagnostic SLA, Paddle buyer terms, and client code ownership.';
		$keywords = 'terms and conditions, WordPress service agreement, performance diagnostic SLA';
	} elseif (is_page('refund-policy')) {
		$description = 'WordPress Optimize Refund & Cancellation Policy. 100% Diagnostic fee credit toward full builds, pre-analysis refunds, and cancel-anytime retainers.';
		$keywords = 'refund policy, cancellation terms, diagnostic fee credit, WordPress retainer cancellation';
	} elseif (is_page('woocommerce-speed-optimization')) {
		$description = 'Turnkey WooCommerce speed optimization. Eliminate cart fragment lag, resolve high-concurrency checkout freezes, and configure Redis Object Cache for sub-second checkouts.';
		$keywords = 'woocommerce speed optimization, woocommerce performance optimization, woocommerce cart fragments, high concurrency woocommerce, redis object cache woocommerce, woocommerce slow checkout';
	} elseif (is_page('coaching-businesses')) {
		$description = 'How we achieved sub-second Core Web Vitals for an executive coaching & membership platform: -89% TTFB, zero CLS video embeds, and +41% consultation booking conversion.';
		$keywords = 'coaching business website, coach business website speed, learndash speed optimization, membership site speed wordpress, wordpress video funnels speed';
	} elseif (is_page('nancy-zein')) {
		$description = 'Nancy Zein Wix-to-WordPress FSE migration case study: 98/100 mobile PageSpeed, 130ms TTFB, 0.004 CLS, upfront Stripe GBP booking, and £556+ Wix fees saved.';
		$keywords = 'wix to wordpress migration case study, holistic healer wordpress website, fluentbooking pro stripe wordpress, nginx fastcgi cache wordpress, nancy zein case study';
	} elseif (is_page('practitioners')) {
		$description = 'Fast, zero-cookie WordPress websites for coaches, holistic healers, and practitioners across the UK, EU, and GCC with Stripe booking and Brevo CRM built in.';
		$keywords = 'coaching website architecture, holistic healer website, shaman website design, key person of influence practitioners, life coach website uk, holistic mentor website eu, coach website dubai gcc, calm wordpress design';
	}

	$title = wp_get_document_title();
	$canonical = is_singular() ? get_permalink() : home_url('/');

	echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
	echo '<meta name="keywords" content="' . esc_attr($keywords) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "\n";
	echo '<meta property="og:site_name" content="WordPress Optimize">' . "\n";
	echo '<meta property="og:type" content="website">' . "\n";
	echo '<meta property="og:locale" content="en_US">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
}
add_action('wp_head', 'wpopt_seo_meta');

/**
 * Add JSON-LD Schema for AI Search & Agent Readiness
 */
function wpopt_json_ld_schema()
{
	if (is_front_page()) {
		$schema = array(
			'@context' => 'https://schema.org',
			'@type' => 'ProfessionalService',
			'name' => 'WordPress Optimize',
			'description' => 'Elite WordPress speed optimization, Core Web Vitals remediation, Redis Object Caching, and high-concurrency WooCommerce performance engineering.',
			'url' => home_url(),
			'areaServed' => array(
				array('@type' => 'AdministrativeArea', 'name' => 'European Union'),
				array('@type' => 'Country', 'name' => 'Egypt'),
				array('@type' => 'AdministrativeArea', 'name' => 'Gulf Cooperation Council'),
			),
			'founder' => array(
				'@type' => 'Person',
				'name' => 'Alex Seif',
				'jobTitle' => 'Principal Systems Engineer & Founder',
			),
			'priceRange' => '€70 - €3,500+',
			'hasOfferCatalog' => array(
				'@type' => 'OfferCatalog',
				'name' => 'WordPress Speed & Performance Optimization Services',
				'itemListElement' => array(
					array(
						'@type' => 'Offer',
						'name' => 'Performance & GDPR Readiness Diagnostic',
						'price' => '140',
						'priceCurrency' => 'EUR',
						'description' => 'Full SQL profiler audit, Core Web Vitals diagnostic, and GDPR leak scan, 100% credited toward build.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Managed WordPress Edge Hosting & Care',
						'price' => '70',
						'priceCurrency' => 'EUR',
						'description' => 'Dedicated NVMe container, isolated PHP-FPM, edge caching, and daily off-site backups.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Standard WordPress FSE Build',
						'price' => '980',
						'priceCurrency' => 'EUR',
						'description' => 'Clean, zero-bloat native block theme with True Zero-Cookie Shield and sub-second loads.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Bespoke Brand & Performance Build',
						'price' => '2100',
						'priceCurrency' => 'EUR',
						'description' => 'Bespoke zero-bloat FSE theme with WCAG 2.2 AA accessibility and 100/100 Core Web Vitals guarantee.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'WooCommerce Speed Optimization & Concurrency Suite',
						'price' => '3500',
						'priceCurrency' => 'EUR',
						'description' => 'High-concurrency WooCommerce store overhaul with Redis caching and non-blocking checkout.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Bespoke AI Enhancements & GEO',
						'price' => '700',
						'priceCurrency' => 'EUR',
						'description' => 'Zero-bloat AI search, customer support RAG bots, and Generative Engine Optimization.',
					),
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
	} elseif (is_page('practitioners')) {
		$schema = array(
			'@context' => 'https://schema.org',
			'@type' => 'ProfessionalService',
			'name' => 'WordPress Architecture for Coaches & Practitioners',
			'description' => 'Key Person of Influence digital platform architecture for life coaches, holistic healers, shamans, and transformational guides across the UK, EU, and GCC.',
			'url' => home_url('/practitioners/'),
			'areaServed' => array(
				array('@type' => 'Country', 'name' => 'United Kingdom'),
				array('@type' => 'AdministrativeArea', 'name' => 'European Union'),
				array('@type' => 'Country', 'name' => 'United Arab Emirates'),
				array('@type' => 'Country', 'name' => 'Egypt'),
				array('@type' => 'AdministrativeArea', 'name' => 'Gulf Cooperation Council'),
			),
			'audience' => array(
				'@type' => 'Audience',
				'audienceType' => 'Life Coaches, Holistic Healers, Shamans, Transformational Guides, and Mentors',
			),
			'founder' => array(
				'@type' => 'Person',
				'name' => 'Alex Seif',
				'jobTitle' => 'Principal Systems Engineer & Founder',
			),
			'priceRange' => '€120 - €3,500+',
		);
		echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
	} elseif (is_page('nancy-zein')) {
		$page_url = get_permalink();
		$schema = array(
			'@context' => 'https://schema.org',
			'@type' => 'Article',
			'headline' => 'Nancy Zein Case Study: Wix-to-WordPress Migration & 98/100 Mobile Speed',
			'description' => 'Technical case study documenting the migration of Nancy Zein (nancyzein.com) from Wix to a self-hosted WordPress FSE platform achieving 98/100 mobile PageSpeed, 130ms TTFB, 1.3s LCP, 0.004 CLS, upfront Stripe GBP booking, and £556+ in 2-year Wix SaaS savings.',
			'url' => $page_url,
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id' => $page_url,
			),
			'image' => get_template_directory_uri() . '/assets/img/case-study-nancy-zein.webp',
			'datePublished' => get_the_date('c'),
			'dateModified' => get_the_modified_date('c'),
			'author' => array(
				'@type' => 'Person',
				'name' => 'Alex Seif',
				'jobTitle' => 'Principal Systems Engineer & Founder',
				'url' => home_url('/about/'),
			),
			'publisher' => array(
				'@type' => 'Organization',
				'name' => 'Sandcastle Holdings',
				'url' => home_url('/'),
				'logo' => array(
					'@type' => 'ImageObject',
					'url' => get_template_directory_uri() . '/assets/img/logo-transparent.png',
				),
			),
			'about' => array(
				'@type' => 'WebSite',
				'name' => 'Nancy Zein Shamanic Practice & Sound Healing',
				'url' => 'https://nancyzein.com/',
			),
			'keywords' => 'Wix to WordPress migration, WordPress FSE, 98/100 mobile PageSpeed, 130ms TTFB, Nginx FastCGI cache, Stripe booking, Nancy Zein',
		);
		echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>' . "\n";
	} elseif (is_page('pricing')) {
		$schema = array(
			'@context' => 'https://schema.org',
			'@type' => 'Service',
			'name' => 'WordPress Speed Optimization & Managed Care Pricing',
			'description' => 'Fixed-scope WordPress performance diagnostics, native FSE custom builds, WooCommerce speed overhauls, and managed edge hosting packages for teams across the EU, Egypt, and the GCC.',
			'url' => get_permalink(),
			'provider' => array(
				'@type' => 'Organization',
				'name' => 'WordPress Optimize (Sandcastle Holdings)',
				'url' => home_url('/'),
			),
			'areaServed' => array(
				array('@type' => 'AdministrativeArea', 'name' => 'European Union'),
				array('@type' => 'Country', 'name' => 'Egypt'),
				array('@type' => 'AdministrativeArea', 'name' => 'Gulf Cooperation Council'),
			),
			'hasOfferCatalog' => array(
				'@type' => 'OfferCatalog',
				'name' => 'WordPress Speed Diagnostics, Custom Builds & Managed Edge Hosting',
				'itemListElement' => array(
					array(
						'@type' => 'Offer',
						'name' => 'Performance & GDPR Diagnostic',
						'price' => '140',
						'priceCurrency' => 'EUR',
						'url' => home_url('/diagnostic-intake/'),
						'description' => 'One-time technical baseline with SQL query profiling, Core Web Vitals audit, GDPR cookie leak and font scan, AI crawler and /llms.txt check, and remediation roadmap. 100% credited toward any full build.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Standard WordPress Custom Build',
						'price' => '980',
						'priceCurrency' => 'EUR',
						'url' => home_url('/custom-builds/'),
						'description' => 'Zero-bloat native WordPress FSE block theme build with True Zero-Cookie GDPR setup, 0ms local system font stack, structured JSON-LD, and /llms.txt.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Bespoke WordPress Custom Build',
						'price' => '2100',
						'priceCurrency' => 'EUR',
						'url' => home_url('/custom-builds/'),
						'description' => 'Bespoke zero-bloat native WordPress FSE block theme build engineered on the pathway to 100/100 Core Web Vitals with True Zero-Cookie GDPR setup.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'WooCommerce Speed Overhaul & Build',
						'price' => '3500',
						'priceCurrency' => 'EUR',
						'url' => home_url('/custom-builds/'),
						'description' => 'High-concurrency WooCommerce speed overhaul and zero-bloat architecture for fast, reliable checkouts.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Managed Edge Hosting & Care - Essential',
						'price' => '70',
						'priceCurrency' => 'EUR',
						'url' => home_url('/managed-hosting/'),
						'priceSpecification' => array(
							'@type' => 'UnitPriceSpecification',
							'price' => '70',
							'priceCurrency' => 'EUR',
							'unitCode' => 'MON',
						),
						'description' => 'Dedicated NVMe environment, PHP 8.2-FPM, server-level page caching, HTTP/2, Redis Object Cache, daily off-site backups, safe staging updates, and uptime monitoring.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Managed Edge Hosting & Care - Care',
						'price' => '140',
						'priceCurrency' => 'EUR',
						'url' => home_url('/managed-hosting/'),
						'priceSpecification' => array(
							'@type' => 'UnitPriceSpecification',
							'price' => '140',
							'priceCurrency' => 'EUR',
							'unitCode' => 'MON',
						),
						'description' => 'Managed WordPress edge hosting with continuous performance care, Redis Object Cache, safe staging updates, and monitoring.',
					),
					array(
						'@type' => 'Offer',
						'name' => 'Managed Edge Hosting & Care - Enterprise',
						'price' => '280',
						'priceCurrency' => 'EUR',
						'url' => home_url('/managed-hosting/'),
						'priceSpecification' => array(
							'@type' => 'UnitPriceSpecification',
							'price' => '280',
							'priceCurrency' => 'EUR',
							'unitCode' => 'MON',
						),
						'description' => 'High-concurrency managed WordPress edge hosting and enterprise performance care with dedicated NVMe resources and monitoring.',
					),
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>' . "\n";
	}
}
add_action('wp_head', 'wpopt_json_ld_schema');

/**
 * Customize document title
 */
function wpopt_document_title($title)
{
	if (is_front_page()) {
		return 'WordPress Speed Optimization | WordPress Optimize';
	} elseif (is_page('services')) {
		return 'WordPress Speed & WooCommerce Performance Services | WordPress Optimize';
	} elseif (is_page('pricing')) {
		return 'WordPress Speed Optimization Pricing | WordPress Optimize';
	} elseif (is_page('managed-hosting')) {
		return 'Managed WordPress Hosting: Edge Caching & Continuous Care | WordPress Optimize';
	} elseif (is_page('custom-builds')) {
		return 'Custom WordPress Builds: Zero-Bloat Native FSE | WordPress Optimize';
	} elseif (is_page('case-studies')) {
		return 'WordPress & WooCommerce Speed Case Studies | WordPress Optimize';
	} elseif (is_page('contact')) {
		return 'Consult a Senior WordPress Performance Architect | WordPress Optimize';
	} elseif (is_page('diagnostic-intake')) {
		return 'Diagnostic Kickoff & Intake | WordPress Optimize';
	} elseif (is_page('privacy-policy')) {
		return 'Privacy Policy: True Zero-Cookie Architecture | WordPress Optimize';
	} elseif (is_page('terms')) {
		return 'Terms & Conditions | WordPress Optimize';
	} elseif (is_page('refund-policy')) {
		return 'Refund & Cancellation Policy | WordPress Optimize';
	} elseif (is_page('woocommerce-speed-optimization')) {
		return 'WooCommerce Speed Optimization: High-Concurrency Engineering | WordPress Optimize';
	} elseif (is_page('coaching-businesses')) {
		return 'Case Study: High-Traffic Coaching Platform Performance | WordPress Optimize';
	} elseif (is_page('nancy-zein')) {
		return 'Nancy Zein Case Study: 98/100 Speed | WordPress Optimize';
	} elseif (is_page('practitioners')) {
		return 'Websites for Coaches & Practitioners | WordPress Optimize';
	}
	return $title;
}
add_filter('document_title', 'wpopt_document_title');

/**
 * Serve theme-managed /llms.txt cleanly on exact path /llms.txt
 */
function wpopt_serve_llms_txt()
{
	if (is_admin() || wp_doing_ajax() || (defined('WP_CLI') && WP_CLI)) {
		return;
	}

	$request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
	$request_path = wp_parse_url($request_uri, PHP_URL_PATH);

	if ('/llms.txt' !== $request_path) {
		return;
	}

	$llms_file = get_template_directory() . '/llms.txt';
	if (! is_readable($llms_file)) {
		return;
	}

	if (! defined('DONOTCACHEPAGE')) {
		define('DONOTCACHEPAGE', true);
	}

	status_header(200);
	header('Content-Type: text/plain; charset=utf-8');
	header('Cache-Control: public, max-age=3600');
	header('X-Robots-Tag: index, follow');

	$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
	if ('HEAD' !== $method) {
		readfile($llms_file);
	}
	exit;
}
add_action('parse_request', 'wpopt_serve_llms_txt', 1);

/**
 * Output WCAG 2.2 AA skip-to-content link at top of body
 */
function wpopt_skip_link()
{
	echo '<a class="wpo-skip-link screen-reader-text" href="#main-content">Skip to main content</a>' . "\n";
}
add_action('wp_body_open', 'wpopt_skip_link');

