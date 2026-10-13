<?php
/**
 * CheckShop trust mark on the storefront.
 *
 * All placements use the official CheckShop badge loader
 * (https://checkshop.eu/badge/v1/loader.js). The loader reads its settings
 * from data-* attributes on its own script tag, fetches the shop's public
 * badge data and draws the mark. It needs only the shop's domain, no API key.
 *
 * One loader runs per page. It fills every inline container
 * (<div data-checkshop-badge>) and, unless its position is "inline", also
 * shows a floating mark in the chosen corner.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and configures the badge loader and the inline placements.
 */
class CheckShop_Badge {

	const HANDLE         = 'checkshop-badge';
	const LOADER_URL     = 'https://checkshop.eu/badge/v1/loader.js';
	const LOADER_VERSION = 'v1';

	const POSITIONS = array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' );
	const VARIANTS  = array( 'card', 'horizontal', 'slim', 'minimal', 'mini', 'bubble', 'sticker', 'stars' );
	const SIZES     = array( 'sm', 'md', 'lg' );
	const THEMES    = array( 'light', 'dark' );
	const PAGES     = array( 'all', 'home', 'shop', 'checkout' );

	/**
	 * Whether the floating mark is shown on the current request.
	 *
	 * @var bool
	 */
	private static $floating = false;

	/**
	 * Whether the checkout placement has been printed on this request.
	 *
	 * @var bool
	 */
	private static $checkout_rendered = false;

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_loader' ) );
		add_filter( 'wp_script_attributes', array( __CLASS__, 'loader_attributes' ) );

