# Ascentral

Web-based organization management system for **Animo Ascend** (ITISDEV SS1 Group 2).
Built with PHP and MySQL.

## Setup

1. Install **XAMPP** (Windows) or **MAMP** (Mac) and start Apache and MySQL.
2. Clone this repository into your `htdocs` folder
   (XAMPP: `C:\xampp\htdocs`, MAMP: `/Applications/MAMP/htdocs`).
3. Open phpMyAdmin and import, in this order:
   1. `database/schema.sql`
   2. `database/seed.sql`
4. Copy `config/database.example.php`, rename the copy to `config/database.php`,
   and enter your own database login (the table inside the file shows XAMPP and MAMP values).
5. Open the app:
   - XAMPP: `http://localhost/ITISDEV_SS1_GRP2_Ascentral`
   - MAMP: `http://localhost:8888/ITISDEV_SS1_GRP2_Ascentral`

   You should see **"Connected to the database."**

## Demo login

| Role  | Email                  | Password  |
|-------|------------------------|-----------|
| Admin | admin@ascentral.local  | Admin@123 |

## Folder structure

| Folder      | What goes in it                                  |
|-------------|--------------------------------------------------|
| `config/`   | Database login (`database.php`, not on GitHub)   |
| `includes/` | Shared files: database connection, header, footer |
| `modules/`  | One folder per feature area (members, finance, events, partners, ...) |
| `assets/`   | CSS, JavaScript, and uploaded files              |
| `database/` | `schema.sql` (tables) and `seed.sql` (sample data) |

## Rules

- Work on your own branch and merge into `main` only when your feature works.
- Use `$pdo` with **prepared statements** for every database query.
- Use `e($value)` when printing anything a user typed.
