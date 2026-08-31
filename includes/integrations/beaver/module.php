<?php
/**
 * Beaver Builder native module.
 *
 * Loaded only when Beaver Builder is active.
 *
 * @package IlderemiAdvancedSlider
 */

namespace Ilderemi\AdvancedSlider\Integrations;

use Ilderemi\AdvancedSlider\Post_Type;

defined( 'ABSPATH' ) || exit;

final class IAS_Beaver_Module extends \FLBuilderModule {
	public function __construct() {
		parent::__construct(
			array(
				'name'            => __( 'Advanced Slider', 'ilderemi-advanced-slider' ),
				'description'     => __( 'Render a reusable Ilderemi slider.', 'ilderemi-advanced-slider' ),
				'group'           => __( 'Ilderemi', 'ilderemi-advanced-slider' ),
				'category'        => __( 'Media', 'ilderemi-advanced-slider' ),
				'dir'             => __DIR__ . '/',
				'url'             => IAS_URL . 'includes/integrations/beaver/',
				'enabled'         => true,
				'partial_refresh' => true,
				'include_wrapper' => false,
			)
		);
	}
}

$options = array( 0 => __( 'Select a slider', 'ilderemi-advanced-slider' ) );
foreach ( get_posts( array( 'post_type' => Post_Type::POST_TYPE, 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
	$options[ $post->ID ] = $post->post_title ?: '#' . $post->ID;
}

\FLBuilder::register_module(
	IAS_Beaver_Module::class,
	array(
		'general' => array(
			'title'    => __( 'General', 'ilderemi-advanced-slider' ),
			'sections' => array(
				'main' => array(
					'title'  => __( 'Slider', 'ilderemi-advanced-slider' ),
					'fields' => array(
						'slider_id' => array(
							'type'    => 'select',
							'label'   => __( 'Slider', 'ilderemi-advanced-slider' ),
							'options' => $options,
						),
					),
				),
			),
		),
	)
);
