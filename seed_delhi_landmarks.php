<?php
/**
 * Universal Landmark Touchpoints Seeder for Delhi & NCR (within 30 KM radius).
 * Only genuine cultural, historical, and spiritual touchpoints.
 * Commercial shops and private offices are strictly excluded.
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

$country = $wpdb->get_row( "SELECT id FROM `{$t_country}` WHERE iso2 = 'IN' LIMIT 1", ARRAY_A );
$country_id = $country ? (int) $country['id'] : 1;

// 1. Ensure State Delhi (NCT)
$state = $wpdb->get_row( "SELECT id FROM `{$t_state}` WHERE country_id = {$country_id} AND code = 'DL' LIMIT 1", ARRAY_A );
if ( ! $state ) {
    $wpdb->insert(
        $t_state,
        array(
            'uuid'       => wp_generate_uuid4(),
            'country_id' => $country_id,
            'name'       => 'National Capital Territory of Delhi',
            'code'       => 'DL',
            'type'       => 'union_territory',
            'latitude'   => 28.6139,
            'longitude'  => 77.2090,
        )
    );
    $state_id = (int) $wpdb->insert_id;
} else {
    $state_id = (int) $state['id'];
}

// 2. Ensure District Central Delhi
$district = $wpdb->get_row( "SELECT id FROM `{$t_district}` WHERE state_id = {$state_id} AND name = 'Central Delhi' LIMIT 1", ARRAY_A );
if ( ! $district ) {
    $wpdb->insert(
        $t_district,
        array(
            'uuid'         => wp_generate_uuid4(),
            'state_id'     => $state_id,
            'country_id'   => $country_id,
            'name'         => 'Central Delhi',
            'headquarters' => 'Daryaganj',
            'latitude'     => 28.6519,
            'longitude'    => 77.2315,
        )
    );
    $district_id = (int) $wpdb->insert_id;
} else {
    $district_id = (int) $district['id'];
}

// 3. Ensure Place Delhi (City)
$delhi_place = $wpdb->get_row( "SELECT id FROM `{$t_place}` WHERE name = 'Delhi' LIMIT 1", ARRAY_A );
if ( ! $delhi_place ) {
    $wpdb->insert(
        $t_place,
        array(
            'uuid'        => wp_generate_uuid4(),
            'country_id'  => $country_id,
            'state_id'    => $state_id,
            'district_id' => $district_id,
            'name'        => 'Delhi',
            'asciiname'   => 'Delhi',
            'place_type'  => 'national_capital',
            'latitude'    => 28.65190000,
            'longitude'   => 77.23150000,
            'elevation'   => 216,
            'timezone'    => 'Asia/Kolkata',
            'population'  => 16787941,
            'geoname_id'  => 1273294,
        )
    );
    $delhi_place_id = (int) $wpdb->insert_id;
    echo "Inserted Master Place: Delhi (ID: {$delhi_place_id})\n";
} else {
    $delhi_place_id = (int) $delhi_place['id'];
    echo "Found Master Place: Delhi (ID: {$delhi_place_id})\n";
}

// Vernacular Aliases for Delhi
$delhi_aliases = array(
    array( 'alias' => 'दिल्ली', 'lang' => 'hi', 'pref' => 1 ),
    array( 'alias' => 'Dilli', 'lang' => 'en', 'pref' => 1 ),
    array( 'alias' => 'New Delhi', 'lang' => 'en', 'pref' => 0 ),
    array( 'alias' => 'नई दिल्ली', 'lang' => 'hi', 'pref' => 0 ),
);
foreach ( $delhi_aliases as $da ) {
    $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$t_alias}` WHERE place_id = %d AND alias = %s", $delhi_place_id, $da['alias'] ) );
    if ( ! $exists ) {
        $wpdb->insert(
            $t_alias,
            array(
                'place_id'      => $delhi_place_id,
                'language_code' => $da['lang'],
                'alias'         => $da['alias'],
                'is_preferred'  => $da['pref'],
            )
        );
    }
}

// 4. Seeding Genuine Cultural, Spiritual, and Historical Landmark Touchpoints (Within 30 KM)
$landmarks = array(
    array(
        'name'        => 'Red Fort (Lal Qila)',
        'slug'        => 'red-fort-delhi',
        'type'        => 'historical_place',
        'lat'         => 28.6562,
        'lng'         => 77.2410,
        'description' => 'Historic Mughal fortress built by Shah Jahan in 1638, designated a UNESCO World Heritage Site.',
        'metadata'    => array(
            'unesco'           => true,
            'architectural_style' => 'Mughal / Indo-Islamic',
            'construction_year' => 1638,
            'significance'     => 'National monument hosting the Independence Day flag hoisting ceremony.',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Mars (Mangal) & Sun (Surya) Kshatriya Sovereignty',
        ),
    ),
    array(
        'name'        => 'Kalkaji Temple (Manokamna Siddha Peeth)',
        'slug'        => 'kalkaji-temple-delhi',
        'type'        => 'temple',
        'lat'         => 28.5492,
        'lng'         => 77.2589,
        'description' => 'Ancient Siddha Peeth dedicated to Goddess Kali, holding mythological origins dating back to the Satya Yuga when Lord Krishna and Pandavas prayed here before the Kurukshetra War.',
        'metadata'    => array(
            'deity'       => 'Maa Kalika (Kali)',
            'peeth_type'  => 'Manokamna Siddha Peeth',
            'festival'    => 'Chaitra and Sharad Navratri',
            'tradition'   => 'Shaktism',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Rahu & Ketu Dosha Nivarana / Shani Shanti',
            'planetary_remedy'    => 'Destroys fear, enemies, and negative planetary curses.',
        ),
    ),
    array(
        'name'        => 'Lotus Temple (Baháʼí House of Worship)',
        'slug'        => 'lotus-temple-delhi',
        'type'        => 'temple',
        'lat'         => 28.5535,
        'lng'         => 77.2588,
        'description' => 'World-renowned architectural marvel shaped like a sacred lotus flower with 27 free-standing marble petals, dedicated to the oneness of all religions and inner meditation.',
        'metadata'    => array(
            'architecture' => 'Lotus Petal Expressionist',
            'petal_count'  => 27,
            'tradition'    => 'Universalist / Baháʼí',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Venus (Shukra) & Moon (Chandra) Harmonizing Energy',
            'significance'        => 'Promotes deep mental peace, meditation, and stress alleviation.',
        ),
    ),
    array(
        'name'        => 'Jama Masjid (Masjid-i-Jahan-Numa)',
        'slug'        => 'jama-masjid-delhi',
        'type'        => 'monument',
        'lat'         => 28.6508,
        'lng'         => 77.2334,
        'description' => 'One of the largest congregational mosques in India, built by Mughal Emperor Shah Jahan in 1656.',
        'metadata'    => array(
            'builder'           => 'Shah Jahan',
            'construction_year' => 1656,
            'capacity'          => 25000,
        ),
        'ai_attributes' => array(
            'historical_significance' => 'Imperial Mughal congregational monument of Old Delhi (Shahjahanabad).',
        ),
    ),
    array(
        'name'        => 'Akshardham Temple (Swaminarayan Akshardham)',
        'slug'        => 'akshardham-temple-delhi',
        'type'        => 'temple',
        'lat'         => 28.6127,
        'lng'         => 77.2773,
        'description' => 'Colossal Hindu temple complex showcasing traditional Indian spirituality, Vedic art, and timeless culture on the banks of Yamuna.',
        'metadata'    => array(
            'deity'        => 'Bhagwan Swaminarayan',
            'architecture' => 'Ancient Rajasthani Pink Sandstone & Italian Carrara Marble (No steel used)',
            'tradition'    => 'Swaminarayan Sampradaya',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Jupiter (Guru) Sattvic Tejas',
            'planetary_remedy'    => 'Enhances intellectual clarity, spiritual devotion, and familial harmony.',
        ),
    ),
    array(
        'name'        => 'Laxminarayan Temple (Birla Mandir)',
        'slug'        => 'birla-mandir-delhi',
        'type'        => 'temple',
        'lat'         => 28.6231,
        'lng'         => 77.1994,
        'description' => 'Historic temple inaugurated by Mahatma Gandhi with the condition that all castes be allowed entry without discrimination.',
        'metadata'    => array(
            'deity'        => 'Lord Vishnu & Goddess Lakshmi',
            'inaugurated_by' => 'Mahatma Gandhi (1939)',
            'tradition'    => 'Vaishnavism / Sanatana Dharma',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Venus (Lakshmi) & Mercury (Budha) Wealth Alignment',
            'planetary_remedy'    => 'Invokes prosperity, removes financial blockages.',
        ),
    ),
    array(
        'name'        => 'Qutub Minar Complex & Iron Pillar',
        'slug'        => 'qutub-minar-delhi',
        'type'        => 'historical_place',
        'lat'         => 28.5244,
        'lng'         => 77.1855,
        'description' => 'UNESCO World Heritage Site featuring the 73-meter victory tower and the famous rust-resistant 1600-year-old metallurgical wonder Iron Pillar of Chandragupta II Vikramaditya.',
        'metadata'    => array(
            'unesco'           => true,
            'height_meters'    => 72.5,
            'metallurgy_wonder'=> 'Gupta-era Iron Pillar (non-rusting)',
        ),
        'ai_attributes' => array(
            'historical_significance' => 'Classical Gupta astronomy and ancient Indian metallurgical excellence.',
        ),
    ),
    array(
        'name'        => 'Jantar Mantar Astronomical Observatory',
        'slug'        => 'jantar-mantar-delhi',
        'type'        => 'observatory',
        'lat'         => 28.6271,
        'lng'         => 77.2166,
        'description' => 'Equinoctial sundial and monumental astronomical observatory built by Maharaja Jai Singh II of Jaipur in 1724 to compile astronomical and astrological tables.',
        'metadata'    => array(
            'founder'      => 'Maharaja Jai Singh II',
            'year'         => 1724,
            'instruments'  => array( 'Samrat Yantra', 'Jayaprakash Yantra', 'Misra Yantra' ),
            'astronomical' => true,
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Planetary Transit Alignment & Solar Meridian Measurement',
            'vedic_astronomy'     => 'Direct observation of planetary positions (Drig Ganita).',
        ),
    ),
    array(
        'name'        => 'Nigambodh Ghat (Sacred Yamuna Ghat)',
        'slug'        => 'nigambodh-ghat-delhi',
        'type'        => 'ghat',
        'lat'         => 28.6653,
        'lng'         => 77.2349,
        'description' => 'The oldest and most sacred ghat of Delhi on the banks of Yamuna where Lord Brahma recovered his lost memory and the Vedas after taking a holy bath.',
        'metadata'    => array(
            'sacred_water' => 'Yamuna River',
            'puranic_lore' => 'Brahma Nigambodh (Revelation of the Vedas)',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Saturn (Shani) - Yamuna is sister of Yama and daughter of Surya',
            'planetary_remedy'    => 'Relief from ancestral debts (Pitra Dosha) and Yamuna Snana merit.',
        ),
    ),
);

foreach ( $landmarks as $l ) {
    $existing = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM `{$t_entity}` WHERE slug = %s LIMIT 1", $l['slug'] ), ARRAY_A );
    if ( ! $existing ) {
        $wpdb->insert(
            $t_entity,
            array(
                'uuid'          => wp_generate_uuid4(),
                'entity_type'   => $l['type'],
                'name'          => $l['name'],
                'slug'          => $l['slug'],
                'place_id'      => $delhi_place_id,
                'description'   => $l['description'],
                'metadata'      => json_encode( $l['metadata'] ),
                'ai_attributes' => json_encode( $l['ai_attributes'] ),
                'status'        => 'published',
            )
        );
        echo "Inserted Landmark: [{$l['type']}] {$l['name']}\n";
    } else {
        echo "Landmark exists: [{$l['type']}] {$l['name']}\n";
    }
}

echo "Delhi & NCR 30 KM Landmark Touchpoints successfully configured!\n";
