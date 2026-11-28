<?php
/** Adapted from the original Night Sky Agenda screen and print templates. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Celestial_Night_Sky_Club_View {
    public static function assets() {
        wp_enqueue_script( 'celestial-night-sky-planner-form', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/planner-form.js', array(), '0.10.0', true );
        wp_enqueue_style( 'celestial-night-sky-club', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/club.css', array(), '0.10.0' );
        wp_enqueue_script( 'celestial-night-sky-club-print', plugin_dir_url( dirname( __FILE__ ) ) . 'assets/club-print.js', array(), '0.10.0', true );
    }
    private static function text( $value ) { return is_scalar( $value ) ? (string) $value : ''; }
    private static function when( $value, $zone, $format = 'M j, Y g:i A T' ) {
        if ( ! is_string( $value ) || '' === $value ) { return ''; }
        try { return ( new DateTimeImmutable( $value ) )->setTimezone( new DateTimeZone( $zone ) )->format( $format ); }
        catch ( Exception $e ) { return ''; }
    }
    private static function name( $target ) { return self::text( $target['common_name'] ?? '' ) ?: self::text( $target['name'] ?? 'Target' ); }
    private static function equipment( $target ) { return ucwords( str_replace( '_', ' ', self::text( $target['minimum_equipment'] ?? '' ) ) ); }
    private static function where( $target ) {
        $altitude = isset( $target['altitude_degrees'] ) && is_numeric( $target['altitude_degrees'] ) ? round( (float) $target['altitude_degrees'], 1 ) . ' deg altitude' : '';
        return implode( ' · ', array_filter( array( self::text( $target['direction'] ?? '' ), $altitude, self::text( $target['constellation'] ?? '' ) ) ) );
    }
    private static function summary( $label, $value ) {
        echo '<div class="summary-item"><span class="summary-label">' . esc_html( self::text( $label ) ) . '</span><strong class="summary-value">' . esc_html( self::text( $value ?: 'Not available' ) ) . '</strong></div>';
    }
    private static function card( $target, $zone ) {
        echo '<article class="agenda-card target-tile"><header class="tile-header"><h3>' . esc_html( self::text( self::name( $target ) ) ) . '</h3><div class="tile-subtitle">' . esc_html( self::text( $target['name'] ?? '' ) ) . '</div></header><div class="tile-details">';
        $fields = array( 'Object type' => $target['object_type'] ?? '', 'Best time' => self::when( $target['best_time_at'] ?? '', $zone, 'M j, g:i A T' ), 'Where to see it' => self::where( $target ), 'Difficulty' => $target['difficulty'] ?? '', 'Equipment needed' => self::equipment( $target ), 'About this object' => $target['description'] ?? '', 'Observing tip' => $target['observing_tip'] ?? '', 'Presenter tip' => $target['presenter_tip'] ?? '' );
        foreach ( $fields as $label => $value ) { if ( '' !== self::text( $value ) ) { echo '<div class="tile-row"><div class="tile-label">' . esc_html( self::text( $label ) ) . '</div><div class="tile-value">' . esc_html( self::text( $value ) ) . '</div></div>'; } }
        echo '</div></article>';
    }
    public static function render( $plan ) {
        $session = $plan['session'] ?? array(); $zone = self::text( $session['timezone'] ?? 'UTC' );
        $css = plugin_dir_url( dirname( __FILE__ ) ) . 'assets/club.css';
        echo '<section class="cns-club cns-club-result panel results-panel" data-print-css="' . esc_url( $css ) . '">';
        echo '<div class="results-actions"><button type="button" class="cns-club-print" data-mode="full">Full Print</button><button type="button" class="cns-club-print secondary" data-mode="checklist">Checklist Print</button></div>';
        echo '<section class="agenda-card agenda-summary-card"><h2>' . esc_html( self::text( $plan['event_title'] ?? "Tonight's Observing Program" ) ) . '</h2>';
        if ( ! empty( $plan['club_name'] ) ) { echo '<p>' . esc_html( self::text( $plan['club_name'] ) ) . '</p>'; }
        echo '<div class="summary-grid">';
        self::summary( 'Location', $plan['location_label'] ?? '' );
        self::summary( 'Session begins', self::when( $session['start_at'] ?? '', $zone ) );
        self::summary( 'Session ends', self::when( $session['end_at'] ?? '', $zone ) );
        foreach ( array( 'sunset' => 'Sunset', 'astronomical_dusk' => 'Astronomical dusk', 'astronomical_dawn' => 'Astronomical dawn', 'sunrise' => 'Sunrise' ) as $field => $label ) { self::summary( $label, $plan['night_conditions'][$field] ?? '' ); }
        self::summary( 'Timezone', $zone );
        self::summary( 'Moon at session midpoint', ( $plan['moon']['phase'] ?? '' ) . ' · ' . ( $plan['moon']['illumination'] ?? '' ) . '%' );
        echo '</div><p class="cns-night-caption">Twilight times describe the observing night beginning ' . esc_html( self::text( $plan['night_conditions_date'] ?? '' ) ) . '.</p></section>';
        echo '<section class="agenda-card no-checklist-print"><h3>Presenter opening notes</h3><p>' . esc_html( self::text( $plan['opening_notes'] ?? '' ) ) . '</p></section>';
        echo '<section class="agenda-card no-checklist-print no-full-print"><h3>Top Targets</h3><ul>';
        foreach ( $plan['top_targets'] ?? array() as $target ) { echo '<li>' . esc_html( self::text( self::name( $target ) ) ) . ' · ' . esc_html( self::text( self::when( $target['best_time_at'] ?? '', $zone, 'g:i A T' ) ) ) . '</li>'; }
        echo '</ul></section>';
        echo '<section class="agenda-card no-checklist-print"><h3>Best viewing times</h3><p>Targets are grouped by their best viewing time. Only intervals with selected targets are listed; gaps do not mean that no objects are visible.</p><div class="schedule-grid">';
        foreach ( $plan['schedule_blocks'] ?? array() as $block ) {
            if ( empty( $block['targets'] ) ) { continue; }
            echo '<section class="schedule-block-card"><h4>' . esc_html( self::text( self::when( $block['start_at'] ?? '', $zone, 'M j, g:i A T' ) . ' – ' . self::when( $block['end_at'] ?? '', $zone, 'g:i A T' ) ) ) . '</h4><ul>';
            foreach ( $block['targets'] ?? array() as $target ) { echo '<li><strong>' . esc_html( self::text( self::name( $target ) ) ) . '</strong> · ' . esc_html( self::text( self::where( $target ) ) ) . '</li>'; }
            echo '</ul></section>';
        }
        echo '</div></section><h3 class="no-checklist-print no-full-print">Observing Plan</h3><div class="target-grid no-checklist-print no-full-print">';
        foreach ( $plan['targets'] ?? array() as $target ) { self::card( $target, $zone ); }
        echo '</div>';
        self::print_tables( $plan, $zone, false ); self::print_tables( $plan, $zone, true );
        if ( empty( $plan['targets'] ) ) { echo '<p>No targets matched this event window and observing filters.</p>'; }
        echo '</section>';
    }
    private static function print_tables( $plan, $zone, $checklist ) {
        echo '<section class="' . ( $checklist ? 'only-checklist-print checklist-print-wrap' : 'full-print-only full-print-section' ) . '"><h3>' . ( $checklist ? 'Observing Checklist' : 'Observing Plan' ) . '</h3>';
        foreach ( $plan['schedule_blocks'] ?? array() as $block ) {
            if ( empty( $block['targets'] ) ) { continue; }
            echo '<section class="checklist-group full-print-group"><h4 class="checklist-group-title">' . esc_html( self::text( self::when( $block['start_at'], $zone, 'M j, g:i A T' ) . ' – ' . self::when( $block['end_at'], $zone, 'g:i A T' ) ) ) . '</h4><table class="checklist-table ' . ( $checklist ? '' : 'full-print-table' ) . '"><thead><tr>';
            $headers = $checklist ? array( 'Viewed', 'Object', 'Type', 'Where', 'Equipment', 'Notes' ) : array( 'Object', 'Type', 'Best', 'Where', 'Difficulty', 'Equipment', 'Why View It', 'Presenter Tip' );
            $classes = $checklist ? array( 'viewed', 'object', 'type', 'location', 'equipment', 'notes' ) : array( 'object', 'type', 'best', 'location', 'difficulty', 'equipment', 'why', 'tip' );
            foreach ( $headers as $i => $header ) { echo '<th scope="col" class="col-' . esc_attr( $classes[$i] ) . '">' . esc_html( self::text( $header ) ) . '</th>'; }
            echo '</tr></thead><tbody>';
            foreach ( $block['targets'] as $target ) {
                echo '<tr>';
                if ( $checklist ) { echo '<td class="check-col"><span class="print-check-box" aria-label="Viewed"></span></td>'; }
                echo '<td><strong>' . esc_html( self::text( self::name( $target ) ) ) . '</strong><br>' . esc_html( self::text( $target['name'] ?? '' ) );
                if ( $checklist ) { echo '<div class="checklist-object-time">Best: ' . esc_html( self::text( self::when( $target['best_time_at'] ?? '', $zone, 'g:i A T' ) ) ) . '</div>'; }
                elseif ( ! empty( $target['observing_tip'] ) ) { echo '<br>Observe: ' . esc_html( self::text( $target['observing_tip'] ) ); }
                elseif ( ! empty( $target['find_it'] ) ) { echo '<br>Find it: ' . esc_html( self::text( $target['find_it'] ) ); }
                echo '</td><td>' . esc_html( self::text( $target['object_type'] ?? '' ) ) . '</td>';
                if ( ! $checklist ) { echo '<td>' . esc_html( self::text( self::when( $target['best_time_at'] ?? '', $zone, 'g:i A T' ) ) ) . '</td>'; }
                echo '<td>' . esc_html( self::text( self::where( $target ) ) ) . '</td>';
                if ( ! $checklist ) { echo '<td>' . esc_html( self::text( $target['difficulty'] ?? '' ) ) . '</td>'; }
                echo '<td>' . esc_html( self::text( self::equipment( $target ) ) ) . '</td>';
                if ( $checklist ) { echo '<td><div class="notes-space"></div></td>'; }
                else { echo '<td>' . esc_html( self::text( $target['description'] ?? '' ) ) . '</td><td>' . esc_html( self::text( $target['presenter_tip'] ?? '' ) ) . '</td>'; }
                echo '</tr>';
            }
            echo '</tbody></table></section>';
        }
        echo '</section>';
    }
}
