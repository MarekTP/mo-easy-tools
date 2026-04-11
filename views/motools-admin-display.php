<?php
/**
 * Admin view — HTML výstup stránek pluginu.
 *
 * @package motools
 */

class cMOTools_Admin_View {

    private array $settings = [];

    public function __construct() {
        // enqueue_scripts se volá explicitně z options_page_view (poor man's lazy load)
    }

    public function motools_enqueue_scripts(): void {
        wp_enqueue_style(
            'motools-admin-css',
            MOTOOLS_URL . 'css/motools-admin-style.css',
            [],
            MOTOOLS_VERSION
        );
    }

    public function show( array $settings, string $form = 'measures' ): void {
        $this->settings = $settings;
        if ( method_exists( $this, $form ) ) {
            $this->$form();
        }
        $this->admin_footer( $form );
    }

    public function show_admin_tabs( array $tabs = [], string $form = '' ): void {
        echo '<div id="icon-themes" class="icon32"><br></div>';
        echo '<h2 class="nav-tab-wrapper">';
        foreach ( $tabs as $tab => $attrs ) {
            if ( current_user_can( $attrs['minrole'] ) ) {
                $class = ( $tab === $form ) ? ' nav-tab-active' : '';
                printf(
                    '<a class="nav-tab%s" href="%s">%s</a>',
                    esc_attr( $class ),
                    esc_url( admin_url( 'admin.php?page=motools&tab=' . $tab ) ),
                    esc_html__( $attrs['title'], 'motools' )
                );
            }
        }
        echo '</h2>';
    }

    // -------------------------------------------------------------------------
    // Formuláře
    // -------------------------------------------------------------------------

    private function commsets(): void {
        echo '<form id="motools_commsets" method="post">';
        wp_nonce_field( 'motools_save_commsets' );
        echo '<input type="hidden" name="submited" value="1">';
        echo '<h2>' . esc_html__( 'Common WordPress settings', 'motools' ) . '</h2>';
        $this->checkbox(
            'common[enable_speculative]',
            'enable_speculative',
            __( 'Disable speculative loading (prefetch/prerender)', 'motools' ),
            $this->settings['common']['enable_speculative'] ?? false
        );
    }

    private function wpsmtp(): void {
        wp_enqueue_script( 'motools-admin-js-smtp', MOTOOLS_URL . 'js/motools-admin-js-smtp.js', [], MOTOOLS_VERSION, true );
        $s = $this->settings['smtp'] ?? [];
        echo '<form id="motools_smtp" method="post">';
        wp_nonce_field( 'motools_save_wpsmtp' );
        echo '<input type="hidden" name="submited" value="1">';
        echo '<h2>' . esc_html__( 'Email (SMTP) settings', 'motools' ) . '</h2>';

        $this->checkbox(
            'smtp[smtp_enabled]',
            'smtpenable',
            __( 'Enable SMTP', 'motools' ),
            $s['smtp_enabled'] ?? false
        );

        echo '<div id="smtpgroup" class="admingroup">';

        // Host
        echo '<p><label for="smtp_host">' . esc_html__( 'SMTP Host', 'motools' ) . '</label> ';
        echo '<input id="smtp_host" name="smtp[smtp_host]" type="text" value="' . esc_attr( $s['smtp_host'] ?? '' ) . '" placeholder="smtp.example.com"></p>';

        // Port
        echo '<p><label for="smtp_port">' . esc_html__( 'SMTP Port', 'motools' ) . '</label> ';
        echo '<input id="smtp_port" name="smtp[smtp_port]" type="number" min="1" max="65535" value="' . esc_attr( (string) ( $s['smtp_port'] ?? 587 ) ) . '"></p>';

        // Šifrování
        $secure = $s['smtp_secure'] ?? 'tls';
        echo '<p><label for="smtp_secure">' . esc_html__( 'Encryption', 'motools' ) . '</label> ';
        echo '<select id="smtp_secure" name="smtp[smtp_secure]">';
        foreach ( [ 'tls' => ['label' => 'STARTTLS (port 587)', 'port' => 587], 'ssl' => ['label' => 'SSL/TLS (port 465)', 'port' => 465], '' => ['label' => __( 'None', 'motools' ), 'port' => 25] ] as $val => $opt ) {
			printf( '<option value="%s" data-port="%d"%s>%s</option>', esc_attr( $val ), $opt['port'], selected( $secure, $val, false ), esc_html( $opt['label'] ) );
		}
        echo '</select></p>';

        // Auth
        $this->checkbox(
            'smtp[smtp_auth]',
            'smtp_auth',
            __( 'SMTP Authentication', 'motools' ),
            $s['smtp_auth'] ?? true
        );

        // Username
        echo '<p><label for="smtp_user">' . esc_html__( 'Username', 'motools' ) . '</label> ';
        echo '<input id="smtp_user" name="smtp[smtp_user]" type="text" autocomplete="username" value="' . esc_attr( $s['smtp_user'] ?? '' ) . '"></p>';

        // Password — nikdy nevypisovat do value
        echo '<p><label for="smtp_password">' . esc_html__( 'Password', 'motools' ) . '</label> ';
        echo '<input id="smtp_password" name="smtp[smtp_password]" type="password" autocomplete="current-password" placeholder="' . esc_attr__( 'Leave empty to keep current', 'motools' ) . '"></p>';

        echo '</div>'; // smtpgroup
        echo '<p class="description">' . esc_html__( 'Use a dedicated app password, not your main account password.', 'motools' ) . '</p>';
    }

