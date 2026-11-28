<?php
/**
 * Plugin Name: Celestial Night Sky
 * Plugin URI: https://celestialwebdevelopment.com/celestial-night-sky/
 * Description: Astronomy dashboard, Moon information, and administrator observing planners with an optional connection to the CWD astronomy service.
 * Version: 0.10.4
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Celestial Web Development
 * Author URI: https://celestialwebdevelopment.com/
 * License: GPL-2.0-or-later
 * Text Domain: celestial-night-sky
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/includes/class-dashboard-client.php';
require_once __DIR__ . '/includes/class-service-access.php';
require_once __DIR__ . '/includes/class-onboarding.php';
require_once __DIR__ . '/includes/class-local-ephemeris.php';
require_once __DIR__ . '/includes/class-planner.php';
require_once __DIR__ . '/includes/class-club-view.php';

final class Celestial_Night_Sky {
    const OPTION = 'celestial_night_sky_settings';
    const VERSION = '0.10.4';

    public static function init() {
        
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
        add_filter( 'plugin_action_links', array( __CLASS__, 'settings_link' ), 10, 2 );
        add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
        add_action( 'admin_post_cnst_check_connection', array( __CLASS__, 'check_connection' ) );
        add_shortcode( 'celestial_night_sky', array( __CLASS__, 'tonights_sky_shortcode' ) );
        Celestial_Night_Sky_Planner::init();
        add_action( 'widgets_init', array( __CLASS__, 'register_widgets' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
    }


    public static function defaults() {
        return array(
            'location_name'    => 'Observing location',
            'latitude'         => '',
            'longitude'        => '',
            'timezone'         => 'UTC',
            'bortle'           => '4',
            'equipment'        => 'eyes,binoculars,small_telescope',
            'agenda_endpoint'  => 'https://astroapi.cwdserver.com/api/v2/dashboard',
            'agenda_url'       => '',
            'api_key'          => '',
            'service_enabled' => false,
            'cache_minutes'    => '30',
            'moon_details_url' => home_url( '/lunar-phase/' ),
        );
    }

    public static function settings() {
        return wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
    }

    public static function provide_module_data( $data, $module ) {
        if ( 'moon' === $module ) {
            return self::moon_data();
        }
        if ( 'best_viewing' === $module ) {
            return self::best_viewing_data();
        }
        if ( 'conditions' === $module ) {
            return self::conditions_data();
        }
        return $data;
    }

    private static function normalize_degrees( $value ) {
        $value = fmod( $value, 360.0 );
        return $value < 0 ? $value + 360.0 : $value;
    }

    public static function moon_data( $timestamp = null, $snapshot = null ) {
        $settings = self::settings();
        $json = null === $timestamp ? ( null !== $snapshot ? $snapshot : Celestial_Night_Sky_Client::snapshot( $settings ) ) : array();
        $module = $json['modules']['moon'] ?? array();
        $data = $module['data'] ?? array();
        if ( in_array( $module['status'] ?? '', array( 'live', 'stale' ), true ) && ! empty( $data['phase'] ) && isset( $data['illumination'] ) && is_numeric( $data['illumination'] ) ) {
            try { $tz = new DateTimeZone( $settings['timezone'] ); } catch ( Exception $e ) { $tz = new DateTimeZone( 'UTC' ); }
            $next = ! empty( $data['next_phase_at'] ) ? strtotime( $data['next_phase_at'] ) : false;
            return array(
                'available' => true, 'status' => $module['status'],
                'phase' => sanitize_text_field( $data['phase'] ),
                'illumination' => max( 0, min( 100, (float) $data['illumination'] ) ),
                'age_days' => isset( $data['age_days'] ) && is_numeric( $data['age_days'] ) ? (float) $data['age_days'] : null,
                'next_phase' => sanitize_text_field( $data['next_phase'] ?? '' ),
                'next_phase_date' => $next ? wp_date( get_option( 'date_format' ), $next, $tz ) : '',
                'moonrise' => sanitize_text_field( $data['moonrise'] ?? '' ),
                'moonset' => sanitize_text_field( $data['moonset'] ?? '' ),
                'url' => esc_url_raw( $settings['moon_details_url'] ),
            );
        }

        $instant = null === $timestamp ? time() : (int) $timestamp;
        $instant = (int) floor( $instant / 900 ) * 900;
        $phase = Celestial_Night_Sky_Local_Ephemeris::phase( $instant );
        return array( 'available' => true, 'status' => 'local', 'phase' => $phase['name'],
            'illumination' => $phase['illumination'], 'age_days' => null,
            'next_phase' => '', 'next_phase_date' => '', 'moonrise' => '', 'moonset' => '', 'url' => '' );
    }

    public static function best_viewing_data( $max_results = 3, $snapshot = null ) {
        $settings = self::settings();
        $json = null !== $snapshot ? $snapshot : Celestial_Night_Sky_Client::snapshot( $settings, $max_results );
        $module = self::extract_best_viewing_module( $json );
        $status = $module['status'] ?? 'unavailable';
        $targets = in_array( $status, array( 'live', 'stale' ), true ) ? self::extract_targets( $module ) : array();
        if ( empty( $targets ) ) {
            $message = sanitize_text_field( $module['message'] ?? __( 'No featured targets are available for this observing window.', 'celestial-night-sky' ) );
            return array( 'available' => false, 'message' => $message, 'url' => esc_url_raw( $settings['agenda_url'] ) );
        }

        $module_data = isset( $module['data'] ) && is_array( $module['data'] ) ? $module['data'] : array();
        $location = $module_data['location'] ?? $json['location']['name'] ?? $json['location'] ?? $json['location_name'] ?? $settings['location_name'];
        $data = array(
            'available' => true,
            'location'  => sanitize_text_field( is_scalar( $location ) ? $location : $settings['location_name'] ),
            'status' => $status,
            'targets'   => array_slice( $targets, 0, max( 1, min( 10, (int) $max_results ) ) ),
            'url'       => esc_url_raw( $settings['agenda_url'] ),
        );
        return $data;
    }

    private static function extract_best_viewing_module( $json ) {
        if ( isset( $json['modules']['best_viewing'] ) && is_array( $json['modules']['best_viewing'] ) ) {
            return $json['modules']['best_viewing'];
        }
        if ( isset( $json['best_viewing'] ) && is_array( $json['best_viewing'] ) ) {
            return $json['best_viewing'];
        }
        return is_array( $json ) ? $json : array();
    }

    private static function extract_targets( $json ) {
        $source = array();
        $containers = array( $json );
        if ( isset( $json['data'] ) && is_array( $json['data'] ) ) {
            $containers[] = $json['data'];
        }
        foreach ( $containers as $container ) {
            foreach ( array( 'targets', 'highlights', 'objects', 'recommendations', 'results' ) as $key ) {
                if ( ! empty( $container[ $key ] ) && is_array( $container[ $key ] ) ) {
                    $source = $container[ $key ];
                    break 2;
                }
            }
        }
        $targets = array();
        foreach ( $source as $item ) {
            if ( ! is_array( $item ) ) continue;
            $name = $item['name'] ?? $item['object_name'] ?? $item['title'] ?? '';
            if ( '' === $name ) continue;
            $targets[] = array(
                'name'         => sanitize_text_field( $name ),
                'common_name'  => sanitize_text_field( $item['common_name'] ?? '' ),
                'display_name' => sanitize_text_field( $item['display_name'] ?? ( ! empty( $item['common_name'] ) ? $item['common_name'] . ' (' . $name . ')' : $name ) ),
                'type'         => sanitize_text_field( $item['type'] ?? $item['object_type'] ?? '' ),
                'best_time' => sanitize_text_field( $item['best_time'] ?? $item['time'] ?? $item['peak_time'] ?? '' ),
                'direction' => sanitize_text_field( $item['direction'] ?? $item['azimuth_direction'] ?? '' ),
                'equipment'              => sanitize_text_field( is_array( $item['equipment'] ?? null ) ? implode( ', ', $item['equipment'] ) : ( $item['equipment'] ?? $item['recommended_equipment'] ?? '' ) ),
                'recommendation_role'     => sanitize_text_field( $item['recommendation_role'] ?? '' ),
                'recommendation_reason'   => sanitize_text_field( $item['recommendation_reason'] ?? '' ),
                'description' => sanitize_text_field( $item['description'] ?? '' ),
                'observing_tip' => sanitize_text_field( $item['observing_tip'] ?? '' ),
                'difficulty'               => sanitize_text_field( $item['difficulty'] ?? '' ),
            );
        }
        return $targets;
    }

    /**
     * Retrieve the viewing-conditions module using the same Platform API.
     *
     * A future dedicated conditions plugin may override this data by filtering
     * citizen_astronomer_dashboard_module_data at a later priority.
     */
    public static function conditions_data( $snapshot = null ) {
        $settings = self::settings();
        $json = null !== $snapshot ? $snapshot : Celestial_Night_Sky_Client::snapshot( $settings );
        $module = isset( $json['modules']['conditions'] ) && is_array( $json['modules']['conditions'] ) ? $json['modules']['conditions'] : array();
        $module_data = isset( $module['data'] ) && is_array( $module['data'] ) ? $module['data'] : array();
        if ( 'live' !== ( $module['status'] ?? '' ) ) {
            return array( 'available' => false, 'status' => sanitize_key( $module['status'] ?? 'coming_soon' ) );
        }

        $actions = isset( $module['actions'] ) && is_array( $module['actions'] ) ? $module['actions'] : array();
        $first_action = ! empty( $actions[0] ) && is_array( $actions[0] ) ? $actions[0] : array();
        $data = array(
            'available'     => true,
            'status'        => 'live',
            'summary'       => sanitize_text_field( $module['summary'] ?? $module_data['recommendation'] ?? '' ),
            'rating'        => sanitize_text_field( $module_data['rating'] ?? $module_data['score_label'] ?? '' ),
            'score'         => isset( $module_data['score'] ) ? (float) $module_data['score'] : null,
            'cloud_cover'   => isset( $module_data['cloud_cover'] ) ? (float) $module_data['cloud_cover'] : null,
            'seeing'        => sanitize_text_field( $module_data['seeing'] ?? '' ),
            'transparency'  => sanitize_text_field( $module_data['transparency'] ?? '' ),
            'wind'          => sanitize_text_field( $module_data['wind'] ?? '' ),
            'humidity'      => isset( $module_data['humidity'] ) ? (float) $module_data['humidity'] : null,
            'url'           => esc_url_raw( $first_action['url'] ?? '' ),
        );
        return $data;
    }

    public static function admin_menu() {
        add_options_page(
            __( 'Celestial Night Sky', 'celestial-night-sky' ),
            __( 'Celestial Night Sky', 'celestial-night-sky' ),
            'manage_options',
            'celestial-night-sky-standalone',
            array( __CLASS__, 'settings_page' )
        );
    }

    public static function register_settings() {
        register_setting( 'celestial_night_sky_settings_group', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ) ) );
    }

    public static function sanitize_settings( $input ) {
        $defaults = self::defaults();
        $out = array();
        $out['service_enabled'] = ! empty( $input['service_enabled'] );
        $out['location_name']    = sanitize_text_field( $input['location_name'] ?? $defaults['location_name'] );
        foreach ( array( 'latitude' => 90, 'longitude' => 180 ) as $coordinate => $bound ) {
            $value = $input[$coordinate] ?? '';
            $number = is_scalar( $value ) ? filter_var( $value, FILTER_VALIDATE_FLOAT ) : false;
            if ( false === $number || ! is_finite( $number ) || abs( $number ) > $bound ) {
                add_settings_error( self::OPTION, 'invalid_' . $coordinate, ucfirst( $coordinate ) . ' must be a valid decimal coordinate.' );
                $out[$coordinate] = self::settings()[$coordinate];
            } else { $out[$coordinate] = (string) $number; }
        }
        $out['timezone']         = in_array( $input['timezone'] ?? '', timezone_identifiers_list(), true ) ? $input['timezone'] : $defaults['timezone'];
        $out['bortle']           = (string) max( 1, min( 9, (int) ( $input['bortle'] ?? 4 ) ) );
        $allowed_equipment = array( 'eyes', 'binoculars', 'small_telescope', 'large_telescope' );
        $equipment = $input['equipment'] ?? '';
        $equipment = is_array( $equipment ) ? $equipment : ( is_string( $equipment ) ? explode( ',', $equipment ) : array() );
        $out['equipment'] = implode( ',', array_values( array_intersect( $allowed_equipment, array_filter( $equipment, 'is_string' ) ) ) );
        if ( '' === $out['equipment'] ) {
            add_settings_error( self::OPTION, 'equipment_required', 'Select at least one equipment option. Your previous equipment selection was kept.' );
            $out['equipment'] = self::settings()['equipment'];
        }
        $endpoint = esc_url_raw( $input['agenda_endpoint'] ?? $defaults['agenda_endpoint'] );
        if ( ! preg_match( '~^https://[^?#]+/api/v2/dashboard/?$~i', $endpoint ) ) {
            add_settings_error( self::OPTION, 'invalid_endpoint', 'Use an HTTPS v2 dashboard endpoint.' );
            $endpoint = self::settings()['agenda_endpoint'];
        }
        $out['agenda_endpoint'] = $endpoint;
        $out['agenda_url']       = esc_url_raw( $input['agenda_url'] ?? $defaults['agenda_url'] );
        $out['api_key'] = ! empty( $input['remove_api_key'] ) ? '' : ( ! empty( $input['api_key'] ) ? sanitize_text_field( $input['api_key'] ) : self::settings()['api_key'] );
        $out['cache_minutes']    = (string) max( 5, min( 1440, (int) ( $input['cache_minutes'] ?? 30 ) ) );
        $out['moon_details_url'] = esc_url_raw( $input['moon_details_url'] ?? $defaults['moon_details_url'] );
        return $out;
    }

    public static function check_connection() {
        if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'You cannot manage these settings.' ); }
        check_admin_referer( 'cnst_check_connection' );
        Celestial_Night_Sky_Service::capabilities( self::settings(), true );
        wp_safe_redirect( admin_url( 'options-general.php?page=celestial-night-sky-standalone' ) );
        exit;
    }

    public static function admin_assets( $hook ) {
        if ( 'settings_page_celestial-night-sky-standalone' !== $hook ) { return; }
        wp_enqueue_script( 'celestial-night-sky-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.js', array(), self::VERSION, true );
        wp_enqueue_style( 'celestial-night-sky-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), self::VERSION );
    }

    public static function settings_link( $links, $file ) {
        if ( plugin_basename( __FILE__ ) === $file && current_user_can( 'manage_options' ) ) {
            array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=celestial-night-sky-standalone' ) ) . '">' . esc_html__( 'Settings', 'celestial-night-sky' ) . '</a>' );
        }
        return $links;
    }

    public static function connection_status() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        Celestial_Night_Sky_Onboarding::status( self::settings() );
    }

    public static function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $s = self::settings();
        ?>
        <div class="wrap cns-setup">
            <header class="cns-setup-heading"><span class="cns-eyebrow">CELESTIAL WEB DEVELOPMENT</span><h1><?php esc_html_e( 'Set up your Night Sky connection', 'celestial-night-sky' ); ?></h1><p><?php esc_html_e( 'Connect your website, choose its observing location, and publish your sky display.', 'celestial-night-sky' ); ?></p></header>
            <?php settings_errors( self::OPTION ); ?>
            <?php Celestial_Night_Sky_Onboarding::steps(); ?>
            <form method="post" action="options.php">
                <?php settings_fields( 'celestial_night_sky_settings_group' ); ?>
                <section class="cns-settings-card"><h2><?php esc_html_e( '1. Connect your service', 'celestial-night-sky' ); ?></h2>
                    <p><?php esc_html_e( 'Create or sign in to your CWD account, register this website, then paste its installation key below. A paid subscription changes this key’s permissions; you do not need to replace it after upgrading.', 'celestial-night-sky' ); ?></p>
                    <p><strong><?php esc_html_e( 'This website:', 'celestial-night-sky' ); ?></strong> <code><?php echo esc_html( home_url( '/' ) ); ?></code></p>
                    <table class="form-table" role="presentation">
                        <?php self::row( 'api_key', __( 'Installation API key', 'celestial-night-sky' ), '', 'password' ); ?>
                        <tr><th scope="row"><?php esc_html_e( 'Saved key', 'celestial-night-sky' ); ?></th><td><p><?php echo esc_html( empty( $s['api_key'] ) ? __( 'No key saved. Free public service is available without an account; a registered key is needed for paid planning.', 'celestial-night-sky' ) : __( 'A key is saved in your WordPress settings. Leave the field blank to keep it.', 'celestial-night-sky' ) ); ?></p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[remove_api_key]" value="1"> <?php esc_html_e( 'Remove the saved key from this website', 'celestial-night-sky' ); ?></label><p class="description"><?php esc_html_e( 'Removing a local key does not cancel a subscription. Manage subscriptions in your CWD account.', 'celestial-night-sky' ); ?></p></td></tr>
                    </table>
                    <label class="cns-consent"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[service_enabled]" value="1" <?php checked( ! empty( $s['service_enabled'] ) ); ?>> <?php esc_html_e( 'Connect this website to CWD’s astronomy service', 'celestial-night-sky' ); ?></label>
                    <p class="description"><?php esc_html_e( 'When enabled, the plugin sends the saved observing location, coordinates, timezone, equipment and Bortle class to CWD. Planner requests also send dates, times, difficulty and target count; Club requests include event titles and club names. Your key stays server-side. With the service disabled, local Moon-phase calculation remains available.', 'celestial-night-sky' ); ?></p>
                </section>
                <section class="cns-settings-card"><h2><?php esc_html_e( '2. Choose your observing location', 'celestial-night-sky' ); ?></h2>
                    <p><?php esc_html_e( 'Use decimal coordinates and an IANA timezone, such as America/Chicago. Changing these settings does not require a new API key.', 'celestial-night-sky' ); ?></p>
                    <p><button type="button" class="button" id="cns-current-location"><?php esc_html_e( 'Use my current location', 'celestial-night-sky' ); ?></button></p>
                    <p id="cns-location-status" role="status" aria-live="polite"></p>
                    <p class="description"><?php esc_html_e( 'Allow location access when your browser asks. This fills coordinates and your device timezone; review the location label and save when ready. Bortle class is estimated separately.', 'celestial-night-sky' ); ?></p>
                    <table class="form-table" role="presentation">
                        <?php self::row( 'location_name', __( 'Location label', 'celestial-night-sky' ), $s['location_name'] ); ?>
                        <?php self::row( 'latitude', __( 'Latitude', 'celestial-night-sky' ), $s['latitude'], 'number', 'any' ); ?>
                        <?php self::row( 'longitude', __( 'Longitude', 'celestial-night-sky' ), $s['longitude'], 'number', 'any' ); ?>
                        <?php self::row( 'timezone', __( 'Timezone', 'celestial-night-sky' ), $s['timezone'] ); ?>
                        <?php self::row( 'bortle', __( 'Bortle class (1–9)', 'celestial-night-sky' ), $s['bortle'], 'number', '1' ); ?>
                        <tr><th scope="row"><?php esc_html_e( 'Equipment profile', 'celestial-night-sky' ); ?></th><td><fieldset><legend class="screen-reader-text"><?php esc_html_e( 'Available observing equipment', 'celestial-night-sky' ); ?></legend>
                        <input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[equipment][]" value="">
                        <?php $selected_equipment = array_map( 'trim', explode( ',', $s['equipment'] ) );
                        foreach ( array( 'eyes' => __( 'Unaided eyes', 'celestial-night-sky' ), 'binoculars' => __( 'Binoculars', 'celestial-night-sky' ), 'small_telescope' => __( 'Small telescope', 'celestial-night-sky' ), 'large_telescope' => __( 'Large telescope', 'celestial-night-sky' ) ) as $value => $label ) { ?>
                            <label class="cns-equipment-option"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[equipment][]" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( $value, $selected_equipment, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
                        <?php } ?></fieldset><p class="description"><?php esc_html_e( 'Select all equipment you can use. At least one selection is needed to generate a plan.', 'celestial-night-sky' ); ?></p></td></tr>
                    </table>
                    <p class="description"><?php esc_html_e( 'Bortle class describes night-sky light pollution: 1 is an exceptionally dark sky and 9 is a bright inner-city sky. As a rough guide, 1–3 is dark rural, 4–5 is rural/suburban, 6–7 is suburban/urban, and 8–9 is city sky. Choose your best estimate for this observing site; this is not a weather or cloud-cover rating. Standard planners use the saved location and equipment.', 'celestial-night-sky' ); ?></p>
                </section>
                <details class="cns-settings-card"><summary><?php esc_html_e( 'Advanced display and connection settings', 'celestial-night-sky' ); ?></summary><table class="form-table" role="presentation">
                    <?php self::row( 'agenda_endpoint', __( 'CWD service endpoint', 'celestial-night-sky' ), $s['agenda_endpoint'], 'url' ); ?>
                    <?php self::row( 'cache_minutes', __( 'Cache minutes', 'celestial-night-sky' ), $s['cache_minutes'], 'number', '1' ); ?>
                    <?php self::row( 'moon_details_url', __( 'Moon details URL', 'celestial-night-sky' ), $s['moon_details_url'], 'url' ); ?>
                </table></details>
                <?php submit_button( __( 'Save connection and location', 'celestial-night-sky' ) ); ?>
            </form>
            <?php self::connection_status(); ?>
            <?php Celestial_Night_Sky_Onboarding::publishing(); ?>
        </div>
        <?php
    }

    private static function row( $key, $label, $value, $type = 'text', $step = '' ) {
        printf(
            '<tr><th scope="row"><label for="cnst2-%1$s">%2$s</label></th><td><input class="regular-text" id="cnst2-%1$s" name="%3$s[%1$s]" type="%4$s" value="%5$s" %6$s></td></tr>',
            esc_attr( $key ), esc_html( $label ), esc_attr( self::OPTION ), esc_attr( $type ), esc_attr( $value ), $step ? 'step="' . esc_attr( $step ) . '"' : ''
        );
    }


    /**
     * Load the compact card styles. The stylesheet is intentionally small and
     * self-contained so the widget remains usable if the active theme changes.
     */
    public static function enqueue_assets() {
        wp_enqueue_style( 'celestial-night-sky-page', plugin_dir_url( __FILE__ ) . 'assets/page.css', array( 'celestial-night-sky-standalone' ), self::VERSION );
        wp_enqueue_style(
            'celestial-night-sky-standalone',
            plugin_dir_url( __FILE__ ) . 'assets/tonights-sky.css',
            array(),
            self::VERSION
        );
    }

    public static function register_widgets() {
        register_widget( 'Celestial_Night_Sky_Widget' );
    }

    private static function shortcode_boolean( $value, $default = true ) {
        if ( is_bool( $value ) ) {
            return $value;
        }
        $value = strtolower( trim( (string) $value ) );
        if ( in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ) {
            return true;
        }
        if ( in_array( $value, array( '0', 'false', 'no', 'off' ), true ) ) {
            return false;
        }
        return $default;
    }

    public static function tonights_sky_shortcode( $atts = array() ) {
        $atts = shortcode_atts(
            array(
                'title'           => __( 'Tonight’s Sky', 'celestial-night-sky' ),
                'max_targets'     => 3,
                'layout'          => 'auto',
                'show_moon'       => 'true',
                'show_conditions' => 'true',
            ),
            $atts,
            'celestial_night_sky'
        );

        return self::render_tonights_sky(
            array(
                'title'           => sanitize_text_field( $atts['title'] ),
                'layout'          => ( 'compact' === $atts['layout'] || ( 'auto' === $atts['layout'] && ( doing_filter( 'widget_text' ) || doing_filter( 'widget_text_content' ) || doing_filter( 'widget_block_content' ) ) ) ) ? 'compact' : 'page',
                'max_targets'     => max( 1, min( 10, absint( $atts['max_targets'] ) ) ),
                'show_moon'       => self::shortcode_boolean( $atts['show_moon'] ),
                'show_conditions' => self::shortcode_boolean( $atts['show_conditions'] ),
            )
        );
    }

    /**
     * Render the reusable compact card used by the widget and shortcode.
     *
     * @param array $args Display options.
     * @return string Safe HTML for front-end output.
     */
    public static function render_tonights_sky( $args = array() ) {
        $args = wp_parse_args(
            $args,
            array(
                'title'           => __( 'Tonight’s Sky', 'celestial-night-sky' ),
                'max_targets'     => 3,
                'layout'          => 'compact',
                'show_moon'       => true,
                'show_conditions' => true,
            )
        );

        $settings     = self::settings();
        $limit = 3;
        if ( 'page' === $args['layout'] && (int) $args['max_targets'] > 3 ) {
            $access = Celestial_Night_Sky_Service::capabilities( $settings );
            if ( 'connected' === ( $access['status'] ?? '' ) ) { $limit = (int) $access['max_results']; }
        }
        $max_targets  = max( 1, min( 10, $limit, absint( $args['max_targets'] ) ) );
        $snapshot     = Celestial_Night_Sky_Client::snapshot( $settings, max( 3, $max_targets ) );
        // A downgrade can precede the cached capabilities refresh; retry only the free baseline.
        if ( $max_targets > 3 && 403 === ( $snapshot['_http_status'] ?? 0 ) ) {
            $max_targets = 3;
            $snapshot = Celestial_Night_Sky_Client::snapshot( $settings );
        }
        $best_viewing = self::best_viewing_data( $max_targets, $snapshot );
        $moon         = $args['show_moon'] ? self::moon_data( null, $snapshot ) : array();
        $conditions   = $args['show_conditions'] ? self::conditions_data( $snapshot ) : array();
        $heading_id   = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'cnst2-tonights-sky-' ) : uniqid( 'cnst2-tonights-sky-', false );

        ob_start();
        ?>
        <section class="cnst2-tonights-sky cnst2-tonights-sky--<?php echo 'page' === $args['layout'] ? 'page' : 'compact'; ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
            <header class="cnst2-tonights-sky__header">
                <span class="cnst2-tonights-sky__eyebrow"><?php echo esc_html( 'stale' === ( $best_viewing['status'] ?? '' ) || 'stale' === ( $moon['status'] ?? '' ) ? __( 'Cached data', 'celestial-night-sky' ) : ( ! empty( $best_viewing['available'] ) ? __( 'Live', 'celestial-night-sky' ) : __( 'Limited data', 'celestial-night-sky' ) ) ); ?></span>
                <h2 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
                <?php if ( ! empty( $best_viewing['location'] ) ) : ?>
                    <p><?php echo esc_html( $best_viewing['location'] ); ?></p>
                <?php endif; ?>
            </header>

            <div class="cnst2-tonights-sky__modules">
            <div class="cnst2-tonights-sky__module">
                <h3><?php esc_html_e( 'Recommended tonight', 'celestial-night-sky' ); ?></h3>
                <?php if ( ! empty( $best_viewing['available'] ) && ! empty( $best_viewing['targets'] ) ) : ?>
                    <ol class="cnst2-tonights-sky__targets">
                        <?php foreach ( array_slice( $best_viewing['targets'], 0, $max_targets ) as $target ) : ?>
                            <li>
                                <?php if ( ! empty( $target['recommendation_role'] ) ) : ?>
                                    <em><?php echo esc_html( $target['recommendation_role'] ); ?></em>
                                <?php endif; ?>
                                <strong><?php echo esc_html( $target['common_name'] ?: ( $target['display_name'] ?? $target['name'] ?? '' ) ); ?></strong>
                                <?php if ( ! empty( $target['common_name'] ) && ! empty( $target['name'] ) && $target['common_name'] !== $target['name'] ) : ?>
                                    <small><?php echo esc_html( $target['name'] ); ?></small>
                                <?php endif; ?>
                                <span><?php echo esc_html( implode( ' · ', array_filter( array( $target['type'] ?? '', $target['best_time'] ?? '', $target['direction'] ?? '' ) ) ) ); ?></span>
                                <?php if ( 'page' === $args['layout'] ) : ?>
                                    <?php if ( ! empty( $target['description'] ) ) : ?><p class="cnst2-page-reason"><?php echo esc_html( $target['description'] ); ?></p><?php endif; ?>
                                    <?php if ( ! empty( $target['observing_tip'] ) ) : ?><p class="cnst2-page-reason"><?php echo esc_html( 'Observing tip: ' . $target['observing_tip'] ); ?></p><?php endif; ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else : ?>
                    <p><?php echo esc_html( $best_viewing['message'] ?? __( 'Live observing recommendations are being prepared.', 'celestial-night-sky' ) ); ?></p>
                <?php endif; ?>
            </div>

            <?php if ( $args['show_moon'] ) : ?>
                <div class="cnst2-tonights-sky__module">
                    <h3><?php esc_html_e( 'Current Moon', 'celestial-night-sky' ); ?></h3>
                    <?php if ( ! empty( $moon['available'] ) ) : ?>
                        <?php if ( 'local' === ( $moon['status'] ?? '' ) ) : ?><p><?php esc_html_e( 'Calculated locally. Connect to the service for recommendations and rise/set times.', 'celestial-night-sky' ); ?></p><?php endif; ?>
                        <div class="cnst2-tonights-sky__moon-summary">
                            <div class="cnst2-tonights-sky__moon-disc" style="--cnst2-moon-light:<?php echo esc_attr( (string) max( 0, min( 100, (float) ( $moon['illumination'] ?? 0 ) ) ) ); ?>%;" aria-hidden="true"></div>
                            <div>
                                <strong><?php echo esc_html( $moon['phase'] ?? '' ); ?></strong>
                                <span><?php /* translators: %s: Moon illumination percentage, without the percent sign. */
                                echo esc_html( sprintf( __( '%s%% illuminated', 'celestial-night-sky' ), number_format_i18n( (float) ( $moon['illumination'] ?? 0 ), 0 ) ) ); ?></span>
                            </div>
                        </div>
                        <?php if ( ! empty( $moon['moonrise'] ) || ! empty( $moon['moonset'] ) ) : ?>
                            <dl class="cnst2-tonights-sky__facts cnst2-tonights-sky__facts--two">
                                <?php if ( ! empty( $moon['moonrise'] ) ) : ?><div><dt><?php esc_html_e( 'Moonrise', 'celestial-night-sky' ); ?></dt><dd><?php echo esc_html( $moon['moonrise'] ); ?></dd></div><?php endif; ?>
                                <?php if ( ! empty( $moon['moonset'] ) ) : ?><div><dt><?php esc_html_e( 'Moonset', 'celestial-night-sky' ); ?></dt><dd><?php echo esc_html( $moon['moonset'] ); ?></dd></div><?php endif; ?>
                            </dl>
                        <?php endif; ?>
                        <?php if ( 'page' === $args['layout'] && ( ! empty( $moon['next_phase'] ) || isset( $moon['age_days'] ) ) ) : ?>
                            <dl class="cnst2-page-lunar-details">
                                <?php if ( isset( $moon['age_days'] ) ) : ?><div><dt><?php esc_html_e( 'Moon age', 'celestial-night-sky' ); ?></dt><dd><?php echo esc_html( number_format_i18n( (float) $moon['age_days'], 1 ) . ' days' ); ?></dd></div><?php endif; ?>
                                <?php if ( ! empty( $moon['next_phase'] ) ) : ?><div><dt><?php esc_html_e( 'Next phase', 'celestial-night-sky' ); ?></dt><dd><?php echo esc_html( $moon['next_phase'] ); ?><?php if ( ! empty( $moon['next_phase_date'] ) ) : ?><small><?php echo esc_html( $moon['next_phase_date'] ); ?></small><?php endif; ?></dd></div><?php endif; ?>
                            </dl>
                        <?php endif; ?>
                    <?php else : ?>
                        <p><?php esc_html_e( 'Moon data is temporarily unavailable.', 'celestial-night-sky' ); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ( $args['show_conditions'] && ! empty( $conditions['available'] ) ) : ?>
                <div class="cnst2-tonights-sky__module">
                    <h3><?php esc_html_e( 'Viewing Conditions', 'celestial-night-sky' ); ?></h3>
                    <?php if ( ! empty( $conditions['rating'] ) ) : ?><strong class="cnst2-tonights-sky__rating"><?php echo esc_html( $conditions['rating'] ); ?></strong><?php endif; ?>
                    <?php if ( ! empty( $conditions['summary'] ) ) : ?><p><?php echo esc_html( $conditions['summary'] ); ?></p><?php endif; ?>
                    <dl class="cnst2-tonights-sky__facts cnst2-tonights-sky__facts--conditions">
                        <?php if ( null !== ( $conditions['cloud_cover'] ?? null ) ) : ?><div><dt><?php esc_html_e( 'Clouds', 'celestial-night-sky' ); ?></dt><dd><?php echo esc_html( number_format_i18n( (float) $conditions['cloud_cover'], 0 ) . '%' ); ?></dd></div><?php endif; ?>
                        <?php if ( ! empty( $conditions['seeing'] ) ) : ?><div><dt><?php esc_html_e( 'Seeing', 'celestial-night-sky' ); ?></dt><dd><?php echo esc_html( $conditions['seeing'] ); ?></dd></div><?php endif; ?>
                        <?php if ( ! empty( $conditions['transparency'] ) ) : ?><div><dt><?php esc_html_e( 'Transparency', 'celestial-night-sky' ); ?></dt><dd><?php echo esc_html( $conditions['transparency'] ); ?></dd></div><?php endif; ?>
                    </dl>
                    <?php if ( ! empty( $conditions['url'] ) ) : ?><a class="cnst2-tonights-sky__text-link" href="<?php echo esc_url( $conditions['url'] ); ?>"><?php esc_html_e( 'Full conditions', 'celestial-night-sky' ); ?> &rarr;</a><?php endif; ?>
                </div>
            <?php endif; ?>


            </div>
        </section>
        <?php
        return ob_get_clean();
    }
}

