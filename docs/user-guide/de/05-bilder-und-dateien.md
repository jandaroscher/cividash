# 5. Bilder und Dateien

Medienhandling im Adminbereich.

## 5.1 Mediathek

Die Mediathek ist die zentrale Ablage für Bilder und Dateien eines Dashboards. Sie liegt in der Navigation unter **Inhalte → Mediathek**. Jedes Dashboard hat eine eigene Mediathek; Dateien anderer Dashboards sind dort nicht sichtbar.

<!-- Screenshot: Mediathek, Rasteransicht mit Vorschaubildern, Suche und der Schaltfläche „Hochladen“ -->
![Rasteransicht der Mediathek](../assets/screenshots/de/05-mediathek-raster.png)

**Listenansicht** und **Rasteransicht** schalten die Darstellung um. Beide zeigen je Datei den Titel; ohne Titel steht dort der Dateiname. Die Listenansicht nennt unter dem Titel zusätzlich den Dateinamen.

Die neuesten Dateien stehen zuerst. In beiden Ansichten lässt sich unter **Sortieren nach** eine andere Spalte und Richtung wählen, in der Listenansicht auch per Klick auf eine Spaltenüberschrift.

Die Listenansicht zeigt Vorschau, Name, Größe und Datum. Über das Spaltensymbol neben der Suche lassen sich Dateiendung, Abmessungen, Speicher, Ordner und Datum ein- und ausblenden. Die Spalte **Ordner** nennt den vollen Ordnerpfad, etwa „Berichte / 2025“.

Die Suche durchsucht Dateiname, Titel und Alternativen Text in jeder Sprache sowie Unterschrift und Beschreibung. Groß- und Kleinschreibung spielt dabei keine Rolle. Das gilt auch für die Suche im Auswahlfenster.

### Datei hochladen

1. **Inhalte → Mediathek** öffnen und den Ordner öffnen, in den die Dateien sollen.
2. Auf **Hochladen** klicken.
3. Eine oder mehrere Dateien in die Fläche ziehen oder über **auswählen** wählen.
4. Warten, bis „Upload abgeschlossen“ erscheint, und auf **Absenden** klicken.

Schneller geht es per Drag & Drop: Dateien vom eigenen Rechner auf die Mediathek ziehen. Über der Seite erscheint „Dateien hier ablegen“. Nach dem Loslassen werden die Dateien in den geöffneten Ordner hochgeladen (oben in der Mediathek in keinen Ordner), eine Meldung bestätigt den Upload. Lehnt die Mediathek eine Datei ab (Format oder Größe), bleibt das Fenster **Hochladen** mit dem Hinweis offen.

<!-- Screenshot: Mediathek mit dem Hinweis „Dateien hier ablegen“ beim Ziehen einer Datei -->
![Dateien per Drag & Drop hochladen](../assets/screenshots/de/05-mediathek-hochladen.png)

Alternativer Text, Titel, Copyright und weitere Angaben werden danach auf der Seite **Medium bearbeiten** ergänzt (siehe unten).

Die Datei behält ihren Dateinamen, in Kleinbuchstaben und mit Bindestrichen statt Leer- und Sonderzeichen. Gibt es den Namen im Dashboard schon, wird hochgezählt: `bericht.pdf`, dann `bericht-1.pdf`, dann `bericht-2.pdf`. Das gilt auch für das Hochladen im Auswahlfenster.

