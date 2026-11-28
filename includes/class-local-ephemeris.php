<?php
/**
 * Local lunar ephemeris: Meeus chapter 47 periodic series.
 * Adapted from Sonia Keys, meeus/v3/moonposition (MIT), copyright 2013/2018.
 * Revision bfbd9ac2c7f709c94f1dee190c633d24a723f628.
 * Full notice: LICENSE-MIT-meeus.txt. PHP adaptation: Celestial Web Development.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Celestial_Night_Sky_Local_Ephemeris {
    const MODEL = 'meeus-local-1';
    private const LONGITUDE_DISTANCE = [[0, 0, 1, 0, 6288774, -20905355], [2, 0, -1, 0, 1274027, -3699111], [2, 0, 0, 0, 658314, -2955968], [0, 0, 2, 0, 213618, -569925], [0, 1, 0, 0, -185116, 48888], [0, 0, 0, 2, -114332, -3149], [2, 0, -2, 0, 58793, 246158], [2, -1, -1, 0, 57066, -152138], [2, 0, 1, 0, 53322, -170733], [2, -1, 0, 0, 45758, -204586], [0, 1, -1, 0, -40923, -129620], [1, 0, 0, 0, -34720, 108743], [0, 1, 1, 0, -30383, 104755], [2, 0, 0, -2, 15327, 10321], [0, 0, 1, 2, -12528, 0], [0, 0, 1, -2, 10980, 79661], [4, 0, -1, 0, 10675, -34782], [0, 0, 3, 0, 10034, -23210], [4, 0, -2, 0, 8548, -21636], [2, 1, -1, 0, -7888, 24208], [2, 1, 0, 0, -6766, 30824], [1, 0, -1, 0, -5163, -8379], [1, 1, 0, 0, 4987, -16675], [2, -1, 1, 0, 4036, -12831], [2, 0, 2, 0, 3994, -10445], [4, 0, 0, 0, 3861, -11650], [2, 0, -3, 0, 3665, 14403], [0, 1, -2, 0, -2689, -7003], [2, 0, -1, 2, -2602, 0], [2, -1, -2, 0, 2390, 10056], [1, 0, 1, 0, -2348, 6322], [2, -2, 0, 0, 2236, -9884], [0, 1, 2, 0, -2120, 5751], [0, 2, 0, 0, -2069, 0], [2, -2, -1, 0, 2048, -4950], [2, 0, 1, -2, -1773, 4130], [2, 0, 0, 2, -1595, 0], [4, -1, -1, 0, 1215, -3958], [0, 0, 2, 2, -1110, 0], [3, 0, -1, 0, -892, 3258], [2, 1, 1, 0, -810, 2616], [4, -1, -2, 0, 759, -1897], [0, 2, -1, 0, -713, -2117], [2, 2, -1, 0, -700, 2354], [2, 1, -2, 0, 691, 0], [2, -1, 0, -2, 596, 0], [4, 0, 1, 0, 549, -1423], [0, 0, 4, 0, 537, -1117], [4, -1, 0, 0, 520, -1571], [1, 0, -2, 0, -487, -1739], [2, 1, 0, -2, -399, 0], [0, 0, 2, -2, -381, -4421], [1, 1, 1, 0, 351, 0], [3, 0, -2, 0, -340, 0], [4, 0, -3, 0, 330, 0], [2, -1, 2, 0, 327, 0], [0, 2, 1, 0, -323, 1165], [1, 1, -1, 0, 299, 0], [2, 0, 3, 0, 294, 0], [2, 0, -1, -2, 0, 8752]];
    private const LATITUDE = [[0, 0, 0, 1, 5128122], [0, 0, 1, 1, 280602], [0, 0, 1, -1, 277693], [2, 0, 0, -1, 173237], [2, 0, -1, 1, 55413], [2, 0, -1, -1, 46271], [2, 0, 0, 1, 32573], [0, 0, 2, 1, 17198], [2, 0, 1, -1, 9266], [0, 0, 2, -1, 8822], [2, -1, 0, -1, 8216], [2, 0, -2, -1, 4324], [2, 0, 1, 1, 4200], [2, 1, 0, -1, -3359], [2, -1, -1, 1, 2463], [2, -1, 0, 1, 2211], [2, -1, -1, -1, 2065], [0, 1, -1, -1, -1870], [4, 0, -1, -1, 1828], [0, 1, 0, 1, -1794], [0, 0, 0, 3, -1749], [0, 1, -1, 1, -1565], [1, 0, 0, 1, -1491], [0, 1, 1, 1, -1475], [0, 1, 1, -1, -1410], [0, 1, 0, -1, -1344], [1, 0, 0, -1, -1335], [0, 0, 3, 1, 1107], [4, 0, 0, -1, 1021], [4, 0, -1, 1, 833], [0, 0, 1, -3, 777], [4, 0, -2, 1, 671], [2, 0, 0, -3, 607], [2, 0, 2, -1, 596], [2, -1, 1, -1, 491], [2, 0, -2, 1, -451], [0, 0, 3, -1, 439], [2, 0, 2, 1, 422], [2, 0, -3, -1, 421], [2, 1, -1, 1, -366], [2, 1, 0, 1, -351], [4, 0, 0, 1, 331], [2, -1, 1, 1, 315], [2, -2, 0, -1, 302], [0, 0, 1, 3, -283], [2, 1, 1, -1, -229], [1, 1, 0, -1, 223], [1, 1, 0, 1, 223], [0, 1, -2, -1, -220], [2, 1, -1, -1, -220], [1, 0, 1, 1, -185], [2, -1, -2, -1, 181], [0, 1, 2, 1, -177], [4, 0, -2, -1, 176], [4, -1, -1, -1, 166], [1, 0, 1, -1, -164], [4, 0, 1, -1, 132], [1, 0, -1, -1, -119], [4, -1, 0, -1, 115], [2, -2, 0, 1, 107]];

    /** Approximate TT-UT seconds; NASA/Espenak-Meeus polynomial intervals. */
    private static function delta_t( $year ) {
        if ( $year < 1900 ) { $t = ( $year - 1820 ) / 100; return -20 + 32 * $t * $t; }
        if ( $year < 1920 ) { $t = $year - 1900; return -2.79 + 1.494119*$t - 0.0598939*$t**2 + 0.0061966*$t**3 - 0.000197*$t**4; }
        if ( $year < 1941 ) { $t = $year - 1920; return 21.20 + 0.84493*$t - 0.076100*$t**2 + 0.0020936*$t**3; }
        if ( $year < 1961 ) { $t = $year - 1950; return 29.07 + 0.407*$t - $t**2/233 + $t**3/2547; }
        if ( $year < 1986 ) { $t = $year - 1975; return 45.45 + 1.067*$t - $t**2/260 - $t**3/718; }
        if ( $year < 2005 ) { $t = $year - 2000; return 63.86 + 0.3345*$t - 0.060374*$t**2 + 0.0017275*$t**3 + 0.000651814*$t**4 + 0.00002373599*$t**5; }
        if ( $year < 2050 ) { $t = $year - 2000; return 62.92 + 0.32217*$t + 0.005589*$t**2; }
        if ( $year < 2150 ) { return -20 + 32*(($year-1820)/100)**2 - 0.5628*(2150-$year); }
        return -20 + 32*(($year-1820)/100)**2;
    }

    private static function centuries( $days ) {
        return ( $days + self::delta_t( 2000 + $days / 365.2425 ) / 86400 ) / 36525;
    }

    private static function radians( $degrees ) { return deg2rad( fmod( $degrees, 360 ) ); }

    private static function equatorial( $longitude, $latitude, $distance, $t ) {
        $epsilon = deg2rad( 23 + 26/60 + (21.448 - 46.815*$t - 0.00059*$t**2 + 0.001813*$t**3)/3600 );
        return array(
            'ra' => atan2( sin($longitude)*cos($epsilon) - tan($latitude)*sin($epsilon), cos($longitude) ),
            'dec' => asin( sin($latitude)*cos($epsilon) + cos($latitude)*sin($epsilon)*sin($longitude) ),
            'dist' => $distance,
        );
    }

    public static function moon( $days ) {
        $t = self::centuries( $days );
        $l = self::radians( 218.3164477 + 481267.88123421*$t - 0.0015786*$t**2 + $t**3/538841 - $t**4/65194000 );
        $d = self::radians( 297.8501921 + 445267.1114034*$t - 0.0018819*$t**2 + $t**3/545868 - $t**4/113065000 );
        $m = self::radians( 357.5291092 + 35999.0502909*$t - 0.0001535*$t**2 + $t**3/24490000 );
        $mp = self::radians( 134.9633964 + 477198.8675055*$t + 0.0087414*$t**2 + $t**3/69699 - $t**4/14712000 );
        $f = self::radians( 93.2720950 + 483202.0175233*$t - 0.0036539*$t**2 - $t**3/3526000 + $t**4/863310000 );
        $a1 = self::radians( 119.75 + 131.849*$t );
        $a2 = self::radians( 53.09 + 479264.29*$t );
        $a3 = self::radians( 313.45 + 481266.484*$t );
        $e = 1 - 0.002516*$t - 0.0000074*$t**2;
        $longitude = 3958*sin($a1) + 1962*sin($l-$f) + 318*sin($a2);
        $radius = 0;
        $latitude = -2235*sin($l) + 382*sin($a3) + 175*sin($a1-$f) + 175*sin($a1+$f) + 127*sin($l-$mp) - 115*sin($l+$mp);
        foreach ( self::LONGITUDE_DISTANCE as $row ) {
            $argument = $row[0]*$d + $row[1]*$m + $row[2]*$mp + $row[3]*$f;
            $factor = $e ** abs($row[1]);
            $longitude += $row[4] * sin($argument) * $factor;
            $radius += $row[5] * cos($argument) * $factor;
        }
        foreach ( self::LATITUDE as $row ) {
            $argument = $row[0]*$d + $row[1]*$m + $row[2]*$mp + $row[3]*$f;
            $latitude += $row[4] * sin($argument) * $e ** abs($row[1]);
        }
        return self::equatorial( $l + deg2rad($longitude/1000000), deg2rad($latitude/1000000), 385000.56+$radius/1000, $t );
    }

    public static function sun( $days ) {
        $t = self::centuries( $days );
        $l = self::radians( 280.46646 + 36000.76983*$t + 0.0003032*$t**2 );
        $m = self::radians( 357.52911 + 35999.05029*$t - 0.0001537*$t**2 );
        $c = deg2rad( (1.914602-0.004817*$t-0.000014*$t**2)*sin($m) + (0.019993-0.000101*$t)*sin(2*$m) + 0.000289*sin(3*$m) );
        $e = 0.016708634 - 0.000042037*$t - 0.0000001267*$t**2;
        $distance = 149597870.7 * 1.000001018*(1-$e*$e)/(1+$e*cos($m+$c));
        return self::equatorial( $l+$c, 0, $distance, $t );
    }

    /** Upper-limb altitude relative to a standard level horizon (34 arcminute refraction). */
    public static function horizon_altitude( $days, $lat, $lon ) {
        $c = self::moon( $days );
        $t = $days / 36525;
        $sidereal = self::radians( 280.46061837 + 360.98564736629*$days + 0.000387933*$t**2 - $t**3/38710000 + $lon );
        $h = $sidereal - $c['ra'];
        $phi = deg2rad($lat);
        $u = atan(0.99664719*tan($phi));
        $x = $c['dist']*cos($c['dec'])*cos($h) - 6378.14*cos($u);
        $y = $c['dist']*cos($c['dec'])*sin($h);
        $z = $c['dist']*sin($c['dec']) - 6378.14*0.99664719*sin($u);
        $distance = sqrt($x*$x+$y*$y+$z*$z);
        $altitude = asin( ($x*cos($phi)+$z*sin($phi))/$distance );
        return $altitude + asin(1737.4/$distance) + deg2rad(34/60);
    }

    /** Same phase geometry and whole-percent rounding as the published lunar widget. */
    public static function phase( $timestamp ) {
        $days = ( $timestamp - 946728000 ) / 86400;
        $s = self::sun( $days ); $m = self::moon( $days );
        $phi = acos( max( -1, min( 1, sin($s['dec'])*sin($m['dec']) + cos($s['dec'])*cos($m['dec'])*cos($s['ra']-$m['ra']) ) ) );
        $inc = atan2( $s['dist']*sin($phi), $m['dist']-$s['dist']*cos($phi) );
        $angle = atan2( cos($s['dec'])*sin($s['ra']-$m['ra']), sin($s['dec'])*cos($m['dec'])-cos($s['dec'])*sin($m['dec'])*cos($s['ra']-$m['ra']) );
        $phase = fmod( 1.5 + 0.5*$inc*($angle<0 ? -1 : 1)/pi(), 1 );
        if ( $phase < .03 || $phase >= .97 ) { $name = 'New Moon'; }
        elseif ( $phase < .22 ) { $name = 'Waxing Crescent'; }
        elseif ( $phase < .28 ) { $name = 'First Quarter'; }
        elseif ( $phase < .47 ) { $name = 'Waxing Gibbous'; }
        elseif ( $phase < .53 ) { $name = 'Full Moon'; }
        elseif ( $phase < .72 ) { $name = 'Waning Gibbous'; }
        elseif ( $phase < .78 ) { $name = 'Last Quarter'; }
        else { $name = 'Waning Crescent'; }
        return array( 'name' => $name, 'illumination' => (int) round( (1+cos($inc))/2*100 ) );
    }
}
