<div align="center">

# 📚 Smart Study

**A study-planning web app that keeps courses, schedules, chapter notes and self-made quizzes in one place.**

![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat-square&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)

</div>

## ✨ What it does

Smart Study helps a student organise a semester:

- 👤 **Accounts**: register and log in; every user only sees their own data (passwords are hashed with `password_hash`).
- 🗂️ **Courses**: create courses with a code and a colour.
- 🗓️ **Weekly schedule**: add classes and study sessions per day and time.
- 📖 **Chapters & notes**: write notes per chapter and keep key points.
- 🤖 **AI summary (optional)**: summarise a chapter's notes with the Gemini API when you provide your own key.
- 📝 **Quizzes from your own notes**: multiple-choice, true/false and fill-in-the-blank questions are generated from your chapter points, with an optional timed *exam mode*. Works with English and Arabic notes.
- 🔁 **Review today (spaced repetition)**: on the Chapters page, the points of your chapters come back as flashcards. After each one you rate it *Forgot / Hard / Good / Easy* and the SM-2 algorithm schedules when you see it again. Progress is stored in this browser (localStorage), not in the database. That means it is per device and per browser: it does not sync to other devices, and it is stored under one key (`sp_review`) that is not tied to the logged-in user, so two accounts using the same browser would share it. Clearing site data resets it.
- 📷 **Snap a page**: on the Chapters page, take or choose a photo of a notes page and Gemini vision turns it into key points in the notes box (`backend/summarize.php`, optional `image` field: JPEG/PNG/WebP, max 4 MB, validated before sending). Without `GEMINI_API_KEY` the endpoint returns a clearly labelled demo sample instead of reading the photo. Not yet tried against the real Gemini API from this repository's automation.
- ⚙️ **Settings** saved per user, and an animated background.

## 🧰 Built with

| Layer | Technology |
|---|---|
| Front end | HTML, CSS, vanilla JavaScript (no framework) |
| Back end | PHP 8 with PDO |
| Database | MySQL (tables are created automatically on first run) |
| Tests | Node's built-in test runner, a small PHP test script |

## 🚀 Getting started

**You need:** PHP 8+ with the `pdo_mysql` extension, and a running MySQL server (XAMPP or MAMP both work).

```bash
git clone https://github.com/Zalameri/smart-study.git
cd smart-study
cp env.example env.local      # then edit env.local if your MySQL settings differ
php -S localhost:8000         # run from the project root
```

Open <http://localhost:8000/register.html> and create an account.
The database (`studysplan` by default) and its tables are created automatically.

### Try it without PHP or MySQL (demo mode)
The front end can run on its own with sample data. Serve the folder with any static server, for example
`python3 -m http.server 8000`, and open <http://localhost:8000/index.html?demo=1>.
In demo mode (`assets/demo-backend.js`) requests to `backend/*.php` are answered in the browser, nothing is sent anywhere,
and the data lives only in that tab's `sessionStorage` (`?demo=0` switches it off). AI summaries are disabled in the demo. On the Quiz page the demo builds a sample quiz automatically (`autoStartInDemo` in `assets/quiz.js`); outside demo mode nothing changes.
It is meant for static hosting such as GitHub Pages; a hosted demo is not set up yet (the repository owner has to enable Pages).

### Configuration (`env.local`)
The defaults match a typical MAMP setup (`127.0.0.1:8889`, user `root`). Change them in `env.local`, which is git-ignored:

| Setting | Default | Purpose |
|---|---|---|
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `8889` | MySQL location (XAMPP usually uses port `3306`) |
| `DB_USER`, `DB_PASS`, `DB_NAME` | `root`, `root`, `studysplan` | MySQL login and database |
| `GEMINI_API_KEY` | *(empty)* | Enables the "summarize with AI" and "Photo → key points" buttons (photos get a labelled demo sample without it) |

> 🔒 Never commit `env.local` or share your API key. Use a dedicated MySQL user instead of `root` if you ever host this online.

### Install on your phone (PWA)
The app has a web app manifest (`manifest.webmanifest`), icons and a service worker (`sw.js`) that caches the static pages
(HTML, CSS, JS, icons) so they open offline; an unknown page offline shows `offline.html`. Requests to `backend/` and any
non-GET request are never cached or answered by the service worker, so user data always comes from the server.
The service worker needs HTTPS or `localhost`. Android (Chrome): menu → Add to Home screen / Install app.
iPhone (Safari): Share → Add to Home Screen. Not tested on real phones yet; checked in desktop Chromium at 360 px width.

