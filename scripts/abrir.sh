#!/usr/bin/env bash
# Liga o banco e o aplicativo e abre a demonstração. Só este computador consegue acessar.
set -euo pipefail
R="$(cd "$(dirname "$0")/.." && pwd)"; cd "$R"
senha=$(grep ^DB_PASSWORD= sistema/.env | cut -d= -f2)
podman image exists fisioxtreme-php || podman build -t fisioxtreme-php ambiente
if ! podman pod exists fisioxtreme; then
  podman pod create --name fisioxtreme -p 127.0.0.1:8100:8100 >/dev/null
  podman run -d --pod fisioxtreme --name fisio-banco -e MYSQL_RANDOM_ROOT_PASSWORD=1 -e MYSQL_DATABASE=fisio -e MYSQL_USER=fisio -e MYSQL_PASSWORD="$senha" -v fisioxtreme-banco:/var/lib/mysql docker.io/library/mysql:8.4 --performance-schema=OFF --innodb-buffer-pool-size=64M --skip-log-bin >/dev/null
  podman run -d --pod fisioxtreme --name fisio-app -v "$R/sistema":/app:z fisioxtreme-php php artisan serve --host=0.0.0.0 --port=8100 --no-reload >/dev/null
else podman pod start fisioxtreme >/dev/null; fi
printf 'Ligando'
for _ in $(seq 90); do podman exec fisio-banco mysqladmin ping -h127.0.0.1 -ufisio -p"$senha" --silent >/dev/null 2>&1 && break; printf .; sleep 1; done
podman exec fisio-app php artisan migrate --force --no-interaction >/dev/null
[ "$(podman exec fisio-app php artisan tinker --execute='echo App\Models\User::count();' | tail -1)" = 0 ] && podman exec fisio-app php artisan db:seed --force
for _ in $(seq 20); do curl -fs -o /dev/null http://localhost:8100/up && break; sleep 1; done
echo; echo "Pronto: http://localhost:8100"
[ "${1:-}" = --sem-abrir ] || xdg-open http://localhost:8100 >/dev/null 2>&1 || true
