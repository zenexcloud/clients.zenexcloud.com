# WHMCS Kopia Backup provisioning module

This module connects a WHMCS product to a separate backup-management API. The
management API is responsible for talking to Kopia and MinIO, allocating an
isolated bucket/prefix, and enforcing quotas.

## Install and configure

1. Copy `modules/servers/kopia_backup` into the WHMCS installation (it is
   already in the correct location in this repository).
2. In **System Settings > Servers**, create a server using `Kopia Backup`:
   - **Hostname**: API hostname only (for example `backup-api.example.com`).
     The module automatically appends the Laravel `/api` prefix because WHMCS
     rejects paths in the Server Hostname field.
   - **Secure**: enabled for HTTPS when Hostname has no scheme.
   - **Port**: optional; usually `443`.
   - **Access Hash**: management API bearer token (recommended).
   - Username/password are used as HTTP Basic credentials only when Access
     Hash is empty.
3. Create a WHMCS product, select the `Kopia Backup` module, select the server,
   and configure quota, retention, maximum devices, customer restore access,
   and the termination data-retention policy.
4. Enable automatic setup and termination according to the business policy.
5. To bill storage overage, enable disk-usage overage billing on the WHMCS
   product. The module's daily `UsageUpdate` imports bytes used and quota into
   WHMCS as MB values.

TLS certificates are always verified. Use a publicly trusted or locally trusted
certificate on the management API.

## Management API contract

Every request accepts/returns JSON and receives `Authorization: Bearer <token>`
plus `X-WHMCS-Service-ID`. A successful response can be either `{ "success":
true, "data": {...} }` or any JSON object with an HTTP 2xx status. Errors should
use `{ "success": false, "message": "..." }` and a non-2xx status.

| WHMCS operation | API request |
| --- | --- |
| Test connection | `GET /v1/health` |
| Create account | `POST /v1/customers` |
| Read status/usage | `GET /v1/customers/{service_id}` |
| List all usage for WHMCS cron/billing | `GET /v1/usage` |
| List snapshots | `GET /v1/customers/{service_id}/snapshots?limit=25` |
| Request restore | `POST /v1/customers/{service_id}/restores` |
| List restore jobs | `GET /v1/customers/{service_id}/restores?limit=10` |
| Change plan | `PATCH /v1/customers/{service_id}` |
| Suspend | `POST /v1/customers/{service_id}/actions/suspend` |
| Unsuspend | `POST /v1/customers/{service_id}/actions/unsuspend` |
| Terminate | `POST /v1/customers/{service_id}/actions/terminate` |
| Change password | `POST /v1/customers/{service_id}/actions/change-password` |

Create payload example:

```json
{
  "service_id": 123,
  "client_id": 42,
  "email": "customer@example.com",
  "first_name": "Example",
  "last_name": "Customer",
  "company_name": "Example Ltd",
  "quota_gb": 100,
  "retention_days": 7,
  "device_limit": 1,
  "provisioning": {
    "create_minio_bucket": true,
    "create_kopia_repository": true,
    "isolation": "bucket"
  }
}
```

The create response should return generated credentials. WHMCS stores the
password encrypted:

```json
{
  "success": true,
  "data": {
    "customer_id": "cust_123",
    "credentials": {
      "username": "kopia-cust-123",
      "password": "generated-secret"
    }
  }
}
```

The status response drives the customer dashboard and admin service tab:

```json
{
  "success": true,
  "data": {
    "status": "active",
    "bucket_name": "customer-123-backup",
    "repository_url": "https://repository.example.com",
    "usage": {
      "bytes_used": 1073741824,
      "quota_bytes": 107374182400,
      "device_count": 1,
      "last_snapshot_at": "2026-07-19T10:30:00Z"
    }
  }
}
```

Snapshots response:

```json
{
  "success": true,
  "data": {
    "snapshots": [
      {
        "id": "snapshot-id",
        "source": "/data",
        "created_at": "2026-07-19T10:30:00Z",
        "size_bytes": 1073741824,
        "status": "complete"
      }
    ]
  }
}
```

Restore requests contain `snapshot_id`, an optional customer-relative
`target_path` (for example `restores/backup-20260720`), and a UUID v4
`request_id` which the backend must use as an idempotency key. Absolute paths
and parent-directory traversal are rejected.

Daily usage response:

```json
{
  "success": true,
  "data": {
    "accounts": [
      {
        "service_id": 123,
        "bytes_used": 1073741824,
        "quota_bytes": 107374182400
      }
    ]
  }
}
```

The backend should treat `service_id` as an idempotency key so a retried WHMCS
Create command cannot allocate a second MinIO bucket/prefix. Termination should
follow an explicit retention/deletion policy instead of immediately destroying
backup data unless that is the intended business rule.

The backend is also the security boundary: WHMCS management credentials must
never be given to customers, MinIO administrative keys must never be returned,
restore targets must be constrained to the customer's repository/device, and
every bucket/repository operation must verify ownership using `service_id`.
