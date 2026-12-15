# 5. Images and Files

Media handling in the admin panel.

## 5.1 Media Library

The media library is the central store for a dashboard's images and files. It is in the navigation under **Content → Media Library**. Each dashboard has its own media library; files of other dashboards are not visible there.

<!-- Screenshot: Media library grid with thumbnails, search and the "Upload" button -->
![Media library grid](../assets/screenshots/en/05-media-library-grid.png)

**List View** and **Grid View** switch the layout. Both show each file's title; a file without a title shows its file name. The list view also shows the file name below the title.

The newest files come first. In both views, **Sort by** picks another column and direction; in the list view, a click on a column heading works too.

The list view shows preview, name, size and date. The column icon next to the search shows or hides file extension, dimensions, disk, folder and date. The **Folder** column gives the full folder path, such as “Reports / 2025”.

The search looks through file name, title and alt text in each language, caption and description. It ignores upper and lower case. The same applies to the search in the picker.

### Upload a File

1. Open **Content → Media Library** and open the folder the files should go into.
2. Click **Upload**.
3. Drop one or more files onto the area or pick them via **Browse**.
4. Wait until "Upload complete" appears and click **Submit**.

Drag and drop is quicker: drag files from your computer onto the media library. "Drop files here" appears over the page. On release, the files are uploaded into the open folder (at the top level of the media library, into no folder) and a message confirms the upload. If the media library rejects a file (format or size), the **Upload** window stays open with the notice.

<!-- Screenshot: Media library with the "Drop files here" notice while dragging a file -->
![Upload files by drag and drop](../assets/screenshots/en/05-media-upload.png)

Add alt text, title, copyright and other details afterwards on the **Edit Media Item** page (see below).

The file keeps its file name, in lower case and with hyphens instead of spaces and special characters. If the dashboard already has a file of that name, a number is added: `report.pdf`, then `report-1.pdf`, then `report-2.pdf`. The same applies to uploads in the picker.

