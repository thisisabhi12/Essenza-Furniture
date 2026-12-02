<?php
/**
 * Reusable CLI Database Assertion & Cleanup Helper for Essenza E2E Tests
 * Run via: php tests/e2e/db-helper.php <command> [args...]
 */
if ( php_sapi_name() !== 'cli' ) {
    exit( 1 );
}

require_once dirname( __DIR__, 2 ) . '/wp-load.php';

$cmd = $argv[1] ?? '';

switch ( $cmd ) {
    case 'auth_cookies':
        $user_id    = isset( $argv[2] ) ? absint( $argv[2] ) : 1;
        $expiration = time() + 3600;
        $manager    = WP_Session_Tokens::get_instance( $user_id );
        $token      = $manager->create( $expiration );
        echo json_encode( [
            'auth_name'      => AUTH_COOKIE,
            'auth_val'       => wp_generate_auth_cookie( $user_id, $expiration, 'auth', $token ),
            'logged_in_name' => LOGGED_IN_COOKIE,
            'logged_in_val'  => wp_generate_auth_cookie( $user_id, $expiration, 'logged_in', $token ),
        ] );
        break;

    case 'assert_product':
        $pid = absint( $argv[2] ?? 0 );
        $p   = wc_get_product( $pid );
        if ( ! $p ) {
            echo json_encode( [ 'exists' => false ] );
            break;
        }
        echo json_encode( [
            'exists'      => true,
            'id'          => $pid,
            'title'       => $p->get_name(),
            'price'       => $p->get_price(),
            'origin_type' => get_post_meta( $pid, '_essenza_origin_type', true ),
            'status'      => get_post_status( $pid ),
        ] );
        break;

    case 'assert_order':
        $oid   = absint( $argv[2] ?? 0 );
        $order = wc_get_order( $oid );
        if ( ! $order ) {
            echo json_encode( [ 'exists' => false ] );
            break;
        }
        $shipments = $order->get_meta( '_essenza_shipments' ) ?: [];
        echo json_encode( [
            'exists'           => true,
            'id'               => $oid,
            'status'           => $order->get_status(),
            'total'            => $order->get_total(),
            'currency'         => $order->get_currency(),
            'stripe_intent_id' => $order->get_meta( '_stripe_intent_id' ),
            'shipments'        => $shipments,
        ] );
        break;

    case 'assert_user':
        $email = sanitize_email( $argv[2] ?? '' );
        $u     = get_user_by( 'email', $email );
        echo json_encode( [
            'exists' => (bool) $u,
            'id'     => $u ? $u->ID : 0,
            'roles'  => $u ? $u->roles : [],
        ] );
        break;

    case 'cleanup_product':
        $pid = absint( $argv[2] ?? 0 );
        if ( $pid && 'product' === get_post_type( $pid ) ) {
            wp_delete_post( $pid, true );
        }
        echo json_encode( [ 'deleted' => $pid ] );
        break;

    case 'cleanup_order':
        $oid   = absint( $argv[2] ?? 0 );
        $order = wc_get_order( $oid );
        if ( $order ) {
            $order->delete( true );
        }
        echo json_encode( [ 'deleted' => $oid ] );
        break;

    case 'cleanup_user':
        require_once ABSPATH . 'wp-admin/includes/user.php';
        $email = sanitize_email( $argv[2] ?? '' );
        $u     = get_user_by( 'email', $email );
        if ( $u && (int) $u->ID !== 1 ) {
            wp_delete_user( $u->ID );
        }
        echo json_encode( [ 'deleted' => $u ? $u->ID : 0 ] );
        break;

    default:
        fwrite( STDERR, "Unknown command: $cmd\n" );
        exit( 1 );
}
