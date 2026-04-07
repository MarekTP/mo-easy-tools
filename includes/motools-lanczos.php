<?php
/**
 * Lanczos part
 *
 * @package motools
 */

add_action( 'after_setup_theme', function () {
    // Třídu definujeme jen pokud je Lanczos v nastavení zapnutý
    // Nastavení čteme přímo z DB — $this zde není dostupné
    $stored = maybe_unserialize( get_option( 'mot_settings', '' ) );
    if ( empty( $stored['images']['lanczos'] ) ) {
        return;
    }

    if ( ! extension_loaded( 'imagick' ) ) {
        return;
    }
    if ( ! class_exists( 'WP_Image_Editor_Imagick', false ) ) {
        if ( ! file_exists( ABSPATH . WPINC . '/class-wp-image-editor-imagick.php' ) ) {
            return;
        }
        require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
        require_once ABSPATH . WPINC . '/class-wp-image-editor-imagick.php';
    }
    if ( ! class_exists( 'WP_Image_Editor_Imagick', false ) ) {
        return;
    }
    if ( class_exists( 'WP_Image_Editor_Imagick_Lanczos', false ) ) {
        return;
    }
    class WP_Image_Editor_Imagick_Lanczos extends WP_Image_Editor_Imagick {
        protected function thumbnail_image( $dst_w, $dst_h, $filter_name = 'FILTER_LANCZOS', $strip_meta = true ) {
            $result = parent::thumbnail_image( $dst_w, $dst_h, 'FILTER_LANCZOS', $strip_meta );
            if ( ! is_wp_error( $result ) && $this->image instanceof Imagick ) {
                $this->image->unsharpMaskImage( 0, 0.5, 1.0, 0 );
            }
            return $result;
        }
    }
} );
