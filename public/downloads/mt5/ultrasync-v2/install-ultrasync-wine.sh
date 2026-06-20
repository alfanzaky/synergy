#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" >/dev/null 2>&1 && pwd)"
PACKAGE_ROOT="$SCRIPT_DIR"
EA_FILE="$PACKAGE_ROOT/webhookdata_v2_optimized.mq5"
INCLUDE_DIR="$PACKAGE_ROOT/Include/ultrade"
TARGET_PATH=""
DRY_RUN=0
OPEN_TARGET=0

print_help() {
    cat <<'HELP'
UltraSync v2 Wine/Linux installer

Usage:
  ./install-ultrasync-wine.sh [--target "/path/to/MQL5"] [--dry-run] [--open]

Options:
  --target PATH   Use a specific MT5 folder. PATH may be the MQL5 folder,
                  the MQL5/Experts folder, or the terminal folder containing MQL5.
  --dry-run       Print what would be copied without changing files.
  --open          Open the target MQL5 folder with xdg-open after install.
  --help          Show this help.

This script does not use sudo and does not compile the EA automatically.
HELP
}

log() {
    printf '%s\n' "$*"
}

fail() {
    printf 'Error: %s\n' "$*" >&2
    exit 1
}

run() {
    if [[ "$DRY_RUN" -eq 1 ]]; then
        printf '[dry-run] '
        printf '%q ' "$@"
        printf '\n'
        return 0
    fi

    "$@"
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --target)
            [[ $# -ge 2 ]] || fail "--target requires a path"
            TARGET_PATH="$2"
            shift 2
            ;;
        --dry-run)
            DRY_RUN=1
            shift
            ;;
        --open)
            OPEN_TARGET=1
            shift
            ;;
        --help|-h)
            print_help
            exit 0
            ;;
        *)
            fail "Unknown option: $1"
            ;;
    esac
done

[[ -f "$EA_FILE" ]] || fail "Missing EA file: $EA_FILE"
[[ -d "$INCLUDE_DIR" ]] || fail "Missing include folder: $INCLUDE_DIR"

normalize_target() {
    local raw="$1"
    local path="${raw/#\~/$HOME}"

    if [[ -d "$path/MQL5" ]]; then
        path="$path/MQL5"
    elif [[ "$(basename "$path")" == "Experts" && -d "$(dirname "$path")/Include" ]]; then
        path="$(dirname "$path")"
    fi

    [[ "$(basename "$path")" == "MQL5" ]] || return 1
    [[ -d "$path/Experts" ]] || return 1
    [[ -d "$path/Include" ]] || return 1

    cd "$path" >/dev/null 2>&1
    pwd
}

add_prefix_candidate() {
    local path="$1"
    [[ -n "$path" ]] || return 0
    [[ -d "$path" ]] || return 0

    cd "$path" >/dev/null 2>&1 && pwd
}

find_mt5_targets() {
    local -a prefixes=()
    local prefix

    if [[ -n "${WINEPREFIX:-}" ]]; then
        prefix="$(add_prefix_candidate "$WINEPREFIX" || true)"
        [[ -n "$prefix" ]] && prefixes+=("$prefix")
    fi

    for candidate in "$HOME/.wine" "$HOME/.mt5"; do
        prefix="$(add_prefix_candidate "$candidate" || true)"
        [[ -n "$prefix" ]] && prefixes+=("$prefix")
    done

    shopt -s nullglob
    for candidate in \
        "$HOME"/.local/share/wineprefixes/* \
        "$HOME"/.local/share/bottles/bottles/* \
        "$HOME"/.PlayOnLinux/wineprefix/* \
        "$HOME"/Games/* \
        "$HOME"/.var/app/*/.wine; do
        prefix="$(add_prefix_candidate "$candidate" || true)"
        [[ -n "$prefix" ]] && prefixes+=("$prefix")
    done
    shopt -u nullglob

    if [[ "${#prefixes[@]}" -eq 0 ]]; then
        return 0
    fi

    printf '%s\n' "${prefixes[@]}" \
        | awk '!seen[$0]++' \
        | while IFS= read -r prefix_path; do
            find "$prefix_path" -type d -path '*/MetaQuotes/Terminal/*/MQL5/Experts' -print 2>/dev/null || true
            find "$prefix_path" -type d -path '*/MQL5/Experts' -print 2>/dev/null || true
        done \
        | while IFS= read -r experts_path; do
            local mql5_path
            mql5_path="$(dirname "$experts_path")"
            [[ -d "$mql5_path/Include" ]] && printf '%s\n' "$mql5_path"
        done \
        | awk '!seen[$0]++'
}

