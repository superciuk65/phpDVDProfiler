#!/usr/bin/env bash
# Build a flat update ZIP without inheriting private checkout permissions.
set -euo pipefail
umask 022
cd "$(git rev-parse --show-toplevel)"
if (( $# < 2 )) || [[ $1 != *.zip || -e $1 || -L $1 ]]; then
    echo "Usage: bash packaging/patch.sh NEW.zip tracked-file ..." >&2
    exit 1
fi
out=$(realpath "$1")
shift
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
for path in "$@"; do
    case "/$path/" in
        //*|*/../*|*/./*|*/localsiteconfig.php/|*/.install.lock/|*/siteconfig.php/|/-*) exit 1 ;;
    esac
    git --literal-pathspecs ls-files --error-unmatch -- "$path" >/dev/null
    [[ -f $path && ! -L $path ]]
    install -D -m 0644 -- "$path" "$tmp/$path"
done
cd "$tmp"
zip -Xq "$out" "$@"
unzip -tq "$out"
zipinfo -l "$out" | awk '/^-/ { if ($1 != "-rw-r--r--") exit 1; count++ } END { if (!count) exit 1 }'
