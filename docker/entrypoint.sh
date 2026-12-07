#!/bin/sh
# Prepare storage, run idempotent migrations, ensure the first admin exists, then start Apache.
set -e

mkdir -p storage/database storage/logs storage/sessions
chown -R www-data:www-data storage

# Retry migrations while a separate database container starts up.
tries=0
until su -s /bin/sh www-data -c "php bin/migrate.php"; do
    tries=$((tries + 1))
    if [ "$tries" -ge 20 ]; then
        echo "Database not reachable, giving up." >&2
        exit 1
    fi
    echo "Waiting for database... ($tries)"
    sleep 3
done

if [ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASSWORD" ]; then
    su -s /bin/sh www-data -c "php bin/seed.php"
fi

# Personal-data retention clean-up (also runs once a day from the app). A failure here must not
# stop the website from starting.
su -s /bin/sh www-data -c "php bin/retention.php" || echo "Retention clean-up failed; it will retry later." >&2

exec "$@"