choose_target() {
    local -a targets=("$@")
    local choice

    if [[ "${#targets[@]}" -eq 1 ]]; then
        printf '%s\n' "${targets[0]}"
        return 0
    fi

    printf '%s\n' "Multiple MT5 data folders found:" >&2
    local i
    for i in "${!targets[@]}"; do
        printf '  %d) %s\n' "$((i + 1))" "${targets[$i]}" >&2
    done

    printf 'Choose target folder number: ' >&2
    read -r choice

    [[ "$choice" =~ ^[0-9]+$ ]] || fail "Invalid selection"
    [[ "$choice" -ge 1 && "$choice" -le "${#targets[@]}" ]] || fail "Selection out of range"

    printf '%s\n' "${targets[$((choice - 1))]}"
}

print_manual_help() {
    cat <<'HELP'
No MT5 Wine data folder was found automatically.

Try this:
  1. Open MT5.
  2. Click File > Open Data Folder.
  3. Open the MQL5 folder.
  4. Rerun this script with:
     ./install-ultrasync-wine.sh --target "/path/to/MQL5"

Manual copy fallback:
  - Copy webhookdata_v2_optimized.mq5 to MQL5/Experts/
  - Copy Include/ultrade/ to MQL5/Include/ultrade/
HELP
}

MQL5_TARGET=""

if [[ -n "$TARGET_PATH" ]]; then
    MQL5_TARGET="$(normalize_target "$TARGET_PATH")" || fail "Invalid --target path. Use MQL5, MQL5/Experts, or the terminal folder containing MQL5."
else
    mapfile -t FOUND_TARGETS < <(find_mt5_targets)

    if [[ "${#FOUND_TARGETS[@]}" -eq 0 ]]; then
        print_manual_help
        exit 1
    fi

    MQL5_TARGET="$(choose_target "${FOUND_TARGETS[@]}")"
fi

EXPERTS_TARGET="$MQL5_TARGET/Experts"
INCLUDE_TARGET="$MQL5_TARGET/Include/ultrade"
BACKUP_ROOT="$MQL5_TARGET/.ultrasync-backup/$(date +%Y%m%d-%H%M%S)"
BACKUP_CREATED=0

log "Installing UltraSync v2 into:"
log "  $MQL5_TARGET"

backup_path() {
    local source_path="$1"
    local backup_name="$2"

    [[ -e "$source_path" ]] || return 0

    if [[ "$BACKUP_CREATED" -eq 0 ]]; then
        run mkdir -p "$BACKUP_ROOT"
        BACKUP_CREATED=1
    fi

    run cp -a "$source_path" "$BACKUP_ROOT/$backup_name"
}

backup_path "$EXPERTS_TARGET/webhookdata_v2_optimized.mq5" "webhookdata_v2_optimized.mq5"
backup_path "$INCLUDE_TARGET" "ultrade"

run mkdir -p "$EXPERTS_TARGET"
run mkdir -p "$INCLUDE_TARGET"
run cp "$EA_FILE" "$EXPERTS_TARGET/webhookdata_v2_optimized.mq5"
run cp -a "$INCLUDE_DIR/." "$INCLUDE_TARGET/"

log ""
log "UltraSync v2 installed successfully."
log "EA destination:"
log "  $EXPERTS_TARGET/webhookdata_v2_optimized.mq5"
log "Include destination:"
log "  $INCLUDE_TARGET"

if [[ "$BACKUP_CREATED" -eq 1 ]]; then
    log "Backup created:"
    log "  $BACKUP_ROOT"
else
    log "Backup created: none needed"
fi

cat <<'NEXT'

Next steps:
  1. Open MT5.
  2. Press F4 or open MetaEditor.
  3. Open Experts/webhookdata_v2_optimized.mq5.
  4. Click Compile.
  5. Enable Algo Trading.
  6. Enable WebRequest:
     Tools > Options > Expert Advisors > Allow WebRequest for listed URL
  7. Add app base URL, for example:
     http://127.0.0.1:8000
  8. Drag EA to a chart.
  9. Fill EA Inputs:
     InpWebhookUrl = http://127.0.0.1:8000/webhook/mt5
     InpWebhookToken = token from Ultrader > MT5 Connection Center > Reveal Token
NEXT

if [[ "$OPEN_TARGET" -eq 1 ]]; then
    if command -v xdg-open >/dev/null 2>&1; then
        run xdg-open "$MQL5_TARGET"
    else
        log "xdg-open is not installed; target folder was not opened."
    fi
fi
