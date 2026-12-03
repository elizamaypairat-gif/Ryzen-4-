
<?php
error_log('RYZEN4 DB DROP-IN LOADED');
/**
 * RYZEN 4 - Secure MySQL connection using Aiven CA certificate.
 */

class Ryzen4_SSL_WPDB extends wpdb {

    public function db_connect( $allow_bail = true ) {

        $this->is_mysql = true;
        mysqli_report( MYSQLI_REPORT_OFF );

        $this->dbh = mysqli_init();

        $host    = $this->dbhost;
        $port    = null;
        $socket  = null;
        $is_ipv6 = false;

        $host_data = $this->parse_db_host( $this->dbhost );

        if ( $host_data ) {
            list( $host, $port, $socket, $is_ipv6 ) = $host_data;
        }

        if ( $is_ipv6 && extension_loaded( 'mysqlnd' ) ) {
            $host = "[$host]";
        }

        $ca_file = '/etc/secrets/ca.pem';

        if ( ! is_readable( $ca_file ) ) {
            $this->dbh = null;

            if ( $allow_bail ) {
                $this->bail( 'Aiven CA certificate not found or unreadable.', 'db_connect_fail' );
            }

            return false;
        }

        mysqli_ssl_set( $this->dbh, null, null, $ca_file, null, null );

        $flags = defined( 'MYSQL_CLIENT_FLAGS' ) ? MYSQL_CLIENT_FLAGS : 0;

        @mysqli_real_connect(
            $this->dbh,
            $host,
            $this->dbuser,
            $this->dbpassword,
            null,
            $port,
            $socket,
            $flags
        );

        if ( $this->dbh->connect_errno ) {
            error_log( 'RYZEN4 MYSQL ERROR (' . mysqli_connect_errno() . '): ' . mysqli_connect_error() );
            $this->dbh = null;

            if ( $allow_bail ) {
                $this->bail( '<h1>Error establishing a database connection</h1>', 'db_connect_fail' );
            }

            return false;
        }

        if ( ! $this->has_connected ) {
            $this->init_charset();
        }

        $this->has_connected = true;
        $this->set_charset( $this->dbh );
        $this->ready = true;
        $this->set_sql_mode();
        $this->select( $this->dbname, $this->dbh );

        return true;
    }
}

$wpdb = new Ryzen4_SSL_WPDB( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
