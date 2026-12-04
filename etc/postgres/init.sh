#!/bin/sh
# Se ejecuta solo al crear el volumen de Postgres por primera vez:
# crea la base de datos que usan las pruebas automatizadas.
set -e

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-SQL
    CREATE DATABASE ${POSTGRES_DB}_testing OWNER ${POSTGRES_USER};
SQL
