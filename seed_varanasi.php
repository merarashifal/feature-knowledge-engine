<?php
/**
 * Exact seeder matching AKE table schema.
 */
require_once 'C:/xampp/htdocs/merarashifal/wp-load.php';

global $wpdb;

$db = new \AKE\DB();
$t_country  = $db->get_table( 'country' );
$t_state    = $db->get_table( 'state' );
$t_district = $db->get_table( 'district' );
$t_place    = $db->get_table( 'place' );
$t_alias    = $db->get_table( 'place_alias' );
$t_entity   = $db->get_table( 'entity' );

// 1. Country India
$country = $wpdb->get_row( "SELECT * FROM `{$t_country}` WHERE iso2 = 'IN' LIMIT 1", ARRAY_A );
if ( ! $country ) {
    $wpdb->insert(
        $t_country,
        array(
            'uuid'          => wp_generate_uuid4(),
            'iso2'          => 'IN',
            'iso3'          => 'IND',
            'name'          => 'India',
            'official_name' => 'Republic of India',
            'capital'       => 'New Delhi',
            'currency'      => 'INR',
            'phone_code'    => '91',
            'latitude'      => 20.5937,
            'longitude'     => 78.9629,
        )
    );
    $country_id = $wpdb->insert_id;
    echo "Inserted Country India (ID: $country_id)\n";
} else {
    $country_id = (int) $country['id'];
    echo "Found Country India (ID: $country_id)\n";
}

// 2. State Uttar Pradesh
$state = $wpdb->get_row( "SELECT * FROM `{$t_state}` WHERE country_id = {$country_id} AND name = 'Uttar Pradesh' LIMIT 1", ARRAY_A );
if ( ! $state ) {
    $wpdb->insert(
        $t_state,
        array(
            'uuid'       => wp_generate_uuid4(),
            'country_id' => $country_id,
            'name'       => 'Uttar Pradesh',
            'code'       => 'UP',
            'type'       => 'state',
            'latitude'   => 26.8467,
            'longitude'  => 80.9462,
        )
    );
    $state_id = $wpdb->insert_id;
    echo "Inserted State Uttar Pradesh (ID: $state_id)\n";
} else {
    $state_id = (int) $state['id'];
    echo "Found State Uttar Pradesh (ID: $state_id)\n";
}

// 3. District Varanasi
$district = $wpdb->get_row( "SELECT * FROM `{$t_district}` WHERE state_id = {$state_id} AND name = 'Varanasi' LIMIT 1", ARRAY_A );
if ( ! $district ) {
    $wpdb->insert(
        $t_district,
        array(
            'uuid'         => wp_generate_uuid4(),
            'state_id'     => $state_id,
            'country_id'   => $country_id,
            'name'         => 'Varanasi',
            'headquarters' => 'Varanasi',
            'latitude'     => 25.3176,
            'longitude'    => 82.9739,
        )
    );
    $district_id = $wpdb->insert_id;
    echo "Inserted District Varanasi (ID: $district_id)\n";
} else {
    $district_id = (int) $district['id'];
    echo "Found District Varanasi (ID: $district_id)\n";
}

// 4. Place Varanasi
$place = $wpdb->get_row( "SELECT * FROM `{$t_place}` WHERE name = 'Varanasi' LIMIT 1", ARRAY_A );
if ( ! $place ) {
    $wpdb->insert(
        $t_place,
        array(
            'uuid'        => wp_generate_uuid4(),
            'country_id'  => $country_id,
            'state_id'    => $state_id,
            'district_id' => $district_id,
            'name'        => 'Varanasi',
            'asciiname'   => 'Varanasi',
            'place_type'  => 'PPLA2',
            'latitude'    => 25.31760000,
            'longitude'   => 82.97390000,
            'elevation'   => 80,
            'timezone'    => 'Asia/Kolkata',
            'population'  => 1198491,
            'geoname_id'  => 1253405,
        )
    );
    $place_id = $wpdb->insert_id;
    echo "Inserted Place Varanasi (ID: $place_id)\n";
} else {
    $place_id = (int) $place['id'];
    echo "Found Place Varanasi (ID: $place_id)\n";
}

// 5. Vernacular Aliases
$aliases = array(
    array( 'alias' => 'वाराणसी', 'lang' => 'hi', 'pref' => 1 ),
    array( 'alias' => 'बनारस', 'lang' => 'hi', 'pref' => 0 ),
    array( 'alias' => 'काशी', 'lang' => 'hi', 'pref' => 1 ),
    array( 'alias' => 'Kashi', 'lang' => 'en', 'pref' => 1 ),
    array( 'alias' => 'Benares', 'lang' => 'en', 'pref' => 0 ),
    array( 'alias' => 'Banaras', 'lang' => 'en', 'pref' => 0 ),
);

foreach ( $aliases as $a ) {
    $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$t_alias}` WHERE place_id = %d AND alias = %s", $place_id, $a['alias'] ) );
    if ( ! $exists ) {
        $wpdb->insert(
            $t_alias,
            array(
                'place_id'      => $place_id,
                'language_code' => $a['lang'],
                'alias'         => $a['alias'],
                'is_preferred'  => $a['pref'],
                'is_historic'   => 0,
            )
        );
    }
}
echo "Vernacular Aliases inserted successfully.\n";

echo "All Seeding Done!\n";
