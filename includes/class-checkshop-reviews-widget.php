<?php
/**
 * Classic widget for the CheckShop latest-reviews widget.
 *
 * @package CheckShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows the shop's latest CheckShop reviews in a widget area.
 */
class CheckShop_Reviews_Widget extends WP_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'checkshop_reviews',
			__( 'CheckShop reviews', 'checkshop' ),
			array(
				'description'           => __( 'Shows the latest reviews of your shop on CheckShop.', 'checkshop' ),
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
		$instance  = is_array( $instance ) ? $instance : array();
		$container = CheckShop_Reviews_Embed::container( $instance, 'checkshop-reviews-widget-area' );
		if ( '' === $container ) {
			return;
		}

		echo wp_kses_post( isset( $args['before_widget'] ) ? $args['before_widget'] : '' );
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
		$settings = CheckShop_Reviews_Embed::sanitize_settings( is_array( $instance ) ? $instance : array() );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'checkshop' ); ?></label>
			<input class="widefat" type="text"
				id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				value="<?php echo esc_attr( $settings['title'] ); ?>"
				placeholder="<?php esc_attr_e( 'Latest customer reviews', 'checkshop' ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"><?php esc_html_e( 'Number of reviews (1 to 12):', 'checkshop' ); ?></label>
			<input class="tiny-text" type="number" min="1" max="12" step="1"
				id="<?php echo esc_attr( $this->get_field_id( 'limit' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>"
				value="<?php echo esc_attr( (string) $settings['limit'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'min_rating' ) ); ?>"><?php esc_html_e( 'Minimum rating:', 'checkshop' ); ?></label>
			<select id="<?php echo esc_attr( $this->get_field_id( 'min_rating' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'min_rating' ) ); ?>">
				<?php for ( $checkshop_stars = 5; $checkshop_stars >= 1; $checkshop_stars-- ) : ?>
					<option value="<?php echo esc_attr( (string) $checkshop_stars ); ?>" <?php selected( $settings['min_rating'], $checkshop_stars ); ?>>
						<?php
						/* translators: %d: number of stars */
						echo esc_html( sprintf( _n( '%d star', '%d stars', $checkshop_stars, 'checkshop' ), $checkshop_stars ) );
						?>
					</option>
				<?php endfor; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>"><?php esc_html_e( 'Theme:', 'checkshop' ); ?></label>
			<select id="<?php echo esc_attr( $this->get_field_id( 'theme' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'theme' ) ); ?>">
				<option value="light" <?php selected( $settings['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'checkshop' ); ?></option>
				<option value="dark" <?php selected( $settings['theme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'checkshop' ); ?></option>
			</select>
		</p>
		<p>
			<input type="checkbox" class="checkbox" value="1"
				id="<?php echo esc_attr( $this->get_field_id( 'compact' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'compact' ) ); ?>"
				<?php checked( $settings['compact'] ); ?>>
			<label for="<?php echo esc_attr( $this->get_field_id( 'compact' ) ); ?>"><?php esc_html_e( 'Compact (shorter review texts)', 'checkshop' ); ?></label>
		</p>
		<p class="description"><?php esc_html_e( 'Leave the title empty to use CheckShop\'s own title in your visitor\'s language.', 'checkshop' ); ?></p>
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
		$new_instance            = is_array( $new_instance ) ? $new_instance : array();
		$new_instance['compact'] = ! empty( $new_instance['compact'] );
		return CheckShop_Reviews_Embed::sanitize_settings( $new_instance );
	}
}
