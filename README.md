# MediSync

![MediSync on a phone and on a computer](docs/screens.jpg)

A website where a family keeps medicines, blood pressure and sugar in one place. Write a number, and the app says at once what it means, what to do now and when to measure again. The person a profile is about decides who may see it.

It opens in Bangla, can be switched to English, and has its own layout for phones and for computers.

- Course: CSE 3292, Software Development III, Northern University Bangladesh, Fall 2026
- Built with: Laravel 13, PHP 8.3, MySQL or SQLite, Blade, one CSS file and plain JavaScript. No npm and no build step.

## What it does

| Part | In one or two sentences |
|---|---|
| Today | A village by a river under the sky of this hour, with the medicine times on the way of the sun. One tap marks a medicine as taken, the tablets at home get less, and a part of the ring of the day fills. In dark mode the sun goes down and the moon comes up. |
| Use it at once | One tap on the first page opens the app, without an account. After two minutes, or when two things of your own are written, the app offers an account. Everything written until then comes along, also into an account that exists already. |
| Accounts | Continue with Google, or with an email address and a password. Then a code with six digits comes by mail, and the account opens when it is typed. |
| Pressure and sugar | Every number gets an answer: its group, the steps for this minute, what helps at home, what not to do, and the signs that mean 999. A high pressure or a low sugar starts a countdown to the second measurement. |
| Reminders | The phone gets a message at medicine time and when it is time to measure again, also when the app is closed. Clock and calendar alarms with a name work too. |
| First aid | Thirty topics from stroke to snake bite, in simple Bangla and English, each with its sources. Open to everyone, also without internet. |
| Medicines | The dose is typed the way it stands on a prescription, like `1+0+1 after food 7 days`. |
| Photo of a prescription | The app reads a printed prescription and puts its medicines on a list, one after the other. The family compares it with the paper before anything is saved. A dose that is not clear stays open. |
| Stock | Until which day the tablets last, what to buy for the whole family, who bought what, and the date on the strip. |
| Doctors | An admin compares the certificate of a doctor with the BMDC register. Then a family can ask, and the doctor sees the report only while the question is open. |
| Family | Links that work once give a helper permission to see or to manage. The owner can take it back at any time, and every change is written down. |
| Easy screen | For parents: big letters, few words, one button for each time of day. Everyone can also choose the size of the letters, the sound and the colours. |
| Admin | Four pages: decisions, doctors, accounts, and how the site is doing. No page with health records. |
| Blood bank | A family asks for blood, and the donors of the same district whose group fits see it at once. Both phone numbers stay hidden until a donor taps I can give. |
| Report and emergency card | 30 days on two pages to print, and a card with a QR code that shows blood group, allergies and phone numbers. |

A new account starts with an invented father, mother and son full of data, so every page shows how it works. One tap removes them, and in the settings one tap lets the example start again.

## Run it on your computer

