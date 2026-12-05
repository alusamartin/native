<?php
/**
 * Whether this process may create or alter schema.
 *
 * Runtime requests load db-config.php, which sets DB_RUNTIME_SCHEMA to false.
 * The CLI migration opens a privileged connection and sets it to true before
 * including the schema helpers.
 */
if (!function_exists('db_runtime_schema_allowed')) {
    function db_runtime_schema_allowed()
    {
        return !defined('DB_RUNTIME_SCHEMA') || (bool) DB_RUNTIME_SCHEMA;
    }
}
