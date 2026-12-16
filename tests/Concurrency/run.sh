#!/usr/bin/env bash
# Prueba de concurrencia REAL (SQLite en memoria no reproduce carreras).
# Uso: DB_HOST=127.0.0.1 DB_PORT=3308 DB_DATABASE=sabora DB_USERNAME=root DB_PASSWORD=... tests/Concurrency/run.sh [N]
# DESTRUCTIVO: ejecuta migrate:fresh --seed sobre la base indicada. Usar solo una base de desarrollo/staging.
set -euo pipefail
cd "$(dirname "$0")/../.."
N="${1:-8}"
export APP_ENV=local DB_CONNECTION=mysql APP_KEY="${APP_KEY:-base64:$(openssl rand -base64 32)}"

php artisan migrate:fresh --seed --force >/dev/null
run() { local out; out=$(mktemp -d); for i in $(seq 1 "$N"); do php tests/Concurrency/race.php "$@" > "$out/$i" & done; wait; cat "$out"/* | sort | uniq -c; rm -rf "$out"; }
sql() { php artisan tinker --execute="echo $1;" 2>/dev/null | tail -1; }

echo "== $N procesos abriendo la misma mesa"; run open
echo "pedidos activos en la mesa: $(sql 'App\Models\Order::query()->withoutGlobalScopes()->where("status","!=","cerrado")->count()')   (esperado: 1)"
OID=$(sql 'App\Models\Order::query()->withoutGlobalScopes()->max("id")')
php artisan tinker --execute='$a=App\Models\User::where("email","admin@sabora.test")->first(); auth()->setUser($a); App\Support\Tenancy\TenantContext::setTenantId($a->tenant_id); app(App\Domain\Order\OrderService::class)->addItem(App\Models\Order::find('"$OID"'), App\Models\Product::first(), 2);' >/dev/null 2>&1
echo "== $N procesos enviando a cocina el pedido $OID"; run send "$OID"
echo "comandas: $(sql 'App\Models\KitchenTicket::query()->withoutGlobalScopes()->count()')   (esperado: 1)"
echo "== $N procesos cobrando el pedido $OID"; run charge "$OID"
echo "pagos: $(sql 'App\Models\Payment::query()->withoutGlobalScopes()->count()')   (esperado: 1)"
