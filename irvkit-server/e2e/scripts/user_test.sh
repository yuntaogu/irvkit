#!/usr/bin/env bash
set -euo pipefail

# ====== 配置 ======
BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"   # 可用环境变量覆盖
API_PREFIX="/api/v1"

# Token 缓存位置
DATA_DIR="${XDG_DATA_HOME:-$HOME/.local/share}/novasocial"
TOK_FILE="$DATA_DIR/tokens.json"
mkdir -p "$DATA_DIR"

# 彩色输出
red()   { printf "\033[31m%s\033[0m\n" "$*"; }
green() { printf "\033[32m%s\033[0m\n" "$*"; }
yellow(){ printf "\033[33m%s\033[0m\n" "$*"; }

# ====== 工具函数 ======
have() { command -v "$1" >/dev/null 2>&1; }

require_tools() {
  for t in curl jq; do
    if ! have "$t"; then red "缺少依赖：$t"; exit 1; fi
  done
}

api() {
  # 通用请求函数：自动带 Authorization（若存在）
  local method="$1"; shift
  local path="$1"; shift
  local url="${BASE_URL}${API_PREFIX}${path}"
  local headers=(-H "Accept: application/json" -H "Content-Type: application/json")
  local token=""
  if [[ -f "$TOK_FILE" ]]; then
    token=$(jq -r '.access_token // empty' "$TOK_FILE")
    if [[ -n "$token" ]]; then
      headers+=(-H "Authorization: Bearer $token")
    fi
  fi
  curl -sS -i -X "$method" "$url" "${headers[@]}" "$@"
}

# 只返回 JSON（去掉响应头）
api_json() {
  api "$@" | awk 'BEGIN{p=0} /^$/{p=1;next} p==1{print}'
}

save_tokens() {
  local json="$1"
  # 如果传进来是 data，就直接取；如果是完整响应，也能取到 data
  local data="$json"
  if [[ "$(echo "$json" | jq -r 'has("access_token")')" != "true" ]]; then
    data=$(echo "$json" | jq -r '.data')
  fi
  echo "$data" | jq '{access_token, access_expires_in, refresh_token, refresh_expires_in, user}' > "$TOK_FILE"
  green "Token saved -> $TOK_FILE"
}

show_tokens() {
  if [[ -f "$TOK_FILE" ]]; then
    jq . "$TOK_FILE"
  else
    yellow "Token files unfound: $TOK_FILE"
  fi
}

# ====== 业务函数 ======
login() {
  local id_or_handle="$1"
  local password="$2"
  green "→ 登录中：$id_or_handle"

  # 三种常见 payload 逐个尝试（与历史后端对齐）
  local payloads=(
    "$(jq -nc --arg x "$id_or_handle" --arg p "$password" '{email_or_handle:$x, password:$p}')"
    "$(jq -nc --arg x "$id_or_handle" --arg p "$password" '{idOrHandle:$x, password:$p}')"
    "$(jq -nc --arg x "$id_or_handle" --arg p "$password" '{idOrHandle:$x, pass:$p}')"
  )

  local json data tried=0
  for body in "${payloads[@]}"; do
    tried=$((tried+1))
    yellow "尝试第 $tried 种字段：$(echo "$body" | jq -c .)"
    json=$(api_json POST "/auth/login" -d "$body")
    echo "$json" | jq .

    # 兼容两种返回壳：{ok:true,data:{...}} 或直接 {user,...}
    if [[ "$(echo "$json" | jq -r '.ok // empty')" == "true" ]]; then
      data=$(echo "$json" | jq -r '.data')
      save_tokens "$data"
      return 0
    elif [[ "$(echo "$json" | jq -r 'has("access_token")')" == "true" ]]; then
      # 无 ok 壳，直接就是 data
      save_tokens "$json"
      return 0
    fi

    yellow "这一种字段不匹配，继续尝试…"
  done

  red "登录失败：所有字段组合都不匹配。"
  red "建议：看上面每次尝试的响应，确认服务端期望的字段名。"
  exit 1
}

change_password() {
  local old="$1"
  local new="$2"
  green "→ 修改密码"
  local payload
  payload=$(jq -nc --arg o "$old" --arg n "$new" '{oldPassword:$o, newPassword:$n}')
  local resp
  resp=$(api_json POST "/users/change-password" -d "$payload")
  echo "$resp" | jq .
}

me() {
  green "→ /me（可选：验证 Authorization 是否生效）"
  # 需要后端有 /api/v1/me（中间件解析后返回 uid）。没有就忽略此函数。
  api_json GET "/me" | jq .
}

logout_local() {
  rm -f "$TOK_FILE"
  green "已清除本地 token"
}

# ====== 用法 ======
usage() {
  cat <<'USAGE'
用法：
  ./ns.sh login <idOrHandle_or_email> <password>
  ./ns.sh change-password <oldPassword> <newPassword>
  ./ns.sh me
  ./ns.sh tokens
  ./ns.sh logout-local

环境变量：
  BASE_URL   默认 http://127.0.0.1:8000

示例：
  ./ns.sh login alice pass1234
  ./ns.sh change-password pass1234 qqqqqqq1
USAGE
}

# ====== 主流程 ======
main() {
  require_tools
  local cmd="${1:-}"; shift || true
  case "$cmd" in
    login)
      [[ $# -eq 2 ]] || { usage; exit 1; }
      login "$1" "$2"
      ;;
    change-password)
      [[ $# -eq 2 ]] || { usage; exit 1; }
      change_password "$1" "$2"
      ;;
    me)
      me
      ;;
    tokens)
      show_tokens
      ;;
    logout-local)
      logout_local
      ;;
    *)
      usage; exit 1;;
  esac
}

main "$@"