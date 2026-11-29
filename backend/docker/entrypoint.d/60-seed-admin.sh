#!/bin/sh
# Render (offre gratuite) n'a pas de terminal : le compte admin est créé au démarrage.
# Ne fait rien si ADMIN_PASSWORD est vide. Retirez cette variable sur Render après la première connexion.
if [ -n "$ADMIN_PASSWORD" ]; then
  echo "EMS : création ou mise à jour du compte administrateur"
  php /var/www/html/artisan db:seed --force --no-interaction
fi
