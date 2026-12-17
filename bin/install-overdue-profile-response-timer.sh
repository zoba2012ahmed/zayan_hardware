#!/usr/bin/env bash
set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "Run this installer with sudo: sudo bash bin/install-overdue-profile-response-timer.sh" >&2
    exit 1
fi

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP_BIN="${PHP_BIN:-/opt/lampp/bin/php}"
UNIT_DIR="/etc/systemd/system"

if [[ ! -x "${PHP_BIN}" ]]; then
    echo "PHP CLI not found at ${PHP_BIN}; set PHP_BIN to the XAMPP PHP executable." >&2
    exit 1
fi
if [[ ! -f "${PROJECT_ROOT}/.env" ]]; then
    echo "Project .env is missing; configure the database before enabling the scheduler." >&2
    exit 1
fi

install -d -m 0755 "${UNIT_DIR}"
sed -e "s|@PROJECT_ROOT@|${PROJECT_ROOT}|g" -e "s|@PHP_BIN@|${PHP_BIN}|g" \
    "${PROJECT_ROOT}/deploy/systemd/zayan-overdue-profile-responses.service" \
    > "${UNIT_DIR}/zayan-overdue-profile-responses.service"
install -m 0644 "${UNIT_DIR}/zayan-overdue-profile-responses.service" "${UNIT_DIR}/zayan-overdue-profile-responses.service"
install -m 0644 "${PROJECT_ROOT}/deploy/systemd/zayan-overdue-profile-responses.timer" \
    "${UNIT_DIR}/zayan-overdue-profile-responses.timer"

systemctl daemon-reload
systemctl enable --now zayan-overdue-profile-responses.timer
systemctl list-timers --all zayan-overdue-profile-responses.timer
