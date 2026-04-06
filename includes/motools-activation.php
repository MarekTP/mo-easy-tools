<?php
/**
 * Spuštěno při aktivaci pluginu.
 *
 * @package motools
 */

class motools_activation {

    public static function activate( array $defaults = [] ): void {
        // Kontrola minimální verze PHP
        if ( version_compare( PHP_VERSION, MOTOOLS_MINIMAL_PHP, '<' ) ) {
            wp_die(
                sprintf(
                    /* translators: 1: required PHP version, 2: current PHP version */
                    esc_html__( 'MO Easy Tools requires PHP %1$s or higher. This server runs PHP %2$s.', 'motools' ),
                    MOTOOLS_MINIMAL_PHP,
                    PHP_VERSION
                )
            );
        }

        self::add_options( $defaults );
    }

    public static function add_options( array $defaults = [] ): void {
        // Uložit výchozí nastavení pouze pokud ještě neexistují
        if ( false === get_option( 'mot_settings' ) ) {
            update_option( 'mot_settings', maybe_serialize( $defaults ), true );
        }
    }
}
