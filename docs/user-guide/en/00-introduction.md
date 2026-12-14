# User Guide

**Last updated:** 2026-12-14

---

## What Is CiviDash?

CiviDash is an open-source dashboard for municipalities that presents local key figures and topics — such as sustainability and urban development — clearly on the web. It is modeled on Regensburg's "Zukunftsbarometer" (zukunft.regensburg.de).

Content is organized as **tiles** with key figures alongside supplementary information pages, and is displayed automatically in the frontend. You maintain everything conveniently in the admin panel — no programming knowledge required.

At a glance:

- **Built for municipalities:** brings the Zukunftsbarometer concept to any city or organization.
- **Tiles with key figures:** indicators are visualized clearly, and visitors can filter by topic.
- **Bilingual (DE/EN):** both the interface and content can be maintained in German and English.
- **Custom look and feel:** logo, colors, and typography are configurable (white-label).
- **Responsive:** works on desktop, tablet, and smartphone.

CiviDash is open source and can be self-hosted by municipalities.

**Sign-in and security:** The admin panel is protected by a password, optionally also by two-factor sign-in or sign-in through Keycloak. After five failed password logins, an account is locked for 15 minutes by default; this stops attempts to guess passwords. Sign-in through Keycloak follows Keycloak's own rules (see [section 1.1](01-getting-started.md#11-login-and-interface)).

**Privacy:** CiviDash does no tracking out of the box. There is no web analytics, no third-party embeds and no cookie banner. Visitor statistics with Matomo can be switched on per dashboard, without cookies (see [section 6.1.8](06-settings.md#618-visitor-statistics)). The public site sets only two technically necessary cookies.

## About This Guide

This guide is intended for everyone working with the content management system — especially editorial staff and administrators. It covers everyday tasks in the admin panel: managing pages, maintaining tiles, structuring categories, and configuring system-wide settings.

No technical background is required. The guide assumes access to the admin panel and basic experience with web browsers.

## Audiences

| Role | Typical Tasks | Relevant Chapters |
|------|---------------|-------------------|
| **Editor** | Create and edit pages and tiles, manage content and images | Ch. 1–5 |
| **Admin** | Additionally: branding, navigation, footer, API keys, users | Ch. 1–7 |

## Contents

1. [Getting Started](01-getting-started.md) — Login, interface, navigation
2. [Managing Pages](02-managing-pages.md) — Create and edit public web pages
3. [Managing Tiles](03-managing-tiles.md) — Dashboard content with key figures
4. [Categories and Filter Structure](04-categories.md) — Taxonomies for navigation and filters
5. [Images and Files](05-images-and-files.md) — Upload and manage media
6. [Settings](06-settings.md) — System-wide configuration *(admin only)*
7. [Roles and Permissions](07-roles-and-permissions.md) — Access rights overview
8. [Glossary](08-glossary.md) — Terms and abbreviations

## Conventions

- **Bold terms** refer to buttons or menu items in the admin panel.
- `Monospace` marks technical values (slugs, keys, file formats).
- Sections marked *(admin only)* require the admin role.