    private function hideinfo(): void {
        wp_enqueue_script( 'motools-admin-js-hideinfo', MOTOOLS_URL . 'js/motools-admin-js-hideinfo.js', [], MOTOOLS_VERSION, true );
        $h = $this->settings['hideinfo'] ?? [];
        echo '<form id="motools_hideinfo" method="post">';
        wp_nonce_field( 'motools_save_hideinfo' );
        echo '<input type="hidden" name="submited" value="1">';
        echo '<h2>' . esc_html__( 'Hide unnecessary info', 'motools' ) . '</h2>';
        echo '<h3>' . esc_html__( 'Versions, RSD, RPC, &hellip;', 'motools' ) . '</h3>';

        $this->checkbox( 'hideinfo[hideall]', 'hideallinfo', __( 'Hide all unnecessary', 'motools' ), $h['hideall'] ?? false );

        echo '<div id="hideinfogroup" class="admingroup">';
        $this->checkbox( 'hideinfo[hideversions]',        'hide-versions',         __( 'Hide generator/plugin versions', 'motools' ), $h['hideversions'] ?? false );
        $this->checkbox( 'hideinfo[hidewlwmanifest]',     'hide-wlwmanifest',      __( 'Hide WLW manifest', 'motools' ),              $h['hidewlwmanifest'] ?? false );
        $this->checkbox( 'hideinfo[hidersd]',             'hide-wlwrsd',           __( 'Hide RSD', 'motools' ),                       $h['hidersd'] ?? false );
        $this->checkbox( 'hideinfo[hideoembed]',          'hide-oembed',           __( 'Hide oEmbed', 'motools' ),                    $h['hideoembed'] ?? false );
        $this->checkbox( 'hideinfo[hiderestheader]',      'hide-hiderestheader',   __( 'Hide REST header', 'motools' ),               $h['hiderestheader'] ?? false );
        $this->checkbox( 'hideinfo[hideshortlinkheader]', 'hide-shortlinkheader',  __( 'Hide Shortlink header', 'motools' ),          $h['hideshortlinkheader'] ?? false );
        $this->checkbox( 'hideinfo[hiderpc]',             'hide-rpc',              __( 'Disable XML-RPC (xmlrpc.php)', 'motools' ),   $h['hiderpc'] ?? false );
        echo '</div>';

        echo '<h3>RSS</h3>';
        echo '<div id="hiderssgroup" class="admingroup">';
        $this->checkbox( 'hideinfo[hiderss]',      'hide-rss',      __( 'Hide post RSS', 'motools' ),  $h['hiderss'] ?? false );
        $this->checkbox( 'hideinfo[hiderssextra]', 'hide-rssextra', __( 'Hide extra RSS', 'motools' ), $h['hiderssextra'] ?? false );
        echo '</div>';
    }

