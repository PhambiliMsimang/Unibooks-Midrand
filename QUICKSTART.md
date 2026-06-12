# UniBooks — Run it on your laptop in 10 minutes

This is for getting the project running **locally** on Windows so you can
click around the site, take screenshots, and demo it during Deliverable 4.
After this works you'll do the same thing on InfinityFree for the live demo.

You need three things: **XAMPP**, a **web browser**, and this folder.

---

## 1.  Install XAMPP (one-time, ~5 min)

1. Open https://www.apachefriends.org/download.html in your browser.
2. Download **XAMPP for Windows** (any recent version — PHP 8.1+ is fine).
3. Run the installer. Click *Next* through everything (the default install
   path `C:\xampp\` is fine). When Windows asks about the firewall, allow.

## 2.  Start Apache and MySQL

1. Open the **XAMPP Control Panel** (look in Start menu).
2. Click **Start** next to **Apache** — the row turns green.
3. Click **Start** next to **MySQL** — the row turns green.

## 3.  Copy the project into XAMPP's web folder

1. Open File Explorer to `C:\xampp\htdocs\`
2. Inside that folder, **create a new folder called `unibooks`**.
3. Open this project's `htdocs\` folder (the one inside `Desktop\UniBooks\`).
4. **Select everything inside `htdocs\`** (Ctrl + A) and copy (Ctrl + C).
5. Paste into `C:\xampp\htdocs\unibooks\` (Ctrl + V).

You should now have files like
`C:\xampp\htdocs\unibooks\index.php`,
`C:\xampp\htdocs\unibooks\admin\login.php`,
`C:\xampp\htdocs\unibooks\includes\db.php`, etc.

## 4.  Create the database

1. Back in **XAMPP Control Panel**, click **Admin** next to **MySQL**.
   A browser tab opens to `http://localhost/phpmyadmin`.
2. On the left, click **New**.
3. **Database name:** type `unibooks` → click **Create**.
4. The `unibooks` database is now selected. Click the **Import** tab at
   the top.
5. Click **Choose file**, browse to
   `Desktop\UniBooks\database\schema.sql`, click *Open*.
6. Scroll to the bottom and click **Import**.

   You should see four `CREATE TABLE` statements run successfully and the
   tables **roles**, **users**, **listings**, **orders** appear in the left
   sidebar.

## 5.  Seed demo data (only the first time)

1. In a browser tab, go to **http://localhost/unibooks/setup.php**
2. You should see a green "Database seeded successfully" page with the demo
   login details. 
3. **Important:** delete `C:\xampp\htdocs\unibooks\setup.php` now so it
   can't be run twice.

## 6.  Use it!

1. Open **http://localhost/unibooks/** — the marketplace home page.
2. Click **Log in** at the top right and use one of:

   | Role    | Email                | Password    |
   |---------|----------------------|-------------|
   | Admin   | admin@unibooks.co.za | Admin@123   |
   | Student | thabo@student.co.za  | Student@123 |
   | Student | aisha@student.co.za  | Student@123 |
   | Student | lerato@student.co.za | Student@123 |

3. Things to try (these become your screenshots for Deliverable 2):
   - Browse books, search "BMAN101" or "Accounting"
   - Click a book, **Buy with escrow protection** (as a student)
   - **My purchases** → confirm receipt or raise a dispute
   - Log out, log in as **admin** → goes to `/admin/index.php`
   - **Users (RBAC)** → create / edit / delete a user
   - **Escrow / Orders** → release or refund a held order

---

