<?php
/**
 * Enrich Varanasi with full spiritual Knowledge Graph (Temples, Ghats, Deities, Saints, Rivers).
 */
require_once 'C:/xampp/htdocs/merarashifal/wp-load.php';

global $wpdb;

$db = new \AKE\DB();
$t_place    = $db->get_table( 'place' );
$t_entity   = $db->get_table( 'entity' );
$t_relation = $db->get_table( 'entity_relation' );

$place = $wpdb->get_row( "SELECT * FROM `{$t_place}` WHERE name = 'Varanasi' LIMIT 1", ARRAY_A );
if ( ! $place ) {
    die( "Varanasi place not found!\n" );
}
$place_id = (int) $place['id'];

echo "Populating rich Knowledge Graph entities for Place ID {$place_id} (Varanasi)...\n";

$entities = array(
    array(
        'type'        => 'temple',
        'name'        => 'Kashi Vishwanath Temple',
        'slug'        => 'kashi-vishwanath-temple',
        'description' => 'The paramount Jyotirlinga shrine situated on the western bank of the sacred Ganges, enshrining Lord Shiva as Vishveshwara or Vishwanatha (Ruler of the Universe).',
        'metadata'    => array(
            'deity'       => 'Lord Shiva',
            'jyotirlinga' => '1st / Primary Moksha Jyotirlinga',
            'tradition'   => 'Shaivism',
            'architecture'=> 'North Indian Nagara style with golden spire',
            'sacred_tree' => 'Bel (Bilva)',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Jupiter (Guru) & Ketu Moksha alignment',
            'planetary_remedy'    => 'Pacifies Saturn (Shani Sade Sati) and Rahu/Ketu doshas; fosters spiritual liberation',
            'significance'        => 'A pilgrimage here is said to grant liberation from rebirth (Kashi Moksha Dayini).',
        ),
    ),
    array(
        'type'        => 'temple',
        'name'        => 'Sankat Mochan Hanuman Temple',
        'slug'        => 'sankat-mochan-hanuman-temple',
        'description' => 'Historic Hanuman temple established by saint Goswami Tulsidas on the banks of the Assi river.',
        'metadata'    => array(
            'deity'     => 'Lord Hanuman',
            'founder'   => 'Goswami Tulsidas',
            'tradition' => 'Vaishnavism / Ram Bhakti',
            'prasad'    => 'Besan Ke Laddu',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Mars (Mangal) & Saturn (Shani)',
            'planetary_remedy'    => 'Powerful alleviation of Manglik Dosha, courage enhancement, and protection from negative astral influences.',
        ),
    ),
    array(
        'type'        => 'ghat',
        'name'        => 'Dashashwamedh Ghat',
        'slug'        => 'dashashwamedh-ghat',
        'description' => 'The main and most vibrant ghat in Varanasi where Lord Brahma is said to have sacrificed ten horses (Dasa-Ashwamedha yajna). Famous worldwide for the grand evening Ganga Aarti.',
        'metadata'    => array(
            'sacred_water'   => 'Ganges (Ganga)',
            'created_by'     => 'Lord Brahma',
            'key_ceremony'   => 'Maha Ganga Aarti',
            'historical_patron' => 'Ahilyabai Holkar',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Sun (Surya) & Brahma Tejas',
            'planetary_remedy'    => 'Surya Arghya and cleansing of past karmic imprints through sacred holy dip.',
        ),
    ),
    array(
        'type'        => 'ghat',
        'name'        => 'Manikarnika Ghat',
        'slug'        => 'manikarnika-ghat',
        'description' => 'The most sacred cremation ghat where Shiva whispers the Taraka Mantra into the ears of departed souls, granting immediate liberation.',
        'metadata'    => array(
            'sacred_water' => 'Ganges (Ganga)',
            'deity'        => 'Lord Shiva & Devi Parvati',
            'significance' => 'Mahashmashana (Great Cremation Ground)',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Saturn (Shani) & Ketu',
            'significance'        => 'Dissolution of ego and final liberation from the cycle of Samsara.',
        ),
    ),
    array(
        'type'        => 'saint',
        'name'        => 'Goswami Tulsidas',
        'slug'        => 'goswami-tulsidas',
        'description' => 'Renowned Ramanandi Vaishnava saint and poet who composed the Ramcharitmanas and Hanuman Chalisa while residing at Assi Ghat, Varanasi.',
        'metadata'    => array(
            'period'    => '16th Century (1532–1623)',
            'works'     => array( 'Ramcharitmanas', 'Hanuman Chalisa', 'Vinaya Patrika' ),
            'residence' => 'Tulsi Ghat, Varanasi',
        ),
        'ai_attributes' => array(
            'spiritual_lineage' => 'Ramanandi Sampradaya / Bhakti Movement',
        ),
    ),
    array(
        'type'        => 'saint',
        'name'        => 'Sant Kabir Das',
        'slug'        => 'sant-kabir-das',
        'description' => '15th-century mystic poet and saint born in Varanasi whose writings influenced Hinduism Bhakti movement and the Guru Granth Sahib.',
        'metadata'    => array(
            'period'    => '15th Century (1398–1518)',
            'ashram'    => 'Kabir Chaura Math, Varanasi',
            'works'     => array( 'Bijak', 'Sakhi Granth', 'Anurag Sagar' ),
        ),
        'ai_attributes' => array(
            'spiritual_energy' => 'Nirguna Bhakti & Non-dual consciousness',
        ),
    ),
    array(
        'type'        => 'river',
        'name'        => 'Ganga (Sacred Ganges)',
        'slug'        => 'sacred-river-ganga',
        'description' => 'Sacred river flowing northward (Uttaravahini) through Varanasi, making the city exceptionally auspicious for rituals and spiritual attainment.',
        'metadata'    => array(
            'flow_direction' => 'Uttaravahini (North-flowing, highly auspicious)',
            'deity'          => 'Maa Ganga',
        ),
        'ai_attributes' => array(
            'astrological_energy' => 'Moon (Chandra) & Jupiter (Guru)',
            'planetary_remedy'    => 'Purification of mental afflictions (Chandra Dosha) and spiritual renewal.',
        ),
    ),
);

