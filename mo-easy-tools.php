<?php
/**
 * Plugin Name:       MO Easy Tools
 * Plugin URI:        https://www.olsavsky.cz
 * Description:       Common functions for WordPress: measurement codes, SVG support, image quality, hide unnecessary info, SMTP.
 * Version:           0.6.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Marek Olšavský
 * Author URI:        https://www.olsavsky.cz
 * Licence:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://github.com/olsavsky/mo-easy-tools
 * Text Domain:       motools
 * Domain Path:       /languages
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants — verze jako string (důležité pro WP a porovnávání)
define( 'MOTOOLS_VERSION',   '0.6.0', false );
define( 'MOTOOLS_DBVERSION', '0.1',   false );
define( 'MOTOOLS_BASENAME',  plugin_basename( __FILE__ ), false );
define( 'MOTOOLS_PATH',      plugin_dir_path( __FILE__ ), false );
define( 'MOTOOLS_URL',       plugin_dir_url( __FILE__ ),  false );
define( 'MOTOOLS_MINIMAL_PHP', '8.1', false );

require_once MOTOOLS_PATH . 'lib/molib.php';
require_once MOTOOLS_PATH . 'motools-user.php';

class cMOTools {

    /** Výchozí hodnoty nastavení. */
    private array $defaults = [
        'version'              => MOTOOLS_VERSION,
        'database'             => MOTOOLS_DBVERSION,
        'deactivation_delete'  => false,
        'measures'             => [
            'ga'         => '',
            'gtm'        => '',
            'metapixel'  => '',
        ],
        'hideinfo'             => [
            'hideall'             => false,
            'hideversions'        => false,
            'hidewlwmanifest'     => false,
            'hidersd'             => false,
            'hideoembed'          => false,
            'hiderestheader'      => false,
            'hideshortlinkheader' => false,
            'hiderpc'             => false,
            'hiderss'             => false,
            'hiderssextra'        => false,
        ],
        'images'               => [
            'svgenabled'     => false,
            'svgsanitize'    => false,  // sanitizace SVG při uploadu
            'lanczos'        => false,  // Lanczos resize + doostření pro PNG
            'deleteoriginal' => false,
        ],
        'smtp'                 => [
            'smtp_enabled'  => false,
            'smtp_host'     => '',
            'smtp_port'     => '587',
            'smtp_auth'     => true,
            'smtp_secure'   => 'tls',
            'smtp_user'     => '',
            'smtp_password' => '',
        ],
        'common'               => [
            'enable_speculative' => true,
        ],
    ];

    private ?array $settings   = null;
    private string $current_db = '';

    public function __construct() {

        // Kontrola minimální verze PHP
        if ( version_compare( PHP_VERSION, MOTOOLS_MINIMAL_PHP, '<' ) ) {
            add_action( 'admin_notices', function () {
                printf(
                    '<div class="notice notice-error"><p>%s</p></div>',
                    sprintf(
                        /* translators: 1: required PHP version, 2: current PHP version */
                        esc_html__( 'MO Easy Tools requires PHP %1$s or higher. This server runs PHP %2$s.', 'motools' ),
                        MOTOOLS_MINIMAL_PHP,
                        PHP_VERSION
                    )
                );
            } );
            return;
        }

        // Načtení překladů — musí být na 'init' nebo dříve
        //add_action( 'init', [ $this, 'load_textdomain' ] );
        add_action( 'plugins_loaded', [ $this, 'load_textdomain' ] );

        // Hooks pro aktivaci/deaktivaci
        register_activation_hook( __FILE__, [ $this, 'activate' ] );
        register_deactivation_hook( __FILE__, [ $this, 'deactivate' ] );

        // Načtení nastavení z DB
        // MultiSite: per-site nastavení, fallback na network option pokud plugin aktivován network-wide
		$stored = get_option( 'mot_settings', null );
		if ( null === $stored && is_multisite() ) {
			$stored = get_site_option( 'mot_settings', null );
		}
		if ( $stored !== null ) {
			$stored = maybe_unserialize( $stored );
		}

		if ( is_array( $stored ) ) {
			$this->current_db = $stored['database'] ?? '';
			$this->settings   = MOLib::array_merge_recursive_distinct( $this->defaults, $stored );
		} else {
			$this->settings = $this->defaults;
		}
		$this->settings['database'] = MOTOOLS_DBVERSION;
        /*
        $stored = get_option( 'mot_settings', null );
        if ( $stored !== null ) {
            $stored = maybe_unserialize( $stored );
        }

        if ( is_array( $stored ) ) {
            $this->current_db = $stored['database'] ?? '';
            $this->settings   = MOLib::array_merge_recursive_distinct( $this->defaults, $stored );
        } else {
            $this->settings = $this->defaults;
        }
        */
        
        // DB verzi neměníme ze stored — zachovat aktuální
        $this->settings['database'] = MOTOOLS_DBVERSION;
        
        // Vždy instancovat user část — potřebujeme hooky i v admin kontextu (upload)
		$user = new cMOTools_user( $this->settings );
		$user->init_hooks();

		if ( is_admin() ) {
			require_once MOTOOLS_PATH . 'admin/motools-admin.php';
			new cMOTAdmin( 'MO Easy Tools', $this->settings );
		} else {
			$user->run();
		}
		/*
        if ( is_admin() ) {
            require_once MOTOOLS_PATH . 'admin/motools-admin.php';
            new cMOTAdmin( 'MO Easy Tools', $this->settings );
        } else {
            $user = new cMOTools_user( $this->settings );
            $user->run();
        }
        */
    }

    /** Načtení .mo souboru s překlady. */
    public function load_textdomain(): void {
        load_plugin_textdomain( 'motools', false, dirname( MOTOOLS_BASENAME ) . '/languages' );
    }

    public function activate(): void {
        require_once MOTOOLS_PATH . 'includes/motools-activation.php';
        motools_activation::activate( $this->defaults );
    }

    public function deactivate(): void {
        require_once MOTOOLS_PATH . 'includes/motools-deactivation.php';
        motools_deactivation::deactivate();
    }
}

new cMOTools();
