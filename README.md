# Potts Help Centre

[![Quality checks](https://github.com/PottsNet/potts-help-centre/actions/workflows/quality.yml/badge.svg)](https://github.com/PottsNet/potts-help-centre/actions/workflows/quality.yml)

Potts Help Centre is a custom module for webtrees 2.2.x. It provides one inclusive, tree-specific help centre for signed-out visitors and registered members while automatically showing each audience the guidance relevant to them.

The public menu uses the compact label **Help**. The landing page identifies the current experience as **Visitor Help Centre** or **Member Help Centre**.

## Update channels

The webtrees and Custom Module Manager update feed (`latest-version.txt`) follows the most recent **regular release** on GitHub, currently `1.0.0-rc.2`. This historical release has an RC version number but is published as a regular release. The newer `1.0.0-rc.5` remains a GitHub pre-release for opt-in testing; download its installation ZIP manually from [Releases](https://github.com/PottsNet/potts-help-centre/releases). Existing installations of that newer candidate do not need to downgrade. Future pre-releases do not advance the regular update feed.

## Version 1.0.0-rc.5

This fifth release candidate adds a single-email activation workflow for administrator-created accounts while retaining the Help Centre, search, contextual-help, multilingual article and upgrade-safety improvements from earlier candidates. It keeps the existing `potts_member_help` folder, PHP namespace, module identity and database storage so upgrades preserve saved articles, settings, welcome history and feedback.

### Highlights

- separate visitor, member and shared guidance within one inclusive Help Centre
- audience-specific **Quick help** cards for common tasks
- ranked multi-word search across titles, summaries, categories and article content, including installations without pretty URLs
- topic browsing, article counts and an optional complete article list
- reading time, generated table of contents, print and copy-link actions
- previous, next and related-article navigation
- compact contextual help links beside supported individual pages, family pages and editing forms
- administrator-editable articles with rich-text and plain-HTML editing modes
- publication, audience, Quick help, module requirement and ordering controls
- aggregate helpfulness feedback and an **Articles to review** panel
- optional article screenshots with captions, alternative text and source attribution
- twelve bundled illustrated guides using official webtrees material or fictional records
- article-specific and official webtrees resource links
- a working contact action using the tree’s configured webtrees contact
- administrator-controlled new-member welcome emails using webtrees’ existing email configuration
- editable welcome subject and message with personalised placeholders, test sending and per-member sent history
- **Approve & send welcome** to verify and approve a new account without triggering webtrees’ built-in approval email
- **Mark as already welcomed** for members contacted outside the Help Centre
- language-specific article variants, English fallback and JSON translation-pack import/export
- automatic notice that screens may vary by theme, permissions and enabled modules
- theme-aware layouts tested for Potts Modern and designed for standard webtrees themes
- non-destructive upgrade behaviour for existing Potts Member Help installations

## Included guidance

The bundled starter guide contains 71 editable articles:

- 26 visitor articles
- 42 member articles
- 3 articles available to everyone
- 17 visitor and member topic categories

Guidance covers searching, individual pages, charts, privacy, accounts, people, relationships, facts, events, names, media, sources, research notes and responsible contribution.

## Languages and translations

The bundled starter articles are supplied in English. Version 1.0.0-rc.2 adds multilingual article architecture rather than presenting English content as translated:

- each article has a BCP 47 language code such as `en`, `de`, `fr` or `en-AU`
- language versions of the same article share a translation-group key
- the selected webtrees language is matched first, followed by its base language and then English
- a visible notice identifies English fallback content
- administrators can export and import JSON language packs
- user-interface translations can be contributed through files in `resources/lang/`

See [`TRANSLATING.md`](TRANSLATING.md). Complete community translations are not bundled yet, so the module should be described as **multilingual-ready with English starter content**, not as fully translated into every webtrees language.

## Screenshots

The bundled illustrations provide visual orientation without relying on private family data. Written instructions remain complete because the wording, position and availability of controls can vary between installations.

<table>
<tr>
<td width="50%"><img src="resources/screenshots/quick-search-guide.webp" alt="Illustrated quick-search guide using fictional family information"><br><strong>Find a person</strong></td>
<td width="50%"><img src="resources/screenshots/add-partner-guide.webp" alt="Illustrated guide showing where to add a partner"><br><strong>Add a partner</strong></td>
</tr>
<tr>
<td width="50%"><img src="resources/screenshots/media-upload-guide.webp" alt="Illustrated guide showing how to add a photograph or document"><br><strong>Add media</strong></td>
<td width="50%"><img src="resources/screenshots/source-citation-guide.webp" alt="Illustrated guide showing how to add a source citation"><br><strong>Add a citation</strong></td>
</tr>
</table>

See [`NOTICE.md`](NOTICE.md) and [`resources/screenshots/README.md`](resources/screenshots/README.md) for image sources and attribution.

## Optional Potts modules

Articles can be linked to supported optional modules and are shown only while every selected module is active:

- Potts Biography
- Potts Relationship Context
- Potts Historical Facts
- Potts Fact Ages
- Potts Modern Theme

Core webtrees articles have no module requirement.

## Visitor and member experiences

Set the menu module access level to **Visitor**. The module then determines the current audience from the selected family tree:

- signed-out users see the Visitor Help Centre
- registered tree members see the Member Help Centre
- administrators can preview either audience from the settings page

Each article can be assigned to **Visitors only**, **Registered members only** or **Everyone**.

## Quick help

The landing page displays a small set of common tasks before the topic categories. Administrators can feature any published article by selecting **Show in Quick help** in the article editor.

During the first upgraded visit, the module non-destructively marks the bundled common-task articles as featured. Administrators can then change or remove those selections.

## Contextual help

Optional contextual links can appear beside:

- individual-page tabs
- family pages
- editing forms and dialogs

The module recognises tasks such as adding a partner, child or parent, creating a person, editing a name, adding or editing an event, adding media and adding sources or citations. Guides open in a new tab by default to protect partially completed forms.

## Administration

Open **Control panel → Modules → All modules → Potts Help Centre**.

Administrators can:

- add, edit, publish, unpublish, feature, order and delete articles
- select visitor, member or shared audiences
- assign a topic category
- require optional modules
- preview visitor and member views
- filter the article list without reloading the page
- review aggregate feedback
- add missing starter articles
- refresh bundled starter content
- configure contextual help for each tree
- create language-specific article versions
- export or import JSON article language packs
- add article-specific links to official or local resources
- edit the new-member welcome email for each tree
- send or resend a welcome email to individual tree members and send a test copy to the administrator

Article bodies use webtrees’ CKEditor when it is active. A plain HTML field remains available as a fallback and saved content is sanitised by webtrees.

Each article can have one optional screenshot selected from the bundled library or supplied by a secure HTTPS address. Bundled files are preferred because an external image address contacts another server whenever the image is displayed. External screenshots are loaded with a no-referrer policy.

## LinkEnhancer compatibility

Potts Help Centre and LinkEnhancer can be used together. LinkEnhancer provides enhanced record links and context-sensitive links to external manuals, while Potts Help Centre provides locally editable visitor and member guidance, screenshots, feedback and site-specific instructions. If both modules place help links in the same area, administrators can disable Potts Help Centre contextual links while retaining the Help Centre itself.

## Installation

1. Download the named release asset, not GitHub’s automatically generated source archive.
2. Extract the release ZIP.
3. Copy the enclosed `potts_member_help` folder to `webtrees/modules_v4/`, replacing the earlier folder when upgrading.
4. Enable **Potts Help Centre** under **Control panel → Modules → All modules**.
5. Enable its menu for the required family tree under **Control panel → Modules → Menus**.
6. Set the menu access level to **Visitor**.
7. Open the module settings page.

No SQL script or manual database migration is required. See [`INSTALL.md`](INSTALL.md) for detailed upgrade notes.

## Compatibility

- webtrees 2.2.x
- designed and checked against webtrees 2.2.6
- Potts modules are optional
- Potts Modern Theme is optional
- standard webtrees themes should remain supported

## Project links

- Repository: https://github.com/PottsNet/potts-help-centre
- Issues and support: https://github.com/PottsNet/potts-help-centre/issues
- Releases: https://github.com/PottsNet/potts-help-centre/releases

The GitHub repository name is separate from the module’s internal `potts_member_help` identity.

## Release status

`1.0.0-rc.5` is a release candidate. Complete the checks in [`TESTING.md`](TESTING.md) on an upgraded site and, where practical, a clean webtrees installation before publishing 1.0.0 as a full release.

## Licence

GPL-3.0-or-later. See [`LICENSE`](LICENSE). Third-party image attribution is recorded in [`NOTICE.md`](NOTICE.md).
