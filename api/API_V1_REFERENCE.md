# FamilyBudgetHome — API v1 Reference

This document describes all endpoints in `api/modules/v1/controllers/` so an agent or client can authenticate, send requests, and parse responses reliably.

---

## 1. Base URL & Headers

- **Base URL:** `/FamilyBudgetHome/api` (configured in `api/config/main.php`)
- **Version prefix:** `/v1`
- **Full prefix:** `/FamilyBudgetHome/api/v1`
- **Required headers:**
  - `Accept: application/json`
  - `Content-Type: application/json` (for `POST`, `PUT`, `PATCH`)
  - `Authorization: Bearer <token>` (for all protected endpoints; `<token>` is `user.auth_key` returned by `signup` or `login`)

> **Routing:** All `v1` routes (`auth`, `familia`, `orcamento`, `rendimento`, `bolsa`, `despesa`) are configured in `api/config/main.php` under `components.urlManager.rules`.

---

## 2. Standard Response & Error Structure

Every endpoint returns JSON with the same 3-key envelope (`status`, `message`, `data`), enforced by `BaseApiController` and `api/config/main.php` (`response.on beforeSend`).

### Success Envelope
```json
{
  "status": "success",
  "message": "Human-readable description.",
  "data": { }
}
```
- `data` may be an object, an array of objects, or `null` (e.g. `leave`, `delete`).

### Error Envelope (General)
```json
{
  "status": "error",
  "message": "Human-readable error explanation.",
  "data": null
}
```

### Error Envelope (Validation / Field Errors)
When a `400` or `422` error is caused by invalid input or a limit check, `data` contains an `errors` object keyed by field name:
```json
{
  "status": "error",
  "message": "Erro ao criar a despesa.",
  "data": {
    "errors": {
      "valor": [
        "O valor da despesa excede o valor alocado da bolsa."
      ]
    }
  }
}
```

### Common HTTP Status Codes
| Code | Meaning |
| :--- | :--- |
| `200` | Request succeeded (`GET`, `PUT`, `PATCH`, `DELETE`, `login`, `join`). |
| `201` | Resource created (`POST` `signup`, `create`). |
| `400` | Business rule violation (e.g., duplicate monthly budget, spending limit exceeded, user already in a family). |
| `401` | Missing, invalid, or inactive-user Bearer token; or invalid login credentials. |
| `403` | Authenticated, but lacking role/permission, not a member of the target family, not assigned to the bag, or not the creator of the expense. |
| `404` | Resource not found, soft-deleted (`deleted_at != null`), invalid/non-numeric ID, or ID does not belong to the parent resource in the URL. |
| `405` | HTTP method not allowed for this endpoint (`VerbFilter`). |
| `422` | Input validation failed (missing required fields, wrong types, `valor <= 0`, invalid `mensal`). |
| `500` | Unexpected server/persistence failure. |

---

## 3. Data Models (JSON Shapes)

All timestamps (`created_at`, `updated_at`, `deleted_at`) are Unix timestamps (`int`, seconds) or `null`. Boolean flags stored in DB (`permitir_exceder_orcamento`, `permitir_exceder_bolsa`, `mensal`) are returned as `0` or `1`.

### `User`
```json
{
  "id": 1,
  "username": "joao",
  "email": "joao@example.com",
  "role": "owner",
  "familia": null
}
```
- `familia` is included on `login` and `me` (`null` if the user has no active family, or a `Familia` object below).

### `Familia`
```json
{
  "id": 10,
  "nome": "Família Silva",
  "permitir_exceder_orcamento": 0,
  "permitir_exceder_bolsa": 0,
  "membros": [
    {
      "id": 1,
      "username": "joao",
      "role": "owner"
    },
    {
      "id": 2,
      "username": "maria",
      "role": "member"
    }
  ],
  "created_at": 1735000000,
  "updated_at": 1735000000,
  "deleted_at": null,
  "codigo": {
    "id": 5,
    "codigo": "AB12CD",
    "descricao": "Código gerado automaticamente"
  }
}
```
- `deleted_at` is only present in the JSON when non-null (e.g., in the `DELETE /v1/familia/{id}` response).
- `codigo` is only present when the authenticated user has `updateFamilia` permission (`leader` or `owner`). For `member`, `codigo` is omitted.

