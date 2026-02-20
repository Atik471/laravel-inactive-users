# Laravel Inactive User Reminder

A Laravel application that automatically detects inactive users and sends them reminder notifications via a queued job system.

## How It Works

- Every day, a scheduled command (`users:detect-inactive`) runs automatically
- It finds users who have not logged in for **7 days** (configurable)
- A queued job (`SendInactivityReminderJob`) is dispatched for each inactive user
- The job logs the reminder and records it in the `reminder_logs` table
- Each user is processed **at most once per day** — duplicates are prevented via `last_reminded_at`

---

## Requirements

- Docker & Docker Compose
- Git

---

## Setup Instructions

### 1. Clone the repository

```bash
git clone https://github.com/Atik471/laravel-inactive-users.git
cd laravel-inactive-users
```

### 2. Copy the environment file

**Mac/Linux:**
```bash
cp .env.example .env
```

**Windows:**
```powershell
copy .env.example .env
```

### 3. Start Docker containers

```bash
docker-compose up -d
```

### 4. Install PHP dependencies

```bash
docker exec laravel_app composer install
```

### 5. Run migrations and seed test data

```bash
docker exec laravel_app php artisan migrate --seed
```

This creates the following test users:

| User | Last Login | Expected Outcome |
|---|---|---|
| Active User | Today | ✅ Skipped |
| Borderline User | 6 days ago | ✅ Skipped |
| Inactive User A | 10 days ago | 🔔 Reminded |
| Inactive User B | 30 days ago | 🔔 Reminded |
| Never Logged In | Never | 🔔 Reminded |
| Already Reminded | 15 days ago | ✅ Skipped (reminded today) |

---

## Configuration

The inactivity period defaults to **7 days** and can be changed in `.env`:

```env
INACTIVITY_DAYS=7
```

---

## Running the Scheduler

The scheduler runs `users:detect-inactive` every day at midnight automatically.

**To start the Laravel scheduler in production**, add this single cron entry to your server:

```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

**To run it manually (for testing):**

```bash
docker exec laravel_app php artisan users:detect-inactive
```

**To run the full scheduler loop locally:**

```bash
docker exec laravel_app php artisan schedule:work
```

---

## Running the Queue Worker

Jobs are stored in the database queue. Start the worker with:

```bash
docker exec laravel_app php artisan queue:work
```

**To process all pending jobs and stop:**

```bash
docker exec laravel_app php artisan queue:work --stop-when-empty
```

---

## Checking Logs & Results

**View reminder logs:**

```bash
docker exec laravel_app tail -f storage/logs/laravel.log
```

**Count reminder records in the database:**

```bash
docker exec laravel_app php artisan tinker --execute="echo App\Models\ReminderLog::count() . ' reminder logs';"
```

**Reset test data to run again:**

```bash
docker exec laravel_app php artisan tinker --execute="App\Models\User::query()->update(['last_reminded_at' => null]); App\Models\ReminderLog::truncate(); echo 'Reset done.';"
```

---

## Key Files

| File | Purpose |
|---|---|
| `app/Console/Commands/DetectInactiveUsers.php` | Artisan command — finds inactive users & dispatches jobs |
| `app/Jobs/SendInactivityReminderJob.php` | Queued job — logs reminder & writes to `reminder_logs` |
| `app/Models/ReminderLog.php` | Eloquent model for reminder records |
| `config/inactivity.php` | Inactivity period configuration |
| `database/migrations/2024_01_01_000001_add_columns_to_users_table.php` | Adds `last_login_at` and `last_reminded_at` to users |
| `database/migrations/2024_01_01_000002_create_reminder_logs_table.php` | Creates `reminder_logs` table |
| `routes/console.php` | Registers the daily schedule |
