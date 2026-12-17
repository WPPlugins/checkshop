<?php
/**
 * Settings tab under WooCommerce > Settings > CheckShop.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page, its assets and the "Check connection" AJAX action.
 */
class CheckShop_Admin {

	const TAB = 'checkshop';

	/**
	 * Handle of the badge loader that draws the preview on the settings tab.
	 */
	const PREVIEW_HANDLE = 'checkshop-badge-preview';

	/**
	 * Pricing page linked from the preview note.
	 */
	const PRICING_URL = 'https://checkshop.eu/pricing';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_settings_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB, array( __CLASS__, 'settings_tab' ) );
		add_action( 'woocommerce_update_options_' . self::TAB, array( __CLASS__, 'save_settings' ) );
		add_action( 'woocommerce_admin_field_checkshop_connection', array( __CLASS__, 'render_connection_field' ) );
		add_action( 'woocommerce_admin_field_checkshop_badge_preview', array( __CLASS__, 'render_preview_field' ) );
		add_filter( 'wp_script_attributes', array( __CLASS__, 'preview_loader_attributes' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( __CLASS__, 'sanitize_option' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_checkshop_verify_connection', array( __CLASS__, 'ajax_verify_connection' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CHECKSHOP_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * URL of the settings tab.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=' . self::TAB );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'Settings', 'checkshop' ) . '</a>' );
		return $links;
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public static function add_settings_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'CheckShop', 'checkshop' );
		return $tabs;
	}

	/**
	 * Print the tab.
	 */
	public static function settings_tab() {
		woocommerce_admin_fields( self::get_settings() );
	}

	/**
	 * Save the tab. WooCommerce checks the nonce and capability first.
	 */
	public static function save_settings() {
		woocommerce_update_options( self::get_settings() );
	}

	/**
	 * Validate values before WooCommerce stores them.
	 *
	 * @param mixed $value     Sanitised value from WooCommerce.
	 * @param array $option    Field definition.
	 * @param mixed $raw_value Raw posted value.
	 * @return mixed
	 */
	public static function sanitize_option( $value, $option, $raw_value ) {
		$id = isset( $option['id'] ) ? $option['id'] : '';
		if ( 0 !== strpos( (string) $id, 'checkshop_' ) ) {
			return $value;
		}

		switch ( $id ) {
			case 'checkshop_shop_domain':
				return CheckShop_Plugin::sanitize_domain( (string) $value );
			case 'checkshop_invite_delay':
				return (string) min( 30, max( 0, absint( $value ) ) );
			case 'checkshop_api_key':
				return trim( sanitize_text_field( (string) $value ) );
			case 'checkshop_verify_code':
				return CheckShop_Plugin::sanitize_verify_code( (string) $raw_value );
		}

		if ( isset( $option['type'] ) && 'select' === $option['type'] && isset( $option['options'] ) ) {
			$allowed = array_map( 'strval', array_keys( $option['options'] ) );
			if ( ! in_array( (string) $value, $allowed, true ) ) {
				return isset( $option['default'] ) ? $option['default'] : $allowed[0];
			}
		}

		return $value;
	}

	/**
	 * Field definitions.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$site_domain = CheckShop_Plugin::site_domain();

		$trust_mark_desc = sprintf(
			/* translators: 1: shortcode, 2: link to the CheckShop profile of this shop */
			__( 'The CheckShop trust mark is free for every shop and needs no API key. Visitors\' browsers load it from checkshop.eu, and it shows the score and reviews of the domain below. Besides the floating mark you can place it yourself with the "CheckShop trust mark" block, the CheckShop widget or the %1$s shortcode. See %2$s.', 'checkshop' ),
			'<code>[checkshop_badge]</code>',
			'<a href="' . esc_url( CheckShop_Plugin::profile_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'your profile on CheckShop', 'checkshop' ) . '</a>'
		);

		$invitations_desc = sprintf(
			/* translators: 1: link to the CheckShop dashboard, 2: link to the CheckShop privacy policy */
			__( 'CheckShop can e-mail your customers a link to review your shop after their order is completed. Review invitations are included on every plan: 10 a month on Free, 25 on Starter and unlimited from Pro. This plugin sends them with your API key, which works on every plan. The API key is only needed for review invitations; the trust mark works without it. Find the key in %1$s under Badge.<br><br>When invitations are on, the customer\'s name, e-mail address and order number are sent to checkshop.eu for each completed order. Mention this in your own privacy policy. Read %2$s.', 'checkshop' ),
			'<a href="' . esc_url( CHECKSHOP_APP_URL . '/dashboard/badge' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'your CheckShop dashboard', 'checkshop' ) . '</a>',
			'<a href="' . esc_url( CHECKSHOP_APP_URL . '/privacy' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'the CheckShop privacy policy', 'checkshop' ) . '</a>'
		);

		return array(
			array(
				'title' => __( 'Trust mark', 'checkshop' ),
				'type'  => 'title',
				'desc'  => $trust_mark_desc,
				'id'    => 'checkshop_badge_section',
			),
			array(
				'title'       => __( 'Shop domain', 'checkshop' ),
				'desc'        => sprintf(
					/* translators: %s: this site's domain */
					__( 'The domain your shop is listed under on CheckShop. Leave empty to use this site\'s domain (%s).', 'checkshop' ),
					$site_domain
				),
				'id'          => 'checkshop_shop_domain',
				'type'        => 'text',
				'placeholder' => $site_domain,
				'default'     => '',
				'css'         => 'min-width:300px',
			),
			array(
				'title'   => __( 'Floating trust mark', 'checkshop' ),
				'desc'    => __( 'Show the trust mark in a corner of the page', 'checkshop' ),
				'id'      => 'checkshop_badge_enabled',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Corner', 'checkshop' ),
				'id'      => 'checkshop_badge_position',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => 'bottom-right',
				'options' => array(
					'bottom-right' => __( 'Bottom right', 'checkshop' ),
					'bottom-left'  => __( 'Bottom left', 'checkshop' ),
					'top-right'    => __( 'Top right', 'checkshop' ),
					'top-left'     => __( 'Top left', 'checkshop' ),
				),
			),
			array(
				'title'   => __( 'Show floating mark on', 'checkshop' ),
				'id'      => 'checkshop_badge_pages',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => 'all',
				'options' => array(
					'all'      => __( 'All pages', 'checkshop' ),
					'home'     => __( 'Home page only', 'checkshop' ),
					'shop'     => __( 'Shop and product pages', 'checkshop' ),
					'checkout' => __( 'Cart and checkout', 'checkshop' ),
				),
			),
			array(
				'title'   => __( 'Mark on checkout', 'checkshop' ),
				'desc'    => __( 'Show the trust mark below the checkout form', 'checkshop' ),
				'id'      => 'checkshop_checkout_badge',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'    => __( 'Style', 'checkshop' ),
				'desc'     => __( 'Applies to every placement. Header strip, side tab and bottom bar take the place of the floating mark (the tab sits on the side of the chosen corner); blocks, widgets, shortcodes and the checkout then show the card. Every style, size and theme works on every plan, including Free.', 'checkshop' ),
				'id'       => 'checkshop_badge_variant',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => 'card',
				'options'  => array(
					'card'          => __( 'Compact card (default)', 'checkshop' ),
					'horizontal'    => __( 'Horizontal', 'checkshop' ),
					'slim'          => __( 'Slim bar', 'checkshop' ),
					'minimal'       => __( 'Minimal', 'checkshop' ),
					'mini'          => __( 'Round', 'checkshop' ),
					'bubble'        => __( 'Bubble', 'checkshop' ),
					'sticker'       => __( 'Sticker', 'checkshop' ),
					'stars'         => __( 'Star row', 'checkshop' ),
					'header'        => __( 'Header strip (bar across the top of the page)', 'checkshop' ),
					'tab'           => __( 'Side tab (on the left or right edge of the page)', 'checkshop' ),
					'mobile-sticky' => __( 'Bottom bar (across the bottom of the page)', 'checkshop' ),
				),
			),
			array(
				'title'   => __( 'Size', 'checkshop' ),
				'desc'    => __( 'All sizes stay compact, including Large. Medium is recommended. Size and visitor dismissal work on every plan.', 'checkshop' ),
				'id'      => 'checkshop_badge_size',
				'type'    => 'select',
				'default' => 'md',
				'options' => array(
					'sm' => __( 'Small', 'checkshop' ),
					'md' => __( 'Medium', 'checkshop' ),
					'lg' => __( 'Large', 'checkshop' ),
				),
			),
			array(
				'title'   => __( 'Theme', 'checkshop' ),
				'id'      => 'checkshop_badge_theme',
				'type'    => 'select',
				'default' => 'light',
				'options' => array(
					'light' => __( 'Light', 'checkshop' ),
					'dark'  => __( 'Dark', 'checkshop' ),
				),
			),
			array(
				'title'     => __( 'Preview', 'checkshop' ),
				'type'      => 'checkshop_badge_preview',
				'is_option' => false,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'checkshop_badge_section',
			),

			array(
				'title' => __( 'Review invitations', 'checkshop' ),
				'type'  => 'title',
				'desc'  => $invitations_desc,
				'id'    => 'checkshop_reviews_section',
			),
			array(
				'title'   => __( 'Send invitations', 'checkshop' ),
				'desc'    => __( 'Invite customers to review your shop after their order is completed', 'checkshop' ),
				'id'      => 'checkshop_auto_invite',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'title'             => __( 'Days to wait', 'checkshop' ),
				'desc'              => __( 'Days between completing the order and sending the invitation (0 to 30).', 'checkshop' ),
				'id'                => 'checkshop_invite_delay',
				'type'              => 'number',
				'default'           => '7',
				'css'               => 'width:80px',
				'custom_attributes' => array(
					'min'  => '0',
					'max'  => '30',
					'step' => '1',
				),
			),
			array(
				'title'       => __( 'API key', 'checkshop' ),
				'desc'        => __( 'Only needed for review invitations.', 'checkshop' ),
				'id'          => 'checkshop_api_key',
				'type'        => 'password',
				'default'     => '',
				'css'         => 'min-width:300px',
				'autoload'    => false,
				'custom_attributes' => array(
					'autocomplete' => 'off',
					'spellcheck'   => 'false',
				),
			),
			array(
				'title' => __( 'Connection', 'checkshop' ),
				'id'    => 'checkshop_connection',
				'type'  => 'checkshop_connection',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'checkshop_reviews_section',
			),

			array(
				'title' => __( 'Claim your profile', 'checkshop' ),
				'type'  => 'title',
				'desc'  => sprintf(
					/* translators: %s: link to the CheckShop claim page */
					__( 'No e-mail address on your shop\'s domain? Sign in on %s, choose "No e-mail address on your domain?" and copy the verification code shown there. Paste it below and save, then click "Verify now" on CheckShop. The plugin adds the code to your pages as a meta tag. If you use a caching plugin, clear its cache after saving.', 'checkshop' ),
					'<a href="' . esc_url( CHECKSHOP_APP_URL . '/claim' ) . '" target="_blank" rel="noopener noreferrer">checkshop.eu/claim</a>'
				),
				'id'    => 'checkshop_claim_section',
			),
			array(
				'title'       => __( 'Verification code', 'checkshop' ),
				'desc'        => __( 'Leave empty when you do not need it. You can remove it once your profile is claimed.', 'checkshop' ),
				'id'          => 'checkshop_verify_code',
				'type'        => 'text',
				'default'     => '',
				'css'         => 'min-width:300px',
				'custom_attributes' => array(
					'autocomplete' => 'off',
					'spellcheck'   => 'false',
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'checkshop_claim_section',
			),
		);
	}

	/**
	 * Row with the "Check connection" button.
	 *
	 * @param array $field Field definition.
	 */
	public static function render_connection_field( $field ) {
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
			<td class="forminp">
				<button type="button" class="button" id="checkshop-verify-btn"><?php esc_html_e( 'Check connection', 'checkshop' ); ?></button>
				<span id="checkshop-verify-result" role="status" aria-live="polite"></span>
				<p class="description"><?php esc_html_e( 'Checks the saved API key with CheckShop and shows which shop and plan it belongs to. Save your changes first.', 'checkshop' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Row with the live preview of the trust mark. The badge loader fills the
	 * container; assets/js/admin.js redraws it when the settings change.
	 *
	 * @param array $field Field definition.
	 */
	public static function render_preview_field( $field ) {
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
			<td class="forminp">
				<?php if ( '' === CheckShop_Plugin::shop_domain() ) : ?>
					<p class="description"><?php esc_html_e( 'Enter a shop domain and save to see a preview.', 'checkshop' ); ?></p>
				<?php else : ?>
					<div class="checkshop-preview" id="checkshop-preview">
						<div class="checkshop-preview-target" data-checkshop-badge=""></div>
					</div>
					<p class="checkshop-preview-note" id="checkshop-preview-note" role="status" aria-live="polite" hidden></p>
					<p class="description"><?php esc_html_e( 'Your trust mark as loaded from checkshop.eu, with the style, size and theme chosen above. It changes as you choose; save to apply the settings to your shop.', 'checkshop' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Whether the current admin request is the CheckShop settings tab.
	 *
	 * @param string $hook Current admin page.
	 * @return bool
	 */
	private static function is_settings_tab( $hook ) {
		if ( 'woocommerce_page_wc-settings' !== $hook ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether to load assets.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return self::TAB === $tab;
	}

	/**
	 * Settings for the preview loader's script tag: the saved look, drawn
	 * inline with the "Preview" label and without the click popup.
	 *
	 * @param array $attributes Script tag attributes.
	 * @return array
	 */
	public static function preview_loader_attributes( $attributes ) {
		if ( ! is_array( $attributes ) || ! isset( $attributes['id'] ) || self::PREVIEW_HANDLE . '-js' !== $attributes['id'] ) {
			return $attributes;
		}
		$variant = CheckShop_Plugin::option( 'checkshop_badge_variant' );
		$look    = CheckShop_Badge::data_attributes( true );
		return array_merge(
			$attributes,
			array(
				'data-shop'     => CheckShop_Plugin::shop_domain(),
				'data-position' => 'inline',
				'data-variant'  => in_array( $variant, CheckShop_Badge::VARIANTS, true ) ? $variant : 'card',
				'data-size'     => $look['data-size'],
				'data-theme'    => $look['data-theme'],
				'data-side'     => false !== strpos( CheckShop_Plugin::option( 'checkshop_badge_position' ), 'left' ) ? 'left' : 'right',
				'data-preview'  => 'true',
				'data-popup'    => 'false',
			)
		);
	}

	/**
	 * Scripts and styles for the settings tab.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue_assets( $hook ) {
		if ( ! self::is_settings_tab( $hook ) ) {
			return;
		}

		wp_enqueue_script( 'checkshop-admin', CHECKSHOP_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), CHECKSHOP_VERSION, true );
		wp_localize_script(
			'checkshop-admin',
			'checkshopAdmin',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'checkshop_verify_connection' ),
				'checking'     => __( 'Checking…', 'checkshop' ),
				'requestFail'  => __( 'The check could not be completed. Try again.', 'checkshop' ),
				'siteDomain'   => CheckShop_Plugin::site_domain(),
				'overlays'     => CheckShop_Badge::OVERLAYS,
				'pricingUrl'   => self::PRICING_URL,
				'pricingLink'  => __( 'See the plans', 'checkshop' ),
				'noteOverlay'  => __( 'Header strip, side tab and bottom bar take the place of the floating mark. Switch on "Floating trust mark" to use them; until then your shop shows the card.', 'checkshop' ),
				'noteNotFound' => __( 'CheckShop has no trust mark for this domain yet, so there is nothing to preview. Check the shop domain; on a staging site, enter your live shop\'s domain.', 'checkshop' ),
			)
		);

		// The live preview uses the same CheckShop badge loader as the
		// storefront (see "External services" in readme.txt).
		if ( '' !== CheckShop_Plugin::shop_domain() ) {
			wp_enqueue_script(
				self::PREVIEW_HANDLE,
				CheckShop_Badge::LOADER_URL,
				array(),
				CheckShop_Badge::LOADER_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		wp_enqueue_style( 'checkshop-admin', CHECKSHOP_PLUGIN_URL . 'assets/css/admin.css', array(), CHECKSHOP_VERSION );
	}

	/**
	 * AJAX: check the API key with GET /api/v1/verify.
	 */
	public static function ajax_verify_connection() {
		check_ajax_referer( 'checkshop_verify_connection', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'checkshop' ) ), 403 );
		}

		$result = CheckShop_API::verify_connection();
		if ( ! $result['ok'] || empty( $result['data']['shop'] ) || ! is_array( $result['data']['shop'] ) ) {
			wp_send_json_error( array( 'message' => $result['ok'] ? __( 'CheckShop did not return shop details.', 'checkshop' ) : $result['message'] ) );
		}

		$shop        = $result['data']['shop'];
		$shop_domain = isset( $shop['domain'] ) ? CheckShop_Plugin::sanitize_domain( (string) $shop['domain'] ) : '';
		$plan        = isset( $shop['plan'] ) ? ucfirst( strtolower( sanitize_text_field( (string) $shop['plan'] ) ) ) : '';
		$name        = isset( $shop['name'] ) && '' !== (string) $shop['name'] ? sanitize_text_field( (string) $shop['name'] ) : $shop_domain;

		$message = sprintf(
			/* translators: 1: shop name, 2: shop domain, 3: plan name */
			__( 'Connected to %1$s (%2$s), plan %3$s.', 'checkshop' ),
			$name,
			$shop_domain,
			$plan
		);

		$warning     = '';
		$mark_domain = CheckShop_Plugin::shop_domain();
		if ( '' !== $shop_domain && $shop_domain !== $mark_domain ) {
			$warning = sprintf(
				/* translators: 1: domain the trust mark uses, 2: domain of the CheckShop account */
				__( 'Your trust mark uses %1$s, but this API key belongs to %2$s. Enter %2$s as shop domain if that is your shop.', 'checkshop' ),
				$mark_domain,
				$shop_domain
			);
		}

		wp_send_json_success(
			array(
				'message' => $message,
				'warning' => $warning,
				'plan'    => isset( $shop['plan'] ) ? strtoupper( sanitize_key( (string) $shop['plan'] ) ) : '',
			)
		);
	}
}
