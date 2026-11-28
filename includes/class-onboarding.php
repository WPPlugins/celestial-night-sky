<?php
/** Administrator setup guidance. API responses, not local settings, grant access. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Celestial_Night_Sky_Onboarding {
    public static function account_url() {
        $url = defined( 'CWD_SKY_CUSTOMER_ACCOUNT_URL' ) ? CWD_SKY_CUSTOMER_ACCOUNT_URL : 'https://clients.celestialwebdevelopment.com/?services=1';
        return is_string( $url ) && 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) ? $url : '';
    }
    public static function steps() {
        echo '<section class="cns-setup-steps" aria-label="' . esc_attr__( 'Setup steps', 'celestial-night-sky' ) . '">';
        foreach ( array( __( 'Get your website key', 'celestial-night-sky' ), __( 'Save and verify the connection', 'celestial-night-sky' ), __( 'Publish your sky display', 'celestial-night-sky' ) ) as $index => $label ) {
            echo '<div><span>' . (int) ( $index + 1 ) . '</span><strong>' . esc_html( $label ) . '</strong></div>';
        }
        echo '</section><p class="cns-account-actions">';
        $url = self::account_url();
        if ( $url ) { echo '<a class="button button-secondary" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Get an API key / Manage account', 'celestial-night-sky' ) . '</a> '; }
        echo '<a class="button" href="' . esc_url( 'https://clients.celestialwebdevelopment.com/?support=1' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact CWD support', 'celestial-night-sky' ) . '</a></p>';
        self::policy_links();
    }
    public static function policy_links() {
        echo '<p class="description"><a href="' . esc_url( 'https://celestialwebdevelopment.com/celestial-night-sky-privacy/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Service privacy notice', 'celestial-night-sky' ) . '</a> &middot; <a href="' . esc_url( 'https://celestialwebdevelopment.com/celestial-night-sky-terms/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Service terms', 'celestial-night-sky' ) . '</a></p>';
    }
    public static function status( $settings ) {
        $access = Celestial_Night_Sky_Service::capabilities( $settings );
        $connected = 'connected' === ( $access['status'] ?? '' );
        $registered = $connected && ! empty( $access['authenticated'] );
        $plan = array( 'free' => __( 'Free', 'celestial-night-sky' ), 'pro' => __( 'Personal', 'celestial-night-sky' ), 'club' => __( 'Club', 'celestial-night-sky' ), 'legacy' => __( 'Legacy access', 'celestial-night-sky' ) );
        echo '<section class="cns-settings-card cns-connection" aria-live="polite"><h2>' . esc_html__( '3. Verify your connection', 'celestial-night-sky' ) . '</h2>';
        if ( $connected ) {
            echo '<p class="cns-connection-badge">' . esc_html( $registered ? __( 'API key verified', 'celestial-night-sky' ) : __( 'Public service access — no registered key verified', 'celestial-night-sky' ) ) . '</p>';
            echo '<h3>' . esc_html( $plan[$access['plan']] ?? __( 'Service access', 'celestial-night-sky' ) ) . '</h3>';
            echo '<dl class="cns-service-limits"><div><dt>' . esc_html__( 'Targets per request', 'celestial-night-sky' ) . '</dt><dd>' . (int) $access['max_results'] . '</dd></div>';
            if ( null !== $access['daily_calculations'] ) {
                echo '<div><dt>' . esc_html__( 'Calculations per UTC day', 'celestial-night-sky' ) . '</dt><dd>' . (int) $access['daily_calculations'] . '</dd></div><div><dt>' . esc_html__( 'Used today', 'celestial-night-sky' ) . '</dt><dd>' . (int) $access['calculations_today'] . '</dd></div>';
            }
            echo '</dl><ul class="cns-feature-list"><li>' . esc_html( ! empty( $access['observing_planner'] ) ? __( 'Personal observing planner available', 'celestial-night-sky' ) : __( 'Personal observing planner not included in current service access', 'celestial-night-sky' ) ) . '</li><li>' . esc_html( ! empty( $access['club_event_planner'] ) ? __( 'Club event planner available', 'celestial-night-sky' ) : __( 'Club event planner not included in current service access', 'celestial-night-sky' ) ) . '</li></ul>';
            echo '<p>' . esc_html__( 'Usage resets at midnight UTC. Cached page views do not consume a new calculation. After changing plans, refresh this status to read the permissions granted by the API.', 'celestial-night-sky' ) . '</p>';
        } else {
            echo '<p>' . esc_html( $access['message'] ?? __( 'Connection status unavailable.', 'celestial-night-sky' ) ) . '</p>';
            $code = (int) ( $access['http_code'] ?? 0 );
            $next = 401 === $code ? __( 'Copy the current installation key from your CWD account. If it was replaced, save the replacement here.', 'celestial-night-sky' ) : ( 429 === $code ? __( 'Wait for the request limit to reset, or review your allowance in your CWD account. Replacing a key does not reset usage.', 'celestial-night-sky' ) : __( 'Save your settings, confirm the service checkbox is enabled, and check again. If the problem continues, contact CWD support.', 'celestial-night-sky' ) );
            echo '<p class="cns-next-step">' . esc_html( $next ) . '</p>';
        }
        echo '<p class="description">' . esc_html__( 'Save changes before checking. Successful status can be cached for five minutes; this button requests a fresh check. Checking permissions does not generate an observing plan.', 'celestial-night-sky' ) . '</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cnst_check_connection">';
        wp_nonce_field( 'cnst_check_connection' );
        submit_button( __( 'Refresh service status', 'celestial-night-sky' ), 'secondary', 'submit', false );
        echo '</form></section>';
    }
    public static function publishing() {
        echo '<section class="cns-settings-card"><h2>' . esc_html__( 'Publish your sky display', 'celestial-night-sky' ) . '</h2><p>' . esc_html__( 'Add a Shortcode block to a WordPress page and use one of these shortcodes.', 'celestial-night-sky' ) . '</p><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Display', 'celestial-night-sky' ) . '</th><th>' . esc_html__( 'Shortcode', 'celestial-night-sky' ) . '</th><th>' . esc_html__( 'Access', 'celestial-night-sky' ) . '</th></tr></thead><tbody>';
        $rows = array(
            array( __( 'Tonight’s Sky dashboard', 'celestial-night-sky' ), '[celestial_night_sky]', __( 'Public display; Free service available', 'celestial-night-sky' ) ),
            array( __( 'Personal observing planner', 'celestial-night-sky' ), '[celestial_sky_planner]', __( 'Administrators with Personal or Club service', 'celestial-night-sky' ) ),
            array( __( 'Club event planner', 'celestial-night-sky' ), '[celestial_club_planner]', __( 'Administrators with Club service', 'celestial-night-sky' ) ),
        );
        foreach ( $rows as $row ) { echo '<tr><td>' . esc_html( $row[0] ) . '</td><td><code>' . esc_html( $row[1] ) . '</code></td><td>' . esc_html( $row[2] ) . '</td></tr>'; }
        echo '</tbody></table><p>' . esc_html__( 'For a sidebar, add the Celestial: Tonight’s Sky widget. Planner pages require administrator access and must be excluded from full-page and CDN caches.', 'celestial-night-sky' ) . '</p></section>';
    }
}
