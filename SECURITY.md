# Security

## Tell us

Please open a private report on GitHub (Security, then Report a vulnerability). Do not write details into a public issue, because the site is in use. Say which page, what you did, what happened, and what should have happened.

You may test on your own computer (see README) or with your own account on the live site. Please no tests that slow the site down, no floods of mail, no real accounts of other people, and no messages to real doctors.

## What counts

- reading or changing the profile, the medicines, the stock or the phone numbers of a family without its permission
- opening or taking over an account with the email address of somebody else
- getting out of a practice room of the demo, or into one of somebody else
- becoming a doctor or an admin without a check
- running code on the server or in the browser of another visitor
- a file, a key or a password that should not be public

## What we know already

- Without a mail service (no key in `MAIL_PASSWORD`) new accounts open without a code, and the page says when an address already has an account. Such an account is not confirmed: when the owner of the address comes with Google or sets a new password by mail, the old password stops working.
- All mails of a day are limited, because the mail service has a limit too. Somebody with many addresses could use them up. Then signing up by mail waits until the next day, and Google still works.
- The admin logs in with a password only. There is no second step yet.
- A report link for a doctor and the emergency card can be read by everyone who has the link. That is their purpose. The report link ends after 24 hours, the card can be switched off at any time.
- Ids in addresses count up. Every page checks the permission, so a guessed id opens nothing.
- The copy of the database is on the same server and is not encrypted.
- The phone number of a blood donor is not checked. Somebody could type the number of another person.
- The three sample doctors are accounts with an address that cannot get mail and a password that nobody knows. The app answers for them, and every page marks them as an example.
