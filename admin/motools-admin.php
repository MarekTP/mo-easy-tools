<?php
/**
 * Admin část pluginu.
 *
 * @package motools
 */

require_once MOTOOLS_PATH . 'views/motools-admin-display.php';

class cMOTAdmin {

    private string $plugin_name;
    private array  $settings;
    private array  $tabs;
    private string $currentForm;

    public function __construct( string $plugin_name, array $settings ) {
        $this->plugin_name = $plugin_name;
        $this->settings    = $settings;
        
        $this->tabs = [
			'commsets'      => [ 'title' => 'WP Common settings', 'minrole' => 'activate_plugins' ],
			'wpsmtp'        => [ 'title' => 'SMTP settings',       'minrole' => 'activate_plugins' ],
			'hideinfo'      => [ 'title' => 'Hide info',           'minrole' => 'edit_theme_options' ],
			'measures'      => [ 'title' => 'Measure codes',       'minrole' => 'publish_pages' ],
			'graphsettings' => [ 'title' => 'Graphics settings',   'minrole' => 'edit_theme_options' ],
			'pluginfo'      => [ 'title' => 'Plugin info',         'minrole' => 'read' ],
		];

        // SVG MIME typy v admin oblasti (upload)
        if ( $this->settings['images']['svgenabled'] ?? false ) {
            add_filter( 'upload_mimes', function ( array $mimes ): array {
                $mimes['svg']  = 'image/svg+xml';
                $mimes['svgz'] = 'image/svg+xml';
                return $mimes;
            } );
            add_filter( 'wp_check_filetype_and_ext', function ( array $data, string $file, string $filename ): array {
                if ( str_ends_with( strtolower( $filename ), '.svg' ) ) {
                    $data['ext']  = 'svg';
                    $data['type'] = 'image/svg+xml';
                }
                return $data;
            }, 10, 3 );
        }

        add_action( 'admin_menu', [ $this, 'motools_menu' ] );
        $this->settings_page();
    }

    public function motools_menu(): void {
        $icon_data_uri = 'dashicons-admin-generic'; // fallback

        $svg_path = MOTOOLS_PATH . 'assets/ico.svg';
        if ( file_exists( $svg_path ) ) {
            $svg_content = file_get_contents( $svg_path );
            if ( $svg_content ) {
                // Zajistit fill="currentColor" pro správné obarvení v menu
                if ( ! str_contains( $svg_content, 'fill="currentColor"' ) ) {
                    $svg_content = preg_replace( '/fill="[^"]*"/', 'fill="currentColor"', $svg_content );
                    if ( ! str_contains( $svg_content, 'fill="currentColor"' ) ) {
                        $svg_content = str_replace( '<path', '<path fill="currentColor"', $svg_content );
                    }
                }
                $icon_data_uri = 'data:image/svg+xml;base64,' . base64_encode( $svg_content );
            }
        }

        add_menu_page(
            __( 'MO Easy Tools', 'motools' ),
            __( 'MO Easy Tools', 'motools' ),
            'read',
            'motools',
            [ $this, 'options_page_view' ],
            $icon_data_uri,
            85
        );
    }

    private function settings_page(): void {
        $tab = sanitize_key( $_GET['tab'] ?? '' );
        $this->currentForm = array_key_exists( $tab, $this->tabs ) ? $tab : 'measures';
    }

    public function options_page_view(): void {
        $view = new cMOTools_Admin_View();
        $view->motools_enqueue_scripts();

        if ( ! empty( $_POST ) && check_admin_referer( 'motools_save_' . $this->currentForm ) ) {
            $this->saveOptions( $_POST );
        }

        $view->show_admin_tabs( $this->tabs, $this->currentForm );
        $view->show( $this->settings, $this->currentForm );
    }

    private function saveOptions( array $values ): void {
        switch ( $this->currentForm ) {

            case 'hideinfo':
                foreach ( array_keys( $this->settings['hideinfo'] ) as $key ) {
                    $this->settings['hideinfo'][ $key ] = ! empty( $values['hideinfo'][ $key ] );
                }
                break;

            case 'measures':
                foreach ( [ 'ga', 'gtm', 'metapixel' ] as $key ) {
                    $this->settings['measures'][ $key ] = sanitize_text_field( $values['measures'][ $key ] ?? '' );
                }
                break;

            case 'graphsettings':
                $this->settings['images']['svgenabled']     = ! empty( $values['images']['svgenabled'] );
                $this->settings['images']['svgsanitize']    = ! empty( $values['images']['svgsanitize'] );
                $this->settings['images']['lanczos']        = ! empty( $values['images']['lanczos'] );
                $this->settings['images']['deleteoriginal'] = ! empty( $values['images']['deleteoriginal'] );
                break;

            case 'commsets':
                $this->settings['common']['enable_speculative'] = ! empty( $values['common']['enable_speculative'] );
                break;

            case 'wpsmtp':
                $this->settings['smtp']['smtp_enabled']  = ! empty( $values['smtp']['smtp_enabled'] );
                $this->settings['smtp']['smtp_host']     = sanitize_text_field( $values['smtp']['smtp_host'] ?? '' );
                $this->settings['smtp']['smtp_port']     = absint( $values['smtp']['smtp_port'] ?? 587 );
                $this->settings['smtp']['smtp_auth']     = ! empty( $values['smtp']['smtp_auth'] );
                $this->settings['smtp']['smtp_secure']   = in_array( $values['smtp']['smtp_secure'] ?? '', [ 'tls', 'ssl', '' ], true )
                    ? $values['smtp']['smtp_secure']
                    : 'tls';
                $this->settings['smtp']['smtp_user']     = sanitize_email( $values['smtp']['smtp_user'] ?? '' );
                // Heslo ukládat jen pokud bylo zadáno (nepřepsat prázdným polem)
                if ( ! empty( $values['smtp']['smtp_password'] ) ) {
                    $this->settings['smtp']['smtp_password'] = $values['smtp']['smtp_password'];
                }
                break;
        }

        update_option( 'mot_settings', maybe_serialize( $this->settings ) );
    }
}
