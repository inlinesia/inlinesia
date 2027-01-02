#!/usr/bin/env bash
# Jalankan sekali dari mesin lokal:
#   bash scripts/install-server-auto-deploy.sh
#
# Membuat repo bare di server sebagai push URL kedua. Setiap `git push origin master`
# akan mengirim ke GitHub DAN ke server; hook post-receive menarik kode, menjalankan
# migrasi/cache Laravel, dan menyalin artefak frontend yang sudah di-build lokal.
# Untuk perubahan frontend, build dan unggah public/build ke server sebelum push.
set -euo pipefail

HOST=kilat
BARE=/home/kilatsch/deploy-inlinesia.git
PUSH_URL="$HOST:$BARE"
REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
HOOK="$REPO_ROOT/deploy/post-receive"

echo "Menyiapkan repo bare di $HOST:$BARE ..."
ssh "$HOST" "mkdir -p '$BARE' && git init --bare '$BARE' >/dev/null && echo OK"

echo "Menginstall hook post-receive ..."
scp "$HOOK" "$HOST:$BARE/hooks/post-receive"
ssh "$HOST" "chmod +x '$BARE/hooks/post-receive' && echo OK"

echo "Menambahkan push URL kedua ke remote origin ..."
cd "$REPO_ROOT"
while git remote get-url --push --all origin | grep -Fqx "$PUSH_URL"; do
    git remote set-url --delete --push origin "$PUSH_URL"
done
git remote set-url --add --push origin "$PUSH_URL"

echo "Konfigurasi remote sekarang:"
git remote -v

echo "Selesai. Untuk perubahan frontend, unggah public/build hasil build lokal sebelum git push origin master."