### `Orcamento`
```json
{
  "id": 1,
  "id_familia": 10,
  "mes": 1,
  "ano": 2027,
  "created_at": 1735000000,
  "updated_at": 1735000000
}
```
- `deleted_at` is only included if non-null.

### `Rendimento`
```json
{
  "id": 12,
  "id_orcamento": 1,
  "id_criador": 5,
  "id_rendimento_original": null,
  "nome": "Salário Mensal",
  "valor": 1850.5,
  "mensal": 1,
  "created_at": 1735000000,
  "updated_at": 1735000000,
  "deleted_at": null
}
```
- `id_criador`: `int` (ID of the user who created the income).
- `id_rendimento_original`: `int|null` (references the source income if copied from a previous month).

### `Bolsa`
```json
{
  "id": 4,
  "id_orcamento": 1,
  "nome": "Supermercado",
  "valor_alocado": 500,
  "mensal": 1,
  "created_at": 1735000000,
  "updated_at": 1735000000,
  "deleted_at": null
}
```

### `Despesa`
```json
{
  "id": 25,
  "id_bolsa": 4,
  "id_criador": 2,
  "nome": "Compras Semanais",
  "valor": 120.5,
  "mensal": 0,
  "created_at": 1735000000,
  "updated_at": 1735000000,
  "deleted_at": null
}
```
- `id_criador`: `int` (ID of the `User` who created the expense).
- `mensal`: `0|1` (present when the `mensal` column exists in the `despesa` table).

---

## 4. Roles Summary

| Role | Scope |
| :--- | :--- |
| `pending` | Newly registered user without a family. Can only `POST /v1/familia/create` or `POST /v1/familia/join/{codigo}` (plus `/v1/auth/me`). |
| `member` | Belongs to a family. Can view family (without invite code), manage `rendimentos`, view assigned `bolsas`, and manage own `despesas` in assigned `bolsas`. |
| `leader` | Inherits `member`. Can view family with invite code, update family, manage `orcamentos`, manage all `bolsas`, and manage all `despesas` in the family. |
| `owner` | Inherits `leader`. Cannot `leave` family without transferring ownership; only role that can `DELETE` the family. |

---

## 5. Endpoints

### 5.1 Auth (`AuthController`)

#### `POST /v1/auth/signup`
- **Auth:** Public
- **Description:** Registers a new active user with role `pending` and returns their Bearer token.
- **Body (JSON):**
  - `username` (`string`, required, unique, 2–255 chars)
  - `email` (`string`, required, valid email, unique)
  - `password` (`string`, required, min 8 chars)
- **Success (`201`):**
  ```json
  {
    "status": "success",
    "message": "Utilizador criado com sucesso.",
    "data": {
      "token": "<auth_key>",
      "user": {
        "id": 1,
        "username": "joao",
        "email": "joao@example.com",
        "role": "pending"
      }
    }
  }
  ```
- **Errors:** `405` wrong verb; `422` validation or type errors (`data.errors`).

#### `POST /v1/auth/login`
- **Auth:** Public
- **Description:** Authenticates a user and returns their Bearer token, profile, role, and active family (`familia.codigo` included only for `leader`/`owner`).
- **Body (JSON):**
  - `username` (`string`, required)
  - `password` (`string`, required)
  - `rememberMe` (`bool`, optional)
