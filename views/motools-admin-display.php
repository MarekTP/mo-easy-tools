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
        wp_enqueue_script( 'motools-admin-js-commsets', MOTOOLS_URL . 'js/motools-admin-js-commsets.js', [], MOTOOLS_VERSION, true );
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
        wp_enqueue_script( 'motools-admin-js-smtp', MOTOOLS_URL . 'js/motools-admim-js-smtp.js', [], MOTOOLS_VERSION, true );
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
        echo '<form id="motols_hide_info" method="post">';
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
        echo '</div>';

        echo '<h3>RSS</h3>';
        echo '<div id="hiderssgroup" class="admingroup">';
        $this->checkbox( 'hideinfo[hiderss]',      'hide-rss',      __( 'Hide post RSS', 'motools' ),  $h['hiderss'] ?? false );
        $this->checkbox( 'hideinfo[hiderssextra]', 'hide-rssextra', __( 'Hide extra RSS', 'motools' ), $h['hiderssextra'] ?? false );
        echo '</div>';
    }

    private function graphsettings(): void {
        wp_enqueue_script( 'motools-admin-js-graph', MOTOOLS_URL . 'js/motools-admin-js-graphsettings.js', [], MOTOOLS_VERSION, true );
        $img = $this->settings['images'] ?? [];
        echo '<form id="graphsettings" method="post">';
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
        echo '<form id="mottols_measures" method="post">';
        wp_nonce_field( 'motools_save_measures' );
        echo '<input type="hidden" name="submited" value="1">';
        echo '<h2>' . esc_html__( 'Measurement codes', 'motools' ) . '</h2>';
        echo '<p><input type="text" id="measures-ga" name="measures[ga]" placeholder="G-XXXXXXXXXX" value="' . esc_attr( $m['ga'] ?? '' ) . '">&nbsp;<label for="measures-ga">' . esc_html__( 'Google Analytics (GA4) code', 'motools' ) . '</label></p>';
        echo '<p><input type="text" id="measures-gtm" name="measures[gtm]" placeholder="GTM-XXXXXXX" value="' . esc_attr( $m['gtm'] ?? '' ) . '">&nbsp;<label for="measures-gtm">' . esc_html__( 'Google Tag Manager code', 'motools' ) . '</label></p>';
        echo '<p><input type="text" id="measures-metapixel" name="measures[metapixel]" placeholder="123456789012345" value="' . esc_attr( $m['metapixel'] ?? '' ) . '">&nbsp;<label for="measures-metapixel">' . esc_html__( 'Meta Pixel (Facebook/Instagram/Threads) code', 'motools' ) . '</label></p>';
    }

    private function pluginfo(): void {
        echo '<h2>' . esc_html__( 'Plugin info', 'motools' ) . '</h2>';
        echo '<p>' . esc_html__( 'Plugin for hiding unnecessary WordPress information (versions, generator, RSS, RPC), adding tracking codes (Meta Pixel, Google Analytics, GTM), SVG upload support with sanitization, and Lanczos image resize quality.', 'motools' ) . '</p>';
        echo '<p>' . wp_kses(
            __( 'Made by <a href="mailto:marek@olsavsky.cz">Marek Olšavský</a> of <a href="https://www.olsavsky.cz" target="_blank">olsavsky.cz</a>.', 'motools' ),
            [ 'a' => [ 'href' => [], 'target' => [] ] ]
        ) . '</p>';
        echo '<p>' . esc_html__( 'Support development:', 'motools' ) . '</p>';
        echo '<ul>';
        echo '<li><a href="https://www.paypal.com/donate/?business=P5L8QKZQCLVVY&no_recurring=0&item_name=motools" target="_blank">PayPal</a></li>';
        echo '<li>' . esc_html__( 'Direct transfer (CZ only)', 'motools' ) . ': 670100-2201816101/6210</li>';
        echo '</ul>';
        echo '<p><strong>' . esc_html__( 'Version', 'motools' ) . ':</strong> ' . esc_html( MOTOOLS_VERSION ) . '</p>';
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
