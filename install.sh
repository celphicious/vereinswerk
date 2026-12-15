#!/usr/bin/env bash
# =============================================================================
#  Vereinswerk – geführter Installer
#  Mitglieder- und Finanzverwaltung für Vereine · MIT-Lizenz
#
#  Aufruf:   ./install.sh [install|update|status|backup] [Optionen]
#  Hilfe:    ./install.sh --help
# =============================================================================
set -Eeuo pipefail

# ---- Konfiguration, die Du ggf. anpassen willst -----------------------------
VW_VERSION="1.0.0"
VW_REPO_URL_DEFAULT="${VW_REPO_URL_DEFAULT:-https://github.com/celphicious/vereinswerk.git}"
VW_BRANCH_DEFAULT="${VW_BRANCH_DEFAULT:-main}"
VW_NATIVE_DIR_DEFAULT="/var/www/vereinswerk"
VW_APP_USER="www-data"
# -----------------------------------------------------------------------------

ORIG_ARGS=("$@")

# Skriptpfad (bei "curl … | bash" gibt es keine Datei)
SCRIPT_PATH=""
if [ -n "${BASH_SOURCE[0]:-}" ] && [ -f "${BASH_SOURCE[0]}" ]; then
  SCRIPT_PATH="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/$(basename "${BASH_SOURCE[0]}")"
  SCRIPT_DIR="$(dirname "$SCRIPT_PATH")"
else
  SCRIPT_DIR="$PWD"
fi

# ---- Zustand (Defaults, per Flag/Umgebung überschreibbar) -------------------
CMD="install"
MODE="${VW_MODE:-}"
DOMAIN="${VW_DOMAIN:-}"
LE_EMAIL="${VW_EMAIL:-}"
HTTP_PORT="${VW_PORT:-}"
HTTPS_PORT=""
TIMEZONE="${VW_TZ:-}"
BACKUPS="${VW_BACKUPS:-}"
INSTALL_DIR="${VW_INSTALL_DIR:-}"
REPO_URL="${VW_REPO:-}"
BRANCH="${VW_BRANCH:-}"
SOURCE="${VW_SOURCE:-}"
CERTBOT="${VW_CERTBOT:-}"
LOGROTATE="${VW_LOGROTATE:-}"
INSTALL_DOCKER="${VW_INSTALL_DOCKER:-}"
ENV_ACTION="${VW_ENV_ACTION:-}"
DB_NAME="${VW_DB_NAME:-}"
DB_USER="${VW_DB_USER:-}"
DB_PASS="${VW_DB_PASSWORD:-}"
UNATTENDED=0
DRY_RUN=0
ASSUME_YES=0

ACCESS=""          # local | domain
APP_URL=""
APP_KEY=""
SETUP_TOKEN=""
DB_ROOT_PASS=""
APP_DIR=""         # Verzeichnis der Installation (Docker: Checkout, nativ: INSTALL_DIR)
DOCKER="docker"
PHP_VER="8.2"
OS_ID=""; OS_VER=""; OS_NAME=""; OS_KIND=""
SPIN_PID=""
LOG=""
MAINT_ON=0
STEP_NO=0
STEP_TOTAL=6
FANCY=0; COLOR=0; UNICODE=0; TERM_W=80
KEY=""

# =============================================================================
#  UI-Grundlagen
# =============================================================================
ESC=$'\033'

setup_ui() {
  FANCY=0
  if [ -t 1 ] && [ "${TERM:-dumb}" != "dumb" ]; then FANCY=1; fi
  COLOR=0
  if [ "$FANCY" = 1 ] && [ -z "${NO_COLOR:-}" ]; then COLOR=1; fi

  # Unicode?
  UNICODE=0
  case "${LC_ALL:-${LC_CTYPE:-${LANG:-}}}" in
    *[Uu][Tt][Ff]-8*|*[Uu][Tt][Ff]8*) UNICODE=1 ;;
  esac
  if [ "$UNICODE" = 0 ]; then
    local cand
    for cand in C.UTF-8 en_US.UTF-8 de_DE.UTF-8; do
      if [ "$(LC_ALL=$cand bash -c 'x=ä; echo ${#x}' 2>/dev/null || true)" = "1" ]; then
        export LC_ALL="$cand"; UNICODE=1; break
      fi
    done
  fi

  TERM_W="$(tput cols 2>/dev/null || echo 80)"
  case "$TERM_W" in ''|*[!0-9]*) TERM_W=80 ;; esac
  if [ "$TERM_W" -lt 50 ]; then TERM_W=50; fi

  local ncolors=8
  if [ "$COLOR" = 1 ]; then
    ncolors="$(tput colors 2>/dev/null || echo 8)"
    case "$ncolors" in ''|*[!0-9]*) ncolors=8 ;; esac
    case "${COLORTERM:-}" in *truecolor*|*24bit*) ncolors=256 ;; esac
  fi

  if [ "$COLOR" = 1 ]; then
    C_RESET="${ESC}[0m"; C_BOLD="${ESC}[1m"; C_DIM="${ESC}[2m"
    if [ "$ncolors" -ge 256 ]; then
      C_ACC="${ESC}[38;5;44m";  C_ACC2="${ESC}[38;5;141m"
      C_OK="${ESC}[38;5;78m";   C_WARN="${ESC}[38;5;214m"
      C_ERR="${ESC}[38;5;203m"; C_MUTE="${ESC}[38;5;245m"
      BANNER_C1="${ESC}[38;5;45m"; BANNER_C2="${ESC}[38;5;75m"; BANNER_C3="${ESC}[38;5;141m"
    else
      C_ACC="${ESC}[36m";  C_ACC2="${ESC}[35m"; C_OK="${ESC}[32m"
      C_WARN="${ESC}[33m"; C_ERR="${ESC}[31m";  C_MUTE="${ESC}[2m"
      BANNER_C1="${ESC}[36m"; BANNER_C2="${ESC}[36m"; BANNER_C3="${ESC}[35m"
    fi
  else
    C_RESET=""; C_BOLD=""; C_DIM=""; C_ACC=""; C_ACC2=""; C_OK=""; C_WARN=""
    C_ERR=""; C_MUTE=""; BANNER_C1=""; BANNER_C2=""; BANNER_C3=""
  fi

  if [ "$UNICODE" = 1 ]; then
    S_OK="✔"; S_FAIL="✖"; S_WARN="▲"; S_INFO="•"; S_ARROW="❯"; S_BULLET="●"; S_CIRC="○"
    S_DOT="·"; S_ON="■"; S_OFF="□"
    BX_TL="╭"; BX_TR="╮"; BX_BL="╰"; BX_BR="╯"; BX_H="─"; BX_V="│"
    SPIN_FRAMES="⠋ ⠙ ⠹ ⠸ ⠼ ⠴ ⠦ ⠧ ⠇ ⠏"
  else
    S_OK="+"; S_FAIL="x"; S_WARN="!"; S_INFO="*"; S_ARROW=">"; S_BULLET="(*)"; S_CIRC="( )"
    S_DOT="-"; S_ON="#"; S_OFF="."
    BX_TL="+"; BX_TR="+"; BX_BL="+"; BX_BR="+"; BX_H="-"; BX_V="|"
    SPIN_FRAMES="| / - \\"
  fi
}

hide_cursor() { if [ "$FANCY" = 1 ]; then printf '%s[?25l' "$ESC"; fi; }
show_cursor() { if [ "$FANCY" = 1 ]; then printf '%s[?25h' "$ESC"; fi; }

strip_ansi() { printf '%s' "$1" | sed "s/${ESC}\[[0-9;?]*[A-Za-z]//g"; }
vlen() { local s; s="$(strip_ansi "$1")"; printf '%s' "${#s}"; }
repeat() { # Zeichen Anzahl
  local i out=""
  for ((i = 0; i < $2; i++)); do out="$out$1"; done
  printf '%s' "$out"
}

say()   { printf '%s\n' "$*"; }
info()  { printf '  %s%s%s %s\n' "$C_ACC" "$S_INFO" "$C_RESET" "$*"; }
ok()    { printf '  %s%s%s %s\n' "$C_OK" "$S_OK" "$C_RESET" "$*"; }
warn()  { printf '  %s%s%s %s\n' "$C_WARN" "$S_WARN" "$C_RESET" "$*"; }
fail()  { printf '  %s%s%s %s\n' "$C_ERR" "$S_FAIL" "$C_RESET" "$*"; }
muted() { printf '  %s%s%s\n' "$C_MUTE" "$*" "$C_RESET"; }
blank() { printf '\n'; }
log_msg() { if [ -n "$LOG" ]; then printf '[%s] %s\n' "$(date '+%F %T')" "$*" >>"$LOG" 2>/dev/null || true; fi; }

die() {
  blank
  fail "${C_BOLD}$*${C_RESET}"
  if [ -n "$LOG" ] && [ -s "$LOG" ]; then muted "Details: $LOG"; fi
  blank
  exit 1
}

banner() {
  blank
  if [ "$UNICODE" = 1 ]; then
    printf '%s  ╦  ╦┌─┐┬─┐┌─┐┬┌┐┌┌─┐┬ ┬┌─┐┬─┐┬┌─%s\n' "$BANNER_C1" "$C_RESET"
    printf '%s  ╚╗╔╝├┤ ├┬┘├┤ ││││└─┐│││├┤ ├┬┘├┴┐%s\n' "$BANNER_C2" "$C_RESET"
    printf '%s   ╚╝ └─┘┴└─└─┘┴┘└┘└─┘└┴┘└─┘┴└─┴ ┴%s\n' "$BANNER_C3" "$C_RESET"
  else
    printf '%s  V E R E I N S W E R K%s\n' "$C_BOLD" "$C_RESET"
  fi
  printf '  %sMitglieder- und Finanzverwaltung für Vereine  %s v%s%s\n' "$C_MUTE" "$S_DOT" "$VW_VERSION" "$C_RESET"
  blank
}

# box "Titel" "Zeile 1" "Zeile 2" …   (Zeilen dürfen Farbcodes enthalten)
box() {
  local title="$1"; shift
  local inner=60 line l
  for line in "$@"; do
    l="$(vlen "$line")"; if [ "$l" -gt "$inner" ]; then inner="$l"; fi
  done
  local tl; tl="$(vlen "$title")"
  local rest=$((inner - tl - 1)); if [ "$rest" -lt 1 ]; then rest=1; fi
  if [ -n "$title" ]; then
    printf '  %s%s%s %s%s%s %s%s%s\n' "$C_ACC" "$BX_TL$BX_H" "$C_RESET" "$C_BOLD" "$title" "$C_RESET" "$C_ACC" "$(repeat "$BX_H" "$rest")$BX_TR" "$C_RESET"
  else
    printf '  %s%s%s\n' "$C_ACC" "$BX_TL$(repeat "$BX_H" $((inner + 2)))$BX_TR" "$C_RESET"
  fi
  for line in "$@"; do
    l="$(vlen "$line")"
    local pad=$((inner - l)); if [ "$pad" -lt 0 ]; then pad=0; fi
    printf '  %s%s%s %s%*s %s%s%s\n' "$C_ACC" "$BX_V" "$C_RESET" "$line" "$pad" "" "$C_ACC" "$BX_V" "$C_RESET"
  done
  printf '  %s%s%s\n' "$C_ACC" "$BX_BL$(repeat "$BX_H" $((inner + 2)))$BX_BR" "$C_RESET"
}