    private function graphsettings(): void {
        wp_enqueue_script( 'motools-admin-js-graph', MOTOOLS_URL . 'js/motools-admin-js-imagesettings.js', [], MOTOOLS_VERSION, true );
        $img = $this->settings['images'] ?? [];
        echo '<form id="motools_graphsettings" method="post">';
        wp_nonce_field( 'motools_save_graphsettings' );
        echo '<input type="hidden" name="submited" value="1">';
        echo '<h2>' . esc_html__( 'Images settings', 'motools' ) . '</h2>';

        echo '<h3>' . esc_html__( 'SVG support', 'motools' ) . '</h3>';
        $this->checkbox( 'images[svgenabled]',  'images-enable-svg',          __( 'Enable SVG uploads', 'motools' ),                              $img['svgenabled'] ?? false );
        echo '<div id="svgsettingsgroup" class="admingroup">';
        $this->checkbox( 'images[svgsanitize]', 'images-enable-svg-sanitize', __( 'Sanitize SVG on upload (removes scripts &amp; XSS vectors)', 'motools' ), $img['svgsanitize'] ?? false );
        echo '</div>';

        echo '<h3>' . esc_html__( 'PNG resize quality', 'motools' ) . '</h3>';
        $this->checkbox( 'images[lanczos]', 'images-lanczos', __( 'Use Lanczos filter + unsharp mask on resize (requires Imagick extension)', 'motools' ), $img['lanczos'] ?? false );

        echo '<h3>' . esc_html__( 'Other', 'motools' ) . '</h3>';
        $this->checkbox( 'images[deleteoriginal]', 'images-enable-delete-original', __( 'Delete original images after upload', 'motools' ), $img['deleteoriginal'] ?? false );
    }

    private function measures(): void {
        $m = $this->settings['measures'] ?? [];
        echo '<form id="motools_measures" method="post">';
        wp_nonce_field( 'motools_save_measures' );
        echo '<input type="hidden" name="submited" value="1">';
        echo '<h2>' . esc_html__( 'Measurement codes', 'motools' ) . '</h2>';
        echo '<p><input type="text" id="measures-ga" name="measures[ga]" placeholder="G-XXXXXXXXXX" value="' . esc_attr( $m['ga'] ?? '' ) . '">&nbsp;<label for="measures-ga">' . esc_html__( 'Google Analytics (GA4) code', 'motools' ) . '</label></p>';
        echo '<p><input type="text" id="measures-gtm" name="measures[gtm]" placeholder="GTM-XXXXXXX" value="' . esc_attr( $m['gtm'] ?? '' ) . '">&nbsp;<label for="measures-gtm">' . esc_html__( 'Google Tag Manager code', 'motools' ) . '</label></p>';
        echo '<p><input type="text" id="measures-metapixel" name="measures[metapixel]" placeholder="123456789012345" value="' . esc_attr( $m['metapixel'] ?? '' ) . '">&nbsp;<label for="measures-metapixel">' . esc_html__( 'Meta Pixel (Facebook/Instagram/Threads) code', 'motools' ) . '</label></p>';
    }

