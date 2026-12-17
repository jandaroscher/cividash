# 6. Settings (Admin Only)

System-wide configuration — requires the admin role. Editors without the admin role do not see the **Settings** menu entry in the sidebar (see [Chapter 7, Roles and Permissions](07-roles-and-permissions.md)).

The admin area groups configuration into two sidebar groups: everything under **Settings** ([Section 6.1](#61-settings)) is **dashboard-related**, everything under **System** ([Section 6.2](#62-system)) is an **installation-wide** setting.

> **Note:** The term "language" appears twice in the backend with different meanings. The **backend language** in the profile (see [Chapter 1.4, Edit Profile](01-getting-started.md)) sets the interface language of the admin area itself (menus, buttons, labels). The **locale switcher** at the top of the Site Settings page (see [Chapter 1.5, Switching Languages](01-getting-started.md)) instead selects which content language (German/English) the fields being edited apply to — the same pattern used for page and tile content.

## 6.1 Settings

The **Settings** group bundles the dashboard-related configuration pages: **Site Settings**, **Theme**, **Themes / Templates**, **Dashboard Configuration**, **API Keys**, **Data Import**, **Transfer Dashboard**, and **Visitor Statistics**.

### 6.1.1 Site Settings

The **Site Settings** page bundles the installation basics as well as the header and footer navigation.

#### 6.1.1.1 Name and Multilingualism

The **Basic Information** section contains the installation-wide, language-independent basics:

| Field | Description |
|------|-------------|
| **Site name** | Name of the entire installation. Appears in the browser tab title and in system emails, among other places. Shared across all dashboards (tenants). |
| **Site active** | Toggle, on by default. When disabled, all public pages and embedded tiles of this dashboard only show the logo, the site name and the note “The page is currently not available.” in German and English. Preview images of shared tiles are not served either. The admin panel and the data API stay available. |
| **English Translation** | Toggle. When disabled, the language switcher is hidden in the frontend and English routes redirect to German. |
| **Allow search engines** | Toggle, off by default. While it is off, this dashboard's `robots.txt` blocks every page and each public page carries `noindex`. When enabled, search engines and AI search services may crawl the public pages and tiles; the admin panel stays blocked. It can take days to weeks until pages show up in search results. On test instances the server configuration locks the toggle; it is greyed out then. If the dashboard has a domain of its own, other addresses that reach it stay blocked. |

<!-- Screenshot: Site settings: name and multilingual content -->
![Site settings: name and multilingual content](../assets/screenshots/en/06-general-settings.png)

> **Note:** Despite the field name, the favicon is **not** managed on this page — it lives on the **Theme** page, in the Logo area (see [Section 6.1.2, Theme / Branding](#612-theme--branding)). This split differs from the original structure proposal but matches the current state of the live application.

#### 6.1.1.2 Header

The header menu is managed on the **Site Settings** page, in the **Header → Navigation Items** section. Each navigation item has:

| Field | Description |
|------|-------------|
| **Type** | **Page** (links to a public page, see [Chapter 2, Managing Pages](02-managing-pages.md)) or **External Link** (free-form URL). |
| **Page** | Only for type "Page": choice from all public pages. Label and URL are taken automatically from the selected page. |
| **Label** / **URL** | Only for type "External Link": freely editable link text and target URL. |
| **Submenu Items** | Each item can have one level of sub-items added (same schema: type, page, or label/URL). |
| **Active** | Toggle to temporarily hide an item without deleting it. |

Items can be reordered via the drag handle (**Move**); the order in the form matches the order in the frontend header.

<!-- Screenshot: Site Settings — Header section with one navigation item of type Page -->
![Navigation: header navigation item](../assets/screenshots/en/06-navigation.png)

**Effect in the frontend:** Navigation items appear in this order in the main header of the public dashboard; submenu items appear as a dropdown below their parent item.

#### 6.1.1.3 Footer

Also on the **Site Settings** page, in the **Footer** section, organized into three sub-areas:

**Footer navigation** — Same field schema as the header (type "Page"/"External Link", see [Section 6.1.1.2, Header](#6112-header)), but without a submenu level. Additionally:

| Field | Description |
|------|-------------|
| **Column count** | 1 to 5 columns for arranging the footer navigation items in the frontend. |

<!-- Screenshot: Site Settings — Footer section with footer navigation item, column count, social media and sponsors area -->
![Footer: navigation, social media, and sponsors](../assets/screenshots/en/06-footer.png)

**Social Media Links**

| Field | Description |
|------|-------------|
| **Show Social Media Links** | Toggle that shows or hides the entire social media area in the frontend footer. |
| **Icon** | Image from the media library for the platform icon. |
| **Profile URL** | Target link for the icon. |
| **Tooltip text** | Optional text shown when hovering over the icon. |

A new dashboard starts without social media links and with the toggle off. After adding links, switch on **Show Social Media Links** so they appear in the footer.

**Sponsors** — List for sponsor logos, to which any number of entries can be added: **sponsor image** (from the media library, required), **sponsor URL** (optional), and **sponsor name** (optional, serves as an alt-text substitute in the list).

> **Note:** A copyright text field exists in the data model but does not appear in the current form UI — the copyright text cannot currently be edited through this form. This differs from the structure proposal ("Footer (Links, Social Media, **Copyright**, Layout)").

**Effect in the frontend:** Footer navigation, social media icons, and sponsor logos appear in the public dashboard's footer, arranged in the selected column count.

### 6.1.2 Theme / Branding

The **Theme** page is organized into four tabs: **Logo**, **Colors**, **Typography**, and **Configuration**.

#### 6.1.2.1 Logo

| Field | Description |
|------|-------------|
| **Logo** | Image from the media library, appears in the frontend header. |
| **Favicon** | Image from the media library. Recommended: ICO, PNG, or SVG, max 512 KB (see also the format overview in [Chapter 5.2, Supported Formats and Sizes](05-images-and-files.md)). |

<!-- Screenshot: Theme — Logo tab with logo and favicon upload fields -->
![Theme: Logo](../assets/screenshots/en/06-theme-logo.png)

#### 6.1.2.2 Colors

The **Colors** tab organizes the color palette into five groups:

| Group | Fields |
|--------|--------|
| **Colors** | Primary color*, secondary color*, accent color (falls back to primary color if empty) |
| **Background colors** | Main, card, hero block, overlay, header, and footer background color |
| **Text colors** | Primary, secondary, and inverse text color, link color, link hover color |
| **Navigation colors** | Navigation text color, inactive navigation text color (language switcher), navigation hover & active color |
| **Border/shadow colors** and **slider colors** | Border color, divider color, shadow color; slider rail, handle, and handle border (each required) |

Fields marked `*` are required; all other color fields are optional and fall back to a sensible default.

<!-- Screenshot: Theme — Colors tab with color picker fields -->
![Theme: Colors](../assets/screenshots/en/06-theme-colors.png)

**Effect in the frontend:** All color values flow directly into the public dashboard's CSS variables and take effect immediately after saving — on backgrounds, text, links, navigation, and the time-period slider in the frontend.

#### 6.1.2.3 Font / Typography

The **Typography** tab controls type settings:

| Field | Description |
|------|-------------|
| **Font family** | Choice of predefined web fonts (including Open Sans, Roboto, Inter, Lato, Montserrat, Poppins, Source Sans Pro). Hidden once a custom font file is uploaded. |
| **Font weights** | List to select the loaded font weights (100–900). Also hidden when a custom font file is uploaded. |
| **Custom font file** | Optional upload (WOFF2, WOFF, TTF, OTF, max 5 MB, see [Chapter 5.2, Supported Formats and Sizes](05-images-and-files.md)). Replaces the predefined font family choice. |
| **Custom font name** | Required once a custom font file has been uploaded. |
| **Font sizes** | Free-text fields (CSS values like `1rem`) for base, small, and large text, plus headings h1–h6. |

<!-- Screenshot: Theme — Typography tab with font family and font sizes -->
![Theme: Typography](../assets/screenshots/en/06-theme-typography.png)

> **Note:** Font family/font weights on one hand and a custom font file on the other are mutually exclusive — once a custom file is uploaded, the predefined fields disappear from the form.

> **Note (privacy):** The predefined font families (Open Sans, Roboto, Inter) are served by the dashboard itself. No fonts are loaded from Google Fonts or any other third party.

#### 6.1.2.4 Configuration (Tiles)

The fourth tab, **Configuration**, is not part of the original structure proposal but exists as part of the Theme page in the live application:

| Field | Description |
|------|-------------|
| **Color source for tiles** | Category group (see [Chapter 4.1, Category Groups](04-categories.md#41-category-groups-structural-level)) whose category colors are used to visually tint tiles. |
| **Category group for background page** | Category group whose icons are shown on the tile background page (detail overlay). |

<!-- Screenshot: Theme — Configuration tab with tile color source and category group for background page -->
![Theme: Configuration](../assets/screenshots/en/06-theme-configuration.png)

### 6.1.3 Themes / Templates

A **theme** is a reusable bundle of branding and settings values that several dashboards can share: a theme is maintained once and then assigned to any number of dashboards — a change to the theme immediately affects all dashboards it is assigned to. The **Themes** page is visible to admins only and applies installation-wide, not per dashboard.

Distinction from [Section 6.1.2, Theme / Branding](#612-theme--branding): that page edits the branding values of **a single** dashboard directly. The **Themes** page, by contrast, manages reusable **bundles** of those same values that can be shared across multiple dashboards.

> **Note:** A theme is not assigned on the Themes page itself, but per dashboard in **Dashboard Configuration** (see [Section 6.1.4.3, Theme](#6143-theme)).

#### 6.1.3.1 Overview

The overview lists all existing themes in a table:

| Column | Description |
|------|-------------|
| **Name** | Display name of the theme. |
| **Slug** | Unique technical identifier (see [Section 6.1.3.2, Create and Edit a Theme](#6132-create-and-edit-a-theme)). |
| **Used by** | Badge showing the number of dashboards that use this theme. Green as soon as at least one dashboard uses the theme, grey otherwise. |

The header actions **Create** and **Import theme** add a new theme (see [Section 6.1.3.2, Create and Edit a Theme](#6132-create-and-edit-a-theme) and [Section 6.1.3.3, Import a Theme from a Bundle](#6133-import-a-theme-from-a-bundle)).

<!-- Screenshot: Themes — table overview with name, slug, and used-by badge -->
![Themes: overview](../assets/screenshots/en/06-themes-overview.png)

#### 6.1.3.2 Create and Edit a Theme

**Create**, or a click on an existing theme, opens the theme form:

| Field | Description |
|------|-------------|
| **Name** | Display name of the theme. |
| **Slug** | Auto-generated from the name, but editable and must be unique. |
| **Settings** | JSON object holding the theme's values. Allowed are the known settings groups `general`, `content`, `dashboard`, `branding`, and `integration`; unknown groups are rejected. The value is validated against valid JSON and the known groups. |

Example **Settings** JSON:

```json
{
  "branding": {
    "primary_color": "#0d47a1"
  }
}
```

> **Note:** The **Settings** JSON is the power-user path. The more convenient path is importing a ready-made bundle (see [Section 6.1.3.3, Import a Theme from a Bundle](#6133-import-a-theme-from-a-bundle)).

<!-- Screenshot: Themes — create/edit form with name, slug, and settings JSON -->
![Create and edit a theme](../assets/screenshots/en/06-theme-create.png)

#### 6.1.3.3 Import a Theme from a Bundle

The header action **Import theme** uploads a theme from a ZIP bundle. The ZIP contains:

- a **`theme.json`** file with name, slug, and settings,
- optionally an **`assets/`** folder with media files.

Allowed asset formats: PNG, SVG, JPG, JPEG, WEBP, WOFF2, WOFF, and ICO. The total bundle size is limited to **25 MB**.

The import works **by slug**: if a theme with the same slug already exists, its name, settings, and assets are overwritten; otherwise a new theme is created. Asset values are rewritten to public URLs.

> **Note:** The bundle is checked on import (zip-slip protection, format whitelist, 25 MB limit, sanitising of SVG files). A bundle that violates these rules is rejected cleanly.

<!-- Screenshot: Themes — dialog to import a theme bundle (ZIP) -->
![Import a theme](../assets/screenshots/en/06-theme-import.png)

#### 6.1.3.4 Assign a Theme to a Dashboard

A theme is not assigned on the Themes page, but per dashboard in **Dashboard Configuration**, in the **Theme** section (see [Section 6.1.4.3, Theme](#6143-theme)). Clear the field there to remove the assignment.

> **Note:** An assigned theme provides the base values; individual values can still be overridden on the dashboard via the regular Theme/Branding page (see [Section 6.1.2, Theme / Branding](#612-theme--branding)).

#### 6.1.3.5 Delete a Theme

A theme can only be deleted while **no** dashboard uses it. If at least one dashboard uses the theme, the delete button is disabled (with a tooltip), and the server additionally blocks the deletion. The **Used by** badge in the overview (see [Section 6.1.3.1, Overview](#6131-overview)) serves as an early warning: as long as it is green, the theme cannot be deleted.

### 6.1.4 Dashboard Configuration

In addition to the installation-wide Site Settings page, **every** dashboard (tenant) has its own **Dashboard Configuration** page with dashboard-specific basics.

<!-- Screenshot: Dashboard Configuration with name, additional info, slug, domain, frontend base URL -->
![Dashboard Configuration](../assets/screenshots/en/06-dashboard-configuration.png)

> **Note:** This page is not a separate point in the original structure proposal, but exists as its own settings page in the live application. It is added here because it belongs content-wise with the dashboard basics.

#### 6.1.4.1 Name

| Field | Description |
|------|-------------|
| **Dashboard name** | Name of this individual dashboard (e.g. "Demo City"). Appears in the dashboard selection menu (see [Chapter 1.1, Login and Interface](01-getting-started.md)). |
| **Additional info** | Optional extra information (e.g. client, company), also shown in the dashboard selection menu. |
| **Slug** | Read-only. Uniquely identifies the dashboard, e.g. for domain mapping. The default dashboard uses the slug `default`. |

#### 6.1.4.2 Domain

| Field | Description |
|------|-------------|
| **Domain** | Host/domain used to resolve this dashboard. Normalized (lowercased, `www.` prefix removed). Resolution priority: token, then domain, then default dashboard. |
| **Frontend Base URL** | Full URL of the frontend application. Used for CORS and API responses. |

#### 6.1.4.3 Theme

| Field | Description |
|------|-------------|
| **Theme** | Select field. Assigns a theme with predefined branding values to this dashboard. Clear the field to remove the assignment. |

The field's helper text reads: "Assigns a theme with predefined branding values to this dashboard."

The themes themselves are managed on the **Themes** page (see [Section 6.1.3, Themes / Templates](#613-themes--templates)).

<!-- Screenshot: Dashboard Configuration — Theme section with theme select field -->
![Dashboard Configuration: Theme](../assets/screenshots/en/06-dashboard-config-theme.png)

#### 6.1.4.4 Security

| Field | Description |
|------|-------------|
| **Require two-factor authentication** | Toggle. When on, all users of this dashboard and all admins must enter a one-time code from an authenticator app when signing in (see [Chapter 1.4, Edit Profile](01-getting-started.md#14-edit-profile-name-avatar-language-password)). |

Users who have not set up two-factor authentication yet are asked to do so the next time they open the admin and reach the admin panel only afterwards. Admins are affected as soon as a single dashboard requires two-factor authentication, because they access all dashboards. Sign-ins through Keycloak are exempt; Keycloak handles two-factor authentication there.

<!-- Screenshot: Dashboard Configuration — Security section with toggle "Require two-factor authentication" -->
![Dashboard Configuration: Security](../assets/screenshots/en/06-dashboard-config-security.png)

### 6.1.5 Manage API Keys

The **API Keys** page manages access tokens for this tenant's dashboard API.

#### 6.1.5.1 API Keys Overview

The table shows, per token: name, owner, abilities (badge), active status, created date, expiry date (expired ones in red), last-used date, and (hideable) the last updated date. Filterable by ability and active status, searchable via the search field.

<!-- Screenshot: API Keys — table overview with one example token -->
![API Keys: overview](../assets/screenshots/en/06-api-keys-overview.png)

#### 6.1.5.2 Create a New Key

**Create Token** opens a dialog with three fields:

| Field | Description |
|------|-------------|
| **Token name** | Descriptive name for later identification (e.g. "Production API"). |
| **Abilities** | **Read Only** (read-only access to public API endpoints) or **Read and Write** (full CRUD access to admin endpoints). |
| **Expiry date** | The key stops working after this date. Pre-filled with the default lifetime (365 days, configurable via `API_TOKEN_LIFETIME_DAYS`). |

<!-- Screenshot: API Keys — "Create API Token" dialog with token name and abilities -->
![API Keys: create token](../assets/screenshots/en/06-api-key-create.png)

> **Note:** The generated token value is shown in plain text **only once**, immediately after creation. There is no way to view it again later — if lost, a new token must be created and the old one deleted. Keep the token value secure and out of screenshots or tickets.

#### 6.1.5.3 Edit a Key

**Edit** lets you change the name, abilities, expiry date (empty = never expires), and active status of an existing token (the token value itself is unchanged and is not shown again).

<!-- Screenshot: Edit an API key -->
![Edit an API key](../assets/screenshots/en/06-api-key-edit.png)

#### 6.1.5.4 Delete a Key

**Delete** (with a confirmation prompt) permanently revokes a token — applications using it immediately lose access.

<!-- Screenshot: Delete an API key -->
![Delete an API key](../assets/screenshots/en/06-api-key-delete.png)

### 6.1.6 Data Import

For bulk import of tiles, categories, category groups, and metrics via JSON bundle, there is a dedicated **Data Import** page, described in detail in [Data Import](../datenimport.en.md).

<!-- Screenshot: Data import -->
![Data import](../assets/screenshots/en/06-data-import.png)

### 6.1.7 Transfer Dashboard

The **Transfer Dashboard** page moves the complete content of a dashboard into another dashboard, also on another CiviDash installation. Typical case: a dashboard is built on a test instance and then taken over into production.

The package (ZIP file) contains tiles with background blocks, category groups and categories, metrics and values, pages, header and footer navigation, the media library with all files, and the site settings, branding and dashboard configuration. It leaves out the integration credentials, visitor statistics, users, API keys and the **Site active** and **Search engine indexing** switches. The target dashboard keeps these. Settings arrive with the value the source dashboard shows, also where it comes from the global defaults or the theme. The copy looks the same even if the target has other defaults.

**Export:**

1. In the source dashboard, in the **Settings** group, click **Transfer Dashboard**.
2. In the top right, click **Download package**.

**Import:**

1. In the target dashboard, open **Transfer Dashboard** and upload the package.
2. Click **Start dry run**. The table shows per table how many entries would be removed and created. Errors and warnings appear above it.
3. Without errors, click **Confirm import**.

The import replaces the complete content of the target dashboard. It runs in one transaction: if it stops, the old content stays unchanged. A package can be loaded several times, for example to take over a newer state before go-live. The theme is assigned by its short name if it exists on the target installation.

Packages over 25 MB cannot be uploaded in the browser. Operations loads these on the server:

```bash
php artisan dashboard:export <dashboard> --output=/tmp/package.zip
php artisan dashboard:import <dashboard> /tmp/package.zip --dry-run
php artisan dashboard:import <dashboard> /tmp/package.zip
```

### 6.1.8 Visitor Statistics

Optionally, the visitors of a dashboard can be measured with Matomo, a web analytics tool that runs on its own server. The operator usually provides the Matomo server. Visitor statistics are off by default.

1. In the **Settings** group, click **Visitor Statistics**.
2. Under **Matomo URL**, enter the address of the Matomo instance with `https://`.
3. Under **Site ID**, enter the ID of the website in Matomo (in Matomo under Administration > Websites).
4. **Save**.

<!-- Screenshot: Visitor statistics -->
![Visitor statistics](../assets/screenshots/en/06-visitor-statistics.png)

Both fields apply only to the currently selected dashboard. If both are empty, the dashboard loads no tracking script.

The dashboard counts page views without cookies, sends no query parameters and respects the browser's "Do Not Track" setting. Embedded tiles on third-party websites are not counted. IP anonymisation is a setting of the Matomo instance and must be switched on there. The dashboard's privacy policy must mention the visitor statistics.

## 6.2 System

The **System** group bundles the installation-wide settings that apply regardless of the currently selected dashboard.

<!-- Screenshot: admin sidebar with the System group -->
![Sidebar with the System group](../assets/screenshots/en/07-sidebar-admin.png)

### 6.2.1 User Management

Only admin accounts see the **User Management** menu entry (in the "System" group). All user accounts are created and managed there, independent of the currently selected dashboard.

#### 6.2.1.1 Users Overview

The overview shows each account with email address, name, assigned dashboards, and active status.

Use the filter icon to narrow the list by role, dashboard access, active status and **Two-factor authentication set up**. With the last filter set to “No”, the list shows every account that has not set up two-factor authentication yet.

<!-- Screenshot: User Management — table overview with admin and editor accounts -->
![User Management: overview](../assets/screenshots/en/07-user-management.png)

#### 6.2.1.2 Create a New User

When creating an account, the **Role** field determines whether it is an **Administrator** or an **Editor**. For role **Editor**, the required **Dashboard Assignments** field is additionally shown — a multi-select of the dashboards this account gets access to.

<!-- Screenshot: "Create User" form — Role & Dashboard Access section with role Editor -->
![User form: role and dashboard assignments](../assets/screenshots/en/07-user-role-form.png)

#### 6.2.1.3 Edit a User

Clicking an account opens the same form as when creating it. There, the role, dashboard assignments, and the Active toggle can be changed.

> **Note:** An account cannot deactivate itself — the corresponding toggle is disabled on its own record.

> **Note (single sign-on):** For accounts that sign in with Keycloak, the admin status and the role in the default dashboard come from Keycloak. Changes made here are overwritten at the next Keycloak sign-in; change these roles in Keycloak instead. A password sign-in does not update them, so a role removed in Keycloak stays in effect until the next Keycloak sign-in.

<!-- Screenshot: Edit a user -->
![Edit a user](../assets/screenshots/en/07-user-edit.png)

#### 6.2.1.4 Delete a User

The row action **Delete** (with a confirmation prompt) permanently removes a user account.

<!-- Screenshot: Delete a user -->
![Delete a user](../assets/screenshots/en/07-user-delete.png)

#### 6.2.1.5 Reset Two-Factor Authentication

If a user has lost both the authenticator app and the recovery codes, choose the row action **Reset two-factor authentication** in the overview, or open the user and choose **Reset two-factor authentication** at the top right. Then confirm. The action appears only for accounts with two-factor authentication set up. The user then signs in with the password only and sets up two-factor authentication again in the profile. If one of their dashboards requires it, the admin panel asks for the setup right after sign-in.
