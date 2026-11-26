#!/bin/sh
# MySQL corre esto SOLO la primera vez, cuando el volumen está vacío.
# Orden: estructura base -> migraciones (por fecha) -> datos de prueba.
# Para volver a cargar todo: docker compose down -v && docker compose up -d
set -e
for f in /database/schema-base/schema.sql /database/migrations/*.sql /database/semillas/*.sql; do
    [ -f "$f" ] || continue
    echo "Cargando $f"
    mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE" < "$f"
done
