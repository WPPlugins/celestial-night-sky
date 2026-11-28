<?php
/** Shared free-core transport. Paid service access must be enforced by the API. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Celestial_Night_Sky_Client {
    private static $memo = array();

    public static function snapshot( $settings, $max_results = 3 ) {
        if ( empty( $settings['service_enabled'] ) ) { return self::unavailable(); }
        $endpoint = trim( $settings['agenda_endpoint'] );
        if ( 'https' !== strtolower( (string) wp_parse_url( $endpoint, PHP_URL_SCHEME ) ) ) {
            return self::unavailable();
        }
        if ( '' === (string) $settings['latitude'] || '' === (string) $settings['longitude'] ) { return self::unavailable(); }
        try { $tz = new DateTimeZone( $settings['timezone'] ); } catch ( Exception $e ) { $tz = new DateTimeZone( 'UTC' ); }
        $now = time();
        $date = wp_date( 'Y-m-d', $now, $tz );
        $query = array(
            'latitude' => $settings['latitude'], 'longitude' => $settings['longitude'],
            'timezone' => $settings['timezone'], 'location' => $settings['location_name'],
            'bortle' => $settings['bortle'], 'equipment' => $settings['equipment'],
            'modules' => 'best_viewing,moon,conditions', 'max_results' => max( 1, min( 10, (int) $max_results ) ),
        );
        $key = 'cns11_'  . md5( wp_json_encode( array( $endpoint, $query, $date, hash( 'sha256', $settings['api_key'] ), $settings['cache_minutes'] ) ) );
        if ( isset( self::$memo[$key] ) ) { return self::$memo[$key]; }
        $cached = get_transient( $key );
        if ( is_array( $cached ) ) { return self::$memo[$key] = $cached; }
        $last = get_transient( $key . '_last' );
        $fallback = self::unavailable();
        // Never retain authorization failures or expose cached data after revocation.
        if ( is_array( $last ) && isset( $last['_fetched_at'] ) && $now - $last['_fetched_at'] <= HOUR_IN_SECONDS ) {
            $fallback = $last;
            foreach ( $fallback['modules'] as &$module ) {
                if ( is_array( $module ) && 'live' === ( $module['status'] ?? '' ) ) { $module['status'] = 'stale'; }
            }
            unset( $module );
        }
        // Atomic short-lived refresh lock across PHP workers; no visitor waits for it.
        $lock = $key . '_lock';
        $locked_until = (int) get_option( $lock, 0 );
        if ( $locked_until && $locked_until < $now ) { delete_option( $lock ); }
        if ( ! add_option( $lock, $now + 20, '', false ) ) { return self::$memo[$key] = $fallback; }
        try {
            $headers = array( 'Accept' => 'application/json' );
            if ( '' !== $settings['api_key'] ) { $headers['Authorization'] = 'Bearer ' . $settings['api_key']; }
            $response = wp_safe_remote_get( add_query_arg( $query, $endpoint ), array( 'timeout' => 8, 'redirection' => 0, 'headers' => $headers, 'limit_response_size' => 1048576 ) );
            $code = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );
            $json = $code === 200 ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
            if ( ! is_array( $json ) || ! isset( $json['modules'] ) || ! is_array( $json['modules'] ) ) {
                $retry = 60;
                if ( 401 === $code || 403 === $code ) { $fallback = self::unavailable(); delete_transient( $key . '_last' ); }
                if ( 429 === $code ) {
                    $header = wp_remote_retrieve_header( $response, 'retry-after' );
                    $seconds = is_numeric( $header ) ? (int) $header : ( strtotime( (string) $header ) - $now );
                    $retry = max( 60, min( DAY_IN_SECONDS, $seconds ) );
                }
                $fallback['_http_status'] = $code;
                set_transient( $key, $fallback, $retry );
                return self::$memo[$key] = $fallback;
            }
            $ttl = max( 60, min( HOUR_IN_SECONDS, (int) $settings['cache_minutes'] * MINUTE_IN_SECONDS ) );
            foreach ( array( 'best_viewing', 'moon', 'conditions' ) as $id ) {
                $module = $json['modules'][$id] ?? null;
                if ( ! is_array( $module ) || ! is_array( $module['data'] ?? null ) ) {
                    $json['modules'][$id] = array( 'status' => 'unavailable', 'data' => array() );
                    $ttl = min( $ttl, 60 );
                    continue;
                }
                if ( isset( $module['cache_ttl'] ) && is_numeric( $module['cache_ttl'] ) ) { $ttl = min( $ttl, max( 1, (int) $module['cache_ttl'] ) ); }
                $expires = strtotime( $module['expires_at'] ?? $module['valid_until'] ?? '' );
                if ( $expires ) {
                    $ttl = min( $ttl, max( 1, $expires - $now ) );
                    if ( $expires <= $now && 'live' === ( $module['status'] ?? '' ) ) { $json['modules'][$id]['status'] = 'stale'; }
                }
            }
            $midnight = new DateTimeImmutable( 'tomorrow', $tz );
            $ttl = min( $ttl, max( 1, $midnight->getTimestamp() - $now ) );
            $json['_fetched_at'] = $now;
            set_transient( $key, $json, $ttl );
            set_transient( $key . '_last', $json, HOUR_IN_SECONDS );
            return self::$memo[$key] = $json;
        } finally { delete_option( $lock ); }
    }

    private static function unavailable() {
        return array( 'modules' => array(), '_fetched_at' => null );
    }
}