step() { # Titel
  STEP_NO=$((STEP_NO + 1))
  local done_n="$STEP_NO" bar=""
  local i
  for ((i = 1; i <= STEP_TOTAL; i++)); do
    if [ "$i" -le "$done_n" ]; then bar="$bar${C_ACC}${S_ON}${C_RESET}"; else bar="$bar${C_MUTE}${S_OFF}${C_RESET}"; fi
  done
  blank
  printf '  %s%sSchritt %s/%s %s %s%s   %s\n' "$C_BOLD" "$C_ACC" "$STEP_NO" "$STEP_TOTAL" "$S_DOT" "$1" "$C_RESET" "$bar"
  printf '  %s%s%s\n' "$C_MUTE" "$(repeat "$BX_H" $((TERM_W > 74 ? 70 : TERM_W - 6)))" "$C_RESET"
}

# ---- Eingabe: Terminal über FD 3 (funktioniert auch bei "curl | bash") ------
HAVE_TTY=0
setup_input() {
  if [ "$UNATTENDED" = 1 ]; then return 0; fi
  if [ -t 0 ]; then exec 3<&0; HAVE_TTY=1
  elif (exec 3</dev/tty) 2>/dev/null; then exec 3</dev/tty; HAVE_TTY=1
  fi
}
interactive() { [ "$UNATTENDED" = 0 ] && [ "$HAVE_TTY" = 1 ]; }
need_tty() {
  if ! interactive && [ "$UNATTENDED" = 0 ]; then
    die "Kein Terminal für interaktive Eingaben gefunden. Nutze --unattended (siehe --help)."
  fi
}

read_line() { # setzt REPLY; bricht bei EOF ab
  if ! IFS= read -r -u 3 REPLY; then blank; die "Eingabe beendet."; fi
}

read_key() {
  local k rest=""
  if ! IFS= read -rsn1 -u 3 k; then KEY="eof"; return 0; fi
  if [ "$k" = "$ESC" ]; then
    IFS= read -rsn2 -t 1 -u 3 rest || true
    case "$rest" in
      '[A'|'OA') KEY="up" ;;
      '[B'|'OB') KEY="down" ;;
      *) KEY="esc" ;;
    esac
  elif [ -z "$k" ]; then KEY="enter"
  elif [ "$k" = " " ]; then KEY="space"
  else KEY="$k"
  fi
}

# ---- Validierung --------------------------------------------------------------
v_nonempty() { [ -n "$1" ]; }
v_domain() {
  local re='^([A-Za-z0-9]([A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,}$'
  local ip='^[0-9]{1,3}(\.[0-9]{1,3}){3}$'
  [ "$1" = "localhost" ] || [[ "$1" =~ $re ]] || [[ "$1" =~ $ip ]]
}
v_realdomain() { # öffentlich auflösbarer Hostname (nicht IP/localhost)
  local re='^([A-Za-z0-9]([A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,}$'
  [[ "$1" =~ $re ]]
}
v_email() { local re='^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$'; [[ "$1" =~ $re ]]; }
v_port() { case "$1" in ''|*[!0-9]*) return 1 ;; esac; [ "$1" -ge 1 ] && [ "$1" -le 65535 ]; }
v_tz() {
  if [ -d /usr/share/zoneinfo ]; then [ -f "/usr/share/zoneinfo/$1" ] && [ -n "$1" ]
  else local re='^[A-Za-z_]+(/[A-Za-z0-9_+-]+)*$'; [[ "$1" =~ $re ]]; fi
}
v_abspath() { case "$1" in /*) [ "${#1}" -gt 1 ] ;; *) return 1 ;; esac; }
v_dbname() { local re='^[A-Za-z][A-Za-z0-9_]{0,31}$'; [[ "$1" =~ $re ]]; }
v_url() { local re='^(https?://|ssh://|git@).+'; [[ "$1" =~ $re ]]; }
v_mode() { [ "$1" = docker ] || [ "$1" = native ]; }
v_source() { [ "$1" = copy ] || [ "$1" = clone ]; }

# ---- Prompts ------------------------------------------------------------------
# ask_text VAR "Frage" "Default" validator "Fehlermeldung"
ask_text() {
  local var="$1" q="$2" def="$3" validator="$4" err="$5" cur
  cur="${!var:-}"
  if [ -z "$cur" ]; then cur="$def"; fi
  if ! interactive; then
    if ! "$validator" "$cur"; then die "Ungültiger Wert für '$q': '$cur' ($err)"; fi
    printf -v "$var" '%s' "$cur"; return 0
  fi
  local ans
  while true; do
    blank
    printf '  %s%s%s %s\n' "$C_ACC" "$S_ARROW" "$C_RESET" "$C_BOLD$q$C_RESET"
    if [ -n "$cur" ]; then printf '    %sVorgabe: %s  (Enter übernimmt)%s\n' "$C_MUTE" "$cur" "$C_RESET"; fi
    printf '    %s›%s ' "$C_ACC2" "$C_RESET"
    read_line; ans="$REPLY"
    if [ -z "$ans" ]; then ans="$cur"; fi
    if "$validator" "$ans"; then printf -v "$var" '%s' "$ans"; return 0; fi
    fail "$err"
  done
}

# ask_secret VAR "Frage" – maskiert; leer erlaubt
ask_secret() {
  local var="$1" q="$2" val="" c
  if ! interactive; then return 0; fi
  blank
  printf '  %s%s%s %s\n' "$C_ACC" "$S_ARROW" "$C_RESET" "$C_BOLD$q$C_RESET"
  printf '    %s(Eingabe wird maskiert; leer lassen = automatisch erzeugen)%s\n' "$C_MUTE" "$C_RESET"
  printf '    %s›%s ' "$C_ACC2" "$C_RESET"
  while IFS= read -rsn1 -u 3 c; do
    if [ -z "$c" ]; then break; fi
    if [ "$c" = $'\177' ] || [ "$c" = $'\b' ]; then
      if [ -n "$val" ]; then val="${val%?}"; printf '\b \b'; fi
    else
      val="$val$c"; printf '*'
    fi
  done
  printf '\n'
  printf -v "$var" '%s' "$val"
}

# ask_yesno "Frage" y|n  → Rückgabe 0 = ja, 1 = nein
ask_yesno() {
  local q="$1" def="${2:-y}" hint k
  if ! interactive || [ "$ASSUME_YES" = 1 ]; then [ "$def" = y ] || [ "$ASSUME_YES" = 1 ]; return; fi
  if [ "$def" = y ]; then hint="[J/n]"; else hint="[j/N]"; fi
  blank
  printf '  %s%s%s %s %s%s%s ' "$C_ACC" "$S_ARROW" "$C_RESET" "$C_BOLD$q$C_RESET" "$C_MUTE" "$hint" "$C_RESET"
  while true; do
    read_key
    case "$KEY" in
      j|J|y|Y) printf '%sJa%s\n' "$C_OK" "$C_RESET"; return 0 ;;
      n|N) printf '%sNein%s\n' "$C_WARN" "$C_RESET"; return 1 ;;
      enter) if [ "$def" = y ]; then printf '%sJa%s\n' "$C_OK" "$C_RESET"; return 0
             else printf '%sNein%s\n' "$C_WARN" "$C_RESET"; return 1; fi ;;
      eof) blank; die "Eingabe beendet." ;;
    esac
  done
}

# menu_select VAR "Titel" default_index "wert|Beschriftung|Beschreibung" …
menu_select() {
  local var="$1" title="$2" sel="$3"; shift 3
  local n=$# i=0 item
  local -a vals labels descs
  for item in "$@"; do
    vals[$i]="${item%%|*}"; local rest="${item#*|}"
    labels[$i]="${rest%%|*}"; descs[$i]="${rest#*|}"
    i=$((i + 1))
  done
  # vorbelegten Wert wiederfinden
  local cur="${!var:-}"
  if [ -n "$cur" ]; then
    for ((i = 0; i < n; i++)); do if [ "${vals[$i]}" = "$cur" ]; then sel=$i; fi; done
  fi
  if ! interactive; then
    printf -v "$var" '%s' "${vals[$sel]}"; return 0
  fi
  blank
  printf '  %s%s%s %s\n' "$C_ACC" "$S_ARROW" "$C_RESET" "$C_BOLD$title$C_RESET"

  if [ "$FANCY" = 0 ]; then
    for ((i = 0; i < n; i++)); do
      printf '    %s) %s – %s\n' "$((i + 1))" "${labels[$i]}" "${descs[$i]}"
    done
    local ans
    while true; do
      printf '    Auswahl [%s]: ' "$((sel + 1))"; read_line; ans="$REPLY"
      if [ -z "$ans" ]; then break; fi
      case "$ans" in *[!0-9]*) ;; *) if [ "$ans" -ge 1 ] && [ "$ans" -le "$n" ]; then sel=$((ans - 1)); break; fi ;; esac
      fail "Bitte eine Zahl von 1 bis $n eingeben."
    done
    printf -v "$var" '%s' "${vals[$sel]}"; return 0
  fi

  printf '    %s↑/↓ wählen · Enter bestätigen · 1-%s direkt%s\n' "$C_MUTE" "$n" "$C_RESET"
  local first=1
  hide_cursor
  while true; do
    if [ "$first" = 0 ]; then printf '%s[%sA' "$ESC" "$n"; fi
    first=0
    for ((i = 0; i < n; i++)); do
      printf '\r%s[K' "$ESC"
      if [ "$i" -eq "$sel" ]; then
        printf '    %s%s %s%s%s  %s%s%s\n' "$C_ACC" "$S_ARROW" "$C_BOLD" "${labels[$i]}" "$C_RESET" "$C_MUTE" "${descs[$i]}" "$C_RESET"
      else
        printf '      %s%s%s  %s%s%s\n' "$C_RESET" "${labels[$i]}" "$C_RESET" "$C_MUTE" "${descs[$i]}" "$C_RESET"
      fi
    done
    read_key
    case "$KEY" in
      up|k) sel=$(((sel + n - 1) % n)) ;;
      down|j) sel=$(((sel + 1) % n)) ;;
      enter) break ;;
      eof) show_cursor; blank; die "Eingabe beendet." ;;
      [1-9]) if [ "$KEY" -le "$n" ]; then sel=$((KEY - 1)); fi ;;
    esac
  done
  show_cursor
  printf -v "$var" '%s' "${vals[$sel]}"
}

# ---- Spinner / Befehlsausführung -----------------------------------------------
fmt_secs() { local s="$1"; if [ "$s" -ge 60 ]; then printf '%dm%02ds' $((s / 60)) $((s % 60)); else printf '%ds' "$s"; fi; }

# run_step "Beschreibung" befehl args…
run_step() {
  local desc="$1"; shift
  if [ "$DRY_RUN" = 1 ]; then
    printf '  %s[Trockenlauf]%s %s\n' "$C_WARN" "$C_RESET" "$desc"
    printf '                %s↳ %s%s\n' "$C_MUTE" "$*" "$C_RESET"
    return 0
  fi
  log_msg "=== $desc :: $*"
  local start rc=0 i=0
  start="$(date +%s)"
  if [ "$FANCY" = 1 ]; then
    ( trap - ERR; "$@" ) </dev/null >>"$LOG" 2>&1 &
    SPIN_PID=$!
    local -a frames; read -r -a frames <<<"$SPIN_FRAMES"
    local nf="${#frames[@]}"
    hide_cursor
    while kill -0 "$SPIN_PID" 2>/dev/null; do
      printf '\r%s[K  %s%s%s %s %s(%s)%s' "$ESC" "$C_ACC" "${frames[$((i % nf))]}" "$C_RESET" "$desc" "$C_MUTE" "$(fmt_secs $(($(date +%s) - start)))" "$C_RESET"
      i=$((i + 1)); sleep 0.1
    done
    wait "$SPIN_PID" || rc=$?
    SPIN_PID=""
    show_cursor
    printf '\r%s[K' "$ESC"
  else
    printf '  ... %s\n' "$desc"
    ( trap - ERR; "$@" ) </dev/null >>"$LOG" 2>&1 &
    SPIN_PID=$!
    wait "$SPIN_PID" || rc=$?
    SPIN_PID=""
  fi
  local el; el="$(fmt_secs $(($(date +%s) - start)))"
  if [ "$rc" -eq 0 ]; then
    printf '  %s%s%s %s %s(%s)%s\n' "$C_OK" "$S_OK" "$C_RESET" "$desc" "$C_MUTE" "$el" "$C_RESET"
    return 0
  fi
  printf '  %s%s%s %s %s(Fehlercode %s)%s\n' "$C_ERR" "$S_FAIL" "$C_RESET" "$desc" "$C_MUTE" "$rc" "$C_RESET"
  blank
  printf '  %sLetzte Zeilen aus %s:%s\n' "$C_WARN" "$LOG" "$C_RESET"
  tail -n 15 "$LOG" 2>/dev/null | sed 's/^/    /' || true
  blank
  box "Was nun?" \
    "Der Schritt \"$desc\" ist fehlgeschlagen." \
    "Das vollständige Protokoll steht in: $LOG" \
    "Nach dem Beheben der Ursache kannst Du ./install.sh erneut starten –" \
    "bereits erledigte Schritte werden dabei sicher wiederholt."
  blank
  exit 1
}

# =============================================================================
#  Trap / Aufräumen
# =============================================================================
cleanup() {
  local rc=$?
  if [ -n "$SPIN_PID" ]; then kill "$SPIN_PID" 2>/dev/null || true; fi
  show_cursor 2>/dev/null || true
  if [ "$MAINT_ON" = 1 ] && [ -n "$APP_DIR" ] && [ "$rc" -ne 0 ]; then
    warn "Die Anwendung ist noch im Wartungsmodus. Beenden mit:  cd $APP_DIR && php artisan up"
  fi
  exit "$rc"
}
on_err() { # Zeile
  local rc=$?
  show_cursor 2>/dev/null || true
  printf '\n  %s%s Unerwarteter Fehler (Zeile %s, Code %s).%s\n' "$C_ERR" "$S_FAIL" "$1" "$rc" "$C_RESET" >&2
  if [ -n "$LOG" ]; then printf '  Protokoll: %s\n' "$LOG" >&2; fi
}
on_int() {
  show_cursor 2>/dev/null || true
  printf '\n\n  %s%s Abgebrochen.%s\n\n' "$C_WARN" "$S_WARN" "$C_RESET"
  exit 130
}

# =============================================================================
#  Hilfsfunktionen: System, Zufall, .env
# =============================================================================
rand_alnum() { # Länge
  local out
  out="$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom 2>/dev/null | head -c "$1" || true)"
  printf '%s' "$out"
}
gen_app_key() { printf 'base64:%s' "$(head -c 32 /dev/urandom | base64 | tr -d '\n')"; }

have() { command -v "$1" >/dev/null 2>&1; }

detect_os() {
  local u; u="$(uname -s)"
  case "$u" in
    Darwin) OS_KIND="mac"; OS_ID="macos"; OS_VER="$(sw_vers -productVersion 2>/dev/null || echo '?')"; OS_NAME="macOS $OS_VER" ;;
    Linux)
      OS_KIND="linux"
      if [ -r /etc/os-release ]; then
        # shellcheck disable=SC1091
        OS_ID="$(. /etc/os-release; echo "${ID:-linux}")"
        OS_VER="$(. /etc/os-release; echo "${VERSION_ID:-}")"
        OS_NAME="$(. /etc/os-release; echo "${PRETTY_NAME:-Linux}")"
      else OS_ID="linux"; OS_VER=""; OS_NAME="Linux"; fi ;;
    *) OS_KIND="other"; OS_ID="$u"; OS_VER=""; OS_NAME="$u" ;;
  esac
}

native_supported() {
  case "$OS_ID:$OS_VER" in
    debian:12) PHP_VER="8.2"; return 0 ;;
    ubuntu:22.04) PHP_VER="8.2"; return 0 ;;
    ubuntu:24.04) PHP_VER="8.3"; return 0 ;;
  esac
  return 1
}

mem_mb() {
  if [ -r /proc/meminfo ]; then awk '/^MemTotal:/ {printf "%d", $2/1024}' /proc/meminfo
  elif have sysctl; then local b; b="$(sysctl -n hw.memsize 2>/dev/null || echo 0)"; printf '%d' $((b / 1048576))
  else printf '0'; fi
}
disk_free_mb() { # Pfad
  local p="$1"; while [ ! -d "$p" ] && [ "$p" != "/" ]; do p="$(dirname "$p")"; done
  df -Pk "$p" 2>/dev/null | awk 'NR==2 {printf "%d", $4/1024}'
}
port_in_use() { # Port → 0 wenn belegt
  (exec 4<>"/dev/tcp/127.0.0.1/$1") 2>/dev/null
}
find_free_port() { local p="$1"; while port_in_use "$p"; do p=$((p + 1)); done; printf '%s' "$p"; }

detect_timezone() {
  local tz=""
  if have timedatectl; then tz="$(timedatectl show -p Timezone --value 2>/dev/null || true)"; fi
  if [ -z "$tz" ] && [ -r /etc/timezone ]; then tz="$(cat /etc/timezone 2>/dev/null || true)"; fi
  if [ -z "$tz" ] && [ -L /etc/localtime ]; then tz="$(readlink /etc/localtime | sed 's|.*/zoneinfo/||')"; fi
  case "$tz" in ''|*' '*) tz="Europe/Berlin" ;; esac
  printf '%s' "$tz"
}

