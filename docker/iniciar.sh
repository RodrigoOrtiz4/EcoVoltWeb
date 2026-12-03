#!/bin/sh
# Arranque del contenedor de la web (Railway o cualquier Docker).
set -e

# Railway indica el puerto en PORT; Apache escucha ahí (80 si no hay PORT).
PUERTO="${PORT:-80}"
sed -ri "s/^Listen [0-9]+$/Listen ${PUERTO}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PUERTO}>/" /etc/apache2/sites-available/000-default.conf

exec "$@"
