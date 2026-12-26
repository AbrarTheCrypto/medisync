# Security

## Tell us

Please open a private report on GitHub (Security, then Report a vulnerability). Do not write details into a public issue, because the site is in use. Say which page, what you did, what happened, and what should have happened.

You may test on your own computer (see README) or in the demo of the live site. Please no tests that slow the site down, no real accounts of other people, and no messages to real doctors.

## What counts

- reading or changing the profile, the medicines, the stock or the phone numbers of a family without its permission
- getting out of a practice room of the demo, or into one of somebody else
- becoming a doctor or an admin without a check
- running code on the server or in the browser of another visitor
- a file, a key or a password that should not be public

## What we know already

- The page to register says when an email address has an account. Without a mail server there is no quiet way to say it. Limits make trying many addresses slow.
- New accounts are not asked to confirm their email address.
- The admin logs in with a password only. There is no second step yet.
- A report link for a doctor and the emergency card can be read by everyone who has the link. That is their purpose. The report link ends after 24 hours, the card can be switched off at any time.
- Ids in addresses count up. Every page checks the permission, so a guessed id opens nothing.
- The copy of the database is on the same server and is not encrypted.
