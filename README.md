## Setup
1. `cp .env.example .env` and fill in credentials
2. `composer install && npm install`
3. `php artisan migrate && php artisan db:seed`
4. `php artisan queue:work --queue=default &`
5. `php artisan schedule:work &`
6. `npm run dev`
7. Visit [localhost](http://localhost:8000)

## API Provider
Apify — `apify~instagram-profile-scraper`
Endpoints: POST /v2/acts/{actorId}/run-sync-get-dataset-items

## Concurrency Approach (§4.B.2)
Using **Postgres advisory lock** (`pg_try_advisory_lock(profile_id)`).
Chosen because: it's tied to the DB connection lifecycle (auto-released on crash),
requires zero extra tables, and is millisecond-fast.
Trade-off: only works within one DB; won't scale across multiple DB replicas.
If the job crashes before `finally`, the connection closes and the lock releases automatically.

## Circuit Breaker State Diagram
CLOSED → (10 consecutive failures) → OPEN
OPEN   → (120s elapsed)           → HALF_OPEN
HALF_OPEN → (success)             → CLOSED
HALF_OPEN → (failure)             → OPEN

## HTTP Timeouts
connectTimeout: 3s  — enough to detect a dead host without long hangs
readTimeout: 15s    — Apify cold runs take ~8s; 15s gives headroom

## EXPLAIN ANALYZE — Before Index
[paste output here]

## EXPLAIN ANALYZE — After Index
[paste output here]

## Trade-offs
1. Stored `follower_delta` on each snapshot rather than computing it on read.
   Pro: O(1) read. Con: if we correct historical data, deltas go stale.
2. Used advisory locks instead of SELECT FOR UPDATE because advisory locks
   don't hold a row lock, reducing contention on the profiles table.

## Assumptions
- "Platform" defaults to Instagram; YouTube extension is modeled but not wired.
- Webhook provider = Apify (simulated — Apify doesn't actually send webhooks).



# Terminal 1 — app server
php artisan serve

# Terminal 2 — queue worker
php artisan queue:work redis --tries=5 --timeout=60

# Terminal 3 — scheduler (dev)
php artisan schedule:work

# Terminal 4 — Vite
npm run dev

# Tests
php artisan test
