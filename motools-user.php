<?php
/**
 * Frontend část pluginu — filtry, skripty, hooky.
 *
 * @package motools
 */

class cMOTools_user {

    private array $settings;

    public function __construct( array $settings ) {
        $this->settings = $settings;
    }

    /** Hooky potřebné i v admin kontextu (upload). */
	public function init_hooks(): void {
		$this->handle_images();
		$this->handle_smtp();
	}

	/** Hooky pouze pro frontend. */
	public function run(): void {
		$this->hide_info();
		$this->hide_rss();
		$this->add_measures();

		if ( true === ( $this->settings['common']['enable_speculative'] ?? false ) ) {
			add_filter( 'wp_preload_resources', '__return_false' );
			add_filter( 'wp_speculation_rules_configuration', '__return_false' );
		}
	}


    // -------------------------------------------------------------------------
    // Hide info
    // -------------------------------------------------------------------------

    private function hide_info(): void {
        $h = $this->settings['hideinfo'];

        if ( $this->hi( $h, 'hideall' ) || $this->hi( $h, 'hideversions' ) ) {
            remove_action( 'wp_head', 'wp_generator' );
            add_filter( 'style_loader_src',  [ $this, 'remove_enq_version' ], 9999 );
            add_filter( 'script_loader_src', [ $this, 'remove_enq_version' ], 9999 );
        }
        if ( $this->hi( $h, 'hideall' ) || $this->hi( $h, 'hidewlwmanifest' ) ) {
            remove_action( 'wp_head', 'wlwmanifest_link' );
        }
        if ( $this->hi( $h, 'hideall' ) || $this->hi( $h, 'hidersd' ) ) {
            remove_action( 'wp_head', 'rsd_link' );
        }
        if ( $this->hi( $h, 'hideall' ) || $this->hi( $h, 'hideoembed' ) ) {
            remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
        }
        if ( $this->hi( $h, 'hideall' ) || $this->hi( $h, 'hiderestheader' ) ) {
            remove_action( 'template_redirect', 'rest_output_link_header', 11, 0 );
        }
        if ( $this->hi( $h, 'hideall' ) || $this->hi( $h, 'hideshortlinkheader' ) ) {
            remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
        }
        if ( $this->hi( $h, 'hideall' ) || $this->hi( $h, 'hiderpc' ) ) {
            add_filter( 'xmlrpc_enabled', '__return_false' );
            add_filter( 'wp_headers', function ( array $headers ): array {
                unset( $headers['X-Pingback'] );
                return $headers;
            } );
        }
    }

    /** Bezpečné čtení bool hodnoty z pole hideinfo. */
    private function hi( array $h, string $key ): bool {
        return isset( $h[ $key ] ) && true === $h[ $key ];
    }

    public function remove_enq_version( string $str ): string {
        if ( str_contains( $str, 'ver=' ) ) {
            $str = remove_query_arg( 'ver', $str );
        }
        return $str;
    }

    // -------------------------------------------------------------------------
    // RSS
    // -------------------------------------------------------------------------

    private function hide_rss(): void {
        if ( true === ( $this->settings['hideinfo']['hiderss'] ?? false ) ) {
            remove_action( 'wp_head', 'feed_links', 2 );
        }
        if ( true === ( $this->settings['hideinfo']['hiderssextra'] ?? false ) ) {
            remove_action( 'wp_head', 'feed_links_extra', 3 );
        }
    }

    // -------------------------------------------------------------------------
    // Měřicí kódy
    // -------------------------------------------------------------------------

    private function add_measures(): void {
        $ga    = trim( $this->settings['measures']['ga'] ?? '' );
        $gtm   = trim( $this->settings['measures']['gtm'] ?? '' );
        $pixel = trim( $this->settings['measures']['metapixel'] ?? '' );

        if ( '' !== $ga ) {
            add_action( 'wp_head', function () use ( $ga ) {
                echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr( $ga ) . '"></script>' . "\n";
                echo '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag(\'js\',new Date());gtag(\'config\',\'' . esc_js( $ga ) . '\');</script>' . "\n";
            } );
        }

        if ( '' !== $gtm ) {
            add_action( 'wp_head', function () use ( $gtm ) {
                echo '<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({\'gtm.start\':new Date().getTime(),event:\'gtm.js\'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!=\'dataLayer\'?\'&l=\'+l:\'\';j.async=true;j.src=\'https://www.googletagmanager.com/gtm.js?id=\'+i+dl;f.parentNode.insertBefore(j,f);})(window,document,\'script\',\'dataLayer\',\'' . esc_js( $gtm ) . '\');</script>' . "\n";
            } );
            add_action( 'wp_body_open', function () use ( $gtm ) {
                echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $gtm ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
            } );
        }

        if ( '' !== $pixel ) {
            add_action( 'wp_head', function () use ( $pixel ) {
                echo '<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version=\'2.0\';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,\'script\',\'https://connect.facebook.net/en_US/fbevents.js\');fbq(\'init\',\'' . esc_js( $pixel ) . '\');fbq(\'track\',\'PageView\');</script>' . "\n";
                echo '<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=' . esc_attr( $pixel ) . '&ev=PageView&noscript=1"/></noscript>' . "\n";
            } );
        }
    }

