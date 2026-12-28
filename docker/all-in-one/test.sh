#!/bin/sh
# Starts the image the way Unraid does, and checks that everything in it works.
set -eu

image="${1:-playscript-all-in-one}"
name="all-in-one-test-$$"
volume="$name"
trap 'docker rm -f "$name" > /dev/null 2>&1; docker volume rm "$volume" > /dev/null 2>&1' EXIT

run() {
    docker run -d --name "$name" --shm-size=256m -e PUID=99 -e PGID=100 -e APP_URL=http://localhost:8080 \
        -e TRUSTED_PROXIES= -e MAIL_HOST= -v "$volume:/app/storage" "$image" > /dev/null

    for _ in $(seq 60); do
        docker exec "$name" curl -fsS -o /dev/null http://localhost/up 2> /dev/null && return
        sleep 1
    done

    docker logs "$name"
    exit 1
}

inside() {
    docker exec "$name" "$@"
}

artisan() {
    inside setpriv --reuid=www-data --regid=www-data --init-groups php artisan "$@"
}

run
echo 'web: answers'

for _ in $(seq 30); do
    inside curl -fsS http://127.0.0.1:5000/ > /dev/null 2>&1 && break
    sleep 1
done
inside sh -c 'curl -fsS -d "{\"model\":\"pim\",\"text\":\"Goedenavond.\"}" http://127.0.0.1:5000/ | head -c 4' | grep -q RIFF
echo 'voices: speaks'

[ "$(inside supervisorctl -c /etc/supervisor/all-in-one.conf status | grep -c RUNNING)" = 4 ]
echo 'supervisor: four programs run'

echo 'Lang-genoeg-wachtwoord-1' | docker exec -i "$name" create-admin --email=test@example.com --name=Test > /dev/null
[ "$(artisan tinker --execute='echo App\Models\User::where("can_create_productions", true)->count();')" = 1 ]
echo 'admin: made'

artisan tinker --execute='Artisan::queue("inspire");' > /dev/null
for _ in $(seq 20); do
    left="$(artisan tinker --execute='echo DB::table("jobs")->count() + DB::table("failed_jobs")->count();')"
    [ "$left" = 0 ] && break
    sleep 1
done
[ "$left" = 0 ]
echo 'queue: works'

[ "$(inside stat -c '%u:%g' /app/storage/app/database.sqlite)" = 99:100 ]
[ "$(inside sh -c 'find /app/storage ! -user 99 | wc -l')" = 0 ]
echo 'files: belong to 99:100'

key="$(inside cat /app/storage/app/key)"
docker stop -t 60 "$name" > /dev/null
[ "$(docker inspect -f '{{.State.ExitCode}}' "$name")" = 0 ]
docker rm "$name" > /dev/null
run
[ "$(inside cat /app/storage/app/key)" = "$key" ]
[ "$(artisan tinker --execute='echo App\Models\User::count();')" = 1 ]
echo 'restart: keeps the key and the data'
