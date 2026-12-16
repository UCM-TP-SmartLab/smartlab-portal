#!/usr/bin/env bash
# Zostaví balík na nahratie na WebSupport (frontend + PHP API) do hosting-upload/.
#
#   hosting-upload/
#   ├── public/        <- koreň webu (vlastný koreňový adresár subdomény)
#   │   ├── ...        <- statický frontend z dist/smartlab/browser
#   │   ├── .htaccess  <- deploy/.htaccess
#   │   └── api/       <- backend/public: index.php + .htaccess
#   ├── app/           <- backend/app, zvonku nedostupné
#   ├── .htaccess      <- zakáže .env, keby koreň webu ostal nastavený zle
#   └── .env.example   <- deploy/backend.env.example; na hostingu ako .env
#
# Použitie (po npm run build):
#   bash scripts/package-hosting.sh [dist-priečinok] [výstupný-priečinok]
# Postup nasadenia: docs/websupport-nasadenie.md
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
dist="${1:-$root/dist/smartlab/browser}"
out="${2:-$root/hosting-upload}"

case "$out" in
  "" | "/" | "$root" | "$root/")
    echo "Neplatný výstupný priečinok: '$out'" >&2
    exit 1
    ;;
esac

for f in domov/index.html 404.html; do
  if [ ! -f "$dist/$f" ]; then
    echo "Chýba $dist/$f – najprv spustite npm run build." >&2
    exit 1
  fi
done

rm -rf "$out"
mkdir -p "$out/public/api"

# Frontend a jeho .htaccess (pekné URL, 404).
cp -R "$dist/." "$out/public/"
cp "$root/deploy/.htaccess" "$out/public/.htaccess"

# Vstupný bod API. index.php si app/ a .env nájde o dva priečinky vyššie.
cp "$root/backend/public/index.php" "$root/backend/public/.htaccess" "$out/public/api/"

# Aplikačný kód mimo koreňa webu.
cp -R "$root/backend/app" "$out/app"
find "$out/app" -name .gitkeep -delete

# Poistka pre prípad, že by sa app/ alebo .env predsa dostali na web.
cat > "$out/app/.htaccess" <<'EOF'
Require all denied
EOF
cat > "$out/.htaccess" <<'EOF'
<Files ".env">
    Require all denied
</Files>
EOF

cp "$root/deploy/backend.env.example" "$out/.env.example"

# Kontrola výsledku.
for f in public/domov/index.html public/404.html public/.htaccess \
  public/api/index.php public/api/.htaccess app/Core/Router.php \
  app/.htaccess .htaccess .env.example; do
  if [ ! -e "$out/$f" ]; then
    echo "V balíku chýba $f" >&2
    exit 1
  fi
done
if [ -n "$(find "$out" -name .env -print -quit)" ]; then
  echo "Balík nesmie obsahovať súbor .env" >&2
  exit 1
fi

echo "Balík pre hosting: $out ($(find "$out" -type f | wc -l | tr -d ' ') súborov)"
