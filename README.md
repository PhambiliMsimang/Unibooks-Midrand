# UniBooks Midrand — C2C Textbook Marketplace

ITECA3-12 Web Development & E-Commerce — Summative Assessment (Deliverable 2).
A Consumer-to-Consumer marketplace where Midrand students buy and sell prescribed
textbooks, with **escrow-protected payments** and a **Role-Based Access Control
(RBAC)** admin website.

## Technology stack

| Layer    | Technology |
|----------|------------|
| Markup   | HTML5 (semantic) |
| Styling  | CSS3 + Bootstrap 5 (CDN) + custom theme |
| Client   | JavaScript + jQuery (AJAX live search) |
| Server   | PHP 8 (PDO, prepared statements) |
| Database | MySQL / MariaDB (InnoDB, foreign keys + transactions) |
| Hosting  | InfinityFree (free PHP + MySQL) |

No Composer, no CMS — pure PHP so it runs on free shared hosting.

## Project structure

```
UniBooks/
├── database/schema.sql        ← run this in phpMyAdmin first
├── htdocs/                     ← upload the CONTENTS of this folder as the web root
│   ├── setup.php               ← open once in browser to seed demo data, then DELETE
│   ├── index.php  listing.php  sell.php  buy.php  ...   (customer site)
│   ├── admin/                  (admin site — RBAC)
│   ├── includes/               (config, db, auth/RBAC, helpers, header/footer)
│   └── assets/ (css, js, img, uploads)
├── diagrams/                   ← PlantUML sources + rendered PNGs
└── tools/                      ← document/diagram build scripts (not deployed)
```

## Run locally (XAMPP)

1. Install XAMPP, start **Apache** and **MySQL**.
2. Copy the `htdocs/` folder contents into `C:\xampp\htdocs\unibooks\`.
3. Open phpMyAdmin → create database **`unibooks`** → Import → `database/schema.sql`.
4. `htdocs/includes/config.php` already uses XAMPP defaults
   (`127.0.0.1`, user `root`, no password).
5. Visit **`http://localhost/unibooks/setup.php`** once to seed demo data.
6. Open **`http://localhost/unibooks/`**. Delete `setup.php` afterwards.

## Deploy to InfinityFree (required for Deliverable 3)

1. Create a free account at infinityfree.com and a new hosting account.
2. In the control panel → **MySQL Databases** → create a database. Note the
   **host**, **database name**, **username**, **password**.
3. Edit `htdocs/includes/config.php` → fill in the four `LIVE` values in the
   `$isLive` branch (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Open **phpMyAdmin** from the control panel → select the database →
   **Import** → upload `database/schema.sql`.
5. Upload **everything inside `htdocs/`** into the host’s `htdocs/` folder
   (FTP / file manager). Do **not** upload the `htdocs` folder itself — its
   *contents* must sit at the web root.
6. Visit `https://YOURSITE.infinityfreeapp.com/setup.php` once, then **delete
   `setup.php`** from the server.
7. The site is live. Submit the URL + this repository link to your lecturer.

## Demo accounts (created by `setup.php`)

| Role    | Email                  | Password     |
|---------|------------------------|--------------|
| Admin   | admin@unibooks.co.za   | `Admin@123`  |
| Student | thabo@student.co.za    | `Student@123`|
| Student | aisha@student.co.za    | `Student@123`|
| Student | lerato@student.co.za   | `Student@123`|

Admin website: `/admin/login.php`.

## How escrow works

1. Buyer purchases → payment **captured & held**, listing locked (`pending`).
2. Buyer collects the book and clicks **Confirm receipt** → funds **released**
   to the seller, listing marked `sold`.
3. Or the buyer **raises a dispute** → an admin **releases** or **refunds**.

## Security measures

- PDO prepared statements (SQL-injection safe).
- `password_hash()` / `password_verify()` (bcrypt) for credentials.
- CSRF tokens on every state-changing form.
- Output escaping (`htmlspecialchars`) against XSS.
- RBAC `require_role()` guard on every admin page; image-upload type/size
  validation; uploads folder blocked from executing scripts.

## Regenerating diagrams / the Word document (optional)

```
# diagrams (needs Java)
cd diagrams && java -jar ../tools/plantuml.jar -charset UTF-8 -tpng *.puml
# combined Word document (needs Node)
cd tools && npm install && node build_doc.js
```
