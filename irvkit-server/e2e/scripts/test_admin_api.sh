#!/usr/bin/env bash
set -euo pipefail

# ===== 可配置项（可用环境变量覆盖） =====
BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
ADMIN_EMAIL="${ADMIN_EMAIL:-}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-}"
TARGET_USER_ID="${TARGET_USER_ID:-12}"
TARGET_HANDLE="${TARGET_HANDLE:-alice_001}"
UPDATE_DISPLAY_NAME="${UPDATE_DISPLAY_NAME:-Alice Zhang}"
UPDATE_STATUS="${UPDATE_STATUS:-active}"
UPDATE_IS_ADMIN="${UPDATE_IS_ADMIN:-0}" # 0/1
MODE="${1:-}" # 支持 --auto 全自动

JQ_BIN="$(command -v jq || true)"

say() { printf "\n\033[1;34m==> %s\033[0m\n" "$*"; }
ok()  { printf "\033[1;32m[OK]\033[0m %s\n" "$*"; }
err() { printf "\033[1;31m[ERR]\033[0m %s\n" "$*" >&2; }
pp()  { [[ -n "$JQ_BIN" ]] && echo "$1" | jq . || echo "$1"; }
pause(){ [[ "$MODE" == "--auto" ]] || read -r -p "按回车继续..." _; }

api() {
  # api METHOD PATH [DATA_JSON]
  local method="$1"; shift
  local path="$1"; shift || true
  local data="${1:-}"

  # 先初始化空数组，避免 set -u 报 unbound variable
  local -a auth_header=()
  local -a body=()

  if [[ "${ACCESS_TOKEN:-}" != "" ]]; then
    auth_header=(-H "Authorization: Bearer ${ACCESS_TOKEN}")
  fi
  if [[ -n "$data" ]]; then
    body=(-H "Content-Type: application/json" --data "$data")
  fi

  curl -sS -X "$method" "${BASE_URL}${path}" "${auth_header[@]}" "${body[@]}"
}

extract_token() {
  local json="$1"
  if [[ -n "$JQ_BIN" ]]; then
    echo "$json" | jq -r '.data.access_token // .data.tokens.accessToken // empty'
  else
    echo "$json" | sed -n 's/.*"access_token":"\([^"]*\)".*/\1/p'
  fi
}

main() {
  say "1) 环境确认"
  echo "BASE_URL        = $BASE_URL"
  echo "TARGET_USER_ID  = $TARGET_USER_ID"
  echo "TARGET_HANDLE   = $TARGET_HANDLE"
  [[ -n "$JQ_BIN" ]] && ok "jq 已安装：$JQ_BIN" || echo "[提示] 未装 jq，输出为原始 JSON"
  pause

  # 交互式获取管理员账号/密码（若未通过环境变量提供）
  if [[ -z "$ADMIN_EMAIL" ]]; then
    read -r -p "管理员邮箱: " ADMIN_EMAIL
  else
    echo "ADMIN_EMAIL     = $ADMIN_EMAIL"
  fi
  if [[ -z "$ADMIN_PASSWORD" ]]; then
    read -rs -p "管理员密码: " ADMIN_PASSWORD; echo
  fi

  say "2) 管理后台登录 /api/v1/admin/login"
  local login_payload
  login_payload=$(printf '{"email":"%s","password":"%s"}' "$ADMIN_EMAIL" "$ADMIN_PASSWORD")
  local login_resp
  login_resp="$(api POST /api/v1/admin/login "$login_payload" || true)"
  pp "$login_resp"

  if echo "$login_resp" | grep -q '"ok":false'; then
    err "Login 失败（检查 is_admin / 账号密码）"
    exit 1
  fi

  ACCESS_TOKEN="$(extract_token "$login_resp")"
  if [[ -z "$ACCESS_TOKEN" ]]; then
    err "未能解析 access token"
    exit 1
  fi
  ok "已拿到 access token"
  pause

  say "3) 按 id 查询用户 /api/v1/admin/users/{id}"
  local show_by_id_resp
  show_by_id_resp="$(api GET "/api/v1/admin/users/${TARGET_USER_ID}")"
  pp "$show_by_id_resp"
  pause

  say "4) 按 handle 查询用户 /api/v1/admin/users/@{handle}"
  local show_by_handle_resp
  show_by_handle_resp="$(api GET "/api/v1/admin/users/@${TARGET_HANDLE}")"
  pp "$show_by_handle_resp"
  pause

  say "5) 更新用户 /api/v1/admin/users/{id} (PUT)"
  echo "将把 #${TARGET_USER_ID} 的 display_name/status/is_admin 更新为："
  echo "  display_name = ${UPDATE_DISPLAY_NAME}"
  echo "  status       = ${UPDATE_STATUS}"
  echo "  is_admin     = ${UPDATE_IS_ADMIN}"
  pause

  local update_payload
  if [[ -n "$JQ_BIN" ]]; then
    update_payload=$(jq -n \
      --arg name "$UPDATE_DISPLAY_NAME" \
      --arg status "$UPDATE_STATUS" \
      --argjson is_admin "$UPDATE_IS_ADMIN" \
      '{display_name:$name, status:$status, is_admin:$is_admin}')
  else
    update_payload=$(printf '{"display_name":"%s","status":"%s","is_admin":%s}' \
      "$UPDATE_DISPLAY_NAME" "$UPDATE_STATUS" "$UPDATE_IS_ADMIN")
  fi
  local update_resp
  update_resp="$(api PUT "/api/v1/admin/users/${TARGET_USER_ID}" "$update_payload")"
  pp "$update_resp"
  pause

  say "6) 软删除用户 /api/v1/admin/users/{id} (DELETE)"
  if [[ "$MODE" != "--auto" ]]; then
    read -r -p "确认要软删除用户 #${TARGET_USER_ID} ? [y/N] " yn
    [[ "${yn:-N}" =~ ^[Yy]$ ]] || { echo "已跳过删除。"; ok "测试完成"; exit 0; }
  fi
  local delete_resp
  delete_resp="$(api DELETE "/api/v1/admin/users/${TARGET_USER_ID}")"
  pp "$delete_resp"

  ok "全部接口调用完成"
}

main "$@"