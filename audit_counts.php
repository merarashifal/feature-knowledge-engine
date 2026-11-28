<?php
require_once 'C:/xampp/htdocs/merarashifal/wp-load.php';
global $wpdb;

$data = array(
    'countries' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM af_ake_country' ),
    'states'    => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM af_ake_state' ),
    'districts' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM af_ake_district' ),
    'places'    => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM af_ake_place' ),
    'aliases'   => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM af_ake_place_alias' ),
    'entities'  => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM af_ake_entity' ),
    'relations' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM af_ake_entity_relation' ),
);

echo json_encode( $data, JSON_PRETTY_PRINT ) . "\n";