    // -------------------------------------------------------------------------
    // Obrázky — SVG + Lanczos
    // -------------------------------------------------------------------------

    private function handle_images(): void {
        $img = $this->settings['images'] ?? [];

        // SVG upload podpora
        if ( true === ( $img['svgenabled'] ?? false ) ) {
            add_filter( 'upload_mimes', function ( array $mimes ): array {
                $mimes['svg']  = 'image/svg+xml';
                $mimes['svgz'] = 'image/svg+xml';
                return $mimes;
            } );

            // Oprava: WP od 4.7.2 dělá vlastní MIME check přes finfo — musíme ho přepsat pro SVG
            add_filter( 'wp_check_filetype_and_ext', function ( array $data, string $file, string $filename ): array {
                if ( str_ends_with( strtolower( $filename ), '.svg' ) ) {
                    $data['ext']  = 'svg';
                    $data['type'] = 'image/svg+xml';
                }
                return $data;
            }, 10, 3 );

            // Sanitizace SVG při uploadu (pokud zapnuta)
            if ( true === ( $img['svgsanitize'] ?? false ) ) {
                add_filter( 'wp_handle_upload', [ $this, 'sanitize_svg_on_upload' ] );
            }
        }
        // Lanczos resize + doostření (PHP 8.1+, vyžaduje Imagick)
        if ( true === ( $img['lanczos'] ?? false ) ) {
            $this->register_lanczos_editor();
        }
        
        if ( true === ( $img['deleteoriginal'] ?? false ) ) {
            add_filter( 'wp_generate_attachment_metadata', function ( array $metadata, int $attachment_id ): array {
                $filepath = get_attached_file( $attachment_id );
                if ( $filepath && file_exists( $filepath ) ) {
                    wp_delete_file( $filepath );
                }
                return $metadata;
            }, 10, 2 );
        }
    }

    /**
	 * Sanitizace SVG souboru po uploadu.
	 * Používá enshrined/svg-sanitize — battle-tested knihovnu (Safe SVG, Drupal, TYPO3).
	 */
	public function sanitize_svg_on_upload( array $file ): array {
		if ( ( $file['type'] ?? '' ) !== 'image/svg+xml' ) {
			return $file;
		}

		$content = file_get_contents( $file['file'] );
		if ( false === $content ) {
			return $file;
		}

		$sanitizer = new \enshrined\svgSanitize\Sanitizer();
		$sanitizer->removeRemoteReferences( true );
		$sanitizer->minify( false );

		$sanitized = $sanitizer->sanitize( $content );

		if ( false === $sanitized || '' === $sanitized ) {
			$file['error'] = __( 'SVG file contains unsafe content and was rejected.', 'motools' );
			return $file;
		}

		file_put_contents( $file['file'], $sanitized );
		return $file;
	}

    /**
     * Registrace vlastního image editoru s Lanczos filtrem.
     * PHP 8.1+ / Imagick extension required.
     */
    private function register_lanczos_editor(): void {
		if ( ! extension_loaded( 'imagick' ) ) {
			return;
		}
		if ( ! class_exists( 'WP_Image_Editor_Imagick', false ) ) {
			require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
			require_once ABSPATH . WPINC . '/class-wp-image-editor-imagick.php';
		}
		add_filter( 'wp_image_editors', function ( array $editors ): array {
			return [ 'WP_Image_Editor_Imagick_Lanczos', 'WP_Image_Editor_Imagick', 'WP_Image_Editor_GD' ];
		} );
	}

    // -------------------------------------------------------------------------
    // SMTP
    // -------------------------------------------------------------------------

    private function handle_smtp(): void {
        $smtp = $this->settings['smtp'] ?? [];
        if ( ! ( $smtp['smtp_enabled'] ?? false ) ) {
            return;
        }

        add_action( 'phpmailer_init', function ( \PHPMailer\PHPMailer\PHPMailer $phpmailer ) use ( $smtp ): void {
            $phpmailer->isSMTP();
            $phpmailer->Host       = $smtp['smtp_host'] ?? '';
            $phpmailer->Port       = (int) ( $smtp['smtp_port'] ?? 587 );
            $phpmailer->SMTPAuth   = (bool) ( $smtp['smtp_auth'] ?? true );
            $phpmailer->SMTPSecure = $smtp['smtp_secure'] ?? 'tls';
            $phpmailer->Username   = $smtp['smtp_user'] ?? '';
            $phpmailer->Password   = $smtp['smtp_password'] ?? '';
        } );
    }
}