- **Success (`200`):**
  ```json
  {
    "status": "success",
    "message": "Login efetuado com sucesso.",
    "data": {
      "token": "<auth_key>",
      "user": {
        "id": 1,
        "username": "joao",
        "email": "joao@example.com",
        "role": "owner",
        "familia": {
          "id": 10,
          "nome": "Família Silva",
          "permitir_exceder_orcamento": 0,
          "permitir_exceder_bolsa": 0,
          "membros": [{ "id": 1, "username": "joao", "role": "owner" }],
          "created_at": 1735000000,
          "updated_at": 1735000000,
          "codigo": { "id": 5, "codigo": "AB12CD", "descricao": "Código gerado automaticamente" }
        }
      }
    }
  }
  ```
- **Errors:** `401` invalid credentials; `405` wrong verb; `422` non-string/invalid field types.

#### `GET /v1/auth/me`
- **Auth:** Bearer token (any role)
- **Description:** Returns the authenticated user's profile, role, and active family (`null` if `pending`). Includes `familia.codigo` only for `leader`/`owner`.
- **Success (`200`):** `data` has the same shape as `data.user` in `login`.
- **Errors:** `401` missing/invalid token; `405` wrong verb.

---

### 5.2 Família (`FamiliaController`)

#### `POST /v1/familia/create`
- **Auth:** Bearer token (`pending` — requires `createFamilia` permission)
- **Description:** Creates a new family, generates an initial invite code, adds the user to `membro_familia`, and sets their role to `owner`.
- **Body (JSON):**
  - `nome` (`string`, required, max 255 chars)
- **Success (`201`):** `data` is the created `Familia` object including `codigo` and `membros`.
- **Errors:** `400` user already belongs to an active family; `401` unauthenticated; `403` lacks `createFamilia`; `422` validation error (`nome`).

#### `GET /v1/familia/{id}`
- **Auth:** Bearer token (`member`, `leader`, `owner` — requires `readFamilia` + active membership)
- **URL params:** `id` (`int`, family ID)
- **Description:** Returns details of the specified family. Includes `codigo` only for `leader`/`owner`.
- **Success (`200`):** `data` is the `Familia` object.
- **Errors:** `401` unauthenticated; `403` lacks permission or not an active member of this family; `404` family not found or deleted.

#### `GET /v1/familia/my-familia`
- **Auth:** Bearer token (any role)
- **Description:** Returns the authenticated user's current active family. Includes `codigo` only for `leader`/`owner`.
- **Success (`200`):** `data` is the `Familia` object.
- **Errors:** `401` unauthenticated; `404` user does not belong to any active family.

#### `POST /v1/familia/join/{codigo}`
- **Auth:** Bearer token (`pending` — requires `createFamilia`)
- **URL params:** `codigo` (`string`, 6-char invitation code)
- **Description:** Adds (or reactivates) the user as a `member` of the family matching `{codigo}` and automatically rotates the family's invitation code so the old code is invalidated.
- **Success (`200`):** `data` is the `Familia` object (without `codigo`).
- **Errors:** `400` user is already a member of this or another active family; `401` unauthenticated; `403` lacks `createFamilia`; `404` invalid/stale/deleted code or family not found.

#### `PUT /v1/familia/{id}`
- **Auth:** Bearer token (`leader`, `owner` — requires `updateFamilia` + active membership)
- **URL params:** `id` (`int`, family ID)
- **Body (JSON):**
  - `nome` (`string`, optional, max 255 chars)
  - `permitir_exceder_orcamento` (`bool|0|1`, optional)
  - `permitir_exceder_bolsa` (`bool|0|1`, optional)
  - *(Other fields like `id_codigo`, `deleted_at`, `created_at` are ignored.)*
- **Success (`200`):** `data` is the updated `Familia` object including `codigo`.
- **Errors:** `401` unauthenticated; `403` not a leader/owner of this family; `404` family not found; `422` validation error.

#### `DELETE /v1/familia/{id}/leave`
- **Auth:** Bearer token (`member`, `leader` — `owner` is blocked)
- **URL params:** `id` (`int`, family ID)
- **Description:** Soft-deletes the user's membership in the family and resets their role to `pending`.
- **Success (`200`):** `data` is `null`.
- **Errors:** `401` unauthenticated; `403` user is the `owner` (cannot leave without transferring ownership); `404` family not found or user is not a member.

