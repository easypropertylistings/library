
<?php
/**
 * Add new floor plan buttons that enable a lightbox trigger with epl-sliders or epl-carousel
 *
 */



/**
 * Floor Plan
 *
 * @since 1.4.0
 */
function my_epl_sliders_or_carousel_floorplan_with_lightbox() {
	
	?>
	<script>
	jQuery( document ).ready(
		function ($) {
	
			// Trigger the Carousel lightbox on floorplan click
			function initializeFloorPlanGallery() {

				const $floorPlanButtons = jQuery( '.epl-button--floor-plan--carousel-lightbox' );

				if ($floorPlanButtons.length > 0) {

					const galleryElement = document.querySelectorAll( '.pswp' )[0];
					let activeGallery    = null;

					function eplfloorplan_open(imageUrl, index = 0) {

						// Guard against stacking a second instance on the same element.
						if (activeGallery) {
							return;
						}

						let img    = new Image();
						let opened = false;

						function openGallery() {
							if (opened) { // Ensure we only ever open once per click.
								return;
							}
							opened = true;

							let items   = [{ 'src': imageUrl, 'w': img.width, 'h': img.height }];
							let options = { index: index };

							activeGallery = new PhotoSwipe( galleryElement, PhotoSwipeUI_Default, items, options );
							activeGallery.listen(
								'destroy',
								function() {
									activeGallery = null;
								}
							);
							activeGallery.init();
						}

						img.onload = openGallery;
						img.src    = imageUrl;

						if (img.complete) {
							openGallery();
						}
					}

					$floorPlanButtons.on(
						'click',
						function(e) {
							e.preventDefault();
							// Use the href of the button that was actually clicked.
							eplfloorplan_open( jQuery( this ).attr( 'href' ) );
						}
					);
				}
			}
			
			initializeFloorPlanGallery();
	
		}
	);

	</script>
	
	<?php

	$keys = apply_filters( 'epl_floorplan_keys', array( 'property_floorplan', 'property_floorplan_2' ) );

	foreach ( $keys as $key ) {

		$link       = get_post_meta( get_the_ID(), $key, true );
		$count      = 'property_floorplan' === $key ? '' : substr( $key, - 1 );
		$default    = epl_get_option( 'epl_pro_button_floorplan_label', __( 'Floor Plan ', 'epl-pro' ) ) . $count;
		$meta_label = get_post_meta( get_the_ID(), $key . '_label', true );
		$meta_label = empty( $meta_label ) ? $default : $meta_label;

		if ( is_array( $link ) ) { // Fallback if metadata is saved as an array.

			if ( ! empty( $link['image_url_or_path'] ) ) {
				$link = $link['image_url_or_path'];
			} else {
				$link = '';
			}
		}

		if ( ! empty( $link ) && apply_filters( 'epl_show_' . $key, true ) ) {
			?>
			<a class="epl-button epl-floor-plan-<?php echo absint( $count ); ?> epl-button--floor-plan epl-button--floor-plan--carousel-lightbox" href="<?php echo esc_url( $link ); ?>">
				<?php
				$filter_key = str_replace( 'property_', '', $key );
				if ( has_filter( 'epl_button_label_' . $filter_key ) ) {
					$label = apply_filters( 'epl_button_label_' . $filter_key, $meta_label );
				} else {
					$label = apply_filters( 'epl_button_label_floorplan', $meta_label );
				}
				?>
				<span class="epl-label"><?php echo esc_html( $label ); ?></span>
			</a>
			<?php
		}
	}
}

add_action( 'epl_buttons_single_property', 'epl_sliders_button_floorplan' );

/**
 * Remove the default EPL floor plan button.
 *
 * The default is registered with add_action( ..., 'epl_button_floor_plan' ) i.e. at
 * priority 10, so the removal must use the same priority to match. Run it on `init`
 * so it fires after EPL has registered the action, regardless of plugin load order.
 */
function my_epl_remove_default_floorplan_button() {
	remove_action( 'epl_buttons_single_property', 'epl_button_floor_plan', 10 );
}
add_action( 'init', 'my_epl_remove_default_floorplan_button' );