env_get() { # Datei Schlüssel
  [ -f "$1" ] || return 0
  grep -E "^$2=" "$1" 2>/dev/null | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' || true
}
env_marker() { # Datei → docker|native|""
  [ -f "$1" ] || return 0
  grep -E '^# vereinswerk-install=' "$1" 2>/dev/null | tail -n1 | cut -d= -f2 || true
}
env_set() { # Datei Schlüssel Wert (ersetzt oder hängt an)
  local f="$1" k="$2" v="$3" tmp
  if grep -qE "^$k=" "$f" 2>/dev/null; then
    tmp="$(mktemp)"
    awk -v k="$k" -v v="$v" 'BEGIN{FS=OFS="="} $1==k {print k "=" v; next} {print}' "$f" >"$tmp"
    cat "$tmp" >"$f"; rm -f "$tmp"
  else
    printf '%s=%s\n' "$k" "$v" >>"$f"
  fi
}

mask() { local s="$1"; if [ -z "$s" ]; then printf '(leer)'; else printf '%s%s' "$(printf '%s' "$s" | cut -c1-3)" "••••••"; fi; }

# =============================================================================
#  Docker-Hilfen
# =============================================================================
dc() { (cd "$APP_DIR" && $DOCKER compose "$@"); }

docker_state() { # → ok | nodocker | nocompose | nodaemon
  if ! have docker; then echo nodocker; return; fi
  if ! docker compose version >/dev/null 2>&1; then
    if sudo -n true 2>/dev/null && sudo docker compose version >/dev/null 2>&1; then DOCKER="sudo docker"; else echo nocompose; return; fi
  fi
  if $DOCKER info >/dev/null 2>&1; then echo ok; return; fi
  if have sudo && [ "$DOCKER" = "docker" ] && sudo -n docker info >/dev/null 2>&1; then DOCKER="sudo docker"; echo ok; return; fi
  echo nodaemon
}

install_docker_engine() {
  curl -fsSL https://get.docker.com -o /tmp/vw-get-docker.sh
  if [ "$(id -u)" -eq 0 ]; then sh /tmp/vw-get-docker.sh; else sudo sh /tmp/vw-get-docker.sh; fi
  rm -f /tmp/vw-get-docker.sh
  if [ "$(id -u)" -eq 0 ]; then systemctl enable --now docker; else sudo systemctl enable --now docker; fi
}

ensure_docker() {
  local st; st="$(docker_state)"
  case "$st" in
    ok) ok "Docker und Compose v2 sind bereit."; return 0 ;;
    nodocker|nocompose)
      if [ "$st" = nodocker ]; then warn "Docker ist nicht installiert."; else warn "Docker Compose v2 (Plugin \"docker compose\") fehlt."; fi
      if [ "$OS_KIND" = mac ]; then
        box "Docker Desktop erforderlich" \
          "Bitte installiere Docker Desktop: https://www.docker.com/products/docker-desktop/" \
          "Starte es und führe ./install.sh danach erneut aus."
        if [ "$DRY_RUN" = 1 ]; then return 0; fi
        exit 1
      fi
      if [ "$OS_KIND" != linux ]; then die "Automatische Docker-Installation wird auf diesem System nicht unterstützt."; fi
      local want=0
      if [ "$INSTALL_DOCKER" = yes ]; then want=1
      elif [ "$INSTALL_DOCKER" = no ]; then want=0
      elif ask_yesno "Docker jetzt über das offizielle Skript (get.docker.com) installieren?" y; then want=1; fi
      if [ "$want" = 0 ]; then
        if [ "$DRY_RUN" = 1 ]; then return 0; fi
        die "Ohne Docker kann der Docker-Modus nicht fortfahren. Anleitung: https://docs.docker.com/engine/install/"
      fi
      if [ "$DRY_RUN" = 0 ] && [ "$(id -u)" -ne 0 ]; then
        have sudo || die "Für die Docker-Installation werden Root-Rechte (sudo) benötigt."
        info "Für die Installation wird einmalig Dein sudo-Passwort benötigt."
        sudo -v
      fi
      run_step "Docker Engine installieren" install_docker_engine
      if [ "$DRY_RUN" = 0 ]; then
        st="$(docker_state)"
        [ "$st" = ok ] || die "Docker wurde installiert, ist aber nicht nutzbar (Status: $st)."
      fi
      ;;
    nodaemon)
      fail "Der Docker-Daemon läuft nicht oder Du hast keinen Zugriff darauf."
      if [ "$OS_KIND" = mac ]; then muted "Starte Docker Desktop und warte, bis das Wal-Symbol ruhig ist."
      else muted "Starten:  sudo systemctl start docker   ·   Zugriff:  sudo usermod -aG docker \$USER (neu anmelden)"; fi
      if [ "$DRY_RUN" = 1 ]; then return 0; fi
      exit 1 ;;
  esac
}