Unter **Details → Dashboard** steht, zu welchem Dashboard die Datei gehört. Im Feld **Ordner** lässt sich die Datei einem Ordner zuordnen (siehe [Ordner](#ordner)); beim Hochladen gilt der gewählte Ordner für alle Dateien.

Alternativer Text, Titel, Copyright, Unterschrift und Beschreibung gibt es je Sprache. Der **Sprache**-Umschalter oben rechts wählt, welche Sprache das Formular zeigt, wie bei Seiten und Kacheln. Im Auswahlfenster steht er über den Feldern. Bleibt eine Sprache leer, gilt dort der deutsche Text; das Feld zeigt dann einen Hinweis. Inhaltsbilder übernehmen diese Angaben überall dort, wo die Begleitfelder im Block leer bleiben (siehe [5.3](#53-alt-texte-und-barrierefreiheit)).

Die Mediathek nimmt Bilder, Lottie-Animationen, PDF-, Word-, Excel- und ZIP-Dateien bis 25 MB an. Das Feld, in dem die Datei später verwendet wird, kann ein kleineres Limit haben (siehe [5.2](#52-unterstützte-formate-und-größen)).

<!-- Screenshot: Mediathek, Seite „Medium bearbeiten“ mit Vorschau, Details, Meta-Feldern und „Verwendet in“ -->
![Seite „Medium bearbeiten“ mit „Verwendet in“](../assets/screenshots/de/05-medium-bearbeiten.png)

**URL kopieren** unter **Datei URL** legt die vollständige Adresse der Datei in die Zwischenablage, mit der Domain, über die der Adminbereich geöffnet ist.

### Ordner

Ordner helfen, bei vielen Dateien den Überblick zu behalten. Sie werden direkt in der Mediathek angelegt und geöffnet. Jedes Dashboard hat eigene Ordner.

Die Mediathek zeigt zuerst die Ordner der obersten Ebene und die Dateien ohne Ordner. Ein Klick auf einen Ordner öffnet ihn: Die Liste zeigt dann seine Unterordner und seine Dateien. Über die Pfadleiste oben (**Mediathek › Ordner › Unterordner**) geht es zurück. Die Suche findet Dateien in allen Ordnern.

1. In der Mediathek den Ordner öffnen, in dem der neue Ordner liegen soll, oder auf der obersten Ebene bleiben.
2. Auf **Neuer Ordner** klicken.
3. **Titel** eingeben und bestätigen.

In einem geöffneten Ordner enthält das Menü **Ordner** die Punkte **Ordner bearbeiten** und **Ordner löschen**. Über **Ordner bearbeiten** lässt er sich umbenennen oder unter **Übergeordneter Ordner** verschieben. Ordner sind nur eine Ablage im Adminbereich: Speicherort und Adresse (URL) einer Datei ändern sich dabei nicht, verwendete Bilder und Links bleiben gültig.

Eine Datei liegt in höchstens einem Ordner. **Hochladen** und Drag & Drop legen neue Dateien in den geöffneten Ordner; im Feld **Ordner** lässt sich ein anderer wählen. Auf der Seite **Medium bearbeiten** lässt sich der Ordner im Feld **Ordner** ändern, für mehrere Dateien auf einmal: in der Mediathek die Dateien markieren und **In Ordner verschieben** wählen.

**Ordner löschen** entfernt den geöffneten Ordner. Seine Dateien und Unterordner wandern in den übergeordneten Ordner, es wird keine Datei gelöscht. Danach ist der übergeordnete Ordner geöffnet.

Ganze Ordner vom eigenen Rechner lassen sich nicht hochladen.

### Datei in einem Feld verwenden

Bild- und Dateifelder in Seiten, Kacheln, Theme und Footer zeigen die Schaltfläche **Aus Mediathek wählen**.

1. Auf **Aus Mediathek wählen** klicken. Ein Auswahlfenster mit den Dateien der Mediathek öffnet sich.
2. Datei über die Suche finden und anklicken.
3. Auf **Einfügen** klicken.

<!-- Screenshot: Auswahlfenster der Mediathek aus einem Text-&-Bild-Block, eine Datei ausgewählt -->
![Auswahlfenster der Mediathek](../assets/screenshots/de/05-mediathek-auswahl.png)

Das Auswahlfenster zeigt zuerst die Dateien ohne Ordner und die Ordner. Ein Klick auf einen Ordner öffnet ihn; über die Pfadleiste oben geht es zurück. Die Suche findet Dateien in allen Ordnern.

Eine neue Datei lässt sich auch direkt im Auswahlfenster unter **Dateien hinzufügen** hochladen. Sie landet dabei in dem Ordner, der gerade geöffnet ist, und steht danach auch anderen Feldern zur Verfügung.

Dieselbe Datei kann in beliebig vielen Feldern verwendet werden. Eine Datei lässt sich nicht austauschen: Für eine neue Fassung die neue Datei hochladen und in den Feldern auswählen.

### Verwendung prüfen und Dateien löschen

Die Seite **Medium bearbeiten** listet unter **Verwendet in** alle Seiten, Kacheln und Einstellungen, die die Datei nutzen, jeweils mit Link.

Eine Datei, die noch verwendet wird, lässt sich nicht löschen. Der Adminbereich meldet dann, dass die Datei noch verwendet wird. Zuerst die Datei an allen aufgeführten Stellen entfernen oder ersetzen, danach löschen.

<!-- Screenshot: Hinweis „Die Datei wird noch verwendet …“ nach dem Löschversuch -->
![Löschen einer verwendeten Datei wird verweigert](../assets/screenshots/de/05-loeschen-verweigert.png)

### Bestehende Dateien

Dateien, die vor Einführung der Mediathek hochgeladen wurden, übernimmt CiviDash bei der Aktualisierung als Kopie in die Mediathek des jeweiligen Dashboards. Die ursprüngliche Datei bleibt erhalten, die Inhalte ändern sich nicht. Ein Feld, dessen Datei nicht mehr vorhanden ist, zeigt weiterhin den gespeicherten Pfad und behält ihn beim Speichern.

> **Hinweis:** Ein Zuschneide-Werkzeug gibt es nur für das Profilbild (siehe [Kapitel 1.4, Profil bearbeiten](01-erste-schritte.md)). Es wird automatisch quadratisch auf 256×256 Pixel zugeschnitten. Dateien der Mediathek bleiben in Originalgröße gespeichert; das Frontend lädt bei großen Bildern automatisch eine verkleinerte Fassung.

> **Hinweis:** Schriftart-Dateien, Theme-Import, Datenimport und Profilbild nutzen weiterhin ein eigenes Upload-Feld und erscheinen nicht in der Mediathek. Das gilt auch für die Bild-Blöcke unter „Inhalte verwalten“.

## 5.2 Unterstützte Formate und Größen

Welche Dateiformate und Größenbeschränkungen gelten, hängt vom jeweiligen Feld ab. Für Felder mit **Aus Mediathek wählen** gilt das Limit beim Hochladen im Auswahlfenster:

| Bereich | Erlaubte Formate | Größenlimit |
|---------|-------------------|-------------|
| Profilbild (Avatar) | Bildformate | 2 MB |
| Kategorie-Icon | PNG, JPEG, GIF, WebP, SVG | 1 MB |
| Kachel-Icon | Bildformate, JSON (Lottie), .lottie (dotLottie) | 2 MB |
| Kennzahl-Icon | Bildformate | 2 MB |
| Inhaltsbilder in Seiten-/Kachel-Blöcken (Intro-Text, Text & Bild, Slider) | Bildformate | 5 MB |
| Bild-Blöcke in „Inhalte verwalten" | Bildformate | 5 MB |
| SEO-Bild (Seiten und Kacheln) | Bildformate | 5 MB |
| Downloads (Download-Block) | PDF, Word, Excel, ZIP | 25 MB |
| Logo | Bildformate | 2 MB |
| Favicon | ICO, PNG, SVG | 512 KB |
| Social-Media-Icon (Footer) | Bildformate | 1 MB |
| Sponsoren-Logo (Footer) | Bildformate | 5 MB |
| Eigene Schriftart-Datei | WOFF2, WOFF, TTF, OTF | 5 MB |
| Datenimport-Datei | JSON, Text | 20 MB |

<!-- Screenshot: Datei-Upload im Download-Block -->
![Datei-Upload im Download-Block](../assets/screenshots/de/05-download-dateityp.png)

> **Hinweis:** Große Bilddateien vor dem Hochladen sinnvoll komprimieren, um Ladezeiten im Frontend gering zu halten.

## 5.3 Alt-Texte und Barrierefreiheit

Jedes Inhaltsbild in den Blöcken **Intro-Text** (Haupt- und zweites Bild), **Text & Bild** und **Slider** hat drei Begleitfelder. Sie stehen zusammen mit dem Bildfeld in einem eigenen Rahmen.

Ein leeres Begleitfeld übernimmt den Wert aus der Mediathek (**Alternativer Text**, **Titel**, **Copyright** der Datei) in der Sprache der Seite, ersatzweise den deutschen. Ein im Block ausgefülltes Feld hat Vorrang. Das gilt für jeden Block und jede Sprache einzeln.

Alt-Text und Titel lassen sich in der Mediathek je Sprache pflegen, dann gelten sie für jede Verwendung der Datei. Das Begleitfeld im Block ist für Fälle gedacht, in denen ein Bild an einer Stelle anders beschrieben werden soll. Für das Copyright genügt meist der deutsche Eintrag in der Mediathek; er gilt auch dort, wo keine Übersetzung hinterlegt ist.

<!-- Screenshot: Text-&-Bild-Block mit hochgeladenem Bild und ausgefüllten Feldern Bildtitel, Alt-Text und Copyright -->
![Bild mit Bildtitel, Alt-Text und Copyright](../assets/screenshots/de/05-block-bild-alt-text.png)

| Feld | Zweck | Wirkung im Frontend |
|------|-------|---------------------|
| **Bildtitel** | Kurzer Titel des Bildes | Erscheint als Tooltip beim Überfahren mit der Maus |
| **Alt-Text** | Beschreibung des Bildinhalts für Screenreader und Suchmaschinen | Nicht sichtbar, wird von Screenreadern vorgelesen |
| **Copyright** | Urheber oder Rechteinhaber, z. B. „Max Muster / Musterstadt“ | Erscheint als kleiner Hinweis unten rechts auf dem Bild, mit vorangestelltem „©“ |

- Alt-Text knapp halten und beschreiben, was auf dem Bild zu sehen ist, nicht „Bild von …“.
- Alt-Text leer lassen, wenn das Bild rein dekorativ ist, im Block und in der Mediathek. Screenreader überspringen es dann.
- Das Zeichen „©“ muss nicht eingegeben werden, es wird automatisch ergänzt.
- Die drei Begleitfelder im Block sind pro Sprache getrennt, wie die übrigen Blockinhalte. Ein leeres Feld zeigt den Wert aus der Mediathek in derselben Sprache, ersatzweise den deutschen.

**Wirkung im Frontend:** Der Copyright-Hinweis liegt als kleine Einblendung mit dunklem, halbtransparentem Hintergrund unten rechts auf dem Bild. Ist das Feld leer, erscheint keine Einblendung.

<!-- Screenshot: Frontend, Text-&-Bild-Block auf der Hintergrundseite einer Kachel mit Copyright-Hinweis unten rechts auf dem Bild -->
![Copyright-Hinweis im Frontend](../assets/screenshots/de/05-frontend-copyright.png)

> **Hinweis:** Logos, Favicon, Kachel- und Kategorie-Icons sowie Social-Media-Icons sind Gestaltungselemente und haben keine eigenen Bild-Metadaten.

## 5.4 Sonderformate: Lottie-Animationen, SVG-Icons

Das Icon-Feld einer Kachel (siehe [Kapitel 3.2, Neue Kachel anlegen](03-kacheln-verwalten.md)) akzeptiert neben Bildformaten auch Lottie-Animationen: `.json`-Dateien im Bodymovin/Lottie-Format sowie `.lottie`-Dateien (dotLottie-Container). Nach dem Speichern einer Kachel mit einer solchen Datei zeigt das Formular eine **Lottie-Vorschau** mit abspielender Animation:

<!-- Screenshot: Icon-Feld einer Kachel mit einer Lottie-Datei aus der Mediathek und Lottie-Vorschau -->
![Lottie-Vorschau im Icon-Feld](../assets/screenshots/de/05-icon-lottie-upload.png)

> **Hinweis:** Die Lottie-Vorschau aktualisiert sich nicht live während des Hochladens — sie erscheint erst nach dem Speichern der Kachel und einem erneuten Laden der Seite. Wird keine Lottie-Datei erkannt (Dateiendung weder `.json` noch `.lottie`), zeigt das Formular stattdessen den Hinweis „Keine Lottie-Animation".

SVG-Icons lassen sich zusätzlich bei Kategorien hochladen (siehe [Kapitel 4.2, Kategorien anlegen und bearbeiten](04-kategorien.md)) — dort ist SVG neben PNG, JPEG, GIF und WebP eines von mehreren erlaubten Formaten für das Kategorie-Icon.