**Details → Dashboard** shows which dashboard the file belongs to. The **Folder** field files it into a folder (see [Folders](#folders)); when uploading, the chosen folder applies to all files.

Alt text, title, copyright, caption and description exist per language. The **Locale** switcher at the top right picks the language the form shows, as for pages and tiles. In the picker it sits above the fields. If a language stays empty, the German text applies there, and the field shows a hint. Content images use these details wherever the companion fields in the block stay empty (see [5.3](#53-alt-text-and-accessibility)).

The media library takes images, Lottie animations, PDF, Word, Excel and ZIP files up to 25 MB. The field that later uses the file can have a smaller limit (see [5.2](#52-supported-formats-and-sizes)).

<!-- Screenshot: Media library, "Edit Media Item" page with preview, details, meta fields and "Used in" -->
!["Edit Media Item" page with "Used in"](../assets/screenshots/en/05-edit-media.png)

**Copy URL** under **File URL** copies the file's full address to the clipboard, with the domain the admin area is open on.

### Folders

Folders keep many files manageable. They are created and opened directly in the media library. Each dashboard has its own folders.

The media library first shows the top-level folders and the files in no folder. Clicking a folder opens it: the list then shows its subfolders and its files. The path bar at the top (**Media library › Folder › Subfolder**) leads back. Search finds files in all folders.

1. In the media library, open the folder the new folder belongs in, or stay at the top level.
2. Click **New folder**.
3. Enter a **Title** and confirm.

In an open folder, the **Folder** menu holds **Edit folder** and **Delete folder**. **Edit folder** renames it or moves it under **Parent folder**. Folders only organize files in the admin area: a file's storage location and address (URL) don't change, so images and links in use keep working.

A file is in at most one folder. **Upload** and drag and drop put new files into the open folder; the **Folder** field picks another one. On the **Edit Media Item** page, the **Folder** field changes the folder; for several files at once, select them in the media library and choose **Move to folder**.

**Delete folder** removes the open folder. Its files and subfolders move to the parent folder; no file is deleted. The parent folder then opens.

Uploading whole folders from your computer is not supported.

### Use a File in a Field

Image and file fields in pages, tiles, theme and footer show the button **Choose from media library**.

1. Click **Choose from media library**. A picker with the files of the media library opens.
2. Find the file via search and click it.
3. Click **Insert**.

<!-- Screenshot: Media library picker opened from a Text & Image block, one file selected -->
![Media library picker](../assets/screenshots/en/05-media-picker.png)

The picker first shows the files in no folder and the folders. Clicking a folder opens it; the path bar at the top leads back. Search finds files in all folders.

A new file can also be uploaded directly in the picker under **Add Files**. It is stored in the folder that is open and is then available to other fields too.

The same file can be used in any number of fields. A file cannot be swapped: for a new version, upload the new file and pick it in the fields.

### Check Usage and Delete Files

The **Edit Media Item** page lists under **Used in** all pages, tiles and settings that use the file, each with a link.

A file that is still in use cannot be deleted. The admin area then reports that the file is still in use. First remove or replace the file in every listed place, then delete it.

<!-- Screenshot: Notice "This file is still in use …" after a delete attempt -->
![Deleting a file in use is refused](../assets/screenshots/en/05-delete-refused.png)

### Existing Files

Files uploaded before the media library existed are copied into the media library of their dashboard during the update. The original file stays in place and content does not change. A field whose file no longer exists keeps showing the stored path and keeps it when saved.

> **Note:** A cropping tool exists only for the avatar (see [Chapter 1.4, Edit Profile](01-getting-started.md)). It is cropped to a square and resized to 256×256 pixels automatically. Files in the media library are stored at their original size; for large images the frontend loads a smaller version automatically.

> **Note:** Font files, theme import, data import and avatar keep their own upload field and do not appear in the media library. The same applies to the image blocks under "Manage Content".

## 5.2 Supported Formats and Sizes

Which file formats and size limits apply depends on the specific field. For fields with **Choose from media library**, the limit applies when uploading in the picker:

| Area | Allowed formats | Size limit |
|------|------------------|------------|
| Avatar | Image formats | 2 MB |
| Category icon | PNG, JPEG, GIF, WebP, SVG | 1 MB |
| Tile icon | Image formats, JSON (Lottie), .lottie (dotLottie) | 2 MB |
| Metric icon | Image formats | 2 MB |
| Content images in page/tile blocks (Intro Text, Text & Image, Slider) | Image formats | 5 MB |
| Image blocks in "Manage Content" | Image formats | 5 MB |
| SEO image (pages and tiles) | Image formats | 5 MB |
| Downloads (Download block) | PDF, Word, Excel, ZIP | 25 MB |
| Logo | Image formats | 2 MB |
| Favicon | ICO, PNG, SVG | 512 KB |
| Social media icon (footer) | Image formats | 1 MB |
| Sponsor logo (footer) | Image formats | 5 MB |
| Custom font file | WOFF2, WOFF, TTF, OTF | 5 MB |
| Data import file | JSON, Text | 20 MB |

<!-- Screenshot: File upload in the Download block -->
![File upload in the Download block](../assets/screenshots/en/05-download-file-type.png)

> **Note:** Compress large image files before uploading, to keep frontend load times low.

## 5.3 Alt Text and Accessibility

Every content image in the **Intro Text** (main and second image), **Text & Image** and **Slider** blocks has three companion fields. They sit in their own frame together with the image field.

An empty companion field takes the value from the media library (the file's **Alt Text**, **Title** and **Copyright**) in the page's language, otherwise the German one. A field filled in the block takes precedence. This applies to each block and each language separately.

Alt text and title can be maintained per language in the media library; they then apply wherever the file is used. The companion field in the block is for cases where one use of an image needs a different description. For the copyright, the German entry in the media library usually suffices; it also applies wherever no translation exists.

<!-- Screenshot: Text & Image block with an uploaded image and filled image title, alt text and copyright fields -->
![Image with image title, alt text and copyright](../assets/screenshots/en/05-block-image-alt-text.png)

| Field | Purpose | Effect in the frontend |
|-------|---------|------------------------|
| **Image title** | Short title of the image | Shown as a tooltip on mouse hover |
| **Alt text** | Description of the image content for screen readers and search engines | Not visible, read out by screen readers |
| **Copyright** | Author or rights holder, e.g. “Jane Doe / Sample City” | Shown as a small notice in the bottom right corner of the image, prefixed with “©” |

- Keep alt text short and describe what the image shows, not “image of …”.
- Leave alt text empty if the image is purely decorative, both in the block and in the media library. Screen readers then skip it.
- There is no need to type “©”, it is added automatically.
- The three companion fields in the block are separate per language, like the rest of the block content. An empty field shows the media library value in the same language, otherwise the German one.

**Effect on the frontend:** The copyright notice sits as a small overlay with a dark, semi-transparent background in the bottom right corner of the image. If the field is empty, no overlay is shown.

<!-- Screenshot: Frontend, Text & Image block on a tile background page with the copyright notice in the bottom right corner of the image -->
![Copyright notice in the frontend](../assets/screenshots/en/05-frontend-copyright.png)

> **Note:** Logos, favicon, tile and category icons and social media icons are design elements and have no image metadata of their own.

## 5.4 Special Formats: Lottie Animations, SVG Icons

The icon field of a tile (see [Chapter 3.2, Create a New Tile](03-managing-tiles.md)) accepts Lottie animations in addition to image formats: `.json` files in Bodymovin/Lottie format, and `.lottie` files (dotLottie container). After saving a tile with such a file, the form shows a **Lottie preview** with the animation playing:

<!-- Screenshot: tile icon field with an uploaded Lottie file and the Lottie preview -->
![Lottie preview in the icon field](../assets/screenshots/en/05-icon-lottie-upload.png)

> **Note:** The Lottie preview does not update live during upload — it only appears after saving the tile and reloading the page. If no Lottie file is detected (file extension is neither `.json` nor `.lottie`), the form shows "No Lottie animation" instead.

SVG icons can also be uploaded for categories (see [Chapter 4.2, Create and Edit Categories](04-categories.md)) — there, SVG is one of several allowed formats for the category icon, alongside PNG, JPEG, GIF, and WebP.
