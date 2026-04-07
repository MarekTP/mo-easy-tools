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

if ( is_multisite() ) {
    $sites = get_sites( [ 'number' => 0, 'fields' => 'ids' ] );
    foreach ( $sites as $site_id ) {
        switch_to_blog( $site_id );
        delete_option( 'mot_settings' );
        restore_current_blog();
    }
    delete_site_option( 'mot_settings' );
} else {
    delete_option( 'mot_settings' );
}
