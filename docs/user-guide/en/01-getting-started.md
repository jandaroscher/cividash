# 1. Getting Started

First-time setup — read once.

## 1.1 Login and Interface

### Login

The admin panel is accessible at `/admin`. Fill in the following fields on the login page:

| Field | Description |
|-------|-------------|
| **Email address** | The email associated with the user account |
| **Password** | The corresponding password |
| **Remember me** | Checkbox — keeps the session active beyond closing the browser |

Confirm with **Sign in**.

<!-- Screenshot: Login page with email, password field and "Remember me" checkbox -->
![Login page](../assets/screenshots/en/01-login.png)

> **Note:** After five failed login attempts for an account, login to that account is locked for 15 minutes; the login page shows the waiting time. Too many failed attempts from the same IP address (the network address of your device) also lock login for a while. Operators can change the number and the duration. A new password lifts the lock for the account at once; if needed, an administrator sets one in user management (see [Chapter 6.2.1, User Management](06-settings.md)).

> **Note (single sign-on):** Single sign-on means signing in with the central account of your organization, here through Keycloak, the login service of the platform. Where it is set up, the login page shows a **Sign in with Keycloak** button; some installations offer only this button. Sign in with the Keycloak account of your organization. The CiviDash account is created at the first sign-in, and the roles come from Keycloak. This requires a verified email address in Keycloak; otherwise the sign-in fails. In that case, verify the email address in Keycloak or contact the administrator.

