<?php
/** Read-only service capabilities. A local setting never grants API access. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Celestial_Night_Sky_Service {
    public static function capabilities( $settings, $refresh = false ) {
        if ( empty( $settings['service_enabled'] ) ) { return array( 'status' => 'disconnected', 'message' => 'Connect to CWD in the plugin settings to use the astronomy service.' ); }
        $endpoint = trim( $settings['agenda_endpoint'] );
        if ( ! preg_match( '~^https://[^?#]+/api/v2/dashboard/?$~i', $endpoint ) ) {
            return array( 'status' => 'unsupported', 'message' => 'Connection status requires an HTTPS v2 dashboard endpoint.' );
        }
        $url = preg_replace( '~/dashboard/?$~', '/capabilities', $endpoint );
        $key = 'cns11_access_' . md5( $url . '|' . hash( 'sha256', $settings['api_key'] ) );
        $cached = get_transient( $key );
        if ( ! $refresh && is_array( $cached ) ) { return $cached; }
        $headers = array( 'Accept' => 'application/json' );
        if ( '' !== $settings['api_key'] ) { $headers['Authorization'] = 'Bearer ' . $settings['api_key']; }
        $response = wp_safe_remote_get( $url, array( 'timeout' => 5, 'redirection' => 0, 'headers' => $headers, 'limit_response_size' => 32768 ) );
        $code = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );
        $json = 200 === $code ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
        if ( is_array( $json ) && is_string( $json['plan'] ?? null ) && in_array( $json['plan'], array( 'free', 'pro', 'club', 'legacy' ), true ) && isset( $json['limits']['max_results'] ) && is_numeric( $json['limits']['max_results'] ) && is_array( $json['features'] ?? null ) ) {
            $result = array(
                'status' => 'connected', 'plan' => sanitize_key( $json['plan'] ),
                'authenticated' => true === ( $json['authenticated'] ?? false ),
                'max_results' => max( 1, min( 10, (int) $json['limits']['max_results'] ) ),
                'expanded_targets' => true === ( $json['features']['expanded_targets'] ?? false ),
                'observing_planner' => true === ( $json['features']['observing_planner'] ?? false ),
                'club_event_planner' => true === ( $json['features']['club_event_planner'] ?? false ),
                'location_mode' => sanitize_key( $json['location_policy']['mode'] ?? 'unconfigured' ),
                'location_override' => true === ( $json['authenticated'] ?? false ) && 'private' === ( $json['location_policy']['mode'] ?? '' ) && true === ( $json['features']['location_override'] ?? false ),
                'daily_calculations' => isset( $json['limits']['daily_calculations'] ) ? max( 0, (int) $json['limits']['daily_calculations'] ) : null,
                'calculations_today' => max( 0, (int) ( $json['usage']['calculations_today'] ?? 0 ) ),
                'checked_at' => time(),
            );
        } else {
            $messages = array( 401 => 'The saved API key was rejected. Check or replace it.', 403 => 'This key does not allow the requested service.', 404 => 'The API needs the capabilities update. Existing sky cards can still work.', 429 => 'The service request limit was reached. Try again later.' );
            $result = array( 'status' => 'unavailable', 'http_code' => (int) $code, 'message' => $messages[$code] ?? 'The service could not be checked. Try again later.' );
        }
        $ttl = 'connected' === $result['status'] ? 5 * MINUTE_IN_SECONDS : MINUTE_IN_SECONDS;
        if ( 429 === $code ) {
            $retry = wp_remote_retrieve_header( $response, 'retry-after' );
            $seconds = is_numeric( $retry ) ? (int) $retry : strtotime( (string) $retry ) - time();
            $ttl = max( MINUTE_IN_SECONDS, min( DAY_IN_SECONDS, $seconds ) );
        }
        set_transient( $key, $result, $ttl );
        return $result;
    }
}
