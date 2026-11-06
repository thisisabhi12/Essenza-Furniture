<?php

/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define('DB_NAME', 'essenza_db');

/** Database username */
define('DB_USER', 'root');

/** Database password */
define('DB_PASSWORD', '');

/** Database hostname */
define('DB_HOST', 'localhost');

/** Database charset to use in creating database tables. */
define('DB_CHARSET', 'utf8mb4');

/** The database collate type. Don't change this if in doubt. */
define('DB_COLLATE', '');

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define('AUTH_KEY',         'FHu[ s.86}7r^} x%F:W/NU|I&o|LU1k`(G3N^QMZ6G=F#&*(xOkpcU|#~-c5lw~');
define('SECURE_AUTH_KEY',  'F3sOC69?5IvQ~asYy|(8C.!&%]QQecNl0^f<od=e_n?VBsx)j8~381cMQ0l1C|QJ');
define('LOGGED_IN_KEY',    'G)~^>}tK0VImKLcBvMd:Wz5dfY7IMy!%~%#Cx}KGct@QQF`n1I3)d&[6w^4Egy%>');
define('NONCE_KEY',        'jyZZ0Ym>HfJ,j~o[RmQM-CH~QXo;)OZCjY!_4Y3>EbepIYW.MNjG.n ij_ds1Kx8');
define('AUTH_SALT',        'Wlv5W7~hC|~-&{mOKfrF-Ucg5zQ}biMYi)zj3)z77(Pr0=P$?RkoqV*#6BA{Ha:!');
define('SECURE_AUTH_SALT', '(yO(cVh1a6X5BHX$buVwP9n@FeHVDWI>%xq]|mA E?^xD3bs1ki(Fg}r@@O)I7P]');
define('LOGGED_IN_SALT',   'mFM~K_u(lImQ rYD)tEo?B~d.,~x{;+d*OI>] ajFJ}Y}vw]%Oxl w7V?_tDq^7p');
define('NONCE_SALT',       'phf&d.xo9Xp:$G?rZZKK1Jol{DD$l9`$Jsw1!Cd~UEv3`MAu%Vy/:R=x3[&fYIqa');

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define('WP_DEBUG', false);

/* Add any custom values between this line and the "stop editing" line. */

/**
 * Essenza Furniture Pty Ltd - Stripe Gateway Credentials
 * Environment-level configuration supporting live & test mode switching.
 */
if (! defined('STRIPE_LIVE_PUBLISHABLE_KEY')) {
    define('STRIPE_LIVE_PUBLISHABLE_KEY', getenv('STRIPE_LIVE_PUBLISHABLE_KEY') ?: '');
}
if (! defined('STRIPE_LIVE_SECRET_KEY')) {
    define('STRIPE_LIVE_SECRET_KEY', getenv('STRIPE_LIVE_SECRET_KEY') ?: '');
}
if (! defined('STRIPE_TEST_PUBLISHABLE_KEY')) {
    define('STRIPE_TEST_PUBLISHABLE_KEY', getenv('STRIPE_TEST_PUBLISHABLE_KEY') ?: 'pk_test_51EssenzaFurnitureAU0001LiveMockKey');
}
if (! defined('STRIPE_TEST_SECRET_KEY')) {
    define('STRIPE_TEST_SECRET_KEY', getenv('STRIPE_TEST_SECRET_KEY') ?: 'sk_test_51EssenzaFurnitureAU0001LiveMockSecret');
}
if (! defined('STRIPE_WEBHOOK_SECRET')) {
    define('STRIPE_WEBHOOK_SECRET', getenv('STRIPE_WEBHOOK_SECRET') ?: '');
}



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if (! defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
