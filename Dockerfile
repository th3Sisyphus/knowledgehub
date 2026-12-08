FROM drupal:11-apache

# Drush dan modul contrib yang dibutuhkan config/ (core.extension.yml).
# Modul lain yang hilang? Tambahkan di baris require ini.
RUN composer require --no-interaction \
      drush/drush \
      drupal/facets \
      drupal/metatag \
      drupal/scheduler \
      drupal/scheduler_content_moderation_integration \
      drupal/schema_metatag \
      drupal/search_api \
      drupal/simple_sitemap \
      drupal/token \
      drupal/pathauto \
    && ln -s /opt/drupal/vendor/bin/drush /usr/local/bin/drush

# Batas memori PHP sama seperti docker-compose.yml.
COPY php-memory.ini /usr/local/etc/php/conf.d/zz-memory.ini

# Kode repo masuk ke image (di compose ini berupa bind mount).
COPY config /opt/drupal/config
COPY modules /opt/drupal/web/modules/custom
COPY themes /opt/drupal/web/themes/custom
COPY setup /opt/drupal/setup

COPY railway-entrypoint.sh /usr/local/bin/railway-entrypoint.sh
RUN chmod +x /usr/local/bin/railway-entrypoint.sh

ENTRYPOINT ["railway-entrypoint.sh"]
CMD ["apache2-foreground"]