## 🧪 Tests

```bash
node --test tests/*.test.js   # quiz logic, SM-2 scheduling, escaping checks, PWA manifest and service worker rules
php tests/run.php             # configuration loading and password rules
```

Tests also run automatically on every pull request through GitHub Actions.

## 🗂️ Project structure

```text
smart-study/
├── index.html, login.html, register.html   pages
├── chapters.html, schedule.html, quiz.html
├── assets/
│   ├── app.js, chapters.js, schedule.js    page logic
│   ├── quiz.js, quiz-utils.js              quiz UI and testable quiz generation
│   ├── sm2.js, review.js                   SM-2 scheduling (tested) and the Review today card
│   ├── demo-backend.js                     static demo mode (?demo=1)
│   ├── threads.js, style.css               background animation and styles
├── backend/
│   ├── auth.php, api.php, summarize.php    JSON endpoints
│   ├── db.php, helpers.php                 database setup and shared helpers
├── docs/screenshots/                       real screenshots used in this README
├── tests/                                  JavaScript and PHP tests
├── EXPLAINED.ar.md                         Arabic explanation of how the project works
└── env.example                             configuration template
```

## 🖼️ Screenshots

Taken from the real app in headless Chromium, in demo mode (`?demo=1`, two sample courses, three schedule items, one chapter):

| Weekly schedule | Chapters and Review today |
|---|---|
| ![Weekly schedule in demo mode](docs/screenshots/schedule-demo.png) | ![Chapters page in demo mode](docs/screenshots/chapters-demo.png) |

Review mode on a phone-sized screen (two sample chapter points that include HTML, to show it is escaped):

![Review today on a phone](docs/screenshots/review-mode-phone.png)

Dashboard at 360 px width (demo mode), the top bar wraps instead of overflowing:

![Dashboard on a phone](docs/screenshots/dashboard-phone.png)

## 🏗️ Architecture

```text
Browser (HTML + vanilla JS)                      Server (PHP 8 + PDO)                MySQL
 pages: index, schedule, chapters, quiz   --->   backend/auth.php   (register/login)   users
 assets/app.js: storage layer + auth             backend/api.php    (load/save data)   courses, schedule,
 assets/quiz-utils.js, sm2.js: pure logic        backend/summarize.php (Gemini, optional) chapters, settings
        |  fetch('backend/...')  <-- session cookie (PHPSESSID) -->  backend/db.php, helpers.php
        '-- demo mode (?demo=1): assets/demo-backend.js answers these requests in the browser instead
```

- **Data flow:** each page loads its data through `assets/app.js`, which calls `backend/api.php` (keys such as `sp_courses`, `sp_chapters`). Saving sends the whole list for that key; the server replaces that user's rows for the key (see "Ideas for future improvements").
- **Per-user data:** `api.php` and `summarize.php` return 401 unless `$_SESSION['user_id']` is set, and every query filters by that user id. All tables reference `users(id)` with `ON DELETE CASCADE`.
- **Security choices in the code:** passwords are stored with `password_hash` and checked with `password_verify`; the session id is regenerated on login and registration; SQL uses PDO prepared statements with `?` placeholders; user text is passed through `escapeHtml` before it is put into the page; database error details are not sent to the browser.
- **Logic that runs only in the browser:** quiz generation (`quiz-utils.js`), SM-2 review scheduling (`sm2.js`, saved in localStorage) and the demo backend. These are plain functions with Node tests.
- **Known gaps** (also listed below): Review progress is not synced between devices or accounts (localStorage only); no CSRF protection and `Access-Control-Allow-Origin: *` on the endpoints.

## 🔭 Ideas for future improvements

- Replace the "delete everything and re-insert" saving in `api.php` with per-item updates.
- Add CSRF protection and restrict the CORS headers to the app's own origin.
- Add server-side validation for schedule times and chapter fields.
- Automated browser tests for the main flows.

## 📝 Notes on this version

Recent maintenance: the project was moved to the repository root, hard-coded database settings moved to configuration, database error details are no longer sent to the browser, sessions are regenerated on login, passwords must be at least 8 characters on registration, and quiz generation now supports Arabic text (it previously froze on it).

## Portfolio

Full case study: <https://zalameri.github.io/project.html?p=smart-study>