You need PHP 8.3 or newer and Composer. The easiest way on a Mac or on Windows is Laravel Herd (https://herd.laravel.com), which brings both. With Homebrew: `brew install php composer`.

```bash
cd medisync
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan doctors:sample
php artisan serve
```

Open http://127.0.0.1:8000. On Windows use `copy` instead of `cp`, and `New-Item database\database.sqlite -ItemType File` instead of `touch`.

To read your own photos of prescriptions, install Tesseract too: `brew install tesseract tesseract-lang`. Without it only the example works.

The database is one SQLite file. For MySQL change `DB_CONNECTION` in `.env`, fill in the lines below it and run `php artisan migrate`.

## Try the four roles

On your own computer the log in page has four buttons: son, father, doctor and admin. No account is needed. The bar at the top changes the role with one tap. Everybody gets a private practice room with invented people, and what one role does, the others see. A room is deleted after a day.

On a live site these buttons are off, there everybody opens an account. For a presentation `DEMO_ROOMS=true` turns them on.

Nobody can register as an admin. The only way is `php artisan admin:create you@example.com`. On the live site the first log in of an admin connects an app for codes on the phone (like Google Authenticator), and from then on every log in asks for its code. A lost phone: `php artisan admin:key you@example.com`.

## The sample doctors

Three invented doctors are there from the start: one for pressure, one for sugar, one for both. After a measurement the doctor says what the number means and what to do, and a question gets its answer at once. No person writes these answers. `SampleDoctors.php` takes them from the last measurement, `resources/steps.php` and `resources/sample-doctor.php`, and every page marks these doctors as an example.

When real doctors are there, set `SAMPLE_DOCTORS=false` and start the site again (or run `php artisan doctors:sample`). Then the three are gone, with everything they said.

## Log in with Google, and mails

Both are off until their keys are in `.env`. Without them accounts open with an email address and a password only.

1. Google: make a client of the type Web application at https://console.cloud.google.com/auth/clients, with the redirect address `APP_URL/auth/google/callback`. Put its two keys into `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.
2. Mails: any mail service with SMTP. With Docker two lines are enough: for Gmail the address in `MAIL_USERNAME` and an app password in `MAIL_PASSWORD`, for https://resend.com only its key in `MAIL_PASSWORD`. Without Docker also set `MAIL_MAILER=smtp`, `MAIL_HOST` and `MAIL_FROM_ADDRESS`.
3. `SUPPORT_EMAIL` is the address that gets the messages from the page Write to us.

An account from the time before the mail service has no proven address. It still works, but before it reaches other people (invitations, blood, doctors, reminders) it gets a code.

`GoogleController.php` has the three steps of Google in 120 lines without a package. `SignUp.php` keeps a new account in the session until the code is right. `Post.php` counts every mail, so nobody can fill a mailbox.

## How one click travels

Arif writes the pressure 186/124 of his father:

1. `public/js/app.js` fills the boxes and sends `POST /people/1/readings`.
2. `routes/web.php` finds the line for this address. The middleware asks: logged in? A family member? The policy asks: may he manage this profile (`Person::levelFor`)?
3. `ReadingController@store` checks the numbers and saves a row with the model `Reading`.
4. The browser goes to `ReadingController@show`. `BloodPressure::group` says severe, `resources/steps.php` has the words for it.
5. `resources/views/readings/show.blade.php` makes the page. `app.js` puts it in place of the form and plays the warning.

## Where is what

| Folder or file | What is in it |
|---|---|
| `routes/web.php` | every address of the site, sorted by who may open it |
| `app/Http/Controllers` | one controller for each part of the site |
| `app/Models` | one class for each table |
| `app/Policies/PersonPolicy.php` | who may open a health profile |
| `app/Mail/Letter.php` | the four mails of the app |
| `app/Support` | the rules: pressure and sugar groups, first aid, day plan, dose reader, prescription reader, stock, reminders, the two scores, the example family |
| `app/Http/Middleware` | language, roles, safety headers, blocking, clean input |
| `resources/steps.php` | what to do after a pressure or a sugar, for every group, in both languages |
| `resources/first-aid` | one file for each first aid topic |
| `resources/views` | all pages, written in Blade |
| `public` | `css/app.css`, `js/app.js` for the pages, `js/remind.js` and `sw.js` for reminders and offline, `js/theme.js` for dark mode, `js/sky.js` for the sky over the river |
| `database/migrations` | the tables |
| `lang` | the Bangla texts, and the messages of the forms in both languages |
| `tests` | the automatic tests |
| `docker`, `Dockerfile`, `compose.yml` | how the site runs on a server |

The readings are also a small JSON API. The same address gives a page to a browser, and JSON to a program that sends `Accept: application/json`: `GET` and `POST /people/{person}/readings`, `GET`, `PUT` and `DELETE /people/{person}/readings/{reading}`. The program needs the cookie of a login, and for writing the CSRF token in the header `X-CSRF-TOKEN`. `removeRow` in `public/js/app.js` is an example.

## The 18 tables

| Table | One row is |
|---|---|
| `users` | a person who can log in, with the role member, doctor or admin |
| `people` | a health profile, with an owner or looked after by the person who made it |
| `accesses` | one permission: this user may see or manage this profile |
| `invites` | a link that works once |
| `readings` | one pressure, sugar, weight or symptom |
| `medicines` | one medicine with its dose, its days and the tablets at home |
| `doses` | one dose that was taken |
| `stock_entries` | tablets that were bought or counted, and by whom |
| `doctors` | the papers and the status of a doctor |
| `checkups` | a question to a doctor and the answer |
| `complaints` | a complaint about a doctor and the decision |
| `contacts` | a phone number for an emergency |
| `activities` | one line in the history of a profile |
| `devices` | a phone that wants reminders |
| `decisions` | what an admin decided, about whom and why |
| `donors` | the donor card of an account: blood group, district, phone, last time |
| `blood_requests` | somebody needs blood: group, bags, hospital, day |
| `blood_answers` | a donor said yes to a request, only then both see a phone number |

## The rules

- Pressure groups follow the 2025 guideline of the American Heart Association and the American College of Cardiology (`BloodPressure.php`). Sugar groups follow the diabetes guideline of Bangladesh, the American Diabetes Association, the CDC and the NHS (`BloodSugar.php`). Every first aid topic names its sources.
- Care score, 0 to 100 for seven days: 50 points for medicines taken, 30 for measuring on three days, 20 for readings below the target (`CareScore.php`).
- Score of a doctor, 0 to 100: 40 for the checked certificate, 40 for answered questions, 20 for fast answers, minus 25 for every complaint that the admin agreed with (`DoctorScore.php`).

All rules and their main sources are also on the page `/rules`.

## Security

| What | Where |
|---|---|
| Every page about a person asks for one of three rights: view, manage or own | `PersonPolicy.php`, `Person::levelFor` |
| Members, doctors and the admin can open only their own part | `Middleware/Role.php` |
| Passwords are bcrypt hashes. A new password logs out all other devices | `AuthController.php`, `bootstrap/app.php` |
| The admin needs his password and a code from his phone, and every code works once | `SecondKey.php`, `KeyController.php` |
| Somebody without an account can use the app, but reaches nobody else. What he wrote is deleted a day after his last visit | `Guest.php`, `Middleware/Known.php` |
| An account opens only when the email address is proven, by a code from a mail or by Google | `SignUp.php`, `GoogleController.php` |
| Nobody finds out who has an account, and nobody can make the site send a flood of mails | `SignUp.php`, `Post.php` |
| Limits against guessing, and a lock of 30 minutes for whoever keeps hitting them | `AppServiceProvider.php`, `Middleware/BlockAbusers.php` |
| Every form carries a CSRF token, sessions are encrypted | all views, `.env.example` |
| No scripts from other sites, no inline scripts, no frames, private pages are never kept in the browser | `Middleware/SecureHeaders.php` |
| Invite links work once and for 24 hours, and only a fingerprint is stored | `InviteController.php` |
| Every photo is drawn again as a new picture. Certificates are kept outside `public`, prescriptions are not kept at all | `Photo.php`, `Certificate.php`, `PrescriptionController.php` |
| The blood bank shows a phone number only while a donor says yes to an open request | `BloodController.php`, `BloodBank.php` |
| Reminders carry no health data, and only the four known push services are called | `Push.php` |
| An admin has no page with health records | `AdminController.php` |

Found a hole? `SECURITY.md` says how to tell us, and which weak points we know already.

Never put `.env`, the database file or the folder `storage` with its files on GitHub. The `.gitignore` files already keep them out.

## Tests

`php artisan test` runs all tests. They use a database in memory, so they never touch your data.

GitHub runs them again after every push and every Monday (`.github/workflows/check.yml`). It also runs `composer audit`, which looks for packages with known weak points. If one is found: `composer update`, then the tests, then push.

## Go online

`Dockerfile` and `compose.yml` start three small containers: the app, a MariaDB database and a copy of the database every night. They need a server with Docker and a proxy that does https. The secrets are environment variables of the server, `.env.example` has their names.

## Limits

- It helps to keep records and to act fast. It is not a medical device and does not replace a doctor. No doctor has checked our wording yet.
- Reminders need https, so they work on the live site and not on your own computer, and the permission of the browser. An iPhone sends them only when the app was added to the home screen.
- Handwriting on a prescription can not be read, and a photo in bad light is read with mistakes. That is why every line has to be checked.
- The app does not check if two medicines may be taken together.
- An admin compares certificates by hand, the app does not ask the BMDC register itself.
- Without internet the records do not open. First aid does.
- Codes and links by mail need the key of a mail service in `.env`.

## Licences

Our own code is under the MIT licence. Not ours: Laravel (MIT), Lucide icons (ISC), five drawings by 99doodle.com (free licence), QR Code Generator for JavaScript by Kazuhiko Arase (MIT), Baloo Da 2 and Anek Bangla by Ek Type (SIL Open Font License 1.1). The G on the log in button is the official icon of Google and belongs to Google.

Made with Unique Labs, https://www.uniquelabs.org.