$inserted_ids = array();

foreach ( $entities as $e ) {
    $existing = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM `{$t_entity}` WHERE slug = %s LIMIT 1", $e['slug'] ), ARRAY_A );
    if ( ! $existing ) {
        $wpdb->insert(
            $t_entity,
            array(
                'uuid'          => wp_generate_uuid4(),
                'entity_type'   => $e['type'],
                'name'          => $e['name'],
                'slug'          => $e['slug'],
                'place_id'      => $place_id,
                'description'   => $e['description'],
                'metadata'      => json_encode( $e['metadata'] ),
                'ai_attributes' => json_encode( $e['ai_attributes'] ),
                'status'        => 'published',
            )
        );
        $inserted_ids[ $e['slug'] ] = (int) $wpdb->insert_id;
        echo "Inserted [{$e['type']}]: {$e['name']} (ID: {$wpdb->insert_id})\n";
    } else {
        $inserted_ids[ $e['slug'] ] = (int) $existing['id'];
        echo "Exists [{$e['type']}]: {$e['name']} (ID: {$existing['id']})\n";
    }
}

// Create Knowledge Graph relationship edges
if ( ! empty( $inserted_ids['kashi-vishwanath-temple'] ) && ! empty( $inserted_ids['sacred-river-ganga'] ) ) {
    $kashi_id = $inserted_ids['kashi-vishwanath-temple'];
    $ganga_id = $inserted_ids['sacred-river-ganga'];
    
    $edge_exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$t_relation}` WHERE source_entity_id = %d AND target_entity_id = %d", $kashi_id, $ganga_id ) );
    if ( ! $edge_exists ) {
        $wpdb->insert(
            $t_relation,
            array(
                'source_entity_id' => $kashi_id,
                'target_entity_id' => $ganga_id,
                'relation_type'    => 'located_on_river',
                'weight'           => 1.0,
            )
        );
        echo "Linked Graph Edge: Kashi Vishwanath -> located_on_river -> Ganga\n";
    }
}

echo "Knowledge Graph successfully enriched for Varanasi!\n";