# =============================================================================
#  Installations-Erkennung
# =============================================================================
INSTALL_TYPE=""   # docker | native | ""
find_installation() {
  INSTALL_TYPE=""
  local cand m
  for cand in "${INSTALL_DIR:-}" "$SCRIPT_DIR" "$PWD" "$VW_NATIVE_DIR_DEFAULT"; do
    [ -n "$cand" ] || continue
    m="$(env_marker "$cand/.env")"
    if [ -n "$m" ]; then INSTALL_TYPE="$m"; APP_DIR="$cand"; return 0; fi
  done
  if [ -f /etc/systemd/system/vereinswerk-queue.service ]; then
    local wd; wd="$(grep -E '^WorkingDirectory=' /etc/systemd/system/vereinswerk-queue.service | cut -d= -f2)"
    if [ -n "$wd" ] && [ -d "$wd" ]; then INSTALL_TYPE="native"; APP_DIR="$wd"; return 0; fi
  fi
  return 1
}

# =============================================================================
#  .env erzeugen
# =============================================================================
compute_urls() {
  if [ "$MODE" = docker ]; then
    if [ "$ACCESS" = domain ]; then APP_URL="https://$DOMAIN"; else APP_URL="http://localhost:$HTTP_PORT"; fi
  else
    if [ "$CERTBOT" = yes ]; then APP_URL="https://$DOMAIN"; else APP_URL="http://$DOMAIN"; fi
  fi
}

write_env_file() { # Zielpfad
  local target="$1" secure="false" app_domain="" cache_extra=""
  case "$APP_URL" in https://*) secure="true" ;; esac
  (
    umask 077
    {
      printf '# Vereinswerk – erzeugt von install.sh am %s\n' "$(date '+%F %T')"
      printf '# vereinswerk-install=%s\n\n' "$MODE"
      printf 'APP_NAME=Vereinswerk\nAPP_ENV=production\nAPP_DEBUG=false\n'
      printf 'APP_KEY=%s\nAPP_URL=%s\nAPP_TIMEZONE=%s\n' "$APP_KEY" "$APP_URL" "$TIMEZONE"
      printf 'TRUSTED_PROXIES=*\nSESSION_SECURE_COOKIE=%s\n\n' "$secure"
      printf '# Token für den Web-Setup-Assistenten (%s/setup?token=…)\nSETUP_TOKEN=%s\n\n' "$APP_URL" "$SETUP_TOKEN"
      printf 'LOG_CHANNEL=stack\nLOG_LEVEL=warning\n\n'
      printf 'DB_CONNECTION=mysql\n'
      if [ "$MODE" = docker ]; then printf 'DB_HOST=db\n'; else printf 'DB_HOST=127.0.0.1\n'; fi
      printf 'DB_PORT=3306\nDB_DATABASE=%s\nDB_USERNAME=%s\nDB_PASSWORD=%s\n' "$DB_NAME" "$DB_USER" "$DB_PASS"
      if [ "$MODE" = docker ]; then printf 'DB_ROOT_PASSWORD=%s\n' "$DB_ROOT_PASS"; fi
      printf '\n# Queue und Cache liegen in der Datenbank (kein Redis nötig; optional: QUEUE_CONNECTION/CACHE_STORE=redis)\n'
      printf 'CACHE_STORE=database\nQUEUE_CONNECTION=database\nSESSION_DRIVER=file\nBROADCAST_CONNECTION=log\n\n'
      printf '# Mailversand: bis zur Einrichtung im Setup-Assistenten nur ins Log schreiben\nMAIL_MAILER=log\n'
      printf 'MAIL_FROM_ADDRESS=noreply@%s\nMAIL_FROM_NAME=Vereinswerk\n\n' "$(mail_domain)"
      printf '# Geplante Datensicherungen (01:00 / 01:30 Uhr)\nBACKUP_SCHEDULE_ENABLED=%s\n' "$BACKUPS"
      if [ "$MODE" = docker ]; then
        if [ "$ACCESS" = domain ]; then app_domain="$DOMAIN"; else app_domain=":80"; fi
        printf '\n# --- Docker / Caddy ---\nAPP_DOMAIN=%s\nACME_EMAIL=%s\nHTTP_PORT=%s\nHTTPS_PORT=%s\n' \
          "$app_domain" "${LE_EMAIL:-admin@example.org}" "$HTTP_PORT" "$HTTPS_PORT"
      fi
    } >"$target"
  )
  chmod 600 "$target"
}
mail_domain() { if v_realdomain "$DOMAIN"; then printf '%s' "$DOMAIN"; else printf 'example.org'; fi; }

load_existing_env() { # aus bestehender .env übernehmen
  local f="$1" v
  v="$(env_get "$f" APP_KEY)"; if [ -n "$v" ]; then APP_KEY="$v"; fi
  v="$(env_get "$f" SETUP_TOKEN)"; if [ -n "$v" ]; then SETUP_TOKEN="$v"; fi
  v="$(env_get "$f" APP_URL)"; if [ -n "$v" ]; then APP_URL="$v"; fi
  v="$(env_get "$f" DB_DATABASE)"; if [ -n "$v" ]; then DB_NAME="$v"; fi
  v="$(env_get "$f" DB_USERNAME)"; if [ -n "$v" ]; then DB_USER="$v"; fi
  v="$(env_get "$f" DB_PASSWORD)"; if [ -n "$v" ]; then DB_PASS="$v"; fi
  v="$(env_get "$f" DB_ROOT_PASSWORD)"; if [ -n "$v" ]; then DB_ROOT_PASS="$v"; fi
  v="$(env_get "$f" HTTP_PORT)"; if [ -n "$v" ]; then HTTP_PORT="$v"; fi
  v="$(env_get "$f" HTTPS_PORT)"; if [ -n "$v" ]; then HTTPS_PORT="$v"; fi
  v="$(env_get "$f" BACKUP_SCHEDULE_ENABLED)"; if [ -n "$v" ]; then BACKUPS="$v"; fi
  v="$(env_get "$f" APP_TIMEZONE)"; if [ -n "$v" ]; then TIMEZONE="$v"; fi
}

prepare_secrets() {
  if [ -z "$APP_KEY" ]; then APP_KEY="$(gen_app_key)"; fi
  if [ -z "$SETUP_TOKEN" ]; then SETUP_TOKEN="$(rand_alnum 32)"; fi
  if [ -z "$DB_PASS" ]; then DB_PASS="$(rand_alnum 28)"; fi
  if [ -z "$DB_ROOT_PASS" ]; then DB_ROOT_PASS="$(rand_alnum 28)"; fi
}

# =============================================================================
#  Schritt 1: Systemprüfung
# =============================================================================
preflight() {
  step "Systemprüfung"
  detect_os
  ok "Betriebssystem: $OS_NAME ($(uname -m))"
  ok "Bash ${BASH_VERSION%%(*}"

  local mem disk
  mem="$(mem_mb)"
  if [ "$mem" -ge 2000 ]; then ok "Arbeitsspeicher: ${mem} MB"
  elif [ "$mem" -ge 1000 ]; then warn "Arbeitsspeicher: ${mem} MB – knapp; der Build läuft langsamer (Swap empfohlen)."
  elif [ "$mem" -gt 0 ]; then warn "Arbeitsspeicher: nur ${mem} MB – der Frontend-Build kann scheitern (mind. 2 GB empfohlen)."; fi
  disk="$(disk_free_mb "$SCRIPT_DIR")"
  if [ "${disk:-0}" -ge 5000 ]; then ok "Freier Speicher: ${disk} MB"
  elif [ "${disk:-0}" -ge 2000 ]; then warn "Freier Speicher: ${disk} MB – für Images/Abhängigkeiten sind ca. 5 GB empfohlen."
  else warn "Freier Speicher: nur ${disk:-?} MB – die Installation benötigt ca. 3–5 GB."; fi

  local p busy=""
  for p in 80 443; do
    if port_in_use "$p"; then busy="$busy $p"; fi
  done
  if [ -z "$busy" ]; then ok "Ports 80 und 443 sind frei."
  else warn "Bereits belegte Ports:${busy} (relevant für eigene Domain / nativen Betrieb)."; fi

  if have curl; then ok "curl vorhanden"; else warn "curl fehlt – wird für Downloads benötigt."; fi
  if have git; then ok "git vorhanden"; else muted "git fehlt (nur nötig, wenn der Code geklont werden soll)."; fi

  if [ "$(id -u)" -eq 0 ]; then ok "Läuft als root."
  elif have sudo; then ok "sudo verfügbar (für nativen Modus nötig)."
  else muted "Weder root noch sudo – nativer Modus nicht möglich, Docker ggf. schon."; fi
}

check_existing_and_offer_update() {
  if ! find_installation; then return 0; fi
  blank
  box "Bestehende Installation gefunden" \
    "Art:         $INSTALL_TYPE" \
    "Verzeichnis: $APP_DIR"
  local choice="${VW_EXISTING:-}"
  if ! interactive && [ -z "$choice" ]; then choice="update"; fi
  menu_select choice "Was möchtest Du tun?" 0 \
    "update|Aktualisieren|Code, Abhängigkeiten, Migrationen (empfohlen)" \
    "reinstall|Neu durchlaufen|Installation wiederholen (.env bleibt auf Wunsch erhalten)" \
    "abort|Abbrechen|nichts ändern"
  case "$choice" in
    update) cmd_update; exit 0 ;;
    abort) say "  Abgebrochen."; exit 0 ;;
  esac
  # reinstall: bestehende Werte als Vorgabe
  if [ -z "$MODE" ]; then MODE="$INSTALL_TYPE"; fi
  if [ "$MODE" = native ] && [ -z "$INSTALL_DIR" ]; then INSTALL_DIR="$APP_DIR"; fi
}

