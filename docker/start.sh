#!/bin/sh
# Runs each time the container starts: check the settings, make the folders, update the tables, start Apache.
set -eu

stop() { echo "STOP: $1" >&2; exit 1; }

case "${APP_KEY:-}" in base64:?*) ;; *) stop "APP_KEY is missing. Add it to the environment variables (it starts with base64:)." ;; esac
case "${APP_URL:-}" in https://?*) ;; *) stop "APP_URL is missing or has no https:// in front. Add it to the environment variables, for example https://health.example.com" ;; esac
export APP_URL="${APP_URL%/}"

# Without a volume, certificates and logins would be gone after the next update.
grep -q ' /app/storage ' /proc/self/mountinfo || stop "Nothing is kept. Add persistent storage (a volume) with the path /app/storage."
mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/logs 2>/dev/null \
  && [ -w storage/framework/sessions ] || stop "The app may not write to /app/storage. On the server: chown -R 33:33 on that volume."
mkdir -p "$VIEW_COMPILED_PATH"

# With the key of a mail service the app sends real mails. Without it the mails are thrown away, and the pages say so.
if [ -n "${MAIL_PASSWORD:-}" ]; then export MAIL_MAILER=smtp; else export MAIL_MAILER=array; fi
export MAIL_PORT=465 MAIL_SCHEME=smtps
case "${MAIL_USERNAME:-}" in
  *@[Gg]mail.com) export MAIL_HOST=smtp.gmail.com MAIL_FROM_ADDRESS="$MAIL_USERNAME"; MAIL_PASSWORD=$(printf %s "$MAIL_PASSWORD" | tr -d ' '); export MAIL_PASSWORD ;;     # Google shows the password with spaces
  *) export MAIL_HOST="${MAIL_HOST:-smtp.resend.com}" MAIL_FROM_ADDRESS="${MAIL_FROM_ADDRESS:-no-reply@${APP_URL#https://}}" ;;
esac

php artisan migrate --force
php artisan optimize
php artisan doctors:sample || true                          # invented doctors, or none when SAMPLE_DOCTORS=false

# Laravel's own timetable: reminders every minute, old practice rooms every hour (routes/console.php)
(while sleep 60; do php artisan schedule:run --quiet || true; done) &

exec apache2-foreground
