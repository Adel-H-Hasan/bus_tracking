# BusTrack REST API v1

Base URL is `http://127.0.0.1:8000/api/v1`. The API uses Laravel Sanctum Bearer tokens. Web sign-in still uses its own session. After a clean setup, run `php artisan migrate` before issuing tokens. [Laravel Sanctum](https://laravel.com/docs/12.x/sanctum).

## Try authentication and CRUD in PowerShell

```powershell
$api = 'http://127.0.0.1:8000/api/v1'
$session = Invoke-RestMethod -Method Post -Uri "$api/auth/login" -ContentType 'application/json' -Body (@{
    email = 'admin@bustrack.test'
    password = 'BusTrack-demo-2026'
    device_name = 'PowerShell demo'
} | ConvertTo-Json)
$headers = @{ Authorization = "Bearer $($session.access_token)"; Accept = 'application/json' }
Invoke-RestMethod -Uri "$api/me" -Headers $headers
Invoke-RestMethod -Uri "$api/admin/buses?per_page=5&page=1" -Headers $headers

$route = @{
    name = 'Demo API route'
    stops = @(
        @{name='North Gate';lat=32.017;lng=35.883},
        @{name='Library';lat=32.011;lng=35.875}
    )
}
$created = Invoke-RestMethod -Method Post -Uri "$api/admin/routes" -Headers $headers -ContentType 'application/json' -Body ($route | ConvertTo-Json -Depth 4)
$routeUrl = "$api/admin/routes/$($created.data.id)"
Invoke-RestMethod -Uri $routeUrl -Headers $headers
$route.name = 'Updated demo API route'
Invoke-RestMethod -Method Put -Uri $routeUrl -Headers $headers -ContentType 'application/json' -Body ($route | ConvertTo-Json -Depth 4)
Invoke-RestMethod -Method Delete -Uri $routeUrl -Headers $headers
Invoke-RestMethod -Method Post -Uri "$api/auth/logout" -Headers $headers
```

Login returns the token once, with its expiration and user profile. Tokens expire in 30 days. Logout revokes the current token. Disabling the account or resetting its password revokes all its tokens. Dates and API inputs are documented below. Lists use Laravel pagination with `data`, `current_page`, `last_page`, and page URLs. Use `per_page=1..50` where available.

## Auth and account

| Method | Path | Payload or result |
| --- | --- | --- |
| GET | `/`, `/plans` | Public API info and plan catalog |
| POST | `/auth/login` | `email`, `password`, optional `device_name` |
| POST | `/auth/register-university` | `university`, `plan_id`, `name`, `email`, `password`, `password_confirmation`, optional `device_name` |
| POST | `/auth/accept-invitation` | `code`, `name`, `email`, `password`, `password_confirmation`, optional `device_name` |
| POST | `/auth/forgot-password`, `/auth/reset-password` | Request with `email`. Reset adds `token`, `password`, `password_confirmation`. Local reset links appear in the mail log. |
| GET, PATCH | `/me` | Read the profile or change `name` and `phone` |
| PUT | `/me/password` | `current_password`, `password`, `password_confirmation`. Sign in again after success. |
| GET, DELETE | `/auth/tokens`, `/auth/tokens/{id}` | List tokens or revoke one belonging to your account |
| POST | `/auth/logout` | Revoke the token used by the request |

## University admin

Every fleet resource supports `GET /admin/{resource}`, `POST /admin/{resource}`, and `GET`, `PUT`, `DELETE /admin/{resource}/{id}`. Lists accept `q`, `page`, and `per_page`. Create returns `201` and `Location`. PUT replaces the editable fields. Delete returns `204` or `409` if another record uses it.

| Resource | Create and update fields |
| --- | --- |
| `buses` | `name`, `capacity`, `bus_route_id`, optional `driver_id` |
| `routes` | `name`, `stops` with 2–30 objects containing `name`, `lat`, and `lng` |
| `schedules` | `bus_id`, `label`, `starts_at` formatted as `YYYY-MM-DDTHH:mm` in Amman time |
| `semesters` | `name`, `starts_on`, `ends_on`, `price` in JOD, optional `stripe_price_cents` |

| Method | Path | Payload or result |
| --- | --- | --- |
| GET | `/admin/{overview,drivers,students,passes,feedback,billing,settings}` | University dashboard data and paginated records. Drivers include 30-day performance figures. |
| GET | `/admin/options/{kind}`, `/admin/accounts/{id}` | Look up record IDs or view one account |
| PATCH | `/admin/accounts/{id}`, `/admin/settings` | `enabled` for an account or `name` for the university |
| GET, POST | `/admin/invitations` | List invitations, or create using `email` and `role`. The creation response includes the one-time `code`. |
| DELETE | `/admin/invitations/{id}` | Revoke an unaccepted invitation |
| POST | `/admin/passes`, `/admin/passes/import` | Grant using `student_id` and `semester_id`, or multipart upload `file` and `semester_id` |
| DELETE | `/admin/passes/{id}` | Revoke a student's pass |
| GET, PATCH | `/admin/feedback/{id}`, `/admin/feedback/{id}/review` | View one comment or review it with optional `category` |
| POST | `/admin/feedback/summary` | Queue today's AI summary |
| POST, PUT | `/admin/weather/preview`, `/admin/weather/location` | `lat` and `lng`; saving also requires `name` |

## Student and driver

| Role | Method | Path | Payload or result |
| --- | --- | --- | --- |
| Student | GET | `/student/{semesters,passes,payments,feedback}` | Own records; lists accept `per_page` |
| Student | POST | `/student/checkout` | `semester_id`. Follow `checkout_url`. For real Stripe, open the hosted URL. |
| Student | GET, POST | `/student/checkout/{reference}`, `/student/checkout/{reference}/confirm` | Read the local test checkout, then confirm with `scenario: "approve"` or `"decline"` |
| Student | GET | `/student/passes/{id}/qr` | Your boarding QR as SVG using the Bearer header |
| Student | GET, PUT, DELETE | `/student/wait` | Read, submit, or cancel your pickup. Submission takes `bus_id`, `lat`, `lng`, and `consent: true`. |
| Student | POST | `/student/feedback` | `body` and optional `bus_id` |
| Driver | GET | `/driver/dashboard`, `/driver/trips` | Assigned bus, schedules, and trip history |
| Driver | POST | `/driver/trips` | Start with optional `schedule_id` and `demo`. Retrying while a trip is active returns its ID. |
| Driver | PUT | `/driver/trips/current/location` | `lat`, `lng`, and optional `speed_kmh` |
| Driver | POST | `/driver/trips/current/boardings` | `code` from a QR, a `wait_id`, or an empty JSON object for an anonymous boarding |
| Driver | DELETE | `/driver/trips/current` | End the current trip |
| Student, driver, admin | GET | `/tracking/buses` | Tenant live feed; `bus`, `q`, `page`, `wait_page`, `nearby_page`, `departure_page` are optional |
| Student, driver, admin | GET | `/tracking/buses/{id}/eta` | Pass `stop_index` (zero-based) or `lat` and `lng`. A stale or unavailable GPS position returns null ETA fields. |
| All roles | GET | `/weather` | Campus forecast and weather alerts |
| All roles | POST | `/broadcasting/auth` | Authenticate supported private Reverb channels with `channel_name` and `socket_id` |

An active pass is required for live tracking, pickup requests, and submitting feedback as a student. Local checkout updates demo data. In Stripe mode the signed webhook activates the pass after successful payment.

## Platform owner

| Method | Path | Payload or result |
| --- | --- | --- |
| GET | `/platform/universities`, `/platform/universities/{id}`, `/platform/universities/{id}/payments` | List universities, their plans, and billing history |
| PUT | `/platform/universities/{id}` | `status`, `plan_id`, optional `stripe_account`. To record payment, pass `payment_months` (1 or 12) and a unique UUID string as `receipt_nonce`. |
| POST, GET, PUT, DELETE | `/platform/plans`, `/platform/plans/{id}` | Manage plans with `name`, `bus_limit`, `student_limit`, `ai_limit`, `monthly_fils`. List plans with public `GET /plans`. |

Authentication errors return `401`, role restrictions return `403`, and records outside the caller's university return `404`. Validation returns `422` with field errors. Dependent records or conflicting resource states can return `409`.