# =============================================================================
#  Schritt 2: Installationsart
# =============================================================================
choose_mode() {
  step "Installationsart"
  local def=0
  if [ "$OS_KIND" = linux ] && native_supported; then def=0; fi
  menu_select MODE "Wie soll Vereinswerk betrieben werden?" "$def" \
    "docker|Docker (empfohlen)|läuft überall, isoliert, einfache Updates" \
    "native|Linux-Server nativ|nginx + PHP + MariaDB direkt auf Debian/Ubuntu"
  v_mode "$MODE" || die "Ungültiger Modus '$MODE' (erlaubt: docker, native)."

  blank
  if [ "$MODE" = docker ]; then
    ensure_docker
  else
    if native_supported; then
      ok "Unterstütztes System: $OS_NAME → PHP $PHP_VER"
    elif [ "$DRY_RUN" = 1 ]; then
      warn "$OS_NAME wird im nativen Modus nicht unterstützt (Trockenlauf: nehme Ubuntu 24.04 an)."
      PHP_VER="8.3"
    else
      die "Der native Modus unterstützt nur Debian 12 sowie Ubuntu 22.04 und 24.04 (erkannt: $OS_NAME). Nutze stattdessen den Docker-Modus."
    fi
    if [ "$DRY_RUN" = 0 ] && [ "$(id -u)" -ne 0 ]; then
      if [ -n "$SCRIPT_PATH" ] && have sudo; then
        info "Der native Modus benötigt Root-Rechte – starte neu mit sudo …"
        exec sudo -E bash "$SCRIPT_PATH" ${ORIG_ARGS[@]+"${ORIG_ARGS[@]}"} --mode native
      fi
      die "Der native Modus muss als root laufen (sudo ./install.sh)."
    fi
  fi
}

# =============================================================================
#  Schritte 3 + 4: Konfiguration
# =============================================================================
collect_config() {
  STEP_NO=2
  step "Zugriff & Adresse"
  if [ "$MODE" = docker ]; then
    local acc_def=0
    if [ -z "$ACCESS" ]; then
      if [ -n "$DOMAIN" ] && [ "$DOMAIN" != localhost ]; then ACCESS="domain"; elif [ -n "$HTTP_PORT" ] || [ -n "$DOMAIN" ]; then ACCESS="local"; fi
    fi
    menu_select ACCESS "Wie soll die Anwendung erreichbar sein?" "$acc_def" \
      "local|Nur lokal|http://localhost:PORT – zum Ausprobieren oder hinter eigenem Proxy" \
      "domain|Eigene Domain|automatisches HTTPS über Let's Encrypt (Caddy)"
    if [ "$ACCESS" = domain ]; then
      info "Voraussetzung: Die Domain zeigt per DNS (A/AAAA) auf diesen Server und Port 80/443 sind erreichbar."
      ask_text DOMAIN "Domain (z. B. verein.example.org)" "" v_domain "Bitte einen gültigen Domainnamen eingeben."
      if [ "$DOMAIN" = localhost ]; then die "Für HTTPS wird eine echte Domain benötigt."; fi
      ask_text LE_EMAIL "E-Mail-Adresse für Let's-Encrypt-Benachrichtigungen" "" v_email "Bitte eine gültige E-Mail-Adresse eingeben."
      HTTP_PORT=80; HTTPS_PORT=443
      local p
      for p in 80 443; do
        if port_in_use "$p" && [ "$DRY_RUN" = 0 ]; then
          warn "Port $p ist bereits belegt – Caddy kann dort nicht starten."
          ask_yesno "Trotzdem fortfahren?" n || die "Bitte Port $p freigeben und erneut starten."
        fi
      done
    else
      DOMAIN="localhost"
      local defp; defp="$(find_free_port "${HTTP_PORT:-8080}")"
      ask_text HTTP_PORT "Port für http://localhost:PORT" "$defp" v_port "Bitte eine Portnummer zwischen 1 und 65535 eingeben."
      if port_in_use "$HTTP_PORT" && [ "$DRY_RUN" = 0 ] && [ "$ENV_ACTION" != keep ]; then
        warn "Port $HTTP_PORT scheint bereits belegt zu sein."
        ask_yesno "Trotzdem fortfahren?" n || die "Bitte anderen Port wählen."
      fi
      HTTPS_PORT="127.0.0.1:$(find_free_port 8443)"
    fi
  else
    local defd; defd="$(hostname -f 2>/dev/null || hostname 2>/dev/null || echo localhost)"
    if ! v_domain "$defd"; then defd="localhost"; fi
    ask_text DOMAIN "Domain oder IP-Adresse des Servers" "$defd" v_domain "Bitte Domainnamen oder IPv4-Adresse eingeben."
    if v_realdomain "$DOMAIN"; then
      ACCESS="domain"
      if [ -z "$CERTBOT" ]; then
        if ask_yesno "HTTPS-Zertifikat von Let's Encrypt (certbot) einrichten?" y; then CERTBOT=yes; else CERTBOT=no; fi
      fi
      if [ "$CERTBOT" = yes ]; then
        ask_text LE_EMAIL "E-Mail-Adresse für Let's-Encrypt-Benachrichtigungen" "" v_email "Bitte eine gültige E-Mail-Adresse eingeben."
      fi
    else
      ACCESS="local"; CERTBOT=no
      info "Kein öffentlicher Domainname – HTTPS wird nicht eingerichtet."
    fi
    HTTP_PORT=80
  fi

  STEP_NO=3
  step "Einstellungen"
  local dtz; dtz="$(detect_timezone)"
  ask_text TIMEZONE "Zeitzone" "$dtz" v_tz "Unbekannte Zeitzone (Beispiel: Europe/Berlin)."
  if [ -z "$BACKUPS" ]; then
    if ask_yesno "Tägliche automatische Datensicherung (Datenbank + Dateien) aktivieren?" y; then BACKUPS=true; else BACKUPS=false; fi
  else
    case "$BACKUPS" in 1|yes|true|ja) BACKUPS=true ;; *) BACKUPS=false ;; esac
  fi

  if [ "$MODE" = native ]; then
    ask_text INSTALL_DIR "Installationsverzeichnis" "$VW_NATIVE_DIR_DEFAULT" v_abspath "Bitte einen absoluten Pfad angeben."
    local have_checkout=0
    if [ -f "$SCRIPT_DIR/artisan" ] && [ -f "$SCRIPT_DIR/composer.json" ]; then have_checkout=1; fi
    if [ "$SCRIPT_DIR" = "$INSTALL_DIR" ]; then SOURCE="copy"; fi
    if [ -z "$SOURCE" ]; then
      if [ "$have_checkout" = 1 ]; then SOURCE="copy"; else SOURCE="clone"; fi
      if [ "$have_checkout" = 1 ]; then
        menu_select SOURCE "Woher soll der Code kommen?" 0 \
          "copy|Dieses Verzeichnis|Kopie des aktuellen Checkouts ($SCRIPT_DIR)" \
          "clone|Git-Repository|frisch klonen (Updates per git pull)"
      fi
    fi
    if [ "$SOURCE" = clone ]; then
      ask_text REPO_URL "Git-Repository-URL" "$VW_REPO_URL_DEFAULT" v_url "Bitte eine gültige Repository-URL (https://… oder git@…) angeben."
      ask_text BRANCH "Branch / Tag" "$VW_BRANCH_DEFAULT" v_nonempty "Bitte einen Branch angeben."
    fi
    ask_text DB_NAME "Name der Datenbank" "vereinswerk" v_dbname "Nur Buchstaben, Ziffern und _ (max. 32 Zeichen, mit Buchstabe beginnen)."
    ask_text DB_USER "Datenbank-Benutzer" "$DB_NAME" v_dbname "Nur Buchstaben, Ziffern und _ (max. 32 Zeichen, mit Buchstabe beginnen)."
    if [ -z "$DB_PASS" ]; then ask_secret DB_PASS "Datenbank-Passwort"; fi
    if [ -z "$LOGROTATE" ]; then
      if ask_yesno "Logrotate für die Anwendungs-Logs einrichten?" y; then LOGROTATE=yes; else LOGROTATE=no; fi
    fi
  else
    DB_NAME="${DB_NAME:-vereinswerk}"; DB_USER="${DB_USER:-vereinswerk}"
    INSTALL_DIR="$APP_DIR"
  fi
}

resolve_dirs() {
  if [ "$MODE" = docker ]; then
    if [ -f "$SCRIPT_DIR/Dockerfile" ] && [ -f "$SCRIPT_DIR/docker-compose.yml" ]; then
      APP_DIR="$SCRIPT_DIR"
    else
      APP_DIR="${INSTALL_DIR:-$PWD/vereinswerk}"
      DOCKER_NEEDS_CLONE=1
    fi
  else
    APP_DIR="$INSTALL_DIR"
  fi
}
DOCKER_NEEDS_CLONE=0

decide_env_action() {
  local f="$APP_DIR/.env"
  if [ ! -f "$f" ]; then ENV_ACTION="create"; return 0; fi
  if [ -z "$ENV_ACTION" ]; then
    ENV_ACTION="keep"
    if interactive; then
      blank
      info "Im Zielverzeichnis existiert bereits eine .env ($f)."
      menu_select ENV_ACTION "Wie soll damit verfahren werden?" 0 \
        "keep|Beibehalten|bestehende Zugangsdaten und Schlüssel bleiben (empfohlen)" \
        "overwrite|Neu erzeugen|alte Datei wird als .env.bak-ZEITSTEMPEL gesichert"
    fi
  fi
  if [ "$ENV_ACTION" = keep ]; then load_existing_env "$f"; fi
}

# =============================================================================
#  Schritt 5: Zusammenfassung
# =============================================================================
summary_screen() { # Rückgabe: 0 = starten, 2 = ändern
  step "Zusammenfassung"
  compute_urls
  local mode_l="Docker (Compose)"; [ "$MODE" = native ] && mode_l="Linux nativ (nginx · PHP $PHP_VER · MariaDB)"
  local -a lines
  lines=("Modus:          $mode_l")
  lines+=("Verzeichnis:    $APP_DIR")
  lines+=("Adresse:        $APP_URL")
  if [ -n "$LE_EMAIL" ] && { [ "$ACCESS" = domain ]; }; then lines+=("Let's Encrypt:  $LE_EMAIL"); fi
  lines+=("Zeitzone:       $TIMEZONE")
  lines+=("Datensicherung: $([ "$BACKUPS" = true ] && echo 'täglich 01:30 Uhr' || echo 'aus')")
  lines+=("Datenbank:      $DB_NAME / $DB_USER / Passwort $( [ "$ENV_ACTION" = keep ] && echo 'aus bestehender .env' || echo 'wird zufällig erzeugt' )")
  if [ "$MODE" = native ]; then
    lines+=("Code-Quelle:    $([ "$SOURCE" = clone ] && echo "git: $REPO_URL ($BRANCH)" || echo "Kopie von $SCRIPT_DIR")")
    lines+=("HTTPS:          $([ "$CERTBOT" = yes ] && echo 'certbot (Let'"'"'s Encrypt)' || echo 'nein')")
    lines+=("Logrotate:      ${LOGROTATE:-no}")
  fi
  lines+=(".env:           $([ "$ENV_ACTION" = keep ] && echo 'bestehende wird beibehalten' || echo 'wird neu erzeugt (inkl. APP_KEY, SETUP_TOKEN)')")
  blank
  box "Deine Auswahl" "${lines[@]}"
  blank
  if [ "$MODE" = docker ]; then
    muted "Es werden gebaut/gestartet: app · queue · scheduler · web (Caddy) · db (MariaDB)"
  else
    muted "Es werden installiert/konfiguriert: PHP $PHP_VER, MariaDB, nginx, Composer, Node 20,"
    muted "systemd-Dienste (Queue-Worker, Scheduler)$([ "$CERTBOT" = yes ] && echo ', certbot')."
  fi
  if ! interactive || [ "$ASSUME_YES" = 1 ]; then return 0; fi
  local choice="go"
  menu_select choice "Alles korrekt?" 0 \
    "go|Installation starten|los geht's" \
    "edit|Angaben ändern|zurück zu Schritt 3" \
    "abort|Abbrechen|nichts wird verändert"
  case "$choice" in
    go) return 0 ;;
    edit) return 2 ;;
    *) say "  Abgebrochen."; exit 0 ;;
  esac
}

