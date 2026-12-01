#!/bin/sh
# Creates a separate database for the Pest test suite (runs only on first volume init).
set -e
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-SQL
    CREATE DATABASE testing OWNER "$POSTGRES_USER";
SQL
