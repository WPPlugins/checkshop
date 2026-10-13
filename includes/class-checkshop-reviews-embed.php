<?php
/**
 * CheckShop latest-reviews widget on the storefront.
 *
 * Uses the official CheckShop reviews loader
 * (https://checkshop.eu/reviews/v1/loader.js). The loader reads the shop's
 * domain from its script tag, then fills every <div data-checkshop-reviews>
 * container with the shop's latest approved reviews from
 * https://checkshop.eu/api/v1/reviews/widget/{domain}. Each container can
 * set its own limit, minimum rating, theme, title and compact mode with
 * data-* attributes. It needs no API key and works on the Free plan.
 *
 * Placements: the [checkshop_reviews] shortcode, the "CheckShop reviews"
 * block and the "CheckShop reviews" widget.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the reviews loader and the reviews placements.
 */
class CheckShop_Reviews_Embed {

	const HANDLE         = 'checkshop-reviews';
	const LOADER_URL     = 'https://checkshop.eu/reviews/v1/loader.js';
	const LOADER_VERSION = 'v1';
	const THEMES         = array( 'light', 'dark' );

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_loader' ) );
		add_filter( 'wp_script_attributes', array( __CLASS__, 'loader_attributes' ) );

		add_shortcode( 'checkshop_reviews', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_widget' ) );
	}

	/**
	 * Register the loader. It is enqueued by the placements that need it.
	 */
	public static function register_loader() {
		wp_register_script(
			self::HANDLE,
			self::LOADER_URL,
			array(),
			self::LOADER_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Add the shop's domain to the loader's script tag. WordPress escapes
	 * every attribute value in wp_get_script_tag().
	 *
	 * @param array $attributes Script tag attributes.
	 * @return array
	 */
	public static function loader_attributes( $attributes ) {
		if ( ! is_array( $attributes ) || ! isset( $attributes['id'] ) || self::HANDLE . '-js' !== $attributes['id'] ) {
			return $attributes;
		}
		return array_merge( $attributes, array( 'data-shop' => CheckShop_Plugin::shop_domain() ) );
	}

	/**
	 * Default settings of one placement.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'limit'      => 3,
			'min_rating' => 4,
			'theme'      => 'light',
			'title'      => '',
			'compact'    => false,
		);
	}

	/**
	 * Clean up the settings of one placement.
	 *
	 * @param array $settings Raw settings (shortcode attributes, block attributes or widget instance).
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $settings ) {
		$settings = wp_parse_args( is_array( $settings ) ? $settings : array(), self::defaults() );
		$compact  = $settings['compact'];
		if ( is_string( $compact ) ) {
			$compact = in_array( strtolower( trim( $compact ) ), array( '1', 'true', 'yes', 'on' ), true );
		}
		return array(
			'limit'      => min( 12, max( 1, absint( $settings['limit'] ) ) ),
			'min_rating' => min( 5, max( 1, absint( $settings['min_rating'] ) ) ),
			'theme'      => in_array( $settings['theme'], self::THEMES, true ) ? $settings['theme'] : 'light',
			'title'      => sanitize_text_field( (string) $settings['title'] ),
			'compact'    => (bool) $compact,
		);
	}

	/**
	 * Markup for one placement. Enqueues the loader, which fills it.
	 *
	 * @param array  $settings    Placement settings.
	 * @param string $extra_class Extra CSS class for the container.
	 * @return string
	 */
	public static function container( $settings, $extra_class = '' ) {
		if ( '' === CheckShop_Plugin::shop_domain() ) {
			return '';
		}
		wp_enqueue_script( self::HANDLE );

		$settings   = self::sanitize_settings( $settings );
		$attributes = array(
			'class'                  => trim( 'checkshop-reviews ' . $extra_class ),
			'data-checkshop-reviews' => '',
			'data-limit'             => (string) $settings['limit'],
			'data-min-rating'        => (string) $settings['min_rating'],
			'data-theme'             => $settings['theme'],
			'data-compact'           => $settings['compact'] ? 'true' : 'false',
		);
		// Without a title the loader shows its own, in the page's language.
		if ( '' !== $settings['title'] ) {
			$attributes['data-title'] = $settings['title'];
		}

		$html = '<div';
		foreach ( $attributes as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return $html . '></div>';
	}

	/**
	 * Shortcode [checkshop_reviews limit="3" min_rating="4" theme="light" title="" compact="false"].
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( self::defaults(), $atts, 'checkshop_reviews' );
		return self::container( $atts, 'checkshop-reviews-shortcode' );
	}

	/**
	 * Register the "CheckShop reviews" block.
	 */
	public static function register_block() {
		register_block_type(
			CHECKSHOP_PLUGIN_DIR . 'blocks/reviews',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Server-side render of the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$container  = self::container(
			array(
				'limit'      => isset( $attributes['limit'] ) ? $attributes['limit'] : 3,
				'min_rating' => isset( $attributes['minRating'] ) ? $attributes['minRating'] : 4,
				'theme'      => isset( $attributes['theme'] ) ? $attributes['theme'] : 'light',
				'title'      => isset( $attributes['title'] ) ? $attributes['title'] : '',
				'compact'    => ! empty( $attributes['compact'] ),
			)
		);
		if ( '' === $container ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $container . '</div>';
	}

	/**
	 * Register the classic widget.
	 */
	public static function register_widget() {
		require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-reviews-widget.php';
		register_widget( 'CheckShop_Reviews_Widget' );
	}
}