    private function pluginfo(): void {
        // --- Header ---
        echo '<h2>' . esc_html__( 'MO Easy Tools', 'motools' ) . '</h2>';
        echo '<p class="description">' . esc_html__( 'A lightweight utility plugin that replaces several single-purpose plugins with one clean solution.', 'motools' ) . '</p>';

        // --- Co plugin dělá ---
        echo '<h3>' . esc_html__( 'Features', 'motools' ) . '</h3>';
        echo '<table class="widefat striped" style="max-width:720px">';
        echo '<thead><tr><th>' . esc_html__( 'Module', 'motools' ) . '</th><th>' . esc_html__( 'Description', 'motools' ) . '</th></tr></thead>';
        echo '<tbody>';

        $features = [
            [ __( 'Measurement codes', 'motools' ),    __( 'Google Analytics (GA4), Google Tag Manager and Meta Pixel — paste the ID, the plugin handles the rest.', 'motools' ) ],
            [ __( 'Hide unnecessary info', 'motools' ), __( 'Remove generator tag, version strings, WLW manifest, RSD, oEmbed, REST and Shortlink headers, RSS feeds — individually or all at once.', 'motools' ) ],
            [ __( 'SVG support', 'motools' ),            __( 'Enable SVG/SVGZ uploads with optional sanitization that strips scripts and XSS vectors (powered by enshrined/svg-sanitize).', 'motools' ) ],
            [ __( 'Image quality', 'motools' ),          __( 'Lanczos resize filter with unsharp mask for sharper thumbnails (requires the Imagick PHP extension).', 'motools' ) ],
            [ __( 'SMTP', 'motools' ),                   __( 'Route WordPress emails through an external SMTP server — STARTTLS, SSL/TLS or plain, with authentication.', 'motools' ) ],
            [ __( 'Common settings', 'motools' ),        __( 'Disable WordPress speculative loading (prefetch/prerender).', 'motools' ) ],
        ];

        foreach ( $features as $f ) {
            printf(
                '<tr><td><strong>%s</strong></td><td>%s</td></tr>',
                esc_html( $f[0] ),
                esc_html( $f[1] )
            );
        }

        echo '</tbody></table>';

        // --- Plánovaný rozvoj ---
        echo '<h3>' . esc_html__( 'Roadmap', 'motools' ) . '</h3>';
        echo '<p>' . esc_html__( 'The plugin is actively developed. Planned features include:', 'motools' ) . '</p>';
        echo '<ul style="list-style:disc;padding-left:2em">';

        $roadmap = [
            __( 'Gmail SMTP preset — one-click configuration for Google Workspace / Gmail app passwords.', 'motools' ),
            __( 'SMTP test email — send a test message directly from the settings page.', 'motools' ),
            __( 'WebP/AVIF auto-conversion on upload.', 'motools' ),
            __( 'Security headers management (HSTS, CSP, X-Frame-Options).', 'motools' ),
        ];

        foreach ( $roadmap as $item ) {
            echo '<li>' . esc_html( $item ) . '</li>';
        }

        echo '</ul>';
        echo '<p class="description">' . esc_html__( 'Have an idea? Drop me a line — feedback shapes the roadmap.', 'motools' ) . '</p>';

        // --- Autor ---
        echo '<h3>' . esc_html__( 'Author', 'motools' ) . '</h3>';
        echo '<p>' . wp_kses(
            __( 'Developed by <strong>Marek Olšavský</strong> — IT partner for small businesses.', 'motools' ),
            [ 'strong' => [] ]
        ) . '</p>';
        echo '<p>';
        echo '<a href="https://www.olsavsky.cz" target="_blank">olsavsky.cz</a> · ';
        echo '<a href="mailto:marek@olsavsky.cz">marek@olsavsky.cz</a> · ';
        echo '<a href="https://github.com/MarekTP/mo-easy-tools" target="_blank">GitHub</a>';
        echo '</p>';

        // --- Podpora vývoje ---
        echo '<h3>☕ ' . esc_html__( 'Support development', 'motools' ) . '</h3>';
        echo '<p>' . esc_html__( 'MO Easy Tools is free and open-source. If the plugin saves you time or replaces a paid solution, consider a voluntary donation to support further development.', 'motools' ) . '</p>';

        echo '<div style="display:flex;gap:2em;flex-wrap:wrap;align-items:flex-start;margin:1em 0">';

        // PayPal
        echo '<div style="border:1px solid #ccc;border-radius:.5em;padding:1em 1.5em;min-width:200px">';
        echo '<strong>PayPal</strong><br>';
        echo '<a href="https://www.paypal.com/donate/?business=P5L8QKZQCLVVY&no_recurring=0&item_name=MO+Easy+Tools+development" target="_blank" class="button button-primary" style="margin-top:.5em">';
        echo esc_html__( 'Donate via PayPal', 'motools' );
        echo '</a>';
        echo '</div>';

        // Bankovní převod
        echo '<div style="border:1px solid #ccc;border-radius:.5em;padding:1em 1.5em;min-width:200px">';
        echo '<strong>' . esc_html__( 'Bank transfer (CZ)', 'motools' ) . '</strong><br>';
        echo '<code style="font-size:1.1em">670100-2201816101/6210</code><br>';
        echo '<span class="description">' . esc_html__( 'mBank, variable symbol: 8888', 'motools' ) . '</span>';
        echo '</div>';

        echo '</div>';

        // --- Verze ---
        echo '<hr style="margin:2em 0 1em">';
        echo '<p class="description">';
        echo '<strong>' . esc_html__( 'Version', 'motools' ) . ':</strong> ' . esc_html( MOTOOLS_VERSION );
        echo ' · <strong>PHP:</strong> ' . esc_html( PHP_VERSION );
        echo ' · <strong>WordPress:</strong> ' . esc_html( get_bloginfo( 'version' ) );
        echo '</p>';
    }

    // -------------------------------------------------------------------------
    // Footer — Submit button (pro všechny formuláře kromě pluginfo)
    // -------------------------------------------------------------------------

    private function admin_footer( string $form ): void {
        if ( 'pluginfo' !== $form ) {
            echo '<p><input type="submit" class="button button-primary" value="' . esc_attr__( 'Save settings', 'motools' ) . '"></p>';
            echo '</form>';
        }
    }

    // -------------------------------------------------------------------------
    // Helper — generování checkbox řádku
    // -------------------------------------------------------------------------

    private function checkbox( string $name, string $id, string $label, bool $checked ): void {
        printf(
            '<p><input type="checkbox" class="mo-ui-toggle" id="%s" name="%s" value="1"%s><label for="%s">%s</label></p>',
            esc_attr( $id ),
            esc_attr( $name ),
            checked( $checked, true, false ),
            esc_attr( $id ),
            esc_html( $label )
        );
    }
}
