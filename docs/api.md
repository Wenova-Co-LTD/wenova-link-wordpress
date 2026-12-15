# Wenova Link SMS API notes

## Confirmed request

| Item | Value |
| --- | --- |
| Method | `POST` |
| Endpoint | `https://apimicroservices.wenova.fun/sms/package` |
| Header | `Content-Type: application/json` |
| Auth | Token in JSON body field `token` (not `Authorization: Bearer`) |

### Body

```json
{
  "header": "YOUR-SENDER-ID",
  "phoneNumber": "2012345678",
  "message": "Test message",
  "token": "your-token",
  "usePackage": true
}
```

| Field | Meaning |
| --- | --- |
| `header` | Sender ID configured by the site admin |
| `phoneNumber` | Recipient number as a string (documented format: 10 digits starting with `20`) |
| `message` | SMS text (max 500; links not allowed per SDK docs) |
| `token` | Stored API Key / Token |
| `usePackage` | Always `true` in plugin v1.0.0 |

## Response handling (interim, SDK-sourced)

Until a first-party OpenAPI page is published, the plugin interprets envelopes documented by Wenova SDKs (npm `wenova-link` and `Wenova-Co-LTD/wenova_microservices_sdk` PHP README):

- Gateway success when `data.resultCode` is `"20000"` → accepted (gateway-reported; not independent handset proof)
- Missing/unknown shapes, empty body, invalid JSON, oversized body → **unconfirmed**
- Documented business `code` + `message` → rejected

Live production response fixtures with owner credentials were **not** captured in the pre-submission closeout (credentials not provided in-chat). When captured, store redacted samples under `.security-audit/evidence/` (gitignored) and update this file.

## Pending owner confirmation

1. Official **Terms of Service** URL for Wenova Link / WENOVA CO., LTD. (service site `https://wenovalink.com`; `/terms` currently serves the marketing SPA homepage — verified 2026-12-15)
2. Official **Privacy Policy** URL for the same service (`https://wenovalink.com/privacy` likewise)
3. Redacted live success/error JSON samples from a controlled test send