**Two-factor authentication:** If an authenticator app is set up for the account (see [Chapter 1.4, Edit Profile](01-getting-started.md#14-edit-profile-name-avatar-language-password)), the login page asks for a 6-digit code after the password. Enter the current code from the app. Without the app at hand, choose **Use a recovery code instead** and enter one of the saved recovery codes. Each recovery code works only once.

If a dashboard requires two-factor authentication (see [Chapter 6.1.4, Dashboard Configuration](06-settings.md)), the page **Set up two-factor authentication** appears first after signing in. The admin panel opens only after the setup. For sign-ins through Keycloak, Keycloak handles two-factor authentication, and CiviDash asks for no code.

> **Note:** If both the app and the recovery codes are lost, an admin resets two-factor authentication (see [Chapter 6.2.1, User Management](06-settings.md)).

### Interface layout

After logging in, the admin panel opens. The interface is divided into three areas:

<!-- Screenshot: Admin panel after login with labeled areas (sidebar, header, content area) -->
![Admin panel overview](../assets/screenshots/en/01-admin-overview.png)

| Area | Position | Function |
|------|----------|----------|
| **Sidebar** | Left | Navigation to all management areas, grouped by topic; at the top, the **dashboard selector** to switch the active dashboard |
| **Header** | Top | **Language switcher** (the interface is available in German and English) and **profile menu** |
| **Content area** | Center | Displays the currently selected page or resource |

The sidebar can be collapsed on desktop devices via the arrow icon at the top to provide more space for the content area.

### Navigation groups in the sidebar

Above the group list sits the **Overview** entry — the admin panel's home screen (see [Chapter 1.2, Dashboard Overview](01-getting-started.md#12-dashboard-overview-home-screen-after-login)). Below it, the sidebar is divided into groups:

| Group | Contains | Access |
|-------|----------|--------|
| **Content** | Pages, Tiles, Media Library | All |
| **Data** | Time periods | All |
| **Categories** | Category groups, Categories | All |
| **Settings** | Site Settings, Theme, Themes, Dashboard Configuration, API Keys, Data Import, Visitor Statistics | Admin only |
| **System** | User management | Admin only |

Areas that require an admin role are not visible to editor accounts (see [Chapter 7, Roles and Permissions](07-roles-and-permissions.md)).

### Switch dashboard

The active dashboard is shown at the top of the sidebar (in the example, "Demo City"). When multiple dashboards are available, clicking it opens a selection menu to switch between them; the menu also offers the **Dashboard configuration** and — for admins only — **Create new dashboard**. A new dashboard starts with an empty public start page (layout `Landingpage`) that is filled in under **Pages**. All content — pages, tiles, categories — is always displayed and edited in the context of the selected dashboard.

<!-- Screenshot: Dashboard selection menu at the top of the sidebar -->
![Switch dashboard](../assets/screenshots/en/01-switch-dashboard.png)

> **Note:** A dashboard is an independent instance with its own pages, tiles, categories, and branding. See the term in the glossary ([Chapter 8, Glossary](08-glossary.md)).

## 1.2 Dashboard Overview (Home Screen After Login)

After signing in, the **Overview** opens — the admin panel's home screen. It summarizes the state of the active dashboard and serves as the starting point for all further tasks.

<!-- Screenshot: Overview home screen with the statistics row, the documentation and server cards, and the footer line -->
![Dashboard overview](../assets/screenshots/en/01-admin-overview.png)

The overview has two rows of cards:

| Row | Card | Content |
|-----|------|---------|
| 1 | **Active tiles**, **Period data**, **Categories** | One figure each: the number of active tiles, recorded time-period entries, and categories in the current dashboard |
| 2 | **Documentation** | Links to the open-source documentation and the user guide |
| 2 | **Server** | Technical facts about the installation (environment, server and local time, version numbers) |

The line "Developed with ❤️ in Regensburg" appears below the cards.

The overview is reachable at any time via the **Overview** entry at the very top of the sidebar.

> **Note:** The numbers shown always refer to the currently selected dashboard. After switching dashboards (see [Chapter 1.1, Login and Interface](01-getting-started.md#switch-dashboard)), the values update accordingly.

## 1.3 Navigating the Admin Panel (Sidebar, Groups, Search)

Navigation runs entirely through the **sidebar** on the left. Each management area belongs to a thematic group; clicking an entry opens the corresponding area in the content area.

<!-- Screenshot: Sidebar with the navigation groups and the active "Overview" entry -->
![Navigating the admin panel](../assets/screenshots/en/01-navigation-modules.png)

- **Groups** bundle related areas (Content, Data, Categories, Settings, System — see the table in [Chapter 1.1, Login and Interface](01-getting-started.md#navigation-groups-in-the-sidebar)). Each group can be collapsed and expanded via the arrow icon.
- The **dashboard selector** at the top of the sidebar switches the active dashboard.
- The entire sidebar can be collapsed via the arrow icon in the header.

### Search

There is no cross-area global search. Instead, each overview table — such as the page or tile overview — has its own **search field** above the table, along with filters to search and narrow down that particular list (see [Chapter 2.1, Page Overview and Status](02-managing-pages.md)).

## 1.4 Edit Profile (Name, Avatar, Language, Password)

The own profile is reachable via the **profile menu** at the top right of the header (entry **Profile**). The page is divided into three sections.

<!-- Screenshot: Profile page with the "Profile information", "Change password" and "Two-factor authentication" sections -->
![Edit profile](../assets/screenshots/en/01-edit-profile.png)

**Profile information:**

| Field | Description |
|-------|-------------|
| **Avatar** | Optional image. On upload it is automatically cropped to a square (256×256 pixels), see [Chapter 5.1, Upload and Crop Images](05-images-and-files.md) |
| **First name** / **Last name** | Required fields, form the displayed name |
| **Email / Username** | Required field — also serves as the username for signing in |
| **Phone** | Optional phone number |
| **Backend language** | Interface language (German/English); determines menus, buttons, and labels of the admin panel |

Confirm with **Save profile**.

> **Note:** The **backend language** controls only the admin panel's interface. Which language version of content is currently being edited is chosen separately (see [Chapter 1.5, Switching Languages](01-getting-started.md#15-switching-languages-editing-deen-content)).

**Change password:**

| Field | Description |
|-------|-------------|
| **Current password** | The currently valid password, for confirmation |
| **New password** | At least 12, at most 64 characters |
| **Repeat new password** | Repetition for verification — must match the new password |

Confirm with **Save password**. The eye icon reveals any password field for checking.

**Two-factor authentication:**

Two-factor authentication protects the account in addition to the password. Every sign-in then needs a one-time code from an authenticator app, such as a smartphone app that creates a new 6-digit code every 30 seconds.

1. Next to **Authenticator app**, click **Set up**.
2. Scan the QR code with the authenticator app, or type the displayed code into the app.
3. Enter the 6-digit code from the app and the **Current password**, then click **Next**.
4. Save the recovery codes shown in a safe place. They are shown only once and replace the app if it is lost.
5. Confirm with **Enable authenticator app**.

<!-- Screenshot: Profile page, dialog "Set up authenticator app" with QR code and recovery codes -->
![Set up two-factor authentication](../assets/screenshots/en/01-two-factor-setup.png)

Once the app is set up, the same section offers two more actions:

| Action | Description |
|--------|-------------|
| **Regenerate recovery codes** | Creates new codes. The old codes stop working at once. |
| **Turn off** | Removes the authenticator app from the account. If a dashboard requires two-factor authentication, the admin panel asks to set it up again right away. |

> **Note (single sign-on):** For sign-ins through Keycloak, this section is not shown. Two-factor authentication is then set up in Keycloak.

## 1.5 Switching Languages (Editing DE/EN Content)

The term "language" has two distinct meanings in the admin panel. Both are set independently of each other.

### Interface language

The interface language (menus, buttons, labels) can be switched at any time via the **language switcher** at the top right of the header — clicking the translate icon opens the **German**/**English** selection.

<!-- Screenshot: Language switcher in the header with the language selection open -->
![Switch language](../assets/screenshots/en/01-switch-language.png)

The selection is also saved as the **backend language** in the profile (see [Chapter 1.4, Edit Profile](01-getting-started.md#14-edit-profile-name-avatar-language-password)) and is thus retained at the next sign-in.

### Content language

Distinct from this is the **content language**: pages, tiles, and settings can be maintained separately in German and English. Which language version is currently being edited is controlled by a **locale switcher** directly within the respective form. Titles, text, blocks, and metadata are completely separate per language.

How this content switcher works is described in detail in [Chapter 2.7, Multilingual Content](02-managing-pages.md).

> **Note:** Switching the interface language does **not** change the content. Conversely, editing a content language does **not** change the interface language.
