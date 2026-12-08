# Axora asset management

Laravel application for maintaining an asset register. The admin asset registry
supports persistent asset registration, search, status filtering, and summary
counts. Asset registrations are recorded in the configured database and in the
activity log. The admin **Manage your workspace** page provides category and
location create/edit/archive forms, account role and activation management,
maintenance tracking with asset status history, and persisted company settings.

## Requirements

- PHP 8.3 or later with the extensions required by Laravel
- Composer
- Node.js and npm
- PostgreSQL

## Local setup

Run these commands from the `asset-management-system` directory:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

The `.env.example` uses PostgreSQL. Create the database and set its connection
values in the ignored `.env` file before migrating. `php artisan migrate --seed`
creates application roles, starter categories, and the shared asset registry
snapshot in `database/seeders/asset-registry.json`; it does not create user
accounts or demo assets. Refresh the snapshot from the configured database
before sharing asset changes:

```powershell
php artisan assets:export-seed-data
```

Review and commit the updated JSON file. After pulling, teammates run
`php artisan migrate --seed` to add or update snapshot assets in their database.
The seeder matches assets by asset code and does not delete other records.

To export **all existing business records**, including exact user accounts,
transaction history, notifications, and audit logs, run:

```powershell
php artisan business:export-seed-data
```

This creates `database/seeders/business-snapshot.json`. It contains real names,
emails, password hashes, and audit details, so Git ignores it. Copy it privately
to another installation with the same migrations. On an **empty, migrated**
database there, run:

```powershell
php artisan db:seed --class=BusinessSnapshotSeeder
```

The full snapshot seeder preserves record IDs and relationships and refuses to
overwrite a database that already has business records. It is separate from the
regular `migrate --seed` flow, which keeps using the smaller asset registry
snapshot.

Register with a Gmail address and Myanmar mobile number, then promote the
account to an administrator:

```powershell
php artisan users:assign-role your-email@gmail.com admin
```

Each teammate using a separate local database must create their own administrator
account after migrating. From the `asset-management-system` directory, run:

```powershell
php artisan users:create-admin your-admin@gmail.com
```

The command prompts for the administrator name and a strong password without
echoing the password. Do not commit database dumps, account passwords, or
`.env` credentials to Git. For a shared team login, deploy one application
connected to a shared, access-controlled database instead of copying account
credentials into the repository.

## Login

Email login accepts Gmail addresses only. Accounts do not require Gmail
verification; users sign in with their password. Myanmar phone numbers are
stored in normalized `+959...` form and can be used as the login identifier.
Passwords require at least eight characters with uppercase, lowercase, a
number, and a symbol. Password reset links use Laravel's `password_reset_tokens`
table and expire after the configured 60 minutes.

To send password reset messages through Gmail, use a Google App Password (not
your regular Gmail password) and set these values in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=your-account@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_FROM_ADDRESS=your-account@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Keep the app password private and never commit `.env`. After changing mail or
database settings when configuration is cached, run `php artisan config:clear`.
For a development-only mail preview, Laravel's `MAIL_MAILER=log` writes
messages to the application log instead of delivering them.

The authentication schema migration adds a nullable unique phone field without
changing existing user data. Administrators can add normalized phone numbers
on Admin → User roles to enable phone login. A later migration removes the
unused legacy OTP challenge table.

Available roles are `admin`, `asset_controller`, `manager`, `department_manager`,
`hr_admin_staff`, `it_technician`, `management_viewer`, and `employee`.
Assign a department to department-manager accounts on the Admin → User roles
page; they cannot access department data until this is set. HR/Admin Staff get a
read-only employee asset list, IT Staff/Technicians get maintenance and
condition workflows, and Management/Viewers get read-only reports.

## Sharing live records with teammates

Git push/pull shares application code, not records stored in a local database.
The simplest team setup is one deployed website connected to a private hosted
database; teammates sign in to that website, and do not need to run or pull the
app to see new records. If you also need multiple app installations to share
records:

1. Create a hosted MySQL/MariaDB database and a restricted database user.
2. In each installation's ignored `.env`, set `DB_CONNECTION=mysql` and the
   same database connection details. Share credentials only through a secure
   secret channel, use TLS, and restrict database network access to trusted
   hosts; do not expose the database to the public internet.
3. Deploy or pull the application code, then run
   `php artisan migrate --seed --force` against that shared database with
   `APP_ENV=production`. Standard roles, categories, and the committed asset
   snapshot are seeded. User accounts are created separately and are never
   included in the asset snapshot.
4. Each teammate signs in with their own account. Do not copy `.env` or
   production database credentials into Git.

The shared database is the source of truth: new records appear for everyone
using that database without another code push. Keep regular database backups
and do not use real employee or company data as Git seed files. Local SQLite
databases remain private to each machine.

The admin management sections are separate pages linked from the dashboard:
`/admin/categories`, `/admin/locations`, `/admin/branches`, `/admin/departments`,
`/admin/users`, `/admin/maintenance`, and `/admin/settings`. Categories and
locations can be deactivated rather than deleted, so previous asset references
and history remain intact; inactive categories and locations cannot be selected
for new assets. Location codes are not required. User access and organization
management require an active administrator account.

## Asset lifecycle

After pulling these changes, apply the additive asset operations migrations from
the `asset-management-system` directory:

```powershell
php artisan migrate
```

Do not use `migrate:fresh` on a database with records. Admins and managers can
open `/operations/assignments`, `/operations/returns`, `/operations/transfers`,
`/operations/status`, `/operations/requests`, `/operations/history`, and
`/operations/reports` from the asset operations navigation. Purchase records
and invoice attachments are at `/operations/purchases`; warranty details,
documents, and claims are at `/operations/warranties`; inventory check findings
are at `/operations/verification`; disposal requests and approvals are at
`/operations/disposals`; maintenance with photo attachments and technician
updates is at `/operations/maintenance`; and each signed-in user can read
their notifications at `/operations/notifications` (employees use
`/employee/notifications`). These pages record
who performed each action and keep asset assignments, returns, transfers,
status/condition changes, and activity history in the configured database.
Employee accounts can submit a request at `/employee/asset-requests` and track
its approval there. Newly registered employee accounts receive a linked
employee profile so they can be assigned assets. Existing employee accounts
receive a profile the next time they open their employee dashboard.

Reports can be downloaded as CSV. Use a private shared database (rather than
Git) if teammates need to see the same live records.
Warranty expiry reminders are scheduled daily at 08:00 Asia/Yangon time for
30, 7, and 1 day before expiry. On a local Windows development machine, run
`php artisan schedule:work` in a separate terminal to process the reminders;
production deployments should run Laravel's scheduler once per minute.
Uploaded invoices, warranty documents, and maintenance photos are stored on
Laravel's private local disk and downloaded only by authenticated managers or
administrators.

## Development

```powershell
php artisan test
npm run dev
```
