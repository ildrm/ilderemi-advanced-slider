<?php
/** @var object $settings Beaver Builder module settings. */
defined( 'ABSPATH' ) || exit;

$slider_id = absint( $settings->slider_id ?? 0 );
if ( $slider_id ) {
	echo \Ilderemi\AdvancedSlider\render_slider( $slider_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Central renderer escapes output.
}
