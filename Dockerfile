FROM drupal:11-apache

# Drush untuk perintah CLI (di docker-compose ini dipasang manual lewat volume).
# Jika setup/ butuh modul lain, tambahkan di baris require ini.
RUN composer require drush/drush --no-interaction \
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