# =============================================================================
#  Ausführung: Docker
# =============================================================================
docker_prepare_source() {
  if [ "$DOCKER_NEEDS_CLONE" = 1 ]; then
    have git || die "git wird zum Klonen benötigt."
    REPO_URL="${REPO_URL:-$VW_REPO_URL_DEFAULT}"; BRANCH="${BRANCH:-$VW_BRANCH_DEFAULT}"
    if [ ! -d "$APP_DIR/.git" ]; then git clone --branch "$BRANCH" "$REPO_URL" "$APP_DIR"; fi
  fi
}

wait_docker_ready() {
  local i
  for ((i = 0; i < 100; i++)); do
    if dc exec -T web wget -q -O /dev/null http://127.0.0.1:8081/up 2>/dev/null; then return 0; fi
    sleep 3
  done
  echo "Zeitüberschreitung beim Warten auf die Anwendung. Letzte App-Logs:"
  dc logs --tail 60 app || true
  return 1
}

write_env_step() { write_env_file "$APP_DIR/.env"; }
backup_env_step() { cp -p "$APP_DIR/.env" "$APP_DIR/.env.bak-$(date +%Y%m%d%H%M%S)"; }

run_docker_install() {
  step "Installation"
  blank
  if [ "$DOCKER_NEEDS_CLONE" = 1 ]; then
    REPO_URL="${REPO_URL:-$VW_REPO_URL_DEFAULT}"; BRANCH="${BRANCH:-$VW_BRANCH_DEFAULT}"
    run_step "Quellcode klonen ($REPO_URL)" docker_prepare_source
  fi
  case "$ENV_ACTION" in
    create) run_step ".env erzeugen (Schlüssel und Passwörter)" write_env_step ;;
    overwrite) run_step "Alte .env sichern" backup_env_step; run_step ".env neu erzeugen (Schlüssel und Passwörter)" write_env_step ;;
    keep) ok "Bestehende .env bleibt unverändert." ;;
  esac
  if [ "$DRY_RUN" = 1 ] && [ "$ENV_ACTION" != keep ]; then preview_env; fi
  run_step "Images bauen (dauert beim ersten Mal einige Minuten)" dc build
  run_step "Container starten" dc up -d
  run_step "Warte auf Datenbank-Migration und Healthcheck" wait_docker_ready
}

preview_env() {
  compute_urls
  muted "Vorschau .env (Geheimnisse gekürzt):"
  local tmp; tmp="$(mktemp)"
  write_env_file "$tmp"
  grep -vE '^$|^#' "$tmp" | sed -E 's/^((APP_KEY|DB_PASSWORD|DB_ROOT_PASSWORD|SETUP_TOKEN)=)(.{4}).*/\1\3…(gekürzt)/' | sed 's/^/      /'
  rm -f "$tmp"
}

# =============================================================================
#  Ausführung: nativ (Debian/Ubuntu)
# =============================================================================
apt_q() { DEBIAN_FRONTEND=noninteractive apt-get -y -qq -o Dpkg::Options::=--force-confold "$@"; }

native_packages() {
  export DEBIAN_FRONTEND=noninteractive
  apt_q update
  apt_q install ca-certificates curl gnupg git unzip rsync lsb-release
  if [ "$OS_ID" = ubuntu ] && [ "$OS_VER" = "22.04" ]; then
    apt_q install software-properties-common
    add-apt-repository -y ppa:ondrej/php
    apt_q update
  fi
  local v="$PHP_VER"
  apt_q install "php$v-cli" "php$v-fpm" "php$v-mysql" "php$v-mbstring" "php$v-gd" "php$v-zip" \
    "php$v-xml" "php$v-intl" "php$v-bcmath" "php$v-xsl" "php$v-curl" "php$v-gmp" \
    mariadb-server mariadb-client nginx
  if [ "$CERTBOT" = yes ]; then apt_q install certbot python3-certbot-nginx; fi
  systemctl enable --now mariadb nginx "php$v-fpm"
}

native_php_ini() {
  local v="$PHP_VER" d
  for d in fpm cli; do
    [ -d "/etc/php/$v/$d/conf.d" ] || continue
    cat >"/etc/php/$v/$d/conf.d/99-vereinswerk.ini" <<EOF
; Vereinswerk
memory_limit = 512M
upload_max_filesize = 64M
post_max_size = 72M
max_execution_time = 120
date.timezone = ${TIMEZONE}
expose_php = Off
EOF
  done
  systemctl restart "php$v-fpm"
}

native_composer() {
  if have composer; then return 0; fi
  local expected actual
  expected="$(curl -fsSL https://composer.github.io/installer.sig)"
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  actual="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
  if [ "$expected" != "$actual" ]; then rm -f /tmp/composer-setup.php; echo "Composer-Installer: Prüfsumme stimmt nicht!"; return 1; fi
  php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
}

native_node() {
  local major=0
  if have node; then major="$(node -p 'process.versions.node.split(".")[0]' 2>/dev/null || echo 0)"; fi
  if [ "$major" -ge 20 ]; then echo "Node $major bereits vorhanden"; return 0; fi
  mkdir -p /etc/apt/keyrings
  curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
  echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_20.x nodistro main" >/etc/apt/sources.list.d/nodesource.list
  apt_q update
  apt_q install nodejs
}

native_database() {
  systemctl start mariadb
  {
    printf 'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n' "$DB_NAME"
    printf "CREATE USER IF NOT EXISTS '%s'@'localhost' IDENTIFIED BY '%s';\n" "$DB_USER" "$DB_PASS"
    printf "ALTER USER '%s'@'localhost' IDENTIFIED BY '%s';\n" "$DB_USER" "$DB_PASS"
    printf "GRANT ALL PRIVILEGES ON \`%s\`.* TO '%s'@'localhost';\nFLUSH PRIVILEGES;\n" "$DB_NAME" "$DB_USER"
  } | mariadb
}

native_code() {
  mkdir -p "$INSTALL_DIR"
  if [ "$SOURCE" = clone ]; then
    if [ -d "$INSTALL_DIR/.git" ]; then
      git -C "$INSTALL_DIR" config --global --add safe.directory "$INSTALL_DIR" || true
      git -C "$INSTALL_DIR" pull --ff-only
    else
      if [ -n "$(ls -A "$INSTALL_DIR" 2>/dev/null)" ]; then echo "Zielverzeichnis $INSTALL_DIR ist nicht leer und kein Git-Checkout."; return 1; fi
      git clone --branch "$BRANCH" "$REPO_URL" "$INSTALL_DIR"
    fi
  elif [ "$SCRIPT_DIR" != "$INSTALL_DIR" ]; then
    tar -C "$SCRIPT_DIR" --exclude=./node_modules --exclude=./vendor --exclude=./.env \
        --exclude=./install.log --exclude=./storage/logs --exclude=./backups -cf - . | tar -C "$INSTALL_DIR" -xf - --no-same-owner
  fi
  mkdir -p "$INSTALL_DIR/storage/app/public" "$INSTALL_DIR/storage/framework/cache/data" \
    "$INSTALL_DIR/storage/framework/sessions" "$INSTALL_DIR/storage/framework/views" \
    "$INSTALL_DIR/storage/logs" "$INSTALL_DIR/bootstrap/cache"
  chown -R "$VW_APP_USER:$VW_APP_USER" "$INSTALL_DIR"
}

native_env_perms() {
  chown "$VW_APP_USER:$VW_APP_USER" "$INSTALL_DIR/.env"; chmod 640 "$INSTALL_DIR/.env"
}

as_app() { runuser -u "$VW_APP_USER" -- "$@"; }

native_deps() {
  cd "$INSTALL_DIR"
  COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
  npm ci --no-audit --no-fund
  npm run build
  chown -R "$VW_APP_USER:$VW_APP_USER" "$INSTALL_DIR"
}

native_artisan() {
  cd "$INSTALL_DIR"
  chmod -R ug+rwX storage bootstrap/cache
  as_app php artisan migrate --force
  as_app php artisan storage:link --force || true
  as_app php artisan config:cache
  as_app php artisan route:cache || true
  as_app php artisan view:cache || true
}

native_nginx() {
  local tpl="$INSTALL_DIR/deploy/nginx/vereinswerk.conf" conf=/etc/nginx/sites-available/vereinswerk.conf
  [ -f "$tpl" ] || { echo "Template $tpl fehlt"; return 1; }
  sed -e "s|__DOMAIN__|$DOMAIN|g" -e "s|__ROOT__|$INSTALL_DIR|g" -e "s|__PHP_SOCK__|/run/php/php$PHP_VER-fpm.sock|g" "$tpl" >"$conf"
  ln -sf "$conf" /etc/nginx/sites-enabled/vereinswerk.conf
  nginx -t
  systemctl reload nginx
}

native_certbot() {
  certbot --nginx -d "$DOMAIN" -m "$LE_EMAIL" --agree-tos --no-eff-email --non-interactive --redirect
  env_set "$INSTALL_DIR/.env" APP_URL "https://$DOMAIN"
  env_set "$INSTALL_DIR/.env" SESSION_SECURE_COOKIE true
  cd "$INSTALL_DIR" && as_app php artisan config:cache
}

native_systemd() {
  local unit tplbase="$INSTALL_DIR/deploy/systemd" php_bin
  php_bin="$(command -v "php$PHP_VER" || command -v php)"
  for unit in vereinswerk-queue.service vereinswerk-scheduler.service vereinswerk-scheduler.timer; do
    [ -f "$tplbase/$unit" ] || { echo "Template $tplbase/$unit fehlt"; return 1; }
    sed -e "s|__INSTALL_DIR__|$INSTALL_DIR|g" -e "s|__USER__|$VW_APP_USER|g" -e "s|__PHP_BIN__|$php_bin|g" \
      "$tplbase/$unit" >"/etc/systemd/system/$unit"
  done
  systemctl daemon-reload
  systemctl enable --now vereinswerk-queue.service vereinswerk-scheduler.timer
}

