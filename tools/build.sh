#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
export LC_ALL=C TZ=UTC
plugin=c0dx-wp-longread-navigator
commit=$(git rev-parse --verify "${1:-HEAD}^{commit}")
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
mapfile -t files < <(git show "$commit:tools/package-files.txt")
if [[ ${#files[@]} -eq 0 ]]; then
    echo 'Empty package manifest' >&2
    exit 1
fi
for file in "${files[@]}"; do
    if [[ ! "$file" =~ ^[a-zA-Z0-9._/-]+$ || "$file" == /* || "$file" == -* || "$file" == *..* || "$file" == */ || "$file" == LICENSE ]]; then
        echo "Invalid package path: $file" >&2
        exit 1
    fi
done
sources=("${files[@]/#/$plugin/}")
git archive --format=tar "$commit" -- LICENSE "${sources[@]}" | tar -xf - -C "$stage"
for path in LICENSE "${sources[@]}"; do
    [[ -f "$stage/$path" && ! -L "$stage/$path" ]] || { echo "Missing/non-regular file: $path" >&2; exit 1; }
done
cp -p "$stage/LICENSE" "$stage/$plugin/LICENSE"
main="$stage/$plugin/$plugin.php"
version=$(sed -nE 's/^ \* Version:[[:space:]]+([^[:space:]]+).*$/\1/p' "$main")
[[ -n "$version" ]]
grep -Fx "Stable tag: $version" "$stage/$plugin/readme.txt"
grep -F "define('C0DX_WLN_VERSION', '$version');" "$main"
(
    cd "$stage"
    zip -q -X package.zip "$plugin/LICENSE" "${sources[@]}"
)
unzip -tq "$stage/package.zip"
diff -u <(printf '%s\n' "$plugin/LICENSE" "${sources[@]}" | sort) <(unzip -Z1 "$stage/package.zip" | sort)
for path in "$plugin/LICENSE" "${sources[@]}"; do
    unzip -p "$stage/package.zip" "$path" | cmp - "$stage/$path"
done
mkdir -p build
mv "$stage/package.zip" "build/$plugin.zip"
echo "Built $plugin $version from $commit"
sha256sum "build/$plugin.zip"
