# Anwenderhandbuch

**Stand:** 2026-12-14

---

## Was ist CiviDash?

CiviDash ist ein Open-Source-Dashboard für Kommunen, mit dem sich kommunale Kennzahlen und Themen — etwa zu Nachhaltigkeit und Stadtentwicklung — anschaulich im Web darstellen lassen. Vorbild ist das Regensburger „Zukunftsbarometer" (zukunft.regensburg.de).

Inhalte werden als **Kacheln** mit Kennzahlen sowie als ergänzende Informationsseiten aufbereitet und im Frontend automatisch angezeigt. Die Pflege erfolgt bequem im Adminbereich — ganz ohne Programmierkenntnisse.

Auf einen Blick:

- **Für Kommunen gemacht:** überträgt das Zukunftsbarometer-Prinzip auf beliebige Städte und Organisationen.
- **Kacheln mit Kennzahlen:** Indikatoren werden verständlich visualisiert, Besucher:innen können nach Themen filtern.
- **Zweisprachig (DE/EN):** Oberfläche und Inhalte lassen sich in Deutsch und Englisch pflegen.
- **Eigenes Erscheinungsbild:** Logo, Farben und Schrift sind konfigurierbar (White-Label).
- **Responsiv:** funktioniert auf Desktop, Tablet und Smartphone.

CiviDash ist quelloffen und kann von Kommunen selbst betrieben werden.

**Anmeldung und Sicherheit:** Der Adminbereich ist durch Passwort geschützt, auf Wunsch zusätzlich durch eine Zwei-Faktor-Anmeldung oder die Anmeldung über Keycloak. Nach fünf fehlgeschlagenen Anmeldeversuchen mit Passwort ist ein Konto in der Standardeinstellung 15 Minuten gesperrt; das bremst das Erraten von Passwörtern aus. Für die Anmeldung über Keycloak gelten dessen eigene Regeln (siehe [Kapitel 1.1](01-erste-schritte.md#11-anmeldung-und-oberfläche)).

**Datenschutz:** CiviDash betreibt von Haus aus kein Tracking. Es gibt keine Web-Analyse, keine Drittanbieter-Einbindungen und keinen Cookie-Banner. Eine Besucherstatistik mit Matomo lässt sich je Dashboard einschalten, ohne Cookies (siehe [Kapitel 6.1.8](06-einstellungen.md#618-besucherstatistik)). Die öffentliche Seite setzt nur zwei technisch notwendige Cookies.

## Über dieses Handbuch

Dieses Handbuch richtet sich an alle, die mit dem Content-Management-System arbeiten — insbesondere an Redaktionsmitglieder und Administratoren. Es beschreibt die täglichen Aufgaben im Adminbereich: Seiten pflegen, Kacheln verwalten, Kategorien strukturieren und systemweite Einstellungen anpassen.

Technisches Vorwissen ist nicht erforderlich. Das Handbuch setzt lediglich einen Zugang zum Adminbereich sowie grundlegende Erfahrung mit Webbrowsern voraus.

## Zielgruppen

| Rolle | Typische Aufgaben | Relevante Kapitel |
|-------|-------------------|-------------------|
| **Redaktion** | Seiten und Kacheln anlegen, Inhalte pflegen, Bilder verwalten | Kap. 1–5 |
| **Admin** | Zusätzlich: Branding, Navigation, Footer, API-Schlüssel, Benutzer | Kap. 1–7 |

## Inhalt

1. [Erste Schritte](01-erste-schritte.md) — Anmeldung, Oberfläche, Navigation
2. [Seiten verwalten](02-seiten-verwalten.md) — Öffentliche Webseiten anlegen und bearbeiten
3. [Kacheln verwalten](03-kacheln-verwalten.md) — Dashboard-Inhalte mit Kennzahlen
4. [Kategorien und Filterstruktur](04-kategorien.md) — Taxonomien für Navigation und Filter
5. [Bilder und Dateien](05-bilder-und-dateien.md) — Medien hochladen und verwalten
6. [Einstellungen](06-einstellungen.md) — Systemweite Konfiguration *(nur Admin)*
7. [Rollen und Berechtigungen](07-rollen-und-berechtigungen.md) — Zugriffsrechte im Überblick
8. [Glossar](08-glossar.md) — Begriffe und Abkürzungen

## Konventionen

- **Fett gedruckte Begriffe** bezeichnen Schaltflächen oder Menüpunkte im Adminbereich.
- `Monospace` kennzeichnet technische Werte (Slugs, Schlüssel, Dateiformate).
- Abschnitte mit *(nur Admin)* erfordern die Admin-Rolle.
