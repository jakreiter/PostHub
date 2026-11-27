#!/usr/bin/env bash
# Skrót do uruchamiania poleceń w działającym kontenerze usługi php.
# Powstał po błędzie Git „detected dubious ownership” podczas composer audit:
# polecenia działają z UID/GID użytkownika hosta, czyli właściciela repozytorium,
# zamiast jako root. Tworzone pliki również pozostają własnością tego użytkownika.
#
# Użycie: ./docker_php.sh polecenie [argumenty...]
# Przykłady:
#   ./docker_php.sh composer audit
#   ./docker_php.sh composer install
#   ./docker_php.sh php bin/console cache:clear
#   ./docker_php.sh yarn encore dev
# Polecenie i argumenty podawaj osobno, bez cudzysłowu wokół całej komendy.
# Argument zawierający spacje obejmij cudzysłowem jak w zwykłym poleceniu powłoki.
# Skrypt działa także spoza katalogu projektu; wymaga uruchomionej usługi php.
# Korzysta z .env.local i wyłącza TTY (-T), więc nadaje się do automatyzacji.
# Cache Composera trafia do /tmp/composer-cache-<UID>, bo użytkownik wskazany
# przez UID może mieć HOME=/ i nie mieć prawa zapisu do domyślnego /.cache.
# Cache jest współdzielony między wywołaniami i znika po odtworzeniu kontenera.
set -Eeuo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")"

if [[ $# -eq 0 ]]; then
    echo "Użycie: $0 polecenie [argumenty...]" >&2
    exit 1
fi

exec docker compose --env-file .env.local exec -T \
    --user "$(id -u):$(id -g)" \
    -e "COMPOSER_CACHE_DIR=/tmp/composer-cache-$(id -u)" php "$@"
