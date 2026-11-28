<?php
/** Private personal-session pilot. All credentials and API requests remain server-side. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Celestial_Night_Sky_Planner {
    public static function init() {
        add_shortcode( 'celestial_sky_planner', array( __CLASS__, 'shortcode' ) );
        add_shortcode( 'celestial_club_planner', array( __CLASS__, 'club_shortcode' ) );
        add_action( 'template_redirect', array( __CLASS__, 'private_headers' ) );
    }
    public static function private_headers() {
        $post = get_queried_object();
        if ( $post instanceof WP_Post && ( has_shortcode( $post->post_content, 'celestial_sky_planner' ) || has_shortcode( $post->post_content, 'celestial_club_planner' ) ) ) {
            if ( ! defined( 'DONOTCACHEPAGE' ) ) {
                // Standard cache-plugin integration constant; its name must remain compatible.
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Required by page-cache plugins.
                define( 'DONOTCACHEPAGE', true );
            }
            nocache_headers();
            Celestial_Night_Sky_Club_View::assets();
            wp_enqueue_script( 'celestial-night-sky-print', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/print.js', array(), '0.10.0', true );
        wp_enqueue_style( 'celestial-sky-private-planner', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/planner.css', array(), '0.10.0' );
        }
    }
    private static function value( $value ) { return is_scalar( $value ) ? (string) $value : ''; }
    public static function request_plan( $settings, $payload ) {
        if ( empty( $settings['service_enabled'] ) ) { return array( 'error' => 'Connect to CWD in Settings before requesting a service-generated plan.' ); }
        $access = Celestial_Night_Sky_Service::capabilities( $settings );
        if ( empty( $access['location_override'] ) ) {
            foreach ( array( 'latitude' => 90, 'longitude' => 180 ) as $coordinate => $bound ) {
                $number = filter_var( $settings[$coordinate], FILTER_VALIDATE_FLOAT );
                if ( false === $number || ! is_finite( $number ) || abs( $number ) > $bound ) { return array( 'error' => 'Configure valid coordinates in the plugin settings before generating a plan.' ); }
            }
            // Ignore submitted overrides even if another caller bypasses the visible form.
            $payload['latitude'] = (float) $settings['latitude'];
            $payload['longitude'] = (float) $settings['longitude'];
            $payload['timezone'] = $settings['timezone'];
            $payload['location_label'] = $settings['location_name'];
        }
        $endpoint = trim( $settings['agenda_endpoint'] );
        $event = 'event' === ( $payload['plan_type'] ?? '' );
        unset( $payload['plan_type'] );
        if ( ! $event ) { unset( $payload['event_title'], $payload['club_name'] ); }
        if ( ! preg_match( '~^https://[^?#]+/api/v2/dashboard/?$~i', $endpoint ) || empty( $settings['api_key'] ) ) {
            return array( 'error' => 'Configure the HTTPS dashboard endpoint and an installation key in the plugin.' );
        }
        $url = preg_replace( '~/dashboard/?$~', $event ? '/planner/event' : '/planner/session', $endpoint );
        $backoff = 'csp_plan_wait_' . md5( $url . hash( 'sha256', $settings['api_key'] ) );
        if ( get_transient( $backoff ) ) { return array( 'error' => 'The planner is waiting before another attempt. Please try again later.' ); }
        $response = wp_safe_remote_post( $url, array(
            'timeout' => 40, 'redirection' => 0, 'limit_response_size' => 262144,
            'headers' => array( 'Accept' => 'application/json', 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $settings['api_key'] ),
            'body' => wp_json_encode( $payload ),
        ) );
        $code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
        $json = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
        if ( 200 === $code && is_array( $json ) && 'live' === ( $json['status'] ?? '' ) && is_array( $json['targets'] ?? null ) && is_array( $json['session'] ?? null ) ) { return $json; }
        $messages = array( 401 => 'The saved API key was not accepted.', 403 => $event ? 'Club event generation requires Club service access and an allowed target count.' : 'This installation needs Personal or Club service access and a permitted target count.', 404 => 'The private planner API is not enabled yet.', 429 => 'The service allowance has been reached. Please wait before generating another plan.' );
        $message = $messages[$code] ?? 'The session could not be generated. Try a shorter window or retry shortly.';
        if ( 422 === $code ) {
            $message = is_string( $json['detail'] ?? null ) ? substr( sanitize_text_field( $json['detail'] ), 0, 400 ) : 'Check the session dates, times, timezone, coordinates and equipment.';
        }
        if ( in_array( $code, array( 0, 429, 500, 502, 503, 504 ), true ) ) {
            $retry = is_wp_error( $response ) ? 30 : wp_remote_retrieve_header( $response, 'retry-after' );
            $seconds = is_numeric( $retry ) ? (int) $retry : strtotime( (string) $retry ) - time();
            set_transient( $backoff, true, max( 15, min( DAY_IN_SECONDS, $seconds ) ) );
        }
        return array( 'error' => $message );
    }
    public static function club_shortcode() { return self::shortcode( array( 'mode' => 'event' ) ); }
    public static function shortcode( $atts = array() ) {
        // Keep the pilot private even if an administrator places it on a public page.
        if ( ! current_user_can( 'manage_options' ) ) { return ''; }
        $settings = Celestial_Night_Sky::settings();
        $access = Celestial_Night_Sky_Service::capabilities( $settings );
        $access['max_results'] = $access['max_results'] ?? 3;
        $editable_location = ! empty( $access['location_override'] );
        try { $tz = new DateTimeZone( $settings['timezone'] ); } catch ( Exception $e ) { $tz = new DateTimeZone( 'UTC' ); }
        $values = array( 'date' => ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d' ), 'start_time' => '21:00', 'end_date' => '', 'end_time' => '02:00', 'timezone' => $settings['timezone'], 'location_label' => $settings['location_name'], 'latitude' => $settings['latitude'], 'longitude' => $settings['longitude'], 'equipment' => 'small_telescope', 'difficulty_filter' => 'any', 'bortle_scale' => $settings['bortle'], 'max_results' => min( 6, $access['max_results'] ) );
        $result = null;
        $values['plan_type'] = 'event' === ( $atts['mode'] ?? '' ) ? 'event' : 'personal';
        $values['event_title'] = "Tonight's Observing Program";
        $values['club_name'] = '';
        if ( 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) && isset( $_POST['csp_generate'] ) ) {
            $nonce = isset( $_POST['_csp_nonce'] ) && is_string( $_POST['_csp_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_csp_nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'csp_planner_session' ) ) {
                $result = array( 'error' => 'The form expired. Refresh this page and try again.' );
            } elseif ( ! is_array( $_POST['csp'] ?? null ) ) {
                $result = array( 'error' => 'Check the form values.' );
            } else {
                foreach ( $values as $name => $default ) {
                    if ( ! $editable_location && in_array( $name, array( 'location_label', 'latitude', 'longitude', 'timezone' ), true ) ) { continue; }
                    $values[$name] = isset( $_POST['csp'][$name] ) && is_string( $_POST['csp'][$name] ) ? sanitize_text_field( wp_unslash( $_POST['csp'][$name] ) ) : $default;
                }
                $payload = $values;
                $valid = true;
                foreach ( array( 'latitude', 'longitude' ) as $name ) {
                    $number = filter_var( $payload[$name], FILTER_VALIDATE_FLOAT );
                    if ( false === $number || ! is_finite( $number ) ) { $valid = false; }
                    $payload[$name] = $number;
                }
                foreach ( array( 'bortle_scale', 'max_results' ) as $name ) {
                    $number = filter_var( $payload[$name], FILTER_VALIDATE_INT );
                    if ( false === $number ) { $valid = false; }
                    $payload[$name] = $number;
                }
                if ( '' === $payload['end_date'] ) { unset( $payload['end_date'] ); }
                if ( ! $valid || $payload['max_results'] < 1 || $payload['max_results'] > $access['max_results'] ) { $result = array( 'error' => 'Enter numeric coordinates, Bortle class and an allowed target count.' ); }
                else { $result = self::request_plan( $settings, $payload ); }
            }
        }
        Celestial_Night_Sky_Club_View::assets();
        wp_enqueue_script( 'celestial-night-sky-print', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/print.js', array(), '0.10.0', true );
        wp_enqueue_style( 'celestial-sky-private-planner', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/planner.css', array(), '0.10.0' );
        $has_result = is_array( $result ) && empty( $result['error'] );
        ob_start(); ?>
        <section class="csp-planner cns-club cns-club-workspace">
            <h2>Plan an observing session</h2>
            <?php if ( ! $editable_location ) : ?><p>Observing location: <?php echo esc_html( $settings['location_name'] . ' (' . $settings['timezone'] . ')' ); ?>. Set by the site administrator.</p><?php endif; ?>
            <p><?php echo 'event' === $values['plan_type'] ? 'Administrator workspace · Club event' : 'Administrator workspace · Personal observing'; ?></p>
            <?php if ( isset( $result['error'] ) ) : ?><p role="alert" class="csp-planner__notice"><?php echo esc_html( $result['error'] ); ?></p><?php endif; ?>
            <div class="layout-grid cns-planner-layout <?php echo $has_result ? 'has-result' : 'no-result'; ?>">
            <details class="cns-session-settings" <?php echo $has_result ? '' : 'open'; ?>><summary><?php echo $has_result ? 'Edit session settings' : 'Session settings'; ?></summary>
            <form method="post" class="panel input-panel">
                <?php wp_nonce_field( 'csp_planner_session', '_csp_nonce' ); ?>
                <div class="csp-planner__fields field-grid">
                <label>Plan type<select name="csp[plan_type]"><option value="personal" <?php selected( $values['plan_type'], 'personal' ); ?>>Personal observing</option><option value="event" <?php selected( $values['plan_type'], 'event' ); ?>>Club event</option></select></label>
                <label class="field-span-2" data-club-field <?php echo 'event' === $values['plan_type'] ? '' : 'hidden'; ?>>Event title (Club plans)<input name="csp[event_title]" maxlength="120" value="<?php echo esc_attr( $values['event_title'] ); ?>"></label>
                <label class="field-span-2" data-club-field <?php echo 'event' === $values['plan_type'] ? '' : 'hidden'; ?>>Club name (optional)<input name="csp[club_name]" maxlength="120" value="<?php echo esc_attr( $values['club_name'] ); ?>"></label>
                <?php foreach ( array( 'date' => array( 'Date', 'date' ), 'start_time' => array( 'Start time', 'time' ), 'end_date' => array( 'End date (optional)', 'date' ), 'end_time' => array( 'End time', 'time' ), 'timezone' => array( 'IANA timezone', 'text' ), 'location_label' => array( 'Location', 'text' ), 'latitude' => array( 'Latitude', 'number' ), 'longitude' => array( 'Longitude', 'number' ), 'bortle_scale' => array( 'Bortle class (1–9)', 'number' ), 'max_results' => array( 'Target count', 'number' ) ) as $name => $field ) : ?>
                    <?php if ( ! $editable_location && in_array( $name, array( 'location_label', 'latitude', 'longitude', 'timezone' ), true ) ) { continue; } ?>
                    <label><?php echo esc_html( $field[0] ); ?><input name="csp[<?php echo esc_attr( $name ); ?>]" type="<?php echo esc_attr( $field[1] ); ?>" value="<?php echo esc_attr( $values[$name] ); ?>" <?php echo 'end_date' === $name ? '' : 'required'; ?> <?php echo in_array( $name, array( 'latitude', 'longitude' ), true ) ? 'step="any"' : ''; ?>></label>
                <?php endforeach; ?>
                <label>Equipment<select name="csp[equipment]">
                <?php foreach ( array( 'eyes' => 'Naked eye', 'binoculars' => 'Binoculars', 'small_telescope' => 'Small telescope', 'large_telescope' => 'Large telescope' ) as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $values['equipment'], $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
                </select></label>
                <label>Difficulty<select name="csp[difficulty_filter]">
                <?php foreach ( array( 'any' => 'Any difficulty', 'easy' => 'Easy', 'moderate' => 'Up to moderate', 'advanced' => 'Up to advanced' ) as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $values['difficulty_filter'], $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
                </select></label>
                </div>
                <p>Times use the observing timezone. Leave end date blank for a same-day or overnight session. Sessions may last 15 minutes to 12 hours.</p>
                <button type="submit" name="csp_generate" value="1">Generate observing plan</button>
            </form>
            </details>
            <?php if ( is_array( $result ) && empty( $result['error'] ) ) { if ( 'event' === ( $result['mode'] ?? '' ) ) { Celestial_Night_Sky_Club_View::render( $result ); } else { self::render_plan( $result ); } } ?>
            </div>
        </section>
        <?php return ob_get_clean();
    }
    private static function formatted_time( $iso, $tz, $format = 'M j, Y g:i A T' ) {
        try { return ( new DateTimeImmutable( self::value( $iso ) ) )->setTimezone( new DateTimeZone( self::value( $tz ) ) )->format( $format ); }
        catch ( Exception $e ) { return self::value( $iso ); }
    }
    public static function render_plan( $plan ) {
        $session = $plan['session'] ?? array(); $tz = $session['timezone'] ?? 'UTC';
        echo '<div class="csp-planner__result panel results-panel"><button type="button" class="cns-print-plan">Print plan</button><h3>' . esc_html( self::value( $plan['location_label'] ?? 'Observing plan' ) ) . '</h3>';
        echo '<p>' . esc_html( self::formatted_time( $session['start_at'] ?? '', $tz ) ) . ' – ' . esc_html( self::formatted_time( $session['end_at'] ?? '', $tz ) ) . '</p>';
        $moon = $plan['moon'] ?? array();
        if ( isset( $moon['phase'], $moon['illumination'] ) ) {
            echo '<p><strong>Moon at session midpoint:</strong> ' . esc_html( self::value( $moon['phase'] ) ) . ' · ' . esc_html( self::value( $moon['illumination'] ) ) . '% illuminated</p>';
        }
        echo '<p>Sun and twilight times for the observing night beginning ' . esc_html( self::value( $plan['night_conditions_date'] ?? '' ) ) . '.</p><dl class="csp-planner__night">';
        foreach ( array( 'sunset' => 'Sunset', 'astronomical_dusk' => 'Astronomical dusk', 'astronomical_dawn' => 'Astronomical dawn', 'sunrise' => 'Sunrise' ) as $key => $label ) {
            echo '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( self::value( $plan['night_conditions'][$key] ?? 'Not available' ) ) . '</dd></div>';
        }
        echo '</dl><h3>Recommended targets</h3><ol class="csp-planner__targets">';
        foreach ( $plan['targets'] ?? array() as $target ) {
            echo '<li><h4>' . esc_html( self::value( $target['common_name'] ?? $target['name'] ?? 'Target' ) ) . '</h4>';
            echo '<p>' . esc_html( self::value( $target['name'] ?? '' ) ) . ' · ' . esc_html( self::value( $target['object_type'] ?? '' ) ) . '</p>';
            echo '<p><strong>Best time:</strong> ' . esc_html( self::formatted_time( $target['best_time_at'] ?? '', $tz, 'g:i A T' ) ) . ' · ' . esc_html( self::value( $target['direction'] ?? '' ) ) . '</p>';
            echo '<p>' . esc_html( ucwords( str_replace( '_', ' ', self::value( $target['minimum_equipment'] ?? '' ) ) ) ) . ' · ' . esc_html( self::value( $target['difficulty'] ?? '' ) ) . '</p>';
            foreach ( array( 'description', 'observing_tip' ) as $key ) { if ( ! empty( $target[$key] ) ) { echo '<p>' . esc_html( ( 'observing_tip' === $key ? 'Observing tip: ' : '' ) . self::value( $target[$key] ) ) . '</p>'; } }
            echo '</li>';
        }
        echo '</ol>';
        if ( empty( $plan['targets'] ) ) { echo '<p>No suitable targets met these filters. Try another window or equipment choice.</p>'; }
        echo '</div>';
    }
}
