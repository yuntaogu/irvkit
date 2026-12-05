#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
API="$BASE_URL/api/v1"

need() { command -v "$1" >/dev/null 2>&1 || { echo "Missing: $1"; exit 1; }; }
need curl; need jq

# 每次运行生成新后缀，避免唯一键冲突（macOS 有 shasum；Linux 可替换为 sha1sum）
SUFFIX="$(date +%s%N | shasum | cut -c1-8)"
A_HANDLE="alice_${SUFFIX}"
B_HANDLE="bob_${SUFFIX}"
A_EMAIL="${SUFFIX}.alice@example.com"
B_EMAIL="${SUFFIX}.bob@example.com"
PASSWORD="pass12345"

# -------- 通用输出 --------
jprint() {
  local body="$1"
  if echo "$body" | jq -e . >/dev/null 2>&1; then
    echo "$body" | jq .
  else
    echo "---- Non-JSON response ----"
    echo "$body"
    echo "---------------------------"
    exit 1
  fi
}

# -------- 统一请求（携带可选 Authorization），自动打印 HTTP 状态 --------
_raw_call() {
  local method="$1" path="$2" data="${3:-}" token="${4:-}"
  local code
  if [ -n "$data" ]; then
    code=$(curl -sS -o /tmp/resp.json -w "%{http_code}" -X"$method" \
      "$API$path" \
      -H 'Content-Type: application/json' \
      ${token:+ -H "Authorization: Bearer $token"} \
      --data-binary "$data")
  else
    code=$(curl -sS -o /tmp/resp.json -w "%{http_code}" -X"$method" \
      "$API$path" ${token:+ -H "Authorization: Bearer $token"})
  fi
  echo "HTTP $code $method $path" 1>&2
  cat /tmp/resp.json
}

# -------- 自动 401→refresh→重试 --------
call() {
  # call <method> <path> [json_data] [access_token] [refresh_token]
  local method="$1" path="$2" data="${3:-}" at="${4:-}" rt="${5:-}"
  local res; res="$(_raw_call "$method" "$path" "$data" "$at")"
  if echo "$res" | jq -e '.ok==false and .error.code=="UNAUTHORIZED"' >/dev/null 2>&1; then
    if [ -z "${rt:-}" ]; then
      echo "No refresh token available, cannot refresh" 1>&2
      jprint "$res"; return
    fi
    echo "Token expired. Refreshing..." 1>&2
    local new; new="$(_raw_call POST /auth/refresh "{\"refresh_token\":\"$rt\"}")"
    local new_at; new_at="$(echo "$new" | jq -r '.data.access_token')"
    if [ "$new_at" = "null" ] || [ -z "$new_at" ]; then
      echo "Refresh failed:" 1>&2; jprint "$new"; exit 1
    fi
    # 再试一次
    res="$(_raw_call "$method" "$path" "$data" "$new_at")"
    echo "$res"
  else
    echo "$res"
  fi
}

# -------- 注册（失败则继续），登录并导出变量 --------
register_or_ignore() {
  local email="$1" handle="$2"
  local res; res="$(_raw_call POST /auth/register "{\"email\":\"$email\",\"handle\":\"$handle\",\"password\":\"$PASSWORD\"}")"
  jprint "$res" || true
}

login_and_export() {
  local ident="$1" who="$2"
  local res; res="$(_raw_call POST /auth/login "{\"email_or_handle\":\"$ident\",\"password\":\"$PASSWORD\"}")"
  jprint "$res"
  local at rt uid
  at="$(echo "$res" | jq -r '.data.access_token')"
  rt="$(echo "$res" | jq -r '.data.refresh_token')"
  uid="$(echo "$res" | jq -r '.data.user.id')"
  if [ "$who" = "Alice" ]; then
    export A_ACCESS="$at"; export A_REFRESH="$rt"; export A_UID="$uid"
  else
    export B_ACCESS="$at"; export B_REFRESH="$rt"; export B_UID="$uid"
  fi
}

echo "== NovaSocial Smoke Test against $API =="

echo "-- Register users (idempotent)"
register_or_ignore "$A_EMAIL" "$A_HANDLE"
register_or_ignore "$B_EMAIL" "$B_HANDLE"

echo "-- Login Alice"
login_and_export "$A_HANDLE" "Alice"

echo "-- Login Bob"
login_and_export "$B_HANDLE" "Bob"

