
<?php
error_log('RYZEN4 DB DROP-IN LOADED');

error_log(
    'RYZEN4 WPDB CLASS EXISTS: ' .
    (class_exists('wpdb') ? 'YES' : 'NO')
);


class Ryzen4_SSL_WPDB extends wpdb {

    public function db_connect( $allow_bail = true ) {
        error_log('RYZEN4 DB_CONNECT ENTERED');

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
        error_log('RYZEN4 CA FILE EXISTS: ' . (file_exists($ca_file) ? 'YES' : 'NO'));
error_log('RYZEN4 CA FILE READABLE: ' . (is_readable($ca_file) ? 'YES' : 'NO'));
error_log('RYZEN4 CA FILE SIZE: ' . (file_exists($ca_file) ? filesize($ca_file) : 'N/A'));

        if ( ! is_readable( $ca_file ) ) {
            error_log('RYZEN4 ERROR: CA FILE NOT FOUND');

            $this->dbh = null;

            if ( $allow_bail ) {
                $this->bail(
                    'Aiven CA certificate not found or unreadable.',
                    'db_connect_fail'
                );
            }

            return false;
        }

        mysqli_ssl_set( $this->dbh, null, null, $ca_file, null, null );

        $flags = defined( 'MYSQL_CLIENT_FLAGS' ) ? MYSQL_CLIENT_FLAGS : 0;

        error_log('RYZEN4: ABOUT TO CONNECT TO AIVEN');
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
        error_log('RYZEN4: MYSQL CONNECT ATTEMPT FINISHED');

        if ( $this->dbh->connect_errno ) {

            error_log(
                'RYZEN4 MYSQL ERROR (' .
                $this->dbh->connect_errno . '): ' .
                $this->dbh->connect_error
            );

            $this->dbh = null;

            if ( $allow_bail ) {
                $this->bail(
                    '<h1>Error establishing a database connection</h1>',
                    'db_connect_fail'
                );
            }

            return false;
        }

        error_log('RYZEN4 MYSQL CONNECTED');

        if ( ! $this->has_connected ) {
            $this->init_charset();
        }

        $this->has_connected = true;
        $this->set_charset( $this->dbh );
        $this->ready = true;
        $this->set_sql_mode();

        $this->select( $this->dbname, $this->dbh );

        if ( mysqli_errno( $this->dbh ) ) {
            error_log(
                'RYZEN4 DB SELECT ERROR (' .
                mysqli_errno( $this->dbh ) . '): ' .
                mysqli_error( $this->dbh )
            );
        } else {
            error_log('RYZEN4 DB SELECT OK');
        }

        return true;
    }
}

error_log(
    'RYZEN4 WP_SETUP_CONFIG: ' .
    (defined('WP_SETUP_CONFIG') ? 'YES' : 'NO')
);

error_log('RYZEN4: CREATING CUSTOM WPDB');

$wpdb = new Ryzen4_SSL_WPDB(
    DB_USER,
    DB_PASSWORD,
    DB_NAME,
    DB_HOST
);

error_log('RYZEN4: CUSTOM WPDB CREATED');