		add_shortcode( 'checkshop_badge', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_widget' ) );

		// Classic checkout ([woocommerce_checkout] shortcode). This hook sits
		// outside the part of the form that WooCommerce refreshes with AJAX.
		add_action( 'woocommerce_after_checkout_form', array( __CLASS__, 'render_checkout' ) );
		// Block checkout: add the container after the block's own markup so
		// the checkout's React app does not replace it.
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'append_to_checkout_block' ) );
	}

	/**
	 * Register the loader and enqueue it when the floating mark should show.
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

		if ( '' === CheckShop_Plugin::shop_domain() ) {
			return;
		}

		self::$floating = self::floating_enabled() && self::page_matches() && ! self::checkout_mark_shown_here();
		if ( self::$floating ) {
			wp_enqueue_script( self::HANDLE );
		}
	}

	/**
	 * Whether the floating mark is switched on in the settings.
	 *
	 * @return bool
	 */
	private static function floating_enabled() {
		if ( 'yes' !== CheckShop_Plugin::option( 'checkshop_badge_enabled' ) ) {
			return false;
		}
		// Version 1.0.0 stored "inline" as a position, meaning "no floating mark".
		return in_array( CheckShop_Plugin::option( 'checkshop_badge_position' ), self::POSITIONS, true );
	}

	/**
	 * On the checkout page the checkout mark replaces the floating one, so
	 * the page does not show the mark twice.
	 *
	 * @return bool
	 */
	private static function checkout_mark_shown_here() {
		return 'yes' === CheckShop_Plugin::option( 'checkshop_checkout_badge' )
			&& is_checkout()
			&& ! is_wc_endpoint_url( 'order-received' )
			&& ! is_wc_endpoint_url( 'order-pay' );
	}

	/**
	 * Whether the current page is one the floating mark should show on.
	 *
	 * @return bool
	 */
	private static function page_matches() {
		switch ( CheckShop_Plugin::option( 'checkshop_badge_pages' ) ) {
			case 'home':
				return is_front_page() || is_home();
			case 'shop':
				return is_shop() || is_product() || is_product_taxonomy();
			case 'checkout':
				return is_cart() || is_checkout();
			default:
				return true;
		}
	}

	/**
	 * Pick a value from a list of allowed values.
	 *
	 * @param string   $option  Option name.
	 * @param string[] $allowed Allowed values; the first one is the fallback.
	 * @return string
	 */
	private static function choice( $option, $allowed ) {
		$value = CheckShop_Plugin::option( $option );
		return in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}

	/**
	 * The data-* attributes the loader reads from its script tag.
	 *
	 * @return array<string, string>
	 */
	public static function data_attributes() {
		return array(
			'data-shop'     => CheckShop_Plugin::shop_domain(),
			'data-position' => self::$floating ? self::choice( 'checkshop_badge_position', self::POSITIONS ) : 'inline',
			'data-variant'  => self::choice( 'checkshop_badge_variant', self::VARIANTS ),
			'data-size'     => self::choice( 'checkshop_badge_size', self::SIZES ),
			'data-theme'    => self::choice( 'checkshop_badge_theme', self::THEMES ),
		);
	}

	/**
	 * Add the data-* attributes to the loader's script tag. WordPress
	 * escapes every attribute value in wp_get_script_tag().
	 *
	 * @param array $attributes Script tag attributes.
	 * @return array
	 */
	public static function loader_attributes( $attributes ) {
		if ( ! is_array( $attributes ) || ! isset( $attributes['id'] ) || self::HANDLE . '-js' !== $attributes['id'] ) {
			return $attributes;
		}
		return array_merge( $attributes, self::data_attributes() );
	}

	/**
	 * Markup for an inline placement. Enqueues the loader, which fills it.
	 *
	 * @param string $extra_class Extra CSS class for the container.
	 * @return string
	 */
	public static function inline_container( $extra_class = '' ) {
		if ( '' === CheckShop_Plugin::shop_domain() ) {
			return '';
		}
		wp_enqueue_script( self::HANDLE );

		$classes = trim( 'checkshop-badge-embed ' . $extra_class );
		return '<div class="' . esc_attr( $classes ) . '" data-checkshop-badge=""></div>';
	}

	/**
	 * Shortcode [checkshop_badge]. Takes no attributes: the look is set once
	 * in WooCommerce > Settings > CheckShop and applies to every placement.
	 *
	 * @return string
	 */
	public static function shortcode() {
		return self::inline_container( 'checkshop-badge-shortcode' );
	}

	/**
	 * Classic checkout placement.
	 */
	public static function render_checkout() {
		if ( self::$checkout_rendered || 'yes' !== CheckShop_Plugin::option( 'checkshop_checkout_badge' ) ) {
			return;
		}
		self::$checkout_rendered = true;
		echo wp_kses_post( self::checkout_markup() );
	}

	/**
	 * Block checkout placement.
	 *
	 * @param string $block_content Rendered checkout block.
	 * @return string
	 */
	public static function append_to_checkout_block( $block_content ) {
		if ( self::$checkout_rendered || 'yes' !== CheckShop_Plugin::option( 'checkshop_checkout_badge' ) || is_admin() ) {
			return $block_content;
		}
		self::$checkout_rendered = true;
		return $block_content . self::checkout_markup();
	}

	/**
	 * Wrapper used for both checkout placements.
	 *
	 * @return string
	 */
	private static function checkout_markup() {
		$container = self::inline_container();
		if ( '' === $container ) {
			return '';
		}
		return '<div class="checkshop-checkout-trust-mark" style="margin:1.5em 0;text-align:center">' . $container . '</div>';
	}

	/**
	 * Register the "CheckShop trust mark" block.
	 */
	public static function register_block() {
		register_block_type(
			CHECKSHOP_PLUGIN_DIR . 'blocks/badge',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Server-side render of the block.
	 *
	 * @return string
	 */
	public static function render_block() {
		$container = self::inline_container();
		if ( '' === $container ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $container . '</div>';
	}

	/**
	 * Register the classic widget.
	 */
	public static function register_widget() {
		require_once CHECKSHOP_PLUGIN_DIR . 'includes/class-checkshop-badge-widget.php';
		register_widget( 'CheckShop_Badge_Widget' );
	}
}
