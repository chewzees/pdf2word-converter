# PDF2Word Converter

Web app that converts PDF files into editable Microsoft Word (`.docx`) documents.

**Stack:** HTML5 · CSS3 · Bootstrap 5 · JavaScript ES6 · PHP 8+ · MySQL · REST API

## Screenshots

### Home

![Home](docs/screenshots/01-home.png)

### Converter

![Converter](docs/screenshots/02-converter.png)

### Dashboard

![Dashboard](docs/screenshots/03-dashboard.png)

### History

![History](docs/screenshots/04-history.png)

### Settings

![Settings](docs/screenshots/05-settings.png)

### Installer

![Install](docs/screenshots/08-install.png)

## What you need

- XAMPP (Apache + MySQL + PHP 8.0+) with `pdo_mysql`, `openssl`, `fileinfo`, `zip`
- [Composer](https://getcomposer.org/)
- Optional: [LibreOffice](https://www.libreoffice.org/) for better layout

## Step-by-step setup

1. Install XAMPP and Composer. Start **Apache** and **MySQL**.
2. Clone into `htdocs`:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/chewzees/pdf2word-converter.git
   ```
3. Edit `config/config.php`:
   - Database: `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
   - `APP_URL` (example `http://localhost/pdf2word-converter`)
   - `ENCRYPTION_KEY` — set a random 32+ character secret
   - `LIBREOFFICE_PATH` — e.g. `C:\\Program Files\\LibreOffice\\program\\soffice.exe`
4. Install PHP libraries:
   ```bash
   cd C:\xampp\htdocs\pdf2word-converter
   composer install
   ```
5. Create tables — pick one:
   - Open `http://localhost/pdf2word-converter/install.php` → **Install Database** → delete `install.php`
   - Or import `database/schema.sql` in phpMyAdmin
6. Open `http://localhost/pdf2word-converter/`

Original nested path: `http://localhost/Word_Converter/`

## Step-by-step usage

1. Open **Home**, then go to **Converter**.
2. Drag PDFs onto the page (or browse). Wait for upload/preview.
3. Click convert. Download the `.docx` when it finishes.
4. Use **History** to search, delete, or ZIP-download past jobs.
5. Use **Dashboard** for counts and average time.
6. Use **Settings** for limits / expiry. Read **Manual** / **About** if needed.

Pages: `/?page=home` · `converter` · `dashboard` · `history` · `settings` · `about` · `manual`

## If something goes wrong

- **Composer missing:** install Composer, then run `composer install` again.
- **Convert looks empty:** scanned PDFs need LibreOffice (or they have no selectable text).
- **Install page errors:** start MySQL and match `config/config.php` to your database name.

## License

MIT
