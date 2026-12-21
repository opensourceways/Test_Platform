# OM-Webserver OIDC 接口文档

> **分支**：`feature/add-rfc8628-device-flow`
> **基座路径**：`/oneid`
> **源码位置**：`src/main/java/com/om/controller/OidcController.java`
> **最后更新**：2026-09-03

---

## 目录

1. [架构总览](#1-架构总览)
2. [接口清单](#2-接口清单)
3. [接口详情](#3-接口详情)
4. [接口调用逻辑（流程图）](#4-接口调用逻辑流程图)
5. [错误码参考](#5-错误码参考)
6. [Redis Key 参考](#6-redis-key-参考)
7. [配置项参考](#7-配置项参考)

---

## 1. 架构总览

### 1.1 双实现 + 策略分发

OIDC 服务采用策略模式，由 `OidcServiceContext` 根据配置项 `huaweiID.oauth2.tokenUrl` 决定使用哪个实现：

```
OidcController
    │
    └── OidcServiceContext.getService()
            │
            ├── 配置了 huaweiID.oauth2.tokenUrl  →  HWIDOidcService  (huaweiIDOidcService)
            │                                       华为云 ID 模式，仅支持 authorize / cache/redirecturi
            │
            └── 未配置                              →  OidcService      (normalOidcService)
                                                        标准 OneID 模式，支持全部接口
                                                            │
                                                            └── RFC 8628 Device Flow 委托给
                                                                DeviceFlowService
```

| 实现类 | Bean 名 | 支持的接口 |
|--------|---------|-----------|
| `OidcService` | `normalOidcService` | 全部 11 个接口（device flow 委托 `DeviceFlowService`） |
| `HWIDOidcService` | `huaweiIDOidcService` | 仅 `oidcAuthorize`、`oidcCacheRedirectUrl`；其余返回 500 |

### 1.2 鉴权机制

| 机制 | 说明 |
|------|------|
| `@AuthingUserToken` | AOP 拦截器，校验请求头/cookie 中的用户登录态 token。用于需要用户已登录的接口 |
| `_Y_G_` Cookie | 用户登录凭证 cookie，通过 `@CookieValue` 注入 |
| `Authorization: Bearer {token}` | CLI/客户端用 access_token 调用 user/userdata 接口 |
| `Authorization: Basic {base64(client_id:client_secret)}` | token 接口的客户端鉴权（authorization_code/password grant） |
| `@RequestLimitRedis` | 基于 Redis 的限流拦截器，每个接口有独立的 period/count 配置 |

### 1.3 token 加密说明

- access_token / refresh_token **不是明文 JWT**，而是经 RSA 加密后的密文。
- 调用方收到的是密文 token；使用时由后端 `AuthingUtil.rsaDecryptToken()` 解密后再 `JWT.decode()`。
- 换言之，这些 token 仅能被本服务后端解析（私钥在本服务），客户端只做存储和透传。

---

## 2. 接口清单

共 11 个接口，base path = `/oneid`：

| # | 方法 | 路径 | 名称 | 鉴权 | 实现模式 |
|---|------|------|------|------|---------|
| 1 | GET | `/oidc/.well-known/openid-configuration` | OIDC Discovery 配置 | 无 | normal |
| 2 | GET | `/oidc/authorize` | 授权入口（重定向到登录页） | 无 | normal + hwid |
| 3 | POST | `/oidc/cache/redirecturi` | 缓存回调地址 | 无 | hwid only |
| 4 | GET | `/oidc/auth` | 生成授权码 code | `@AuthingUserToken` | normal |
| 5 | POST | `/oidc/token` | 令牌端点（多 grant_type） | Basic/client_id | normal |
| 6 | GET | `/oidc/user` | UserInfo 用户信息 | Bearer access_token | normal |
| 7 | POST | `/oidc/device/code` | 申请 device_code（RFC 8628 §3.1） | 无 | normal |
| 8 | GET | `/oidc/device` | 设备授权验证页入口（302） | 无 | normal |
| 9 | POST | `/oidc/device/decision` | 用户 approve/deny（RFC 8628 §3.3） | `@AuthingUserToken` | normal |
| 10 | POST | `/oidc/device/user-data` | 用户写入自定义数据（扩展） | `@AuthingUserToken` | normal |
| 11 | GET | `/oidc/device/user-data` | CLI 读取自定义数据（扩展） | Bearer access_token | normal |

---

## 3. 接口详情

### 3.1 GET `/oneid/oidc/.well-known/openid-configuration`

**OIDC Discovery 配置查询。** 返回标准 OIDC 发现文档，供客户端自动发现各端点地址。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 1000 次 |
| 鉴权 | 无 |
| 请求参数 | 无 |

**响应体**（`Content-Type: application/json`，字符串形式）：

```jsonc
{
  "issuer": "{oidc.issuer.url}",
  "authorization_endpoint": "{oidc.issuer.url}/authorize",
  "token_endpoint": "{oidc.issuer.url}/token",
  "device_authorization_endpoint": "{oidc.issuer.url}/device/code",
  "userinfo_endpoint": "{oidc.issuer.url}/user",
  "jwks_uri": "{oidc.jwks.url}",
  "claims_supported": ["sub","email_verified","phone_number_verified","picture","nickname","phone_number","email","username"],
  "grant_types_supported": ["authorization_code","password","refresh_token","urn:ietf:params:oauth:grant-type:device_code"],
  "response_types_supported": ["code"],
  "scopes_supported": ["openid","profile","nickname","username","picture","email","phone","offline_access"],
  "id_token_signing_alg_values_supported": ["HS256"]
}
```

> ⚠️ HWID 模式不支持此接口，返回 `"Internal Server Error"`。

---

### 3.2 GET `/oneid/oidc/authorize`

**授权入口。** 校验参数后 302 重定向到前端登录页，登录态检查由前端负责。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 1000 次 |
| 鉴权 | 无 |
| 实现差异 | normal / hwid 均支持，但逻辑不同 |

**Query 参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `client_id` | 是 | 客户端 ID |
| `redirect_uri` | 是 | 回调地址（normal 模式需与 Authing 应用配置一致；hwid 模式需匹配 `huaweiID.oidc.validRedirectUri` 白名单，支持 `*` 后缀通配） |
| `response_type` | 是 | 仅支持 `code` |
| `scope` | 否 | 默认 `openid profile` |
| `state` | 否 | 不传则后端自动生成 UUID |
| `entity` | 否 | `register` 时跳注册页 |
| `complementation` | 否 | 透传补充参数 |
| `nonce` | 否 | 透传 nonce |
| `lang` | 否 | 语言 |

**行为（normal 模式）**：
1. 校验 `response_type == "code"`
2. 调 `authingService.appVerify(clientId, redirectUri)` 校验回调地址已注册
3. 补全 state / scope 默认值
4. 302 跳到 `oidc.login.page`（或 `oidc.register.page`），URL 携带全部参数

**行为（hwid 模式）**：
1. 校验 `redirect_uri` 匹配白名单（`huaweiID.oidc.validRedirectUri`，支持 `*` 后缀通配）
2. 自动生成 state
3. 302 跳到 `huaweiID.oidc.login`（或 `huaweiID.oidc.register`），URL 追加 `&state=`
4. 以 `huaweiIdAuthorize_{state}` 为 key，缓存 `redirect_uri` 到 Redis（TTL 300s）

**成功响应**：HTTP 302 重定向到登录页 + body：

```json
{ "status": 200, "error": "OK", "message": "OK", "body": "https://login-page-url?..." }
```

**错误响应**：

| HTTP | 场景 |
|------|------|
| 404 | `response_type` 非 `code`（normal） |
| 404 | `redirect_uri` 未在应用中注册（normal） |
| 400 | 回调地址与配置不符（hwid） |
| 500 | 内部异常 |

---

### 3.3 POST `/oneid/oidc/cache/redirecturi`

**缓存回调地址。** 仅 HWID 模式可用，前端在登录流程中以 state 为 key 缓存回调地址。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 1000 次 |
| 鉴权 | 无 |
| 实现差异 | 仅 hwid；normal 返回 500 |

**表单参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `state` | 否 | state 值 |
| `redirectUri` | 是 | 回调地址（需匹配白名单） |

**行为（hwid 模式）**：
1. 校验 `redirectUri` 匹配白名单
2. 校验 state 非空且长度 ≤ `STATE_LENGTH_LIMIT`
3. 以 `huaweiIdAuthorize_{state}` 为 key 存 Redis（TTL 300s）

**成功响应**：

```json
{ "status": 200, "error": "OK", "message": "OK" }
```

---

### 3.4 GET `/oneid/oidc/auth`

**生成授权码 code。** 用户在前端登录成功后，前端携带 `_Y_G_` cookie 调用此接口，后端生成 code 并拼接到 redirect_uri 返回。

| 项 | 值 |
|----|----|
| 限流 | 默认（`@RequestLimitRedis` 无参） |
| 鉴权 | `@AuthingUserToken`（拦截器校验登录态） |
| 实现差异 | 仅 normal；hwid 返回 500 |

**Cookie / Query 参数**：

| 参数 | 来源 | 必填 | 说明 |
|------|------|------|------|
| `_Y_G_` | Cookie | 否 | 用户登录 token（RSA 加密密文） |
| `client_id` | Query | 是 | 客户端 ID |
| `redirect_uri` | Query | 是 | 回调地址 |
| `response_type` | Query | 是 | 仅 `code` |
| `state` | Query | 否 | 不传则自动生成 |
| `scope` | Query | 是 | 必须包含 `openid` 和 `profile` |

**行为（normal 模式）**：
1. 校验 `response_type == "code"`
2. 校验 scope 包含 `openid` + `profile`
3. URL 解码 redirect_uri
4. 调 `authingService.appVerify` 校验回调地址
5. RSA 解密 token → JWT decode 取 `userId` + `verifyToken`
6. 从 Redis 取 `idToken_{verifyToken}` 并解密
7. 校验用户有权限访问该 app（`authingUserDao.userAccessibleApps`）
8. 生成 32 位随机 code + state
9. 生成 access_token / refresh_token（JWT，audience=userId，iss=ONEID）
10. 以 `code` 为 key 缓存 `oidcCode:{accessToken, refreshToken, idToken, appId, redirectUri, scope, userId}`（TTL = `oidc.code.expire`，默认 60s）
11. 以 `SHA256(refreshToken, salt)` 为 key 缓存 `oidcTokens:{...}`（TTL = refresh_token 过期）
12. 拼接 `redirect_uri?code=xxx&state=xxx` 返回
13. 记录登录审计日志（`LogUtil.createLoginLogs`，含 IP）

**成功响应**：

```json
{
  "status": 200,
  "error": "OK",
  "message": "OK",
  "body": "https://callback.example.com/cb?code=AbC123...&state=xyz789"
}
```

**错误响应**：

| HTTP | 场景 |
|------|------|
| 404 | response_type 非 code |
| 404 | scope 不含 openid+profile |
| 404 | redirect_uri 未注册 |
| 400 | 用户无权限访问该应用 |
| 500 | 内部异常 |

---

### 3.5 POST `/oneid/oidc/token`

**令牌端点。** 支持 4 种 grant_type，是 OIDC 协议的核心枢纽。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 1000 次 |
| 鉴权 | Basic Auth 或表单 client_id/client_secret（视 grant_type） |
| 实现差异 | 仅 normal；hwid 返回 500 |

#### 3.5.1 grant_type=authorization_code

用授权码换取 token。

**表单参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `grant_type` | 是 | `authorization_code` |
| `code` | 是 | 3.4 接口返回的 code |
| `redirect_uri` | 是 | 必须与申请 code 时一致 |
| `client_id` + `client_secret` | 二选一 | 表单方式传客户端凭证 |
| `Authorization: Basic` | 二选一 | `base64(client_id:client_secret)` |
| `logout_uri` | 否 | 登出回调地址（域名需与 redirect_uri 一致） |

**行为**：
1. 解析 appId/appSecret（表单 or Basic Auth）
2. 从 Redis 取 `oidcCode:{...}`，校验 code 有效
3. 校验 client_id、redirect_uri 与 code 缓存一致
4. 校验 app secret
5. 返回 token 包，删除 code（一次性）
6. 若有 logout_uri，调用 `addOidcLogoutUrl` 注册登出回调

**成功响应**：

```json
{
  "access_token": "<RSA加密的JWT密文>",
  "scope": "openid profile",
  "expires_in": 1800,
  "token_type": "Bearer",
  "refresh_token": "<同上，仅 scope 含 offline_access 时返回>",
  "id_token": "<id token，仅 scope 含 id_token 时返回>"
}
```

#### 3.5.2 grant_type=password

用户名密码直接换取 token（ROPC）。

**表单参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `grant_type` | 是 | `password` |
| `account` | 是 | 用户名/手机/邮箱 |
| `password` | 是 | 密码 |
| `redirect_uri` | 是 | 回调地址 |
| `scope` | 否 | 默认 `openid profile` |
| `client_id` + `client_secret` | 二选一 | 客户端凭证 |
| `Authorization: Basic` | 二选一 | `base64(client_id:client_secret)` |

**行为**：
1. 校验 appId/appSecret 非空
2. 校验 password / redirectUri 非空
3. 校验 app 存在且 secret 正确
4. 登录失败次数限制检查（`{account}loginCount`，上限 `login.error.limit.count` 默认 6）
5. 调 `authingService.login` 验证账号密码
6. 成功则生成 access_token / refresh_token，缓存到 Redis
7. 返回 token 包

**成功响应**：同 3.5.1 结构（无 code 流程的 logout 注册）。

#### 3.5.3 grant_type=refresh_token

刷新令牌。

**表单参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `grant_type` | 是 | `refresh_token` |
| `refresh_token` | 是 | 之前获得的 refresh_token |

**行为**：
1. RSA 解密 refresh_token，取 userId + 过期时间
2. 从 Redis 取 `oidcTokens:{...}`（key = `SHA256(refreshToken, salt)`）
3. 校验 refresh_token 未过期
4. 生成新的 access_token + refresh_token（新 refresh 继承旧 refresh 的过期时间）
5. 缓存新 token 包
6. 删除旧 refresh_token key；将旧 access_token 标记失效（写入 `SHA256(accessToken, salt)` 占位）
7. 返回新 token 包

**成功响应**：同 3.5.1 结构。

#### 3.5.4 grant_type=urn:ietf:params:oauth:grant-type:device_code

RFC 8628 设备码换 token。CLI 轮询调用。

**表单参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `grant_type` | 是 | `urn:ietf:params:oauth:grant-type:device_code` |
| `device_code` | 是 | 3.7 接口返回的 device_code |
| `client_id` | 否 | 客户端 ID（也可用 Basic Auth 传） |

> ⚠️ RFC 8628 不要求 client_secret，仅需 client_id。

**行为**（委托 `DeviceFlowService.getOidcTokenByDeviceCode`）：
1. 校验 appId / deviceCode 非空
2. **slow_down 检测**：5s 窗口内轮询 > 12 次则返回 `{"error":"slow_down"}`
3. 从 Redis 取 device entry
4. 校验 client_id 与 entry 中一致
5. 状态机判定：
   - `pending` / `approved` → 返回 `{"error":"authorization_pending"}`（400）
   - `denied` → 返回 `{"error":"access_denied"}`（400）
   - `completed` → 颁发 token
6. 颁发 access_token / refresh_token，缓存到 Redis
7. 删除 device_code entry
8. 返回 token 包（scope 含 `offline_access` 时附 `refresh_token_expires_in`）

**成功响应**（status=completed 时）：

```json
{
  "access_token": "<RSA加密JWT>",
  "token_type": "Bearer",
  "expires_in": 1800,
  "scope": "openid",
  "refresh_token": "<scope含offline_access时>",
  "refresh_token_expires_in": 86400,
  "id_token": "<scope含id_token时>"
}
```

**轮询错误响应**（HTTP 400，body 仅含 error 字段）：

| error 值 | 含义 |
|----------|------|
| `slow_down` | 轮询过快 |
| `authorization_pending` | 用户尚未完成授权 |
| `access_denied` | 用户拒绝授权 |
| `expired_token` | device_code 已过期 |
| `invalid_grant` | client_id 不匹配或状态异常 |

---

### 3.6 GET `/oneid/oidc/user`

**UserInfo 端点。** 根据 access_token 返回用户信息。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 1000 次 |
| 鉴权 | `Authorization: Bearer {access_token}` |
| 实现差异 | 仅 normal；hwid 返回 500 |

**请求头**：

```
Authorization: Bearer {access_token}
```

**行为**：
1. 提取 Bearer token
2. RSA 解密 → JWT decode → 取 userId + scope + 过期时间
3. 校验 token 未被刷新失效（`SHA256(accessToken, salt)` 在 Redis 中应无值）且未过期
4. 查询用户信息
5. 按 scope 组装返回字段：
   - 默认 profile 字段（`oidc.scope.profile` 配置）
   - `identities` scope → 三方登录身份信息
   - `groups` scope → openEuler SIG 组信息（需查 Gitee 用户名）
   - `address` scope → 地址对象
   - 其他 scope → 按 `oidc.scope.other` 映射
6. 补充 `email_verified` / `phone_number_verified` 布尔值

**成功响应**：

```json
{
  "code": 200,
  "data": { "sub":"...", "email":"...", "nickname":"...", ... },
  "msg": "OK",
  "sub": "...",
  "email": "...",
  ...
}
```

> 注：响应体同时包含 `data` 嵌套对象和平铺字段（`res.putAll(userData)`）。

---

### 3.7 POST `/oneid/oidc/device/code`

**RFC 8628 §3.1 - 申请 device_code / user_code。** CLI 启动时调用。

| 项 | 值 |
|----|----|
| 限流 | 60s 内 100 次 |
| 鉴权 | 无（RFC 8628 不要求 client_secret） |
| 实现差异 | 仅 normal；hwid 返回 500 |

**表单参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `client_id` | 是 | 客户端 ID（需在 Authing 中存在） |
| `scope` | 否 | 默认 `openid` |

**行为**（`DeviceFlowService.deviceAuthorize`）：
1. 校验 client_id 非空 + app 存在
2. 生成 device_code（48 字节随机，Base64URL 编码）
3. 生成 user_code（8 字符，去歧义字符集 `BCDFGHJKLMNPQRSTVWXZ23456789`，中间插 `-`，如 `ABCD-EFGH`）
4. 获取客户端 IP + IP 归属地（中英双语）
5. 以 `oidc:device:code:{device_code}` 为 key 存 device entry（TTL 600s）
6. 以 `oidc:device:user_code:{user_code}` 为 key 存反向索引 → device_code（TTL 600s）

**成功响应**：

```json
{
  "device_code": "<48字节随机Base64URL>",
  "user_code": "ABCD-EFGH",
  "verification_uri": "{oidc.issuer.url}/device",
  "verification_uri_complete": "{oidc.issuer.url}/device?user_code=ABCD-EFGH",
  "expires_in": 600,
  "interval": 5
}
```

**device entry 结构**（Redis value，带 `oidcDevice:` 前缀）：

```jsonc
{
  "user_code": "ABCD-EFGH",
  "client_id": "xxx",
  "scope": "openid",
  "status": "pending",        // pending → approved/denied → completed
  "created_at": "1693728000000",
  "client_ip": "1.2.3.4",
  "client_ip_region": "中国 北京",
  "client_ip_region_en": "China Beijing"
}
```

---

### 3.8 GET `/oneid/oidc/device`

**RFC 8628 §3.3 - 设备授权验证页入口。** 后端不出 UI，302 重定向到前端设备授权页。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 1000 次 |
| 鉴权 | 无 |
| 实现差异 | 仅 normal；hwid 返回 500 |

**Query 参数**：

| 参数 | 必填 | 说明 |
|------|------|------|
| `user_code` | 否 | 预填的 user_code |

**行为**（`DeviceFlowService.deviceVerifyRedirect`）：
1. 取 `oidc.device.page` 配置的前端页 URL
2. 拼接 `?user_code={url编码后的user_code}`（若 URL 已含 `?` 则用 `&`）
3. 302 重定向

**成功响应**：HTTP 302 + body：

```json
{ "status": 200, "error": "OK", "message": "OK", "body": "https://frontend/device?user_code=ABCD-EFGH" }
```

---

### 3.9 POST `/oneid/oidc/device/decision`

**RFC 8628 §3.3 - 用户在验证页提交 approve/deny。**

| 项 | 值 |
|----|----|
| 限流 | 10s 内 60 次 |
| 鉴权 | `@AuthingUserToken` |
| 实现差异 | 仅 normal；hwid 返回 500 |

**Cookie / Body 参数**：

| 参数 | 来源 | 必填 | 说明 |
|------|------|------|------|
| `_Y_G_` | Cookie | 否 | 用户登录凭证 |
| `user_code` | JSON Body | 是 | 用户输入的 user_code |
| `decision` | JSON Body | 是 | `approve` 或 `deny` |

**行为**（`DeviceFlowService.deviceDecision`）：
1. 校验 user_code / decision 非空 + decision 值合法
2. 校验 token 非空
3. RSA 解密 token → JWT decode → 取 userId + verifyToken
4. **防爆破**：查 `oidc:device:fail:{userId}` 失败计数，≥5 次锁定 600s
5. 查 `oidc:device:user_code:{user_code}` → device_code
6. 查 device entry，校验 status == `pending`（非 pending 返回"已使用"错误）
7. 若 approve：status → `approved`，写入 user_id + approved_at + idToken（从 session 恢复）
8. 若 deny：status → `denied`
9. 保留剩余 TTL 更新 device entry

**approve 成功响应**（附带客户端信息，供前端展示）：

```json
{
  "code": 200,
  "msg": "Success",
  "data": {
    "client_ip": "1.2.3.4",
    "client_ip_region": "中国 北京",
    "client_ip_region_en": "China Beijing",
    "created_at": "1693728000000",
    "created_at_iso": "2023-09-03T04:00:00Z"
  }
}
```

**deny 成功响应**：

```json
{ "code": 200, "msg": "Success", "data": null }
```

---

### 3.10 POST `/oneid/oidc/device/user-data`

**RFC 8628 扩展 - 用户 approve 后写入自定义数据。** 用于浏览器端向 CLI 传递额外信息（如权限配置）。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 60 次 |
| 鉴权 | `@AuthingUserToken` |
| 实现差异 | 仅 normal；hwid 返回 500 |

**Cookie / Body 参数**：

| 参数 | 来源 | 必填 | 说明 |
|------|------|------|------|
| `_Y_G_` | Cookie | 否 | 用户登录凭证 |
| `user_code` | JSON Body | 是 | 用户输入的 user_code |
| `data` | JSON Body | 是 | 要存储的字符串数据（可为 JSON 字符串） |

**行为**（`DeviceFlowService.deviceUserDataSet`）：
1. 校验 user_code / data 非空 + token 非空
2. RSA 解密 token → 取 userId
3. 查 device entry，校验 status == `approved`
4. 校验 entry.user_id == 当前 userId（防越权）
5. 以 `oidc:device:userdata:{device_code}` 为 key 存 `oidcDevice:{"user_id":"X","data":"..."}`（TTL = refresh_token 过期时间，默认 86400s）
6. 将 device entry status 更新为 `completed`（此步完成后 CLI 轮询才能拿到 token）

**成功响应**：

```json
{ "code": 200, "msg": "Success", "data": null }
```

> ⚠️ **关键**：此接口不是必须调用的。但如果不调用，device entry 永远停在 `approved` 状态，CLI 轮询会一直收到 `authorization_pending`。`completed` 状态的转换由本接口触发。
>
> 如果不需要传递自定义数据，仍需调用本接口（data 传空字符串即可）以推进状态机。

---

### 3.11 GET `/oneid/oidc/device/user-data`

**RFC 8628 扩展 - CLI 读取用户写入的数据。** 一次性读取（读后即焚）。

| 项 | 值 |
|----|----|
| 限流 | 10s 内 1000 次 |
| 鉴权 | `Authorization: Bearer {access_token}` |
| 实现差异 | 仅 normal；hwid 返回 500 |

**请求头 / Query 参数**：

| 参数 | 来源 | 必填 | 说明 |
|------|------|------|------|
| `Authorization` | Header | 是 | `Bearer {access_token}` |
| `user_code` | Query | 是 | 对应的 user_code |

**行为**（`DeviceFlowService.deviceUserDataGet`）：
1. 提取 Bearer token
2. RSA 解密 → JWT decode → 取 userId + 过期时间
3. 校验 token 未被刷新失效 + 未过期
4. 查 `oidc:device:user_code:{user_code}` → device_code
5. 查 `oidc:device:userdata:{device_code}` → `{"user_id":"X","data":"..."}`
6. 校验 stored.user_id == 当前 token 的 userId（防越权）
7. 删除 userdata key + user_code 反向索引（读后即焚）
8. 返回 data

**成功响应**：

```json
{ "code": 200, "msg": "Success", "data": { "data": "用户写入的字符串内容" } }
```

---

## 4. 接口调用逻辑（流程图）

### 4.1 授权码流程（Authorization Code Flow）

这是 Web 应用接入 OIDC 的标准流程。

```
┌──────────┐     ┌──────────┐     ┌─────────────┐     ┌──────────┐
│  Client  │     │ Browser  │     │ OneID Server│     │  Authing │
│  (CLI/Web)│     │ (用户)   │     │  (/oneid)   │     │  (用户库) │
└────┬─────┘     └────┬─────┘     └──────┬──────┘     └────┬─────┘
     │                │                  │                  │
     │ ① GET /oidc/authorize?client_id=...&redirect_uri=...  │
     │──────────────────────────────────────────────────────→│
     │                │                  │                  │
     │                │    ② 302 → 登录页 │                  │
     │                │←─────────────────│                  │
     │                │                  │                  │
     │                │  ③ 用户登录（前端）│                  │
     │                │──────────────────│─────────────────→│
     │                │                  │  登录验证 + 下发  │
     │                │                  │  _Y_G_ cookie    │
     │                │←─────────────────│←────────────────│
     │                │                  │                  │
     │                │  ④ GET /oidc/auth?client_id=...&scope=openid+profile
     │                │     Cookie: _Y_G_={token}           │
     │                │─────────────────→│                  │
     │                │                  │  ⑤ 校验登录态     │
     │                │                  │─────────────────→│
     │                │                  │  ⑥ 查用户可访问app │
     │                │                  │←─────────────────│
     │                │                  │  ⑦ 生成 code+token│
     │                │                  │  缓存 code→tokens │
     │                │  ⑧ 返回 redirect_uri?code=xxx&state=yyy
     │                │←─────────────────│                  │
     │                │                  │                  │
     │  ⑨ 浏览器跳转到 redirect_uri?code=xxx                 │
     │←───────────────│                  │                  │
     │                │                  │                  │
     │  ⑩ POST /oidc/token                                │
     │     grant_type=authorization_code                   │
     │     code=xxx&client_id=...&client_secret=...        │
     │──────────────────────────────────→│                 │
     │                │                  │  ⑪ 校验 code     │
     │                │                  │  从 Redis 取 token
     │                │                  │  删除 code(一次性)│
     │  ⑫ 返回 access_token/refresh_token/id_token        │
     │←──────────────────────────────────│                 │
     │                │                  │                  │
     │  ⑬ GET /oidc/user                                   │
     │     Authorization: Bearer {access_token}            │
     │──────────────────────────────────→│                 │
     │                │                  │  ⑭ RSA解密token │
     │                │                  │  查用户信息       │
     │  ⑮ 返回 UserInfo                                   │
     │←──────────────────────────────────│                 │
     │                │                  │                  │
     │  ⑯ (access_token过期后) POST /oidc/token             │
     │      grant_type=refresh_token&refresh_token=...     │
     │──────────────────────────────────→│                 │
     │  ⑰ 返回新的 access_token/refresh_token              │
     │←──────────────────────────────────│                 │
```

### 4.2 设备授权流程（RFC 8628 Device Flow）

这是 CLI/终端工具无法打开浏览器时的流程。

```
┌──────────┐         ┌──────────┐         ┌─────────────┐
│   CLI    │         │  Browser │         │ OneID Server│
│ (终端)   │         │  (用户)  │         │  (/oneid)   │
└────┬─────┘         └────┬─────┘         └──────┬──────┘
     │                    │                     │
     │ ① POST /oidc/device/code                  │
     │   client_id=xxx&scope=openid              │
     │──────────────────────────────────────────→│
     │                    │                     │  生成 device_code + user_code
     │                    │                     │  存 Redis (TTL 600s)
     │ ② 返回 device_code, user_code,           │
     │   verification_uri, interval=5s          │
     │←──────────────────────────────────────────│
     │                    │                     │
     │ ③ 显示 user_code + verification_uri       │
     │   提示用户在浏览器打开                    │
     │                    │                     │
     │                    │  ④ GET /oidc/device?user_code=ABCD-EFGH
     │                    │────────────────────→│
     │                    │  ⑤ 302 → 前端设备授权页
     │                    │←────────────────────│
     │                    │                     │
     │                    │  ⑥ 用户登录 + 输入/确认 user_code
     │                    │     （前端交互）     │
     │                    │                     │
     │                    │  ⑦ POST /oidc/device/decision
     │                    │     Cookie: _Y_G_={token}
     │                    │     Body: {user_code, decision:"approve"}
     │                    │────────────────────→│
     │                    │                     │  校验登录态
     │                    │                     │  校验 user_code 有效
     │                    │                     │  status: pending→approved
     │                    │                     │  写入 user_id + idToken
     │                    │  ⑧ 返回 200 + 客户端IP/归属地信息
     │                    │←────────────────────│
     │                    │                     │
     │                    │  ⑨ (可选) POST /oidc/device/user-data
     │                    │     Cookie: _Y_G_={token}
     │                    │     Body: {user_code, data:"{权限配置JSON}"}
     │                    │────────────────────→│
     │                    │                     │  校验 status==approved
     │                    │                     │  校验 user_id 一致
     │                    │                     │  存 userdata 到 Redis
     │                    │                     │  status: approved→completed ★
     │                    │  ⑩ 返回 200          │
     │                    │←────────────────────│
     │                    │                     │
     │ ⑪ POST /oidc/token (每 5s 轮询)           │
     │   grant_type=urn:ietf:params:oauth:      │
     │   grant-type:device_code                  │
     │   device_code=xxx&client_id=xxx          │
     │──────────────────────────────────────────→│
     │                    │                     │  slow_down 检测
     │                    │                     │  status 仍为 approved?
     │                    │                     │  → authorization_pending
     │ ⑫ 返回 400 {error:"authorization_pending"}│
     │←──────────────────────────────────────────│
     │                    │                     │
     │  (状态变为 completed 后)                   │
     │ ⑬ POST /oidc/token (再次轮询)             │
     │──────────────────────────────────────────→│
     │                    │                     │  status==completed
     │                    │                     │  颁发 access_token + refresh_token
     │                    │                     │  删除 device entry
     │ ⑭ 返回 token 包                            │
     │←──────────────────────────────────────────│
     │                    │                     │
     │ ⑮ (可选) GET /oidc/device/user-data?user_code=ABCD-EFGH
     │   Authorization: Bearer {access_token}    │
     │──────────────────────────────────────────→│
     │                    │                     │  校验 token 归属 user_id
     │                    │                     │  读取 userdata（读后即焚）
     │ ⑯ 返回 {data: "用户写入的数据"}            │
     │←──────────────────────────────────────────│
```

> **状态机**：`pending` →（用户 decision）→ `approved`/`denied` →（用户写 user-data）→ `completed`
>
> CLI 轮询只在 `completed` 时才能拿到 token。`approved` 仍返回 `authorization_pending`。

### 4.3 密码模式流程（Resource Owner Password Credentials）

直接用用户名密码换 token，无需浏览器交互。

```
CLI/Client                    OneID Server                 Authing
   │                              │                           │
   │ POST /oidc/token             │                           │
   │ grant_type=password          │                           │
   │ account=xxx&password=xxx     │                           │
   │ client_id=...&client_secret=...                        │
   │─────────────────────────────→│                           │
   │                              │ 校验 app 凭证             │
   │                              │ 检查登录失败次数           │
   │                              │──────────────────────────→│
   │                              │      验证账号密码           │
   │                              │←──────────────────────────│
   │                              │ 生成 access/refresh_token │
   │                              │ 缓存到 Redis               │
   │  返回 token 包                │                           │
   │←─────────────────────────────│                           │
```

### 4.4 刷新令牌流程（Refresh Token）

```
Client                         OneID Server
  │ POST /oidc/token              │
  │ grant_type=refresh_token      │
  │ refresh_token=xxx             │
  │──────────────────────────────→│
  │                               │ RSA 解密 refresh_token
  │                               │ 校验 Redis 中存在 + 未过期
  │                               │ 生成新 access + refresh token
  │                               │ 删除旧 refresh key
  │                               │ 旧 access_token 标记失效
  │  返回新 token 包              │
  │←──────────────────────────────│
```

---

## 5. 错误码参考

### 5.1 Device Flow 专用错误码（E00100-E00110）

| 错误码 | 英文 | 中文 | 触发场景 |
|--------|------|------|---------|
| E00100 | Device code expired | 设备码已过期 | device_code 在 Redis 中不存在（已过期/已用） |
| E00101 | Device code does not match | 设备码不匹配 | user_code 反查不到 device_code |
| E00102 | Missing required parameter | 缺少必要参数 | user_code/decision/data 为空 |
| E00103 | Decision must be approve or deny | 决定参数只能是 approve 或 deny | decision 值非法 |
| E00104 | User not logged in | 用户未登录 | token 为空 |
| E00105 | User token invalid or expired | 用户凭证无效或已过期 | RSA 解密/JWT decode 失败，或 token 已过期/被刷新 |
| E00106 | Client not found or invalid | 客户端不存在或无效 | client_id 在 Authing 中不存在 |
| E00107 | The device code has already been used | 设备码已使用 | device entry status 非 pending |
| E00108 | Device code has not been approved yet | 设备码尚未授权 | 写 user-data 时 status 非 approved |
| E00109 | The device code does not belong to the current user | 该设备码不属于当前登录用户 | user_id 不匹配（防越权） |
| E00110 | User data not found or expired | 用户数据不存在或已过期 | userdata key 不存在 |

### 5.2 OAuth 标准错误（device flow 轮询）

token 接口 device_code grant 在轮询时返回标准 OAuth2 错误格式（`{"error":"..."}`）：

| error | HTTP | 含义 |
|-------|------|------|
| `slow_down` | 400 | 轮询过快（5s 窗口内 >12 次） |
| `authorization_pending` | 400 | 用户尚未完成授权（status=pending 或 approved） |
| `access_denied` | 400 | 用户拒绝授权（status=denied） |
| `expired_token` | 400 | device_code 已过期 |
| `invalid_grant` | 400 | client_id 不匹配或状态异常 |
| `invalid_request` | 400 | 缺少 device_code 或 client_id |

### 5.3 通用错误码（节选）

| 错误码 | 英文 | 中文 |
|--------|------|------|
| E00030 | Too many failures | 失败次数过多，请1小时后重试 |
| E00048 | Internal Server Error | 服务错误 |
| E00056 | Token invalid or expired | Token 校验失败 |

---

## 6. Redis Key 参考

### 6.1 标准 OIDC 流程

| Redis Key 模式 | Value | TTL | 用途 |
|----------------|-------|-----|------|
| `{code}` | `oidcCode:{json}` | `oidc.code.expire`（默认 60s） | 授权码 → token 映射，一次性 |
| `SHA256(refreshToken, oidcRTSalt)` | `oidcTokens:{json}` | `oidc.refresh.token.expire`（默认 86400s） | refresh_token 索引 → token 包 |
| `SHA256(accessToken, oidcATSalt)` | `accessToken` | `oidc.access.token.expire`（默认 1800s） | 标记 access_token 已被刷新失效 |
| `idToken_{verifyToken}` | 加密的 idToken | - | 用户 session 中的 id_token |
| `loginIdToken_{userId}` | List<OnlineUserInfo JSON> | - | 在线用户列表（含 logoutUrls） |
| `{account}loginCount` | 失败次数 | `mail.code.expire` | 登录失败计数（password grant） |

### 6.2 Device Flow（RFC 8628）

| Redis Key 模式 | Value | TTL | 用途 |
|----------------|-------|-----|------|
| `oidc:device:code:{device_code}` | `oidcDevice:{json}` | 600s | device 主索引 entry |
| `oidc:device:user_code:{user_code}` | `device_code` | 600s | user_code → device_code 反向索引 |
| `oidc:device:poll:{device_code}` | 轮询计数 | 5s | slow_down 检测窗口 |
| `oidc:device:fail:{userId}` | 失败计数 | 600s | user_code 输错次数 |
| `oidc:device:userdata:{device_code}` | `oidcDevice:{json}` | `oidc.refresh.token.expire`（86400s） | 用户写入的自定义数据 |
| `oidc:device:userdata:at:{accessToken}` | - | - | （预留）按 accessToken 索引的 userdata |

### 6.3 HWID 模式

| Redis Key 模式 | Value | TTL | 用途 |
|----------------|-------|-----|------|
| `huaweiIdAuthorize_{state}` | `redirect_uri` | 300s | state → 回调地址缓存 |

---

## 7. 配置项参考

| 配置项 | 默认值 | 说明 |
|--------|--------|------|
| `huaweiID.oauth2.tokenUrl` | （空） | **模式开关**：非空 → HWID 模式；空 → normal 模式 |
| `oidc.issuer.url` | - | OIDC 签发者 URL（discovery + device verification_uri） |
| `oidc.jwks.url` | - | JWKS 公钥地址 |
| `oidc.jwks.appId` | - | JWKS 对应的 appId |
| `oidc.login.page` | - | 登录页 URL |
| `oidc.register.page` | - | 注册页 URL |
| `oidc.device.page` | - | 设备授权验证前端页 URL |
| `oidc.code.expire` | 60 | 授权码有效期（秒） |
| `oidc.access.token.expire` | 1800 | access_token 有效期（秒） |
| `oidc.refresh.token.expire` | 86400 | refresh_token 有效期（秒） |
| `oidc.accessToken.sha256.salt` | - | access_token SHA256 盐值 |
| `oidc.refreshToken.sha256.salt` | - | refresh_token SHA256 盐值 |
| `oidc.scope.profile` | - | profile scope 返回的默认字段列表（逗号分隔） |
| `oidc.scope.authing.mapping` | - | OIDC scope → Authing 字段映射（`oidcField:authingField,...`） |
| `oidc.scope.other` | - | 其他 scope 映射（`scope->field1,field2;...`） |
| `login.error.limit.count` | 6 | 登录失败次数上限（password grant） |
| `huaweiID.oidc.validRedirectUri` | - | HWID 允许的回调地址白名单 |
| `huaweiID.oidc.login` | - | HWID 登录页 URL |
| `huaweiID.oidc.register` | - | HWID 注册页 URL |
| `community` | - | 实例社区标识 |

---

> **文档生成依据**（源码文件）：
> - `controller/OidcController.java` — 11 个端点定义
> - `service/OidcServiceContext.java` — 策略分发
> - `service/OidcService.java` — normal 模式实现（1014 行）
> - `service/HWIDOidcService.java` — HWID 模式实现（307 行）
> - `service/DeviceFlowService.java` — RFC 8628 实现（640 行）
> - `service/inter/OidcServiceInter.java` — 服务接口
> - `service/bean/OidcLoginParam.java` — password grant 参数 bean
> - `result/Constant.java` — Redis key 前缀 + grant_type 常量
> - `modules/MessageCodeConfig.java` — 错误码枚举