native_logrotate() {
  sed -e "s|__INSTALL_DIR__|$INSTALL_DIR|g" -e "s|__USER__|$VW_APP_USER|g" \
    "$INSTALL_DIR/deploy/logrotate/vereinswerk" >/etc/logrotate.d/vereinswerk
}

native_firewall() {
  if have ufw && ufw status 2>/dev/null | grep -q "Status: active"; then
    ufw allow 'Nginx Full' || ufw allow 80,443/tcp
  fi
}

native_selfcheck() {
  local i
  for ((i = 0; i < 20; i++)); do
    if curl -fsS -H "Host: $DOMAIN" -o /dev/null http://127.0.0.1/up; then return 0; fi
    sleep 2
  done
  echo "Die Anwendung antwortet nicht auf /up"; tail -n 20 /var/log/nginx/error.log 2>/dev/null || true
  return 1
}

run_native_install() {
  step "Installation"
  blank
  run_step "Systempakete installieren (PHP $PHP_VER, MariaDB, nginx)" native_packages
  run_step "PHP konfigurieren" native_php_ini
  run_step "Composer bereitstellen" native_composer
  run_step "Node.js 20 bereitstellen" native_node
  run_step "Datenbank und Benutzer anlegen" native_database
  run_step "Quellcode nach $INSTALL_DIR bereitstellen" native_code
  case "$ENV_ACTION" in
    create) run_step ".env erzeugen (Schlüssel und Passwörter)" write_env_step ;;
    overwrite) run_step "Alte .env sichern" backup_env_step; run_step ".env neu erzeugen (Schlüssel und Passwörter)" write_env_step ;;
    keep) ok "Bestehende .env bleibt unverändert." ;;
  esac
  run_step "Dateirechte der .env setzen" native_env_perms
  if [ "$DRY_RUN" = 1 ] && [ "$ENV_ACTION" != keep ]; then preview_env; fi
  run_step "PHP- und Node-Abhängigkeiten installieren, Frontend bauen" native_deps
  run_step "Migrationen und Caches" native_artisan
  run_step "nginx-Site einrichten" native_nginx
  if [ "$CERTBOT" = yes ]; then run_step "HTTPS-Zertifikat anfordern (Let's Encrypt)" native_certbot; fi
  run_step "Dienste einrichten (Queue-Worker, Scheduler)" native_systemd
  if [ "$LOGROTATE" = yes ]; then run_step "Logrotate einrichten" native_logrotate; fi
  run_step "Firewall prüfen (ufw)" native_firewall
  run_step "Erreichbarkeit prüfen" native_selfcheck
  if [ "$CERTBOT" = yes ]; then APP_URL="https://$DOMAIN"; fi
}

# =============================================================================
#  Abschlussbildschirm
# =============================================================================
finish_screen() {
  blank
  local url="$APP_URL"
  if [ "$DRY_RUN" = 1 ]; then
    box "Trockenlauf beendet" "Es wurde nichts verändert." "Starte ohne --dry-run, um die Installation tatsächlich auszuführen."
    return 0
  fi
  printf '  %s%s Vereinswerk ist installiert!%s\n\n' "$C_OK$C_BOLD" "$S_OK" "$C_RESET"
  local token; token="$(env_get "$APP_DIR/.env" SETUP_TOKEN)"
  if [ -n "$token" ]; then
    box "Nächster Schritt: Einrichtung im Browser" \
      "" \
      "  Öffne diesen Link und lege Verein, Admin-Konto und Design fest:" \
      "" \
      "    ${C_BOLD}${C_ACC}${url}/setup?token=${token}${C_RESET}" \
      "" \
      "  ${C_WARN}Der Link enthält ein Geheimnis – gib ihn nicht weiter.${C_RESET}" \
      ""
  else
    box "Adresse" "" "    ${C_BOLD}${C_ACC}${url}${C_RESET}" "" "  (Die Einrichtung wurde bereits abgeschlossen.)" ""
  fi
  blank
  if [ "$MODE" = docker ]; then
    box "Nützliche Befehle" \
      "Status          ./install.sh status" \
      "Update          ./install.sh update" \
      "Datensicherung  ./install.sh backup" \
      "Logs            cd $APP_DIR && docker compose logs -f app queue" \
      "Neustart        cd $APP_DIR && docker compose restart" \
      "Stoppen         cd $APP_DIR && docker compose down"
  else
    box "Nützliche Befehle" \
      "Status          sudo ./install.sh status" \
      "Update          sudo ./install.sh update" \
      "Datensicherung  sudo ./install.sh backup" \
      "Queue-Logs      journalctl -u vereinswerk-queue -f" \
      "Anwendungs-Log  tail -f $APP_DIR/storage/logs/laravel.log" \
      "Neustart        sudo systemctl restart vereinswerk-queue php$PHP_VER-fpm nginx"
  fi
  blank
  muted "Protokoll der Installation: $LOG"
  blank
}

# =============================================================================
#  Befehle
# =============================================================================
cmd_install() {
  need_tty
  banner
  preflight
  check_existing_and_offer_update
  choose_mode
  resolve_dirs
  while true; do
    collect_config
    resolve_dirs
    decide_env_action
    prepare_secrets
    local rc=0
    summary_screen || rc=$?
    if [ "$rc" -eq 0 ]; then break; fi
    ENV_ACTION=""; STEP_NO=2
  done
  if [ "$MODE" = native ] && [ "$DRY_RUN" = 0 ]; then LOG="$INSTALL_DIR/install.log"; mkdir -p "$INSTALL_DIR"; fi
  if [ "$MODE" = docker ] && [ "$DRY_RUN" = 0 ] && [ -d "$APP_DIR" ]; then LOG="$APP_DIR/install.log"; fi
  compute_urls
  if [ "$MODE" = docker ]; then run_docker_install; else run_native_install; fi
  finish_screen
}

load_target_for_ops() { # für update/status/backup
  if ! find_installation; then
    die "Keine Vereinswerk-Installation gefunden. Starte im Installationsverzeichnis oder nutze --install-dir PFAD."
  fi
  MODE="$INSTALL_TYPE"; INSTALL_DIR="$APP_DIR"
  local f="$APP_DIR/.env"
  APP_URL="$(env_get "$f" APP_URL)"; DB_NAME="$(env_get "$f" DB_DATABASE)"; DB_USER="$(env_get "$f" DB_USERNAME)"
  DB_PASS="$(env_get "$f" DB_PASSWORD)"
  if [ "$MODE" = native ]; then
    PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || echo 8.2)"
  fi
  if [ -z "$LOG" ] || [ ! -w "$(dirname "$LOG")" ]; then LOG="$APP_DIR/install.log"; fi
}

git_update() {
  if [ -d "$APP_DIR/.git" ]; then
    if [ "$MODE" = native ]; then
      git config --global --add safe.directory "$APP_DIR" 2>/dev/null || true
      git -C "$APP_DIR" pull --ff-only
    else
      git -C "$APP_DIR" pull --ff-only
    fi
  else
    echo "Kein Git-Checkout in $APP_DIR – Code-Update übersprungen (Dateien manuell aktualisieren)."
  fi
}
maintenance_down() { (cd "$APP_DIR" && as_app php artisan down --retry=60) || true; MAINT_ON=1; }
maintenance_up() { (cd "$APP_DIR" && as_app php artisan up); }
native_update_deps() {
  cd "$APP_DIR"
  COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
  npm ci --no-audit --no-fund
  npm run build
  chown -R "$VW_APP_USER:$VW_APP_USER" "$APP_DIR"
}
native_update_artisan() {
  cd "$APP_DIR"
  as_app php artisan migrate --force
  as_app php artisan config:cache
  as_app php artisan route:cache || true
  as_app php artisan view:cache || true
  as_app php artisan queue:restart || true
  systemctl restart vereinswerk-queue
}

cmd_update() {
  if [ -z "$APP_DIR" ] || [ -z "$INSTALL_TYPE" ]; then load_target_for_ops; else MODE="$INSTALL_TYPE"; INSTALL_DIR="$APP_DIR"; fi
  [ -n "$LOG" ] || LOG="$APP_DIR/install.log"
  blank
  box "Update" "Art:         $MODE" "Verzeichnis: $APP_DIR"
  blank
  if [ "$MODE" = native ] && [ "$DRY_RUN" = 0 ] && [ "$(id -u)" -ne 0 ]; then
    if [ -n "$SCRIPT_PATH" ] && have sudo; then exec sudo -E bash "$SCRIPT_PATH" update ${ORIG_ARGS[@]+"${ORIG_ARGS[@]}"}; fi
    die "Das Update im nativen Modus muss als root laufen."
  fi
  if ask_yesno "Vorher eine Datensicherung anlegen?" y; then do_backup; fi
  if [ "$MODE" = docker ]; then
    local st; st="$(docker_state)"
    if [ "$st" != ok ] && [ "$DRY_RUN" = 0 ]; then die "Docker ist nicht nutzbar (Status: $st)."; fi
    run_step "Code aktualisieren (git pull)" git_update
    run_step "Images neu bauen" dc build
    run_step "Container aktualisieren (Migrationen laufen beim Start)" dc up -d
    run_step "Warte auf Healthcheck" wait_docker_ready
    run_step "Alte Images aufräumen" $DOCKER image prune -f
  else
    if [ -f "$APP_DIR/.env" ] && [ -z "$PHP_VER" ]; then :; fi
    run_step "Wartungsmodus einschalten" maintenance_down
    run_step "Code aktualisieren (git pull)" git_update
    run_step "Abhängigkeiten aktualisieren, Frontend bauen" native_update_deps
    run_step "Migrationen, Caches, Queue-Neustart" native_update_artisan
    run_step "Wartungsmodus beenden" maintenance_up
    MAINT_ON=0
  fi
  blank
  ok "Update abgeschlossen."
  blank
}