#### `DELETE /v1/familia/{id}`
- **Auth:** Bearer token (`owner` of this family)
- **URL params:** `id` (`int`, family ID)
- **Description:** Soft-deletes the family, marks all memberships as deleted, and resets all active members' roles to `pending`.
- **Success (`200`):** `data` is the deleted `Familia` object (with `deleted_at` and `codigo`).
- **Errors:** `401` unauthenticated; `403` lacks `deleteFamilia` or not a member of this family; `404` family not found.

---

### 5.3 Orçamentos (`OrcamentoController`)

#### `GET /v1/familia/{familiaId}/orcamentos`
- **Auth:** Bearer token (`leader`, `owner` + active member of `familiaId`)
- **URL params:** `familiaId` (`int`)
- **Description:** Lists all active (non-deleted) monthly budgets of the family.
- **Success (`200`):** `data` is an array of `Orcamento` objects.
- **Errors:** `401` unauthenticated; `403` role not allowed or not a member of `familiaId`; `404` family not found or no active budgets exist.

#### `GET /v1/familia/{familiaId}/orcamentos/{orcamentoId}`
- **Auth:** Bearer token (`leader`, `owner` + active member of `familiaId`)
- **URL params:** `familiaId` (`int`), `orcamentoId` (`int`)
- **Description:** Returns a single active budget belonging to the family.
- **Success (`200`):** `data` is an `Orcamento` object.
- **Errors:** `401`, `403`, `404` (budget not found, deleted, or belongs to another family).

#### `POST /v1/familia/{familiaId}/orcamentos`
- **Auth:** Bearer token (`leader`, `owner` + active member of `familiaId`)
- **URL params:** `familiaId` (`int`)
- **Body:** None required (uses current server month and year).
- **Description:** Creates the budget for the current month/year if one does not already exist.
- **Success (`201`):** `data` is the created `Orcamento` object.
- **Errors:** `400` budget for current month/year already exists; `401`; `403`; `404` family not found; `422` validation error.

---

### 5.4 Rendimentos (`RendimentoController`)

#### `GET /v1/familia/{familiaId}/orcamentos/{orcamentoId}/rendimentos`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`)
- **Description:** Lists active incomes for the specified budget. `leader` and `owner` see all incomes in the budget; `member` only sees incomes where `id_criador == currentUser.id`.
- **Success (`200`):** `data` is an array of `Rendimento` objects.
- **Errors:** `401`, `403`, `404` (budget not found for family, or no accessible active incomes exist).

#### `GET /v1/familia/{familiaId}/orcamentos/{orcamentoId}/rendimentos/{rendimentoId}`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`; `member` must be the income creator `id_criador`)
- **Description:** Returns a single active income from the budget.
- **Success (`200`):** `data` is a `Rendimento` object.
- **Errors:** `401`, `403`, `404`.

#### `POST /v1/familia/{familiaId}/orcamentos/{orcamentoId}/rendimentos`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`)
- **Body (JSON):**
  - `nome` (`string`, required, max 255 chars)
  - `valor` (`number`, required, `> 0`)
  - `mensal` (`bool|0|1`, optional, defaults to `0`)
- **Description:** Creates a new income with `id_criador` automatically set to the authenticated user's ID.
- **Success (`201`):** `data` is the created `Rendimento` object.
- **Errors:** `401`, `403`, `404`, `422` (missing fields, `valor <= 0`, invalid `mensal`).

#### `PUT /v1/familia/{familiaId}/orcamentos/{orcamentoId}/rendimentos/{rendimentoId}`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`; `member` must be the income creator `id_criador`)
- **Body (JSON):**
  - `nome` (`string`, required)
  - `valor` (`number`, required, `> 0`)
  - `mensal` (`bool|0|1`, optional)
- **Success (`200`):** `data` is the updated `Rendimento` object.
- **Errors:** `401`, `403`, `404`, `422`.

