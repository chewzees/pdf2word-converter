# PDF2Word Converter

Modern web application that converts PDF files into editable Microsoft Word (`.docx`) documents.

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

### About

![About](docs/screenshots/06-about.png)

### User manual

![Manual](docs/screenshots/07-manual.png)

### Installer

![Install](docs/screenshots/08-install.png)

## Features

- Drag & drop + browse PDF upload (multi-file / batch)
- Upload progress bar & file size validation (max 100MB)
- PDF page count & in-browser preview (PDF.js)
- Convert to editable DOCX (text, headings, lists, tables, images when available)
- AES-256 encryption at rest + auto-delete after conversion
- Conversion history with search, delete, and ZIP download
- Dashboard stats (total / today / files / avg time)
- Queue processing for batch jobs
- File expiration timer
- Dark / light mode, toasts, loading spinner, responsive UI
- Clean MVC structure + REST API

## Requirements

- XAMPP (Apache + MySQL + PHP 8.0+)
- PHP extensions: `pdo_mysql`, `openssl`, `fileinfo`, `zip` (recommended)
- [Composer](https://getcomposer.org/)
- Optional but recommended: [LibreOffice](https://www.libreoffice.org/) for best formatting fidelity

## Installation

### 1. Place project

```
C:\xampp\htdocs\Word_Converter
```

### 2. Configure

Edit `config/config.php`:

- `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
- `APP_URL` (default `http://localhost/Word_Converter`)
- `ENCRYPTION_KEY` — change to a random 32+ character secret
- `LIBREOFFICE_PATH` — e.g. `C:\\Program Files\\LibreOffice\\program\\soffice.exe` on Windows

### 3. Install PHP dependencies

```bash
cd C:\xampp\htdocs\Word_Converter
composer install
```

### 4. Create database

**Option A — Installer UI**

1. Start Apache + MySQL in XAMPP
2. Open http://localhost/Word_Converter/install.php
3. Click **Install Database**
4. Delete `install.php`

**Option B — phpMyAdmin / CLI**

Import `database/schema.sql`.

### 5. Open the app

http://localhost/Word_Converter/

## Project Structure

```
Word_Converter/
├── api/index.php          # REST API entry
├── app/
│   ├── Controllers/       # Upload, Convert, History, Dashboard, Settings
│   ├── Models/            # Upload, History, Settings
│   ├── Services/          # PdfConverter, Encryption, Queue, Zip
│   └── Core/              # Router, Database, Response, BaseController
├── assets/css|js          # Frontend
├── config/config.php
├── database/schema.sql
├── storage/uploads|converted|temp|logs
├── views/layouts|pages
├── bootstrap.php
├── index.php
└── install.php
```

## REST API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/upload` | Upload PDF(s) (`files[]`) |
| GET | `/api/upload/{id}` | Upload details |
| GET | `/api/upload/{id}/preview` | Inline PDF preview |
| DELETE | `/api/upload/{id}` | Delete upload |
| GET | `/api/uploads/recent` | Recent uploads |
| POST | `/api/convert` | Convert `{ upload_ids: [] }` |
| POST | `/api/convert/queue` | Enqueue jobs |
| POST | `/api/convert/process` | Process queue |
| GET | `/api/download/{historyId}` | Download DOCX |
| POST | `/api/download/zip` | ZIP `{ history_ids: [] }` |
| GET | `/api/history` | List / search history |
| DELETE | `/api/history/{id}` | Delete history item |
| DELETE | `/api/history` | Clear all history |
| GET | `/api/dashboard` | Stats |
| GET/PUT | `/api/settings` | App settings |
| GET | `/api/health` | Health check |

## Conversion Engine

1. **LibreOffice** (preferred) — best layout preservation  
2. **Fallback** — `smalot/pdfparser` + `phpoffice/phpword` for text-based PDFs (headings, lists, simple tables)

Scanned/image-only PDFs need LibreOffice or a future OCR step.

## Pages

| Page | URL |
|------|-----|
| Home | `/?page=home` |
| Converter | `/?page=converter` |
| Dashboard | `/?page=dashboard` |
| History | `/?page=history` |
| Settings | `/?page=settings` |
| About | `/?page=about` |

## Roadmap

Word↔PDF · PDF↔Excel · PDF↔PPT · PDF↔JPG · Merge/Split · Compress · OCR · Watermark · Unlock/Protect · Extract · Sign · AI summarization · User auth

## License

MIT — use and extend freely.