cmd_status() {
  load_target_for_ops
  blank
  local ver="unbekannt"
  if [ -d "$APP_DIR/.git" ]; then ver="$(git -C "$APP_DIR" describe --tags --always 2>/dev/null || git -C "$APP_DIR" rev-parse --short HEAD 2>/dev/null || echo unbekannt)"; fi
  local disk; disk="$(disk_free_mb "$APP_DIR")"
  box "Vereinswerk – Status" \
    "Art:          $MODE" \
    "Verzeichnis:  $APP_DIR" \
    "Adresse:      $APP_URL" \
    "Version:      $ver" \
    "Freier Platz: ${disk:-?} MB"
  blank
  if [ "$MODE" = docker ]; then
    local st; st="$(docker_state)"
    if [ "$st" != ok ]; then fail "Docker nicht nutzbar (Status: $st)."; return 0; fi
    dc ps || true
    blank
    if dc exec -T web wget -q -O /dev/null http://127.0.0.1:8081/up 2>/dev/null; then ok "Healthcheck /up: in Ordnung"; else fail "Healthcheck /up: keine Antwort"; fi
  else
    local u
    for u in nginx "php$PHP_VER-fpm" mariadb vereinswerk-queue vereinswerk-scheduler.timer; do
      if systemctl is-active --quiet "$u" 2>/dev/null; then ok "$u: aktiv"; else fail "$u: nicht aktiv"; fi
    done
    blank
    local code; code="$(curl -s -o /dev/null -w '%{http_code}' -H "Host: ${APP_URL#*://}" http://127.0.0.1/up 2>/dev/null || echo 000)"
    if [ "$code" = 200 ]; then ok "Healthcheck /up: in Ordnung (HTTP 200)"; else fail "Healthcheck /up: HTTP $code"; fi
  fi
  blank
}

backup_docker() {
  local ts="$1" dir="$APP_DIR/backups"
  mkdir -p "$dir"; chmod 700 "$dir"
  dc exec -T db sh -c 'exec mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" --single-transaction --routines --triggers "$MARIADB_DATABASE"' | gzip >"$dir/db-$ts.sql.gz"
  dc exec -T app tar -czf - -C /var/www/html/storage app >"$dir/storage-$ts.tar.gz"
  cp -p "$APP_DIR/.env" "$dir/env-$ts"; chmod 600 "$dir/env-$ts"
}
backup_native() {
  local ts="$1" dir="$APP_DIR/backups" cnf
  mkdir -p "$dir"; chmod 700 "$dir"
  cnf="$(mktemp)"; chmod 600 "$cnf"
  printf '[client]\nuser=%s\npassword=%s\n' "$DB_USER" "$DB_PASS" >"$cnf"
  if ! mariadb-dump --defaults-extra-file="$cnf" --single-transaction --routines --triggers "$DB_NAME" | gzip >"$dir/db-$ts.sql.gz"; then rm -f "$cnf"; return 1; fi
  rm -f "$cnf"
  tar -czf "$dir/storage-$ts.tar.gz" -C "$APP_DIR/storage" app
  cp -p "$APP_DIR/.env" "$dir/env-$ts"; chmod 600 "$dir/env-$ts"
}

do_backup() {
  local ts; ts="$(date +%Y%m%d-%H%M%S)"
  [ -n "$LOG" ] || LOG="$APP_DIR/install.log"
  if [ "$MODE" = docker ]; then run_step "Datenbank, Dateien und .env sichern" backup_docker "$ts"
  else run_step "Datenbank, Dateien und .env sichern" backup_native "$ts"; fi
  if [ "$DRY_RUN" = 0 ]; then
    blank
    box "Datensicherung angelegt" \
      "Verzeichnis:  $APP_DIR/backups" \
      "Datenbank:    db-$ts.sql.gz" \
      "Dateien:      storage-$ts.tar.gz" \
      "Konfiguration: env-$ts   (enthält APP_KEY – sicher aufbewahren!)"
    muted "Kopiere die Sicherung zusätzlich auf einen anderen Rechner/Speicher."
  fi
}
cmd_backup() {
  load_target_for_ops
  if [ "$MODE" = native ] && [ "$DRY_RUN" = 0 ] && [ "$(id -u)" -ne 0 ]; then
    if [ -n "$SCRIPT_PATH" ] && have sudo; then exec sudo -E bash "$SCRIPT_PATH" backup ${ORIG_ARGS[@]+"${ORIG_ARGS[@]}"}; fi
    die "Die Sicherung im nativen Modus muss als root laufen."
  fi
  blank
  do_backup
  blank
}

# =============================================================================
#  UI-Demo (versteckt)
# =============================================================================
demo_work() { sleep 2; }
cmd_ui_demo() {
  banner
  STEP_TOTAL=3
  step "Farben & Symbole"
  ok "Erfolg"; warn "Warnung"; fail "Fehler"; info "Hinweis"; muted "Gedämpfter Text"
  box "Beispiel-Box" "Zeile eins" "Zeile mit ${C_BOLD}Fettdruck${C_RESET} und ${C_ACC}Farbe${C_RESET}" "Umlaute: äöüß"
  step "Eingaben"
  local choice="" name="" secret=""
  if [ "$HAVE_TTY" = 1 ]; then
    menu_select choice "Wähle eine Option" 0 "a|Option A|die erste" "b|Option B|die zweite" "c|Option C|die dritte"
    ok "Gewählt: $choice"
    ask_text name "Domain" "verein.example.org" v_domain "Ungültige Domain."
    ok "Eingegeben: $name"
    ask_secret secret "Geheimes Passwort"
    ok "Passwort-Länge: ${#secret}"
    if ask_yesno "Gefällt Dir der Installer?" y; then ok "Danke!"; else warn "Schade."; fi
  else
    muted "(kein Terminal – interaktive Demo übersprungen)"
  fi
  step "Fortschritt"
  run_step "Ein langer Schritt" demo_work
  DRY_RUN=1 run_step "Ein Schritt im Trockenlauf" echo hallo
  blank
}

# =============================================================================
#  Hilfe
# =============================================================================
usage() {
  cat <<EOF
Vereinswerk-Installer v$VW_VERSION

Aufruf:  ./install.sh [BEFEHL] [OPTIONEN]

Befehle:
  install          Geführte Installation (Standard)
  update           Code aktualisieren, Migrationen, Caches, Neustart
  status           Zustand der Installation anzeigen
  backup           Datenbank, Dateien und .env sichern

Allgemeine Optionen:
  --unattended          Keine Rückfragen (für CI/Automatisierung); Werte aus Flags/Umgebung
  --dry-run             Alles durchlaufen, aber nichts verändern – nur ausgeben, was geschähe
  -y, --yes             Alle Ja/Nein-Fragen mit "ja" beantworten
  -h, --help            Diese Hilfe

Installationsoptionen (Umgebungsvariable in Klammern):
  --mode docker|native      Betriebsart                               (VW_MODE)
  --domain NAME             Domain/IP; "localhost" = nur lokal        (VW_DOMAIN)
  --email ADRESSE           E-Mail für Let's Encrypt                  (VW_EMAIL)
  --port N                  Port für lokalen Docker-Zugriff (8080)    (VW_PORT)
  --timezone ZONE           z. B. Europe/Berlin                       (VW_TZ)
  --backups | --no-backups  Geplante Datensicherung ein/aus           (VW_BACKUPS)
  --install-dir PFAD        Zielverzeichnis (nativ; Docker bei Clone) (VW_INSTALL_DIR)
  --source copy|clone       Nativ: Code kopieren oder per git klonen  (VW_SOURCE)
  --repo URL, --branch B    Git-Quelle                                (VW_REPO, VW_BRANCH)
  --certbot | --no-certbot  Nativ: HTTPS per Let's Encrypt            (VW_CERTBOT)
  --logrotate | --no-logrotate  Nativ: Logrotate einrichten           (VW_LOGROTATE)
  --install-docker | --no-install-docker  Docker bei Bedarf installieren
  --keep-env | --force-env  Vorhandene .env behalten / überschreiben
  --db-name N --db-user N   Nativ: Datenbank-Namen/-Benutzer          (VW_DB_NAME, VW_DB_USER)

Beispiele:
  ./install.sh
  ./install.sh --unattended --mode docker --domain verein.example.org --email admin@example.org
  ./install.sh --unattended --mode docker --domain localhost --port 8080
  sudo ./install.sh --unattended --mode native --domain verein.example.org --email admin@example.org --certbot
  ./install.sh --dry-run --unattended --mode native --domain localhost

Das Protokoll aller Befehle steht in install.log.
Dokumentation: docs/INSTALL.md
EOF
}

# =============================================================================
#  main
# =============================================================================
parse_args() {
  local -a norm=()
  local a
  for a in "$@"; do
    case "$a" in
      --*=*) norm+=("${a%%=*}" "${a#*=}") ;;
      *) norm+=("$a") ;;
    esac
  done
  set -- ${norm[@]+"${norm[@]}"}
  while [ $# -gt 0 ]; do
    case "$1" in
      install|update|status|backup) CMD="$1" ;;
      help|-h|--help) CMD="help" ;;
      --ui-demo) CMD="ui-demo" ;;
      --unattended|--non-interactive) UNATTENDED=1 ;;
      --dry-run) DRY_RUN=1 ;;
      -y|--yes) ASSUME_YES=1 ;;
      --mode) MODE="${2:-}"; shift ;;
      --domain) DOMAIN="${2:-}"; shift ;;
      --email) LE_EMAIL="${2:-}"; shift ;;
      --port) HTTP_PORT="${2:-}"; shift ;;
      --timezone|--tz) TIMEZONE="${2:-}"; shift ;;
      --install-dir|--dir) INSTALL_DIR="${2:-}"; shift ;;
      --source) SOURCE="${2:-}"; shift ;;
      --repo) REPO_URL="${2:-}"; shift ;;
      --branch) BRANCH="${2:-}"; shift ;;
      --db-name) DB_NAME="${2:-}"; shift ;;
      --db-user) DB_USER="${2:-}"; shift ;;
      --backups) BACKUPS=true ;;
      --no-backups) BACKUPS=false ;;
      --certbot) CERTBOT=yes ;;
      --no-certbot) CERTBOT=no ;;
      --logrotate) LOGROTATE=yes ;;
      --no-logrotate) LOGROTATE=no ;;
      --install-docker) INSTALL_DOCKER=yes ;;
      --no-install-docker) INSTALL_DOCKER=no ;;
      --keep-env) ENV_ACTION=keep ;;
      --force-env) ENV_ACTION=overwrite ;;
      *) printf 'Unbekannte Option: %s\n\n' "$1" >&2; usage >&2; exit 2 ;;
    esac
    shift
  done
}

main() {
  parse_args "$@"
  setup_ui
  trap 'on_err $LINENO' ERR
  trap cleanup EXIT
  trap on_int INT TERM

  if [ "$CMD" = help ]; then usage; return 0; fi

  # Protokolldatei
  LOG="$SCRIPT_DIR/install.log"
  if ! { : >>"$LOG"; } 2>/dev/null; then LOG="$(mktemp -t vereinswerk-install.XXXXXX)"; fi
  log_msg "Start: $CMD (Modus=${MODE:-?}, unattended=$UNATTENDED, dry-run=$DRY_RUN)"

  if [ "$UNATTENDED" = 1 ] && [ "$CMD" = install ] && [ -z "$MODE" ]; then
    die "--unattended benötigt --mode docker|native."
  fi
  setup_input

  case "$CMD" in
    install) cmd_install ;;
    update) cmd_update ;;
    status) cmd_status ;;
    backup) cmd_backup ;;
    ui-demo) cmd_ui_demo ;;
  esac
}

main "$@"; exit $?
