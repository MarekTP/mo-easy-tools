<?php
/**
 * Frontend část pluginu — filtry, skripty, hooky.
 *
 * @package motools
 */


add_action( 'after_setup_theme', function () {
    if ( ! class_exists( 'WP_Image_Editor_Imagick', false ) ) {
        if ( ! file_exists( ABSPATH . WPINC . '/class-wp-image-editor-imagick.php' ) ) {
            return;
        }
        require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
        require_once ABSPATH . WPINC . '/class-wp-image-editor-imagick.php';
    }
    if ( ! class_exists( 'WP_Image_Editor_Imagick', false ) ) {
        return; // Imagick extension není dostupná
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


class cMOTools_user {

    private array $settings;

    public function __construct( array $settings ) {
        $this->settings = $settings;
    }

    public function run(): void {
        $this->hide_info();
        $this->hide_rss();
        $this->add_measures();
        $this->handle_images();
        $this->handle_smtp();

        // Speculative loading (prefetch/prerender) — volitelně vypnout
        if ( true === $this->settings['common']['enable_speculative'] ) {
            add_filter( 'wp_preload_resources', '__return_false' );
            // WordPress 6.8+: speculation rules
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
    }

    /**
     * Sanitizace SVG souboru po uploadu.
     * Odstraní nebezpečné tagy a atributy (XSS vektory).
     */
    public function sanitize_svg_on_upload( array $file ): array {
        if ( ( $file['type'] ?? '' ) !== 'image/svg+xml' ) {
            return $file;
        }

        $content = file_get_contents( $file['file'] );
        if ( false === $content ) {
            return $file;
        }

        $sanitized = $this->sanitize_svg( $content );
        if ( false === $sanitized ) {
            // Sanitizace selhala — odmítnout upload
            $file['error'] = __( 'SVG file contains unsafe content and was rejected.', 'motools' );
            return $file;
        }

        file_put_contents( $file['file'], $sanitized );
        return $file;
    }

    /**
     * SVG sanitizer.
     *
     * Zakázané elementy: script, foreignObject
     * Zakázané atributy: on* event handlery, href="javascript:...", xlink:href="javascript:..."
     * Zakázané protokoly v href/src/action: javascript:, data: (kromě image/*)
     */
    //private function sanitize_svg( string $svg ): string|false {
    private function sanitize_svg( string $svg ): string|bool {
        // Základní validace — musí začít XML nebo SVG deklarací
        $trimmed = ltrim( $svg );
        if ( ! str_starts_with( $trimmed, '<?xml' ) && ! str_starts_with( $trimmed, '<svg' ) ) {
            return false;
        }

        $dom = new DOMDocument();
        $dom->formatOutput = false;

        // Potlačit PHP warnings pro nevalidní XML
        $prev = libxml_use_internal_errors( true );
        $loaded = $dom->loadXML( $svg, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $prev );

        if ( ! $loaded ) {
            return false;
        }

        $xpath = new DOMXPath( $dom );

        // Zakázané elementy
        $banned_tags = [ 'script', 'foreignObject', 'iframe', 'object', 'embed', 'base' ];
        foreach ( $banned_tags as $tag ) {
            foreach ( $xpath->query( '//' . $tag ) ?: [] as $node ) {
                $node->parentNode?->removeChild( $node );
            }
            // Namespace varianty (svg:script apod.)
            foreach ( $xpath->query( '//*[local-name()="' . $tag . '"]' ) ?: [] as $node ) {
                $node->parentNode?->removeChild( $node );
            }
        }

        // Zakázané atributy — projít všechny elementy
        foreach ( $xpath->query( '//*' ) ?: [] as $element ) {
            if ( ! $element instanceof DOMElement ) {
                continue;
            }
            $attrs_to_remove = [];
            foreach ( $element->attributes as $attr ) {
                $name  = strtolower( $attr->name );
                $value = $attr->value;

                // on* event handlery (onclick, onload, onerror, …)
                if ( str_starts_with( $name, 'on' ) ) {
                    $attrs_to_remove[] = $attr->name;
                    continue;
                }

                // href / xlink:href / action / src — zakázat javascript: a data: (ne data:image/*)
                if ( in_array( $name, [ 'href', 'xlink:href', 'action', 'src', 'formaction' ], true ) ) {
                    $v = strtolower( trim( $value ) );
                    // Odstranit whitespace/zero-width chars před protokolem
                    $v_clean = preg_replace( '/[\x00-\x1F\x7F\xAD\s]/u', '', $v );
                    if (
                        str_starts_with( $v_clean, 'javascript:' ) ||
                        ( str_starts_with( $v_clean, 'data:' ) && ! str_starts_with( $v_clean, 'data:image/' ) )
                    ) {
                        $attrs_to_remove[] = $attr->name;
                    }
                }
            }
            foreach ( $attrs_to_remove as $attr_name ) {
                $element->removeAttribute( $attr_name );
            }
        }

        // Processing instructions (<?php ... ? > apod.) odstranit
        foreach ( $xpath->query( '//processing-instruction()' ) ?: [] as $pi ) {
            if ( strtolower( $pi->target ) !== 'xml' ) {
                $pi->parentNode?->removeChild( $pi );
            }
        }

        $result = $dom->saveXML();
        return ( false !== $result ) ? $result : false;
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