echo "-- Alice: create a post"
PA="$(call POST /posts '{"body":"Hello world from Alice"}' "$A_ACCESS" "$A_REFRESH")"
jprint "$PA"
A_POST_ID="$(echo "$PA" | jq -r '.data.id')"

echo "-- Bob: create a post"
PB="$(call POST /posts '{"body":"Bob says hi"}' "$B_ACCESS" "$B_REFRESH")"
jprint "$PB"
B_POST_ID="$(echo "$PB" | jq -r '.data.id')"

echo "-- Alice: follow Bob"
jprint "$(call POST "/follows/$B_UID" '' "$A_ACCESS" "$A_REFRESH")"

echo "-- Alice: home feed (should include Bob's post)"
jprint "$(call GET /feed/home '' "$A_ACCESS" "$A_REFRESH")"

echo "-- Alice: comment on Bob's post"
CMA="$(call POST "/posts/$B_POST_ID/comments" '{"body":"Nice post!"}' "$A_ACCESS" "$A_REFRESH")"
jprint "$CMA"
A_COMMENT_ID="$(echo "$CMA" | jq -r '.data.comment_id')"
echo "Comment id=$A_COMMENT_ID"

echo "-- List comments on Bob's post"
jprint "$(_raw_call GET "/posts/$B_POST_ID/comments")"

echo "-- Alice: like Bob's post"
jprint "$(call POST /likes "{\"target_type\":\"post\",\"target_id\":$B_POST_ID}" "$A_ACCESS" "$A_REFRESH")"

echo "-- Alice: share Bob's post"
jprint "$(call POST /shares "{\"post_id\":$B_POST_ID,\"channel\":\"link\"}" "$A_ACCESS" "$A_REFRESH")"

echo "-- Search posts with 'hi'"
jprint "$(_raw_call GET "/search?q=hi&type=post")"

echo "-- Refresh Alice access token (manual)"
NEW="$( _raw_call POST /auth/refresh "{\"refresh_token\":\"$A_REFRESH\"}" )"; jprint "$NEW"
A_ACCESS="$(echo "$NEW" | jq -r '.data.access_token')"

echo "-- Alice: unlike Bob's post"
jprint "$(call DELETE /likes "{\"target_type\":\"post\",\"target_id\":$B_POST_ID}" "$A_ACCESS" "$A_REFRESH")"

echo "-- Alice: unfollow Bob"
jprint "$(call DELETE "/follows/$B_UID" '' "$A_ACCESS" "$A_REFRESH")"

echo "-- Get Alice user feed"
jprint "$(_raw_call GET "/feed/user/$A_UID")"

echo "-- Thread view of Alice post"
jprint "$(_raw_call GET "/threads/$A_POST_ID")"

echo "-- Delete Alice post"
jprint "$(call DELETE "/posts/$A_POST_ID" '' "$A_ACCESS" "$A_REFRESH")"

# ======== 站内消息 & 通知 ========
echo "-- A -> B send first DM (auto create/reuse conversation)"
DM_SEND="$(call POST /messages/send "{\"to_user_id\":$B_UID,\"body\":\"hello $SUFFIX\",\"msg_type\":\"text\"}" "$A_ACCESS" "$A_REFRESH")"
jprint "$DM_SEND"
CONV_ID="$(echo "$DM_SEND" | jq -r '.data.conversation_id // .data.conversationId // .conversation_id')"
MSG_ID_A="$(echo "$DM_SEND" | jq -r '.data.message_id // .data.messageId // .message_id')"
echo "Conversation=$CONV_ID, Message(A)=$MSG_ID_A"

echo "-- B poll notifications (should include category=message)"
STREAM_B="$(call GET "/notifications/stream?since_id=0&limit=50&categories=message" '' "$B_ACCESS" "$B_REFRESH")"
jprint "$STREAM_B"
NEXT_SINCE="$(echo "$STREAM_B" | jq -r '.data.next_since_id // .next_since_id // .data.nextSinceId // 0')"

echo "-- B list conversation messages (by real conversation_id)"
MSGS_B="$(call GET "/conversations/$CONV_ID/messages?limit=50" '' "$B_ACCESS" "$B_REFRESH")"
jprint "$MSGS_B"
LAST_MSG_ID="$(echo "$MSGS_B" | jq -r '.data.items[-1].id // .items[-1].id')"

echo "-- B mark read (use last message id)"
jprint "$(call POST "/conversations/$CONV_ID/read" "{\"last_read_message_id\":$LAST_MSG_ID}" "$B_ACCESS" "$B_REFRESH")"

echo "== All done =="