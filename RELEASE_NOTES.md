# Potts Help Centre 1.0.0-rc.5

This release adds a single-email activation workflow for administrator-created accounts. Create the user in webtrees with **Approved by administrator** left unticked, assign their tree access, then use **Approve & send welcome** in the Help Centre. The module sends the custom welcome first and, on success, marks the email verified and the account approved directly. This bypasses the webtrees UserEdit approval handler that sends the standard approval email.

If the custom email cannot be sent, the account remains unapproved/unverified so it can be retried safely. Existing **Send/Resend welcome** and **Mark as already welcomed** behaviour is retained.

## Previous release notes

# Potts Help Centre 1.0.0-rc.4

This fourth release candidate refines the welcome-email workflow by allowing administrators to record that a member was already welcomed elsewhere without sending another email.

## New member welcome email

Administrators can now:

- edit a tree-specific welcome subject and message
- use personalised placeholders such as `{first_name}`, `{username}`, `{tree}`, `{role}` and `{admin_name}`
- include automatic sign-in, Help Centre, password-reset and family-tree links
- preview the message before sending
- send a test copy to their own webtrees email address
- send or resend the welcome to an individual tree member
- see when the welcome was last sent to each member
- mark a member as **Already welcomed** without sending an email
- distinguish **Sent by Help Centre** from **Recorded only — no Help Centre email sent**

The email uses webtrees’ existing SMTP/sendmail configuration. It is sent from the site email identity with the logged-in administrator as Reply-To. The feature is intentionally administrator-controlled and does not replace webtrees’ normal verification or account-approval messages.

## Existing rc.2 improvements retained

- Help Centre search works on sites without pretty URLs
- compact contextual-help links
- pre-filled webtrees contact action
- official and article-specific resource links
- language-specific article variants with English fallback
- JSON language-pack export and import
- non-destructive screenshot and starter-content upgrades
- documented coexistence with LinkEnhancer

## Upgrade safety

The installation folder, namespace and storage identity remain `potts_member_help`. No database migration is required. Existing articles, translations, screenshots, settings and feedback remain in place.

## Installation asset

Use `potts_help_centre_v1.0.0-rc.5.zip` from the Assets section of the GitHub pre-release. Do not install GitHub’s automatically generated source archive.

## Before 1.0.0

Complete `TESTING.md`, with particular attention to welcome-email delivery, Reply-To behaviour, non-pretty-URL search, language fallback, upgrades, standard themes and mobile layouts.
