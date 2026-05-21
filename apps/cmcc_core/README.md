# cmcc_core — CMCC Core Integration

Scaffold Nextcloud app for the CMCC internal file-sharing platform. This is
**not** a finished product — it is the carrier for all CMCC-specific
customization, with every extension point already wired up.

## What lives here

| Concern | File |
| --- | --- |
| App bootstrap, event listener + backend registration | `lib/AppInfo/Application.php` |
| Custom user backend (auth + lookup against CMCC IdM) | `lib/Backend/CmccUserBackend.php` |
| Custom group backend (org-tree as flat groups) | `lib/Backend/CmccGroupBackend.php` |
| Single adapter to the upstream IdM (HTTP / LDAP / OIDC) | `lib/Service/IdmClient.php` |
| Push-style provisioning HTTP API for HR / IdM | `lib/Controller/SyncController.php` |
| Lifecycle helpers shared by API and `occ` command | `lib/Service/SyncService.php` |
| File audit listener (Created / Written / Deleted) | `lib/Listener/FileAuditListener.php` |
| Share audit listener (Created / Deleted) | `lib/Listener/ShareAuditListener.php` |
| Workflow operation: block share by policy | `lib/Workflow/BlockExternalShare.php` |
| `occ cmcc:sync` command | `lib/Command/Sync.php` |
| Admin settings page | `lib/Settings/Admin.php`, `templates/admin.php` |

## Install

```bash
# from the Nextcloud server root
./occ app:enable cmcc_core
```

## Configure (until the upstream IdM API is finalised)

```bash
./occ config:app:set cmcc_core base_url        --value=https://idm.cmcc.internal
./occ config:app:set cmcc_core auth_token      --value=<bearer>
./occ config:app:set cmcc_core webhook_secret  --value=<long-random-string>
./occ config:app:set cmcc_core backend_enabled --value=yes   # only when IdmClient is implemented
```

While `backend_enabled` is `no` (the default), `CmccUserBackend` and
`CmccGroupBackend` are not registered, so the local admin user can still log in
and you cannot lock yourself out.

## HTTP API (called by upstream HR / IdM)

All endpoints require the `X-Cmcc-Token` header to match `webhook_secret`.

| Method | Path | Body |
| --- | --- | --- |
| `GET` | `/apps/cmcc_core/api/v1/status` | — |
| `POST` | `/apps/cmcc_core/api/v1/users` | `{ uid, displayName?, email?, groups?, enabled? }` |
| `POST` | `/apps/cmcc_core/api/v1/users/{uid}/disable` | — |
| `DELETE` | `/apps/cmcc_core/api/v1/users/{uid}` | — |
| `POST` | `/apps/cmcc_core/api/v1/org-units` | `{ gid, displayName?, parent? }` |
| `POST` | `/apps/cmcc_core/api/v1/reconcile` | — |

## Reconcile from CLI

```bash
./occ cmcc:sync           # apply
./occ cmcc:sync --dry-run # walk only (TODO)
```

## What to implement once the IdM API document arrives

Search the repo for the string `TODO` — every spot that needs upstream-specific
code is marked. The expected change surface is contained to `lib/Service/IdmClient.php`
plus a few decisions in `lib/Service/SyncService.php::upsertUser`.

## What this scaffold deliberately does **not** do

- No password storage in Nextcloud — the IdM stays the source of truth.
- No deep org-tree model. Hierarchy is encoded in the group id; rich hierarchy
  is left to Groupfolders / Circles or a future sidecar table.
- No outbound shipping of audit records yet — listeners log only. Wire your
  Kafka / HTTP shipper inside the listener body.
- No production-grade auth on the provisioning endpoints. Replace the shared
  secret with mTLS / signed JWT before exposing the endpoints outside the cluster.
