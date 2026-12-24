# InkNest — Community Blog & Q&A Platform


![Tests](https://github.com/Jobamani/100days_showup/actions/workflows/tests.yml/badge.svg)

InkNest is a community platform for publishing posts, discussing ideas, and sharing knowledge through questions and answers.

Built with Laravel as part of **#100DaysOfLaravel**, this project gradually explores Laravel fundamentals and advanced concepts through one evolving application.

## Features

### Authentication and user accounts
- User registration, login, and profile management.
- Profile avatars and user bios.
- Laravel Sanctum token authentication.
- Role-based access control using roles, Gates, and Policies.
- Account banning and moderation controls.

### Blog and content
- Create, edit, and delete posts.
- Image uploads and automatically generated slugs.
- Many-to-many post and tag relationships.
- Polymorphic comments.
- Post search and featured content.
- Continue-reading functionality.

### Community Q&A
- Create questions and submit answers.
- Accept answers.
- Vote on questions and answers.
- Report inappropriate content.
- Admin moderation dashboard and audit logs.

### Notifications and real-time updates
- Notification inbox and read-status management.
- Weekly digest jobs.
- Real-time comment broadcasting using Laravel Reverb.

### AI and background processing
- AI-assisted post summaries using the Groq API.
- Redis-backed queues and Laravel Horizon.
- Scheduled maintenance commands.
- Background notification and digest processing.

### Performance and monitoring
- Redis-based feed caching.
- Cursor pagination for API feeds.
- HTTP ETag and cache headers.
- Database indexes and query optimization.
- Slow-query logging.
- Server-Timing response headers.

## Tech Stack

| Area | Technologies |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Database | MySQL |
| Frontend | Blade, Tailwind CSS, Alpine.js |
| JavaScript tooling | Vite, Axios |
| Authentication | Laravel Breeze, Sanctum |
| Cache and queues | Redis, Laravel Horizon |
| Real-time | Laravel Reverb, Laravel Echo |
| File storage | AWS S3-compatible storage |
| AI integration | Groq API |
| Testing | PHPUnit |
| Code quality | Laravel Pint |
| CI/CD | GitHub Actions |

## Requirements

Before installing, make sure you have:

- PHP 8.2 or higher with the required Laravel extensions.
- Composer.
- Node.js and npm.
- MySQL.
- Redis and the PHP Redis extension (`phpredis`).
- An S3-compatible storage service, such as AWS S3 or MinIO, for configured media storage.

Additional configuration is required for:
- Laravel Reverb if you want real-time broadcasting.
- A Groq API key if you want to use AI-generated summaries.

## Getting Started

### 1. Clone the repository

```bash
git clone https://github.com/Jobamani/100days_showup.git
cd 100days_showup
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Configure environment variables

```bash
cp .env.example .env
php artisan key:generate
```

Update the database settings in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inknest
DB_USERNAME=root
DB_PASSWORD=
```

Create a MySQL database named `inknest` before running migrations.

### 4. Configure supporting services

The example environment file uses Redis for caching and queues:

```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

Configure your S3-compatible storage credentials and endpoint in `.env`:

```env
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=inknest
AWS_ENDPOINT=
```

For real-time broadcasting, configure the Reverb application credentials and connection settings.

For AI summaries, provide your Groq API key:

```env
LLM_BASE_URL=https://api.groq.com/openai/v1
LLM_API_KEY=
LLM_API_MODEL=openai/gpt-oss-20b
```

### 5. Run migrations

```bash
php artisan migrate
php artisan storage:link
```

### 6. Start the application

Run the following in separate terminals:

```bash
php artisan serve
```

```bash
npm run dev
```

For Redis-backed background processing, start Horizon:

```bash
php artisan horizon
```

For real-time broadcasting, start Reverb:

```bash
php artisan reverb:start
```

Open the application at:

http://127.0.0.1:8000

**Note:** Redis, the configured storage service, and the required application credentials must be available for the corresponding features to work.

## Running the Tests

Run the complete test suite:

```bash
php artisan test
```

The automated tests use an in-memory SQLite database, keeping your configured MySQL database separate.

Required PHP extensions for the test suite include `pdo_sqlite` and `gd`.

GitHub Actions also runs the automated tests on repository pushes.

## API Overview

The application provides a versioned REST API under `/api/v1`.

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/v1/login` | Authenticate and obtain an API token |
| POST | `/api/v1/logout` | Revoke the current token |
| GET | `/api/v1/user` | Get authenticated user details |
| GET | `/api/v1/feed` | Retrieve the public feed |
| GET | `/api/v1/posts` | Retrieve posts |
| GET | `/api/v1/posts/{id}` | Retrieve a post |
| POST | `/api/v1/posts` | Create a post |
| PUT | `/api/v1/posts/{id}` | Update a post |
| DELETE | `/api/v1/posts/{id}` | Delete a post |
| POST | `/api/v1/posts/{id}/summary` | Generate an AI post summary |

Authenticated endpoints use Laravel Sanctum tokens. Post-writing endpoints require the `posts:write` ability.

## Scheduled Commands

InkNest includes scheduled maintenance and notification commands.

| Command | Purpose |
|---|---|
| `tokens:prune-stale` | Remove API tokens that have not been used recently |
| `digest:send-weekly` | Queue weekly digest emails |
| `qa:prune-orphans` | Remove orphaned votes and comments |

View the registered schedule:

```bash
php artisan schedule:list
```

Run the scheduler locally:

```bash
php artisan schedule:work
```

## Performance Notes

Measured on 200k seeded posts (MySQL, one development machine, warm cache):

| Change | Before | After |
|---|---:|---:|
| Home feed N+1 | 8–22 queries, grows with posts | 4 queries, constant |
| Index on posts `(published, created_at)` | 199 ms | 0.65 ms |
| Versioned feed cache | 43 ms | 0.8 ms |
| Deep page, offset vs cursor (`/api/v1/feed`) | 237 ms | 1.8 ms |

Reproduce the performance dataset using a dedicated database:

```bash
DB_DATABASE=100days_perf php artisan migrate
DB_DATABASE=100days_perf php artisan db:seed --class=PerformanceSeeder
```

Observability:
- Queries exceeding `SLOW_QUERY_MS` are logged as slow queries.
- Query bindings are not logged.
- The `Server-Timing` header can be enabled using `EXPOSE_SERVER_TIMING`.

## Project Progress

This repository documents the development journey of InkNest through the 100 Days of Laravel challenge.

The project has progressed through authentication, content management, community features, APIs, AI integration, queues, caching, real-time broadcasting, testing, and security reviews.

The final stages focus on documentation, project presentation, repository cleanup, and the overall project showcase.

## Follow Along

Daily development updates are shared on LinkedIn using:

**#100DaysOfLaravel**

GitHub: https://github.com/Jobamani/100days_showup