#### `PATCH /v1/familia/{familiaId}/orcamentos/{orcamentoId}/rendimentos/{rendimentoId}`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`; `member` must be the income creator `id_criador`)
- **Body (JSON):** Any subset of `nome`, `valor` (`> 0`), `mensal` (`bool|0|1`).
- **Success (`200`):** `data` is the updated `Rendimento` object.
- **Errors:** `401`, `403`, `404`, `422`.

#### `DELETE /v1/familia/{familiaId}/orcamentos/{orcamentoId}/rendimentos/{rendimentoId}`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`; `member` must be the income creator `id_criador`)
- **Description:** Soft-deletes the income (`deleted_at = time()`).
- **Success (`200`):** `data` is the soft-deleted `Rendimento` object.
- **Errors:** `401`, `403`, `404`.

---

### 5.5 Bolsas (`BolsaController`)

#### `GET /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`)
- **Description:** Lists active bags in the budget. `leader`/`owner` see all bags; `member` sees only bags assigned to them in `atribuicao_bolsa`.
- **Success (`200`):** `data` is a sequential JSON array of `Bolsa` objects.
- **Errors:** `401`, `403`, `404`.

#### `GET /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`)
- **Description:** Returns a single active bag. `member` must be assigned to the bag (`403` otherwise).
- **Success (`200`):** `data` is a `Bolsa` object.
- **Errors:** `401`, `403`, `404`.

#### `POST /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas`
- **Auth:** Bearer token (`leader`, `owner` + active member of `familiaId`)
- **Body (JSON):**
  - `nome` (`string`, required, max 255 chars)
  - `valor_alocado` (`number`, required, `> 0`)
  - `mensal` (`bool|0|1`, optional, defaults to `1`)
- **Business rule:** If `familia.permitir_exceder_orcamento == 0`, the sum of active bags' `valor_alocado` + the new bag's `valor_alocado` cannot exceed `orcamento.getTotalRendimentos()`.
- **Success (`201`):** `data` is the created `Bolsa` object.
- **Errors:** `400` allocation exceeds available budget; `401`; `403` (`member`/`pending` or non-member); `404`; `422`.

#### `PUT /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}`
- **Auth:** Bearer token (`leader`, `owner` + active member of `familiaId`)
- **Body (JSON):** `nome` (`string`, required), `valor_alocado` (`number`, required, `> 0`), `mensal` (`bool|0|1`, optional).
- **Success (`200`):** `data` is the updated `Bolsa` object.
- **Errors:** `400` exceeds available budget; `401`; `403`; `404`; `422`.

#### `PATCH /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}`
- **Auth:** Bearer token (`leader`, `owner` + active member of `familiaId`)
- **Body (JSON):** Any subset of `nome`, `valor_alocado` (`> 0`), `mensal` (`bool|0|1`).
- **Success (`200`):** `data` is the updated `Bolsa` object.
- **Errors:** `400` exceeds available budget; `401`; `403`; `404`; `422`.

#### `DELETE /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}`
- **Auth:** Bearer token (`leader`, `owner` + active member of `familiaId`)
- **Description:** Soft-deletes the bag (`deleted_at = time()`).
- **Success (`200`):** `data` is `null`.
- **Errors:** `401`, `403`, `404`.

---

### 5.6 Despesas (`DespesaController`)

#### `GET /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}/despesas`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`; `member` must be assigned to `bolsaId`)
- **Description:** Lists all active expenses in the bag.
- **Success (`200`):** `data` is an array of `Despesa` objects.
- **Errors:** `401`, `403`, `404`.

#### `POST /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}/despesas`
- **Auth:** Bearer token (`member`, `leader`, `owner` + active member of `familiaId`; `member` must be assigned to `bolsaId`)
- **Body (JSON):**
  - `nome` (`string`, required, max 255 chars)
  - `valor` (`number`, required, `> 0`)
  - `mensal` (`bool|0|1`, optional, defaults to `0` when the column exists)
