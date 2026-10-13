<?php
/**
 * Classic widget for the CheckShop trust mark.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows the trust mark in a widget area.
 */
class CheckShop_Badge_Widget extends WP_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'checkshop_badge',
			__( 'CheckShop trust mark', 'checkshop' ),
			array(
				'description'           => __( 'Shows your CheckShop trust mark.', 'checkshop' ),
				'show_instance_in_rest' => true,
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Widget area arguments.
	 * @param array $instance Saved settings.
	 */
	public function widget( $args, $instance ) {
		$container = CheckShop_Badge::inline_container( 'checkshop-badge-widget' );
		if ( '' === $container ) {
			return;
		}

		$title = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
		$title = apply_filters( 'widget_title', $title, $instance, $this->id_base );

		echo wp_kses_post( isset( $args['before_widget'] ) ? $args['before_widget'] : '' );
		if ( '' !== $title ) {
			echo wp_kses_post( ( isset( $args['before_title'] ) ? $args['before_title'] : '' ) . esc_html( $title ) . ( isset( $args['after_title'] ) ? $args['after_title'] : '' ) );
		}
		echo wp_kses_post( $container );
		echo wp_kses_post( isset( $args['after_widget'] ) ? $args['after_widget'] : '' );
	}

	/**
	 * Settings form in the admin.
	 *
	 * @param array $instance Saved settings.
	 * @return string
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'checkshop' ); ?></label>
			<input class="widefat" type="text"
				id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p class="description"><?php esc_html_e( 'Style, size and theme are set under WooCommerce > Settings > CheckShop.', 'checkshop' ); ?></p>
		<?php
		return '';
	}

	/**
	 * Save the settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Previous settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title' => isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '',
		);
	}
}
