<p align="center">
  <img src="frontend/public/favicon.svg" width="96" height="96" alt="SonetSys logo">
</p>

<h1 align="center">SonetSys</h1>

[![CI / Deploy](https://github.com/nghi1421/SonetSys/actions/workflows/ci-deploy.yml/badge.svg?branch=main)](https://github.com/nghi1421/SonetSys/actions/workflows/ci-deploy.yml)
![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-strict-3178C6?logo=typescript&logoColor=white)
![PostgreSQL 16](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

A self-hostable community platform — social feed, groups, chat, stories, reels, and a wallet —
built as a **modular monolith** on Laravel 12 with a decoupled Vue 3 + TypeScript SPA.

### 🔗 [Live demo → frontend-95pq.onrender.com](https://frontend-95pq.onrender.com)

| Demo login | |
|---|---|
| Email | `demo@sonetsys.test` |
| Password | `demo1234` |

> Hosted on Render's free tier: the first visit after a quiet period takes ~1 minute to wake up.
> The demo resets to fresh sample data on every wake-up, so feel free to post, react, and chat.

![SonetSys feed](docs/screenshots/feed.png)

---

## At a glance

| | |
|---|---|
| **What it is** | A full social network: feed, reactions, comments, mentions and hashtags, groups, stories, reels with music, real-time chat and notifications, wallet, subscriptions, ads, and an admin panel |
| **Backend** | 14 independent feature modules over a shared core, Service Layer + Repository pattern, 21 cross-module contracts |
| **Frontend** | Vue 3 SPA in strict TypeScript, light and dark themes, mobile-first responsive layout |
| **Quality** | 257 feature tests (1,000+ assertions), `vue-tsc` type-check and ESLint in CI on every push |
| **Delivery** | Git Flow with Conventional Commits, PR-based history, Docker image and Render blueprint for one-click deploy |

### Engineering highlights

- **Module boundaries that hold.** Modules talk only through interfaces declared by the consumer
  and bound by the owner — Feed never imports Group, yet knows whether a user may post into one.
- **Event-driven notifications.** Feed and Follow have zero references to the Notification module;
  it subscribes to their domain events instead.
- **Real-time where it matters.** Chat messages and notifications broadcast over private Pusher
  channels via Laravel Echo.
- **Caching that degrades gracefully.** Tag-based invalidation on Redis, plain TTL fallback on any
  other store — no runtime errors when Redis is absent.
- **Security by default.** Sanctum bearer tokens, 3 roles × 15 granular permissions as backed enums,
  separate rate-limit buckets for login and password reset.
- **Runtime-switchable storage.** Local disk or S3, chosen from the admin panel, not at deploy time.

---

## Screenshots

| Feed | Feed — dark mode |
|---|---|
| ![Feed](docs/screenshots/feed.png) | ![Feed in dark mode](docs/screenshots/feed-dark.png) |

| User profile | Reels viewer |
|---|---|
| ![User profile with follow state and post timeline](docs/screenshots/profile.png) | ![Full-screen reels viewer with song attribution](docs/screenshots/reels.png) |

| Group directory | Group detail |
|---|---|
| ![Group directory with public and private badges](docs/screenshots/groups.png) | ![Group detail with posts and members tabs](docs/screenshots/group-detail.png) |

| Admin dashboard | Admin users |
|---|---|
| ![Admin dashboard with KPI grid](docs/screenshots/admin-dashboard.png) | ![Admin users table with role and status controls](docs/screenshots/admin-users.png) |

| Mobile feed | Mobile groups | Mobile profile |
|---|---|---|
| ![Mobile feed](docs/screenshots/mobile-feed.png) | ![Mobile group directory](docs/screenshots/mobile-groups.png) | ![Mobile profile](docs/screenshots/mobile-profile.png) |

<details>
<summary>More: login and admin media library</summary>

![Login](docs/screenshots/login.png)

![Admin media library](docs/screenshots/admin-media.png)

</details>

---

## Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12, PHP 8.2 (`strict_types` throughout) |
| Database | PostgreSQL 16 |
| Cache / queue | Redis, database-backed queue |
| Auth | Laravel Sanctum (bearer tokens) |
| Real-time | Laravel Echo + Pusher |
| Frontend | Vue 3, TypeScript, Tailwind CSS v4, Pinia, Vue Router, Leaflet |
| Tooling | Vite, vue-tsc, ESLint + oxlint, Prettier, PHPUnit |

---

## Architecture

### Four layers, per module

Every module and every core concern is sliced the same way:

```
Feed/
├── Domain/            # models, enums, domain events — no framework decisions
├── Application/       # services, DTOs, and the Contracts this module depends on
├── Infrastructure/    # Eloquent repositories implementing those contracts
├── Http/              # controllers, form requests, API resources
└── routes/api.php     # the module's own routes
```

Nothing lives in `app/Models`. Models belong to the module that owns them, under
`Domain/Models`, and factories resolve by class basename instead of the default namespace
convention.

### Modules

`Feed` · `Chat` · `Group` · `Story` · `Follow` · `Block` · `Search` · `Notification` ·
`Report` · `Wallet` · `Subscription` · `Advertising` · `Song` · `Menu`

Over a shared core of `Auth`, `Settings`, and `Storage`.

### Modules depend on contracts, not on each other

Twenty-one repository interfaces are declared in the `Application/Contracts` of the module that
*needs* them, and bound to Eloquent implementations by the module that *owns* the data. A module
never imports another module's concrete classes.

The clearest case is the feed needing to know whether a user may post into a group:

```php
// app/Modules/Feed/Application/Contracts/GroupAccessCheckerInterface.php
// Declared by Feed — this is the shape of the answer Feed needs.
interface GroupAccessCheckerInterface { /* ... */ }

// app/Modules/Group/GroupServiceProvider.php
// Implemented and bound by Group — Feed never learns Group exists.
$this->app->bind(GroupAccessCheckerInterface::class, GroupAccessChecker::class);
```

Delete the Group module and Feed still compiles; it just needs a different binding.

### Caching that degrades instead of breaking

`TaggableCache` wraps `Cache::tags()` so callers get real tag-based invalidation when Redis is
the store, and fall back to plain TTL expiry when it isn't — rather than throwing on a store
that has no tag support. Each module owns its own cache keys and invalidation rules
(`FeedCache`, `GroupCache`).

### Events decouple producers from notifications

Notifications are not called from the code that causes them. A module raises a domain event about
its own business — `ContentLiked`, `CommentPosted`, `PostShared`, `UserMentioned`, `UserFollowed` —
and the Notification module subscribes to all five in its own service provider:

```php
// app/Modules/Notification/NotificationServiceProvider.php
Event::listen(ContentLiked::class,  SendLikeNotification::class);
Event::listen(CommentPosted::class, SendCommentNotification::class);
Event::listen(PostShared::class,    SendShareNotification::class);
Event::listen(UserFollowed::class,  SendFollowNotification::class);
Event::listen(UserMentioned::class, SendMentionNotification::class);
```

Feed and Follow contain **zero** references to the Notification module. Adding a new notification
means adding a listener, never editing the feature that triggers it.

Only two events reach the browser: `NotificationCreated` and `MessageSent`, both
`ShouldBroadcastNow` on a private per-user channel. Broadcast channel definitions are registered
per module rather than centrally.

### Pluggable storage

Uploads go through a `StorageService` backed by a `StorageDriver` enum — `local` or `s3` —
selected at runtime from admin settings rather than being fixed at deploy time.

### Access control

Three roles (`admin`, `moderator`, `user`) and fifteen granular permissions, both as string-backed
enums: `users.manage`, `roles.manage`, `posts.delete.any`, `comments.delete.any`,
`groups.manage.any`, `reports.review`, `ads.review`, `wallet.manage`, `storage.manage`,
`settings.manage`, and more.

Login and password reset get **separate** rate-limit buckets (5/min and 3/min, keyed by IP), so
flooding the public password-reset endpoint cannot exhaust the budget that legitimate users need
to log in.

---

## API

All routes are versioned under `/api/v1` and return a single envelope:

```json
{ "success": true, "data": {}, "error": null, "meta": {} }
```

Authentication is Sanctum bearer tokens — the SPA is a separate origin, not a Blade app.

---

## Getting started

**Requirements:** PHP 8.2+, Composer, Node 20+, Docker (or your own PostgreSQL 16 + Redis 7).

```bash
# 1. Database and cache
docker compose up -d          # postgres:16-alpine + redis:7-alpine, both health-checked

# 2. Backend
composer setup                # install, .env, key:generate, migrate, npm install, build
php artisan db:seed           # roles, permissions, and demo data

# 3. Frontend
cd frontend
cp .env.example .env          # point VITE_API_BASE_URL at http://localhost:8000/api/v1
npm install
npm run dev
```

Demo login after seeding: `admin@sonetsys.test` / `password` (local only).

Run the whole backend stack — server, queue worker, log tail, and Vite — with one command:

```bash
composer dev
```

---

## Testing

```bash
composer test                 # clears config, then runs the suite
```

Feature tests are organised to mirror the source tree (`tests/Feature/Core`,
`tests/Feature/Modules`, `tests/Feature/Admin`).

Frontend checks:

```bash
cd frontend
npm run type-check            # vue-tsc --build
npm run lint                  # oxlint + eslint
```

CI (`.github/workflows/ci-deploy.yml`) runs both suites on every push and pull request to
`main` and `develop`; a push to `main` that passes both triggers the Render deploy.

---

## Deployment

`render.yaml` describes the whole stack as a Render Blueprint: managed PostgreSQL, the API as a
Docker web service, and the SPA as a static site. With `SEED_DEMO_DATA=true`, `docker/start.sh`
rebuilds the schema and reseeds realistic demo data on every boot, serving requests while the
seed finishes in the background. The admin password is generated by Render, never committed.

---

## Project layout

```
app/
├── Core/          # Auth, Settings, Storage, Support — shared by every module
├── Modules/       # 14 feature modules, same four-layer shape each
├── Http/          # global middleware only
└── Providers/
frontend/src/
├── modules/       # mirrors the backend modules; each owns its TypeScript
│                  # interfaces matching that module's API resources
├── shared/
├── app/
└── i18n/
database/
├── migrations/    # 53 migrations
└── seeders/       # RoleSeeder, PermissionSeeder, DemoDataSeeder
```

---

## Notes

- **Rate limiting is keyed by IP only.** There is no reverse proxy or CDN in front of this
  today, so `$request->ip()` is trustworthy. If one is added, `trustProxies()` must be
  configured in `bootstrap/app.php` — otherwise every request collapses onto the proxy's IP,
  or becomes spoofable through `X-Forwarded-For`.
- **Single-tenant.** An earlier iteration carried multi-tenancy; it was removed deliberately to
  keep the domain model simple. One deployment serves one community.

---

## License

Released under the [MIT License](LICENSE).
