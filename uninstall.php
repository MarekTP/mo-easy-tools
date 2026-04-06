<?php
/**
 * Spuštěno při odinstalaci pluginu.
 * Smaže všechna uložená data.
 *
 * @package motools
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'mot_settings' );
delete_site_option( 'mot_settings' );