- **Business rules:**
  - If `familia.permitir_exceder_bolsa == 0`, active expenses in `bolsaId` + `valor` cannot exceed `bolsa.valor_alocado`.
  - If `familia.permitir_exceder_orcamento == 0`, active expenses across all active bags in `orcamentoId` + `valor` cannot exceed `orcamento.getTotalRendimentos()`.
- **Success (`201`):** `data` is the created `Despesa` object (`id_criador` is set to the authenticated user's ID).
- **Errors:** `400` exceeds bag or budget limit; `401`; `403`; `404`; `422`.

#### `PUT /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}/despesas/{despesaId}`
- **Auth:** Bearer token (`leader`/`owner` can edit any expense in the family; `member` can only edit expenses where `id_criador == currentUser.id` in an assigned bag)
- **Body (JSON):** `nome` (`string`, required), `valor` (`number`, required, `> 0`), `mensal` (`bool|0|1`, optional).
- **Success (`200`):** `data` is the updated `Despesa` object.
- **Errors:** `400` exceeds bag or budget limit; `401`; `403`; `404`; `422`.

#### `PATCH /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}/despesas/{despesaId}`
- **Auth:** Same as `PUT`.
- **Body (JSON):** Any subset of `nome`, `valor` (`> 0`), `mensal` (`bool|0|1`).
- **Success (`200`):** `data` is the updated `Despesa` object.
- **Errors:** `400` exceeds bag or budget limit; `401`; `403`; `404`; `422`.

#### `DELETE /v1/familia/{familiaId}/orcamentos/{orcamentoId}/bolsas/{bolsaId}/despesas/{despesaId}`
- **Auth:** Same as `PUT`.
- **Description:** Soft-deletes the expense (`deleted_at = time()`) without affecting the parent bag.
- **Success (`200`):** `data` is `null`.
- **Errors:** `401`, `403`, `404`.

---

## 6. Real-Time Events via Mosquitto (MQTT)

The API follows a **Signal & Fetch** pattern: after any successful write (`POST`, `PUT`, `PATCH`, `DELETE`), the server publishes a lightweight JSON notification (IDs/metadata only — never sensitive financial values) to Mosquitto (`127.0.0.1:1883` by default, configurable in `common/config/params.php` under `mqtt`). Clients subscribed to the relevant topic should then call the corresponding authenticated `GET` endpoint to fetch fresh data.

### Topic Hierarchy & Role Subscriptions

| Topic | Who should subscribe | Published events |
| :--- | :--- | :--- |
| `familia/{familiaId}/geral` | All family members (`owner`, `leader`, `member`) | `membro` (`joined`, `left`), `familia` (`updated`, `deleted`) |
| `familia/{familiaId}/gestao` | Only `owner` and `leader` | `orcamento` (`created`), `rendimento` (`created`, `updated`, `deleted`), `bolsa` (`created`, `updated`, `deleted`), `despesa` (`created`, `updated`, `deleted`) |
| `familia/{familiaId}/bolsa/{bolsaId}` | `member` (only for `bolsaId`s returned by `GET .../bolsas`) | `bolsa` (`updated`, `deleted`), `despesa` (`created`, `updated`, `deleted`) for that bag only |

### Event Payload Structure
```json
{
  "entity": "despesa",
  "action": "created",
  "id": 25,
  "familia_id": 10,
  "orcamento_id": 1,
  "bolsa_id": 4,
  "actor_id": 2,
  "timestamp": 1735832400
}
```
- `entity`: `"familia"` | `"membro"` | `"orcamento"` | `"rendimento"` | `"bolsa"` | `"despesa"`
- `action`: `"created"` | `"updated"` | `"deleted"` | `"joined"` | `"left"`
- `id`: ID of the affected entity (or `user.id` for `membro`)
- `orcamento_id` / `bolsa_id`: `int|null` depending on the entity hierarchy
- `actor_id`: ID of the user who triggered the change (clients can ignore events where `actor_id === currentUser.id` if they already updated local state)
- `timestamp`: Unix timestamp in seconds