Celestial_Night_Sky::init();

/**
 * Classic widget wrapper. WordPress also exposes this in the block-based
 * Widgets screen through the Legacy Widget block.
 */
class Celestial_Night_Sky_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct(
            'celestial_night_sky_widget',
            __( 'Celestial: Tonight’s Sky', 'celestial-night-sky' ),
            array( 'description' => __( 'Live observing targets, Moon information, and viewing conditions.', 'celestial-night-sky' ) )
        );
    }

    public function widget( $args, $instance ) {
        echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $widget_html = Celestial_Night_Sky::render_tonights_sky(
            array(
                'title'           => ! empty( $instance['title'] ) ? $instance['title'] : __( 'Tonight’s Sky', 'celestial-night-sky' ),
                'layout'          => 'compact',
                'max_targets'     => isset( $instance['max_targets'] ) ? absint( $instance['max_targets'] ) : 3,
                'show_moon'       => ! isset( $instance['show_moon'] ) || ! empty( $instance['show_moon'] ),
                'show_conditions' => ! isset( $instance['show_conditions'] ) || ! empty( $instance['show_conditions'] ),
            )
        );
        // Renderer escapes all dynamic values in their individual HTML contexts.
        echo $widget_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Internally escaped HTML; preserve the Moon CSS custom property.
        echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function form( $instance ) {
        $title           = ! empty( $instance['title'] ) ? $instance['title'] : __( 'Tonight’s Sky', 'celestial-night-sky' );
        $max_targets     = isset( $instance['max_targets'] ) ? max( 1, min( 3, absint( $instance['max_targets'] ) ) ) : 3;
        $show_moon       = ! isset( $instance['show_moon'] ) || ! empty( $instance['show_moon'] );
        $show_conditions = ! isset( $instance['show_conditions'] ) || ! empty( $instance['show_conditions'] );
        ?>
        <p><label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'celestial-night-sky' ); ?></label>
        <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>"></p>
        <p><label for="<?php echo esc_attr( $this->get_field_id( 'max_targets' ) ); ?>"><?php esc_html_e( 'Recommended targets:', 'celestial-night-sky' ); ?></label>
        <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'max_targets' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'max_targets' ) ); ?>">
            <?php for ( $number = 1; $number <= 3; $number++ ) : ?><option value="<?php echo esc_attr( (string) $number ); ?>" <?php selected( $max_targets, $number ); ?>><?php echo esc_html( (string) $number ); ?></option><?php endfor; ?>
        </select></p>
        <p><input class="checkbox" type="checkbox" <?php checked( $show_moon ); ?> id="<?php echo esc_attr( $this->get_field_id( 'show_moon' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_moon' ) ); ?>">
        <label for="<?php echo esc_attr( $this->get_field_id( 'show_moon' ) ); ?>"><?php esc_html_e( 'Show current Moon', 'celestial-night-sky' ); ?></label></p>
        <p><input class="checkbox" type="checkbox" <?php checked( $show_conditions ); ?> id="<?php echo esc_attr( $this->get_field_id( 'show_conditions' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show_conditions' ) ); ?>">
        <label for="<?php echo esc_attr( $this->get_field_id( 'show_conditions' ) ); ?>"><?php esc_html_e( 'Show viewing conditions', 'celestial-night-sky' ); ?></label></p>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        return array(
            'title'           => sanitize_text_field( $new_instance['title'] ?? '' ),
            'max_targets'     => max( 1, min( 3, absint( $new_instance['max_targets'] ?? 3 ) ) ),
            'show_moon'       => ! empty( $new_instance['show_moon'] ) ? 1 : 0,
            'show_conditions' => ! empty( $new_instance['show_conditions'] ) ? 1 : 0,
        );
    }
}


function celestial_night_sky_activate() {
    if ( false !== get_option( Celestial_Night_Sky::OPTION, false ) ) { return; }
    $pilot = get_option( 'cnst_standalone_settings', array() );
    if ( is_array( $pilot ) && ! empty( $pilot ) ) {
        $copied = array_intersect_key( $pilot, Celestial_Night_Sky::defaults() );
        $copied['service_enabled'] = false;
        add_option( Celestial_Night_Sky::OPTION, $copied, '', false );
    }
}
register_activation_hook( __FILE__, 'celestial_night_sky_activate' );
