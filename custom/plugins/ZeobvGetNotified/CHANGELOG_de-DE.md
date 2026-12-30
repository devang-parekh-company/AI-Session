# 2.4.9

-   Behoben, dass die Flow-Builder-Aktion "Benachrichtigung senden" mit dem Fehler "Call to a member function getProductId() on null" abbrach, wenn für das Produkt kein Abonnent mehr vorhanden war, zum Beispiel wenn ein zweiter Flow für dasselbe Wieder-auf-Lager-Ereignis ausgeführt wurde.
-   Das Flow-Builder-Ereignis "Produkt wieder auf Lager" wird jetzt nur noch für Produkte ausgelöst, bei denen mindestens ein Abonnent noch auf eine Benachrichtigung wartet.

# 2.4.8

-   Behoben, dass das Benachrichtigungs-Batch-Limit bei jeder verarbeiteten 100er-Seite zurückgesetzt wurde, statt nur einmal pro Aufgabenlauf zu gelten, was bei Shops mit großem Abonnenten-Rückstand zu Speicherausschöpfung führen konnte.

# 2.4.7

-   Behoben, dass der Datenschutz-/AGB-Link im Formular "Benachrichtigen, wenn wieder verfügbar" sich nicht als Popup öffnete und stattdessen einen JS-Fehler auslöste. Der Link vermischte Bootstraps natives Modal-Attribut mit Shopwares eigener AJAX-Modal-Konvention auf demselben Element, wodurch keines von beiden funktionierte; er verwendet nun Shopwares Standard-Button-Muster für AJAX-Modale.

# 2.4.6

-   Behoben, dass der CSV-Export der Stock Subscribers bei Shops mit mehr als 500 Abonnenten stillschweigend auf 500 Zeilen abgeschnitten wurde. Shopwares Admin-API begrenzt jede Suchanfrage ohne explizites Limit auf 500 Ergebnisse; der Export ruft nun alle Seiten zu je 500 ab, bis die vollständige Abonnentenliste zusammengetragen ist, statt sich auf eine einzelne unbegrenzte Anfrage zu verlassen.

# 2.4.5

-   Ein Problem wurde behoben, bei dem die vorherige Korrektur auf Shops mit deutscher oder niederländischer Standardsprache nicht griff: der dort noch vorhandene englische Inhalt wird nun korrigiert, statt fälschlich als "bereits übersetzt" übersprungen zu werden.
-   Das gleiche Problem fehlender deutscher/niederländischer Übersetzungen wurde auch für die E-Mails "Stock Subscription Double Opt-In" und "New stock subscription" behoben - beide enthielten bereits deutsche/niederländische Inhalte, die bei der Installation nie eingefügt wurden, genau wie bei der Benachrichtigungs-E-Mail für "wieder auf Lager".
-   Der Hinweistext für "Erlaubte E-Mail-Domains" wurde klargestellt: Wird das Feld leer gelassen, werden alle E-Mail-Domains zugelassen, es erfolgt keine Einschränkung.

# 2.4.4

-   Ein Problem wurde behoben, bei dem die Benachrichtigungs-E-Mail für "wieder auf Lager" keine deutsche oder niederländische Übersetzung hatte. Die Inhalte waren bereits im Plugin enthalten, wurden bei der Installation für diese Sprachen jedoch nie eingefügt.

# 2.4.3

-   Ein Problem wurde behoben, bei dem die Captcha-Überprüfung auf der Abonnement-Route im Storefront übersprungen wurde.

# 2.4.2

-   Ein Problem in der Produktdetailansicht der Administration wurde behoben, bei dem das Sprachinfo-Banner beim Synchronisieren von Produkt-Custom-Fields durch mehrere Systemsprachen wechseln konnte.

# 2.4.1

-   Ein kleiner Fehler wurde behoben.

# 2.4.0

-   Erweiterte Vorbestellungs-/Wartelisten-Funktion mit In-App-Kauf-Unterstützung hinzugefügt.

# 2.3.33

-   Plugin-Installation unter MySQL 8.4 behoben, indem die initiale Migration der Tabelle `zeo_stock_subscriber_product` auf `product_version_id` und einen zusammengesetzten Fremdschlüssel zu `product` (`id`, `version_id`) umgestellt wurde.

# 2.3.32

-   Ein Kompatibilitätsproblem wurde behoben, bei dem die InAppPurchase-API nicht verfügbar war, was beim Zugriff auf Premium-Wartelistenfunktionen zu einem TypeError führte. Es wurde eine geeignete Fallback-Lösung hinzugefügt, um Premium-Funktionen auf älteren Shopware-Versionen nahtlos zu deaktivieren und gleichzeitig die Kernfunktionalität aufrechtzuerhalten.

# 2.3.31

-   Ein Problem wurde behoben, bei dem die Double-Opt-In-Bestätigungsmeldung auch dann angezeigt wurde, wenn die Funktion für den Verkaufskanal deaktiviert war.

# 2.3.30

-   Kompatibilitätsproblem mit MoorlCaptcha und Google reCAPTCHA v3 behoben, bei dem Formularübermittlungen zu Seitenumleitungen oder doppelten API-Aufrufen anstelle von AJAX-Übermittlungen führten.

# 2.3.29

-   Kompatibilität mit Moorl Timeout CAPTCHA hinzugefügt, sodass der "Benachrichtige mich"-Button bis zum Ablauf des konfigurierten Timeouts deaktiviert bleibt.
-   Ausgabe von Timeout-Metadaten im Captcha-Template hinzugefügt, damit das Frontend den konfigurierten Wert "Timout (seconds) until captcha gets valid" korrekt auslesen und anwenden kann.

# 2.3.28

-   CSV-Export-Funktionalität für Lagerabonnentendaten mit Kundenname, E-Mail, Produktdetails, Menge und Abonnementdatum hinzugefügt

# 2.3.27

-   Migrationsproblem behoben, bei dem das Löschen von Foreign-Key-Constraints verwaiste Indizes hinterließ, was zu "Duplicate Key"-Fehlern bei Plugin-Updates führte. Migration entfernt nun ordnungsgemäß sowohl Foreign Keys als auch deren zugehörige Indizes.

# 2.3.26

-   Fremdschlüssel-Constraint-Problem in der Tabelle `zeo_stock_subscriber_product` behoben durch Hinzufügen der fehlenden Spalte `product_version_id` und Aktualisierung des Constraints zur Referenzierung des zusammengesetzten Primärschlüssels (`product_id`, `product_version_id`) in der Produkttabelle, wodurch Datenbankimport-Fehler behoben wurden.

# 2.3.25

-   Problem mit der Double-Opt-In-Bestätigungs-URL für Shopware-Installationen in Unterverzeichnissen behoben, bei dem der Unterverzeichnispfad in der generierten URL dupliziert wurde.

# 2.3.24

-   Kompatibilität mit SHOPGUARD Captcha Plugin für Wieder-auf-Lager-Benachrichtigungen hinzugefügt.

# 2.3.23

-   TypeError behoben, wenn window.allowedEmailDomains undefiniert ist, durch Hinzufügung ordnungsgemäßer Null-Prüfungen in der E-Mail-Domain-Validierung.

# 2.3.22

-   Ein Problem mit Shopware Commercial (B2B Suite) wurde behoben – bei der Bearbeitung von Mitarbeiter-E-Mails können nun zusätzliche zulässige E-Mail-Domains angegeben werden.

# 2.3.21

-   Kompatibilitätsproblem mit dem SHOPGUARD Captcha Plugin behoben.

# 2.3.20

-   Es wurde ein Problem behoben, bei dem angemeldete Benutzer beim Versuch, nicht vorrätige Produkte zu abonnieren, auf Fehler stießen.
-   Es wurde ein Fehler behoben, der beim Abonnieren von nicht vorrätigen Produkten auf der Angebotsseite auftrat.

# 2.3.19

-   Das Plugin-Konfigurationsfeld „Zulässige E-Mail-Domains“ wurde hinzugefügt, um zusätzliche zulässige E-Mail-Domains anzugeben.

# 2.3.18

-   Es wurde ein Problem behoben, bei dem die Anmeldung für das Shopware-Konto während des Assistenten für den ersten Start aufgrund einer nicht übereinstimmenden Methodensignatur in der Steuerung fehlschlug. Die Methode stimmt jetzt korrekt mit der Kernsignatur überein und stellt das erwartete Authentifizierungsverhalten wieder her.

# 2.3.17

-   Das Problem mit reCAPTCHA und dem Fehler „Methode nicht erlaubt“ wurde behoben.

# 2.3.16

-   Funktion hinzugefügt, um Abonnenten zu entfernen, die Double Opt-in nicht bestätigt haben.

# 2.3.15

-   Die Sortierlogik für die Verarbeitung von Bestandsmeldungen wurde aktualisiert, um sicherzustellen, dass die ältesten Einträge zuerst verarbeitet werden:
	Primärsortierung nach createdAt ASC hinzugefügt.

# 2.3.14

-   Behoben: Fehler verursacht durch Zugriff auf $languageIdChain vor der Initialisierung.

# 2.3.13

-   Verbesserte Zugänglichkeit: Aria-Label für die Mengenauswahl im Formular hinzugefügt.

# 2.3.12

-   Migrations-Skript hinzugefügt, um Daten von Benachrichtigungs-App-Tabellen zu den Plugin-Tabellen zu migrieren.

# 2.3.11

-   PHP-Fehler beim Aufruf ohne eingeloggten Shop-Benutzer behoben.

# 2.3.10

-   Vererbung der Einstellungen für Inventarbenachrichtigungen in alle Sprachen.

# 2.3.9

-   Kritischer Fehler behoben, der durch den vorherigen Kompatibilitätspatch verursacht wurde, bei dem nicht berücksichtigt wurde, dass der Kunde null sein könnte.

# 2.3.8

-   Unterstützung für B2B-Mitarbeiter-E-Mail-Adressen hinzugefügt

# 2.3.7

-   Das Problem der Benachrichtigung über den Verkaufskanal wurde mithilfe des Flow Builders gelöst.
-   Das Problem, dass benutzerdefinierte Felder nicht mit der Sprache vererbt wurden, wurde behoben.

# 2.3.6

-   Produktdaten zur Double-Opt-In-E-Mail hinzugefügt.

# 2.3.5

-   Es wurde ein Problem behoben, das manchmal auftrat, wenn ein Produkt für einen bestimmten Vertriebskanal nicht mehr aktiv war.

# 2.3.4

-   Das Problem, dass die Benachrichtigung nicht funktioniert, wenn die Hauptdomäne nicht zugewiesen ist, wurde behoben.

# 2.3.3

-   Das Problem des Überschreibens von Daten in benutzerdefinierten Feldern auf Produktdetailseiten wurde behoben.

# 2.3.2

-   Das Problem, dass beim Senden der E-Mail-Zeichenfolge null angezeigt wird, wurde behoben.

# 2.3.1

-   Das Problem der mehrfach empfangenen Mails mit Bündelprodukten wurde behoben

# 2.3.0

-   Option hinzugefügt, um den Schwellenwert für den (verfügbaren) Bestand festzulegen, bevor eine E-Mail auf der Ebene der Erweiterungskonfiguration gesendet wird. Standardwert 0, dieser Wert wird als Standardwert für alle Produkte verwendet. Wenn die Konfiguration auf Produktebene einen höheren Wert enthält, wird dieser anstelle dieses Wertes verwendet.

# 2.2.0

-   Es wurde ein Problem behoben, bei dem E-Mails in der Standardsprache gesendet wurden.
-   Der Name der Produktvariantengruppe wurde in der Produktmail hinzugefügt.
-   SEO URL in der Produkt-URL hinzugefügt.
-   Es wurde eine Funktion hinzugefügt, um das Eingabefeld zu löschen, nachdem das Produkt abonniert wurde.
-   Es wurde eine Funktion hinzugefügt, um das Eingabefeld zu löschen, nachdem das Produkt abonniert wurde.
-   Das Problem mit dem Protokoll "config.lastRunTimestamp" im SWAdmin-Protokoll wurde behoben.
-   Jetzt wird das Double-Opt-In erneut ausgelöst, wenn der Kunde ein Produkt erneut abonniert, ohne das zuvor erhaltene Double-Opt-In zu bestätigen.
-   Varianten-Daten zur Mail-Vorlage "Zurück auf Lager" hinzugefügt
-   Konfigurierte Flows werden jetzt auch dann ausgelöst, wenn die Flow-Builder-Route in der Erweiterungskonfiguration deaktiviert ist.deaktiviert ist.

# 2.1.0

-   Flow-Builder-Unterstützung für die Double-Opt-In-Bestätigungsmail hinzugefügt

# 2.0.7

-   Rekursion in der Handhabung von "Zurück im Lager" bei Verwendung des Flow Builders behoben

# 2.0.6

-   Block in der E-Mail-Vorlage hinzugefügt.

# 2.0.5

-   Das Problem mit der geplanten Aufgabe wurde behoben.

# 2.0.4

-   Gelöstes Problem von getLanguageIdChain: Rückgabewert muss vom Typ Array sein.

# 2.0.3

-   Ein Problem wurde behoben, bei dem die Einstellungen für Inventarbenachrichtigungen nicht gespeichert wurden

# 2.0.2

-   Das Problem, dass die Einstellungen für Inventarbenachrichtigungen nicht angezeigt werden, wurde behoben.
-   Das Problem der Anzeige von Benachrichtigungsfeldern in digitalen Produkten wurde behoben.

# 2.0.1

-   Es wurde ein Problem behoben, bei dem die Benachrichtigung über geplante Aufgaben ständig erschien.

# 2.0.0

-   Kompatibilität mit Shopware 6.6 hinzugefügt

# 1.7.14

-   In der Mail-Vorlage wurde die Bedingung "Medienabdeckung null" hinzugefügt.

# 1.7.13

-   Unterstützung für mehrere E-Mails im Feld "E-Mail für Benachrichtigungen" hinzugefügt.

# 1.7.12

-   Modales Popup-Fenster für die Nutzungsbedingungen und die Datenschutzrichtlinie behoben

# 1.7.11

-   Kompatibel machen für Shopware 6.5.7.3

# 1.7.10

-   input-selector um das E-Mail-Eingabefeld hinzugefügt, um Styling-Probleme mit einigen Themes zu beheben

# 1.7.9

-   Versteckte Beschriftung über E-Mail-Feldern hinzugefügt, um Probleme mit der Barrierefreiheit zu vermeiden

# 1.7.8

-   Verbesserte Sortierung für die Spalte "Kunden warten" in der Übersicht der Lagernabonnenten, indem die Anzahl der Abonnenten in einem customField in der Datenbank gespeichert wird
-   Eingefügte benutzerdefinierte Felder über Migration, um Probleme mit der Typbehandlung über die API zu vermeiden

# 1.7.7

-   FroshPlatformTemplateMail-Kompatibilität hinzugefügt
-   Mehrsprachige Unterstützung für die Mailvorlagen hinzugefügt
-   Produktbild zur Mailvorlage hinzugefügt
-   Verbesserte Standard-Mail-Vorlage

# 1.7.6

-   Regel-IDs zum Kontext des Notification Task Handlers hinzugefügt

# 1.7.5

-   Die Url-Sprache in der E-Mail wurde aufgelöst.

# 1.7.4

-   Aufgelöste Mails in den jeweiligen Sprachen senden

# 1.7.3

-   Aufgelöste Snippets fehlen bei der E-Mail-Validierung.
-   Gelöste Symbolanzeige des Notified.
-   Fehlende Semikolons wurden behoben.
-   Gelöst Angemeldete Benutzer können keine Aktie abonnieren.
-   Der Patch von ${var} in Strings ist veraltet.

# 1.7.2

-   Die Benachrichtigungszeit für die Bestätigungsnachricht wurde hinzugefügt.

# 1.7.1

-   Gelöste Anzeige von Produktnamen in E-Mails.
-   Gelöst Sortierung von Lagerteilnehmern und Produkten in absteigender Reihenfolge in der Verwaltung.

# 1.7.0

-   6.5 Kompatibilitäts-Update

# 1.6.12

-   Übersetzung korrigiert
-   Die Sortierung der neuen Zeitspalten in der Übersicht der Lagernabonnenten wurde korrigiert

# 1.6.11

-   Den geplanten Aufgaben wurde eine Stapelverarbeitung hinzugefügt, um zu verhindern, dass der Arbeitsspeicher für große Abonnentenlisten knapp wird.
-   Der Tabelle mit den Abonnenteneinblicken wurden zwei zusätzliche Spalten hinzugefügt, um mehr zeitbasierte Einblicke in Ihren Abonnentenstamm zu erhalten.

# 1.6.10

-   Der Pfad wurde in eine URL geändert, um seltsame Auflösungsprobleme zu vermeiden.

# 1.6.9

-   Titel-Snippet für das Benachrichtigungsformular auf der Produkt-Detailseite hinzugefügt

# 1.6.8

-   Die Standard-E-Mail-Vorlagen wurden aktualisiert, damit sie mit Windows-Mail-Clients wie Outlook und Windows Mail besser funktionieren.

# 1.6.7

-   Produkt-SEO-Url-Unterstützung mit der Variable {{ product.url }} hinzugefügt
-   Teilweise Unterstützung für Google Recaptcha V2, V2 unsichtbare Recaptcha noch nicht unterstützt, verwenden Sie stattdessen V3.

# 1.6.6

-   Es wurde eine Plugin-Vitalitätsprüfung hinzugefügt, die den Administrator automatisch benachrichtigt, wenn etwas nicht wie geplant läuft.
-   Automatische Wiederherstellungsfunktion hinzugefügt, die den Status der geplanten Aufgabe zurücksetzt, wenn sie stecken geblieben ist.

# 1.6.5

-   Unterstützung für Paketeinheiten im Plural hinzugefügt

# 1.6.4

-   Anrede-Assoziation auf der Rückseite der Postvorlage hinzugefügt.

# 1.6.3

-   Verringerung der Auswirkungen von Flow-Builder-Hooks auf die Leistung durch Verlagerung rechenintensiver Aufgaben in die Nachrichtenwarteschlange

# 1.6.2

-   Optiply-Vorschlagsmeldung wurde angepasst, um weniger invasiv zu sein
-   Option zum Ausblenden der Optiply-Vorschlagsmeldung hinzugefügt

# 1.6.1

-   Es wurde die Option hinzugefügt, eine Benachrichtigungsglocke im Feld für nicht verfügbare Varianten anzuzeigen.

# 1.6.0

-   Es wurde die Option hinzugefügt, einen Schwellenwert für den Bestand festzulegen, bevor eine Mail versendet wird.
-   Die Verwaltungsoberfläche für die Produktdetails wurde optimiert, um mehr Optionen für die Bestandskonfiguration zu unterstützen.
-   Benachrichtigung für Produkte, die häufig vergriffen und sehr gefragt sind, wurde hinzugefügt
-   Auf der Produktdetailseite wird nun eine Warnung angezeigt, die den Ladenbesitzern einen Einblick in die aktuelle Anzahl der Abonnenten für dieses Produkt gibt

# 1.5.43

-   Unterstützung für Google Recaptcha V3 hinzugefügt

# 1.5.42

-   Tracing "." für holländische Snippet-Datei korrigiert

# 1.5.41

-   Problem mit dem aktualisierten Feedback zum Abonnement behoben

# 1.5.40

-   Feedback hinzugefügt, falls der Abonnent bereits ein Produkt abonniert hat.

# 1.5.39

-   Captcha-Unterstützung hinzugefügt

# 1.5.38

-   Problem bei der Verwendung des Minimalkaufs behoben

# 1.5.37

-   Fehler behoben, bei dem das Benachrichtigungsformular nicht angezeigt wurde, wenn der Bestand unter der Mindestabnahmemenge lag

# 1.5.36

-   Die Route der Double-Opt-In-Bestätigung wurde auf eine nicht gecachte Seite geändert, um das Caching der Flash-Nachricht zu vermeiden.

# 1.5.35

-   Fehler im Business-Ereignissammler behoben, der dazu führte, dass die Benachrichtigungsaktion unter 6.4.9.0 nicht verfügbar war

# 1.5.34

-   Es wurde ein Fehler in der FlowBuilder-Konfiguration behoben, der aufgrund eines Abwärtskompatibilitäts-Patches auftrat

# 1.5.33

-   Fehler bei der Deaktivierung des Formulars für Bestandsmeldungen auf Produktebene behoben

# 1.5.32

-   Flow Builder-Unterstützung für Benachrichtigungen über die Wiederverfügbarkeit wurde hinzugefügt. Erfordert Shopware 6.4.6.0 oder höher.

# 1.5.31

-   Neukompilierung der Verwaltungs-JS-Dateien unter v6.4.5.0 durchgeführt, um das Problem https://github.com/shopware/platform/issues/2420 zu beheben

# 1.5.30

-   Fehler behoben, bei dem Produktabonnements erst dann entfernt wurden, wenn eine Benachrichtigung für alle Produkte, die ein Kunde abonniert hatte, gesendet wurde

# 1.5.29

-   Konfigurierbare Double-Opt-In-Mechanik hinzugefügt, um den Versand von Marketing-E-Mails zu ermöglichen.

# 1.5.28

-   Added v6.4.10.0 compatibility

# 1.5.27

-   Konflikt mit Galerie-Kaufbox-Cms-Element behoben

# 1.5.26

-   NEUKONFIGURATION ERFORDERLICH. Die Konfigurationsoption "Zeigen Sie das Lagernabonnementformular für Produkte, die sich im Ausverkauf befinden, nicht an" wurde durch die Konfigurationsoption "Präsentation für Produkte mit Status Rückstand verweigert" ersetzt.
-   Verbesserte Rückmeldung der Scheduler-Statusmeldung.
-   Verbesserte Konfigurationserfahrung mit Einführung
-   Empfehlungen zur Konfigurationsseite der Erweiterung hinzugefügt.

# 1.5.25

-   Verbesserte Sortierung der Übersicht in der Verwaltung

# 1.5.24

-   Kompatibilitätsproblem mit dem MaxiaListingVariants6 Plugin behoben

# 1.5.23

-   Sortierproblem behoben

# 1.5.22

-   Konflikt mit SwagCustomizedProducts in Kombination mit SwagCmsExtensions behoben

# 1.5.21

-   Suchfunktion zur Übersicht der Produktabonnements hinzugefügt
-   Konfiguration der Stapelgröße für Benachrichtigungs-E-Mails hinzugefügt, um Probleme mit bestimmten SMTP-Servern zu vermeiden

# 1.5.20

-   Sortierfehler in der Verwaltungsübersicht behoben

# 1.5.19

-   Fallback für available_stock null Wert hinzugefügt

# 1.5.18

-   Unterstützung für Wunschlisten hinzugefügt

# 1.5.17

-   Fehler behoben, bei dem die Konfiguration der Sichtbarkeit des Formulars für die Auflistungsbenachrichtigung die Sichtbarkeit auf der Produktdetailseite mit benutzerdefiniertem Layout beeinflusste

# 1.5.16

-   Fehler in der Verwaltung bezüglich der Deaktivierung von Bestandsmeldungen für bestimmte Produkte behoben

# 1.5.15

-   Problem mit dem Zwischenspeichern von Benachrichtigungsformularen behoben
-   Etikett der Mengenoption in Snippet umgewandelt

# 1.5.14

-   Patch zur Vermeidung von Fehlern bei Migrationen für v6.4.0.0 Installationen.
-   Problem im Admin Worker in Kombination mit einer geplanten Aufgabe behoben

# 1.5.13

-   Behebung eines Problems beim Laden von Produkten auf der Registerkarte Einblicke in der Verwaltung.
-   Verbesserte UX der Verwaltungsansichten.

# 1.5.12

-   Die Darstellung der Schaltfläche "Senden" für das Szenario "Eingeloggt" wurde korrigiert.

# 1.5.11

-   Die Verwaltungsübersicht wurde verbessert, indem eine zusätzliche Ansicht hinzugefügt wurde, die die Produkte auflistet, für die man auf neue Ware wartet.
-   Hinzufügen der Spalte "Anzahl der Abonnements" zur Abonnentenübersicht.
-   Die Bezeichnungen für die Spalten "Erstellt" und "Aktualisiert" in der Abonnentenübersicht wurden geändert.
-   Option zur Anzeige der Datenschutzerklärung im Abonnementformular hinzugefügt.

# 1.5.10

-   Kompatibilität mit Product Shopping Experiences-Layouts hinzugefügt

# 1.5.9

-   Verbesserter Debug-Befehl, um Einblicke in Fehler im Bestandsmeldungsprozess zu erhalten
-   Es wurde ein Problem behoben, bei dem inaktive Produkte einen Fehler bei der Bestandsmeldung verursachten
-   Zuordnung von Produktübersetzungen zu Eigenschaften, um E-Mail-Variablen intuitiver zu machen
-   Es wurde ein Timer hinzugefügt, der die Feedback-Meldung nach der Anmeldung automatisch ausblendet

# 1.5.8

-   Aktualisierte Dokumentation
-   Verbesserte Struktur der Plugin-Konfiguration
-   Scheduler-Prüfung in der Plugin-Konfiguration hinzugefügt, damit Benutzer überprüfen können, ob der Scheduler läuft
-   Vorlagedaten für den E-Mail-Vorlagentyp hinzugefügt, um eine Vorschau der E-Mail-Vorlage zu ermöglichen
-   Die Erstellung von Vorlagen wurde in die Migrationen verschoben

# 1.5.7

-   Fehlende EntityFactory-Abhängigkeit in StockSubscriberRepository und StockSubscriberProductRepository behoben

# 1.5.6

-   Es wurden B2B-Optionen hinzugefügt, die es nur angemeldeten Kunden erlauben, das Lagerabonnementformular zu sehen.

# 1.5.5

-   Die Echo-Ausgaben im Task-Handler werden nur noch in Testumgebungen ausgegeben

# 1.5.4

-   Logger mit Catch hinzugefügt, um Abonnement-Fehler zu vermeiden, wenn ein Mail-Benachrichtigungsfehler auftritt.
-   Einige Überarbeitungen.
-   Der Standard-Betreff der "wieder auf Lager"-Benachrichtigung wurde von product.name auf product.translated.name geändert, um einen leeren Wert zu vermeiden.
-   Rechtschreibfehler in der deutschen Übersetzung behoben

# 1.5.3

-   Vererbung der Übersetzung von Mail-Vorlagen hinzugefügt
-   Ersetzen der Schaltflächen "In den Warenkorb" und "Detail" optional mit der Konfiguration 'Ersetzen Sie das Formular "In den Warenkorb" durch das Lagerabonnement-Formular.' gemacht
-   Fehler behoben, der dazu führte, dass Kopf- und Fußzeilen von Mail-Vorlagen nicht in die Mail eingefügt wurden

# 1.5.2

-   Option zum Senden von Benachrichtigungen an eine konfigurierbare E-Mail-Adresse bei Abonnements für neue Produktbestände hinzugefügt

# 1.5.1

-   Die Id von get-notified-widget-form wurde in "#productDetailPageBuyProductForm" geändert, um Inkompatibilität mit Shopware JS-Plugins zu vermeiden.
-   Einige Code-Strukturen wurden verbessert

# 1.5.0

-   Plugin kompatibel zu Shopware Version 6.4.0 gemacht

# 1.4.6

-   Problem behoben, bei dem das Benachrichtigungsformular für Produkte mit erweiterten Preisen auf der Auflistungsseite nicht angezeigt wurde

# 1.4.5

-   Option zum Deaktivieren der Mengeneingabe hinzugefügt, wenn deaktiviert, wird die Menge standardmäßig auf "1" gesetzt

# 1.4.4

-   Unterstützung für die Verwendung des Produkt-Cover-Bildes in der Mail-Vorlage hinzugefügt

# 1.4.3

-   Fallback für fehlende sw-domain-id hinzugefügt

# 1.4.2

-   Die konkrete MailService-Implementierung wurde durch MailServiceInterface ersetzt

# 1.4.1

-   Option hinzugefügt, um das Formular in Kombination mit Produkten, die im Ausverkauf sind, zu deaktivieren/aktivieren.

# 1.4.0

-   Kompatibilität mit SwagCmsExtensions hinzugefügt

# 1.3.7

-   Kompatibilität mit deaktiviertem CSRF-Schutz hinzugefügt

# 1.3.6

-   Der Code zum Beenden des Benachrichtigungsbefehls wurde aktualisiert.

# 1.3.5

-   Problem mit dem Mengenauswahlfeld behoben, wenn eine maximale Abnahme konfiguriert ist

# 1.3.4

-   Gepatchtes Problem, bei dem grundlegende Produktinformationen nicht angezeigt würden, wenn keine benutzerdefinierten Felder konfiguriert würden.

# 1.3.3

-   Try-Catch zum Notification-Handler hinzugefügt, um Dead-Lock in der Scheduler-Warteschlange zu vermeiden

# 1.3.2

-   Verbesserte Entitätsdefinition

# 1.3.1

-   Rich-Snippet-Fehler behoben

# 1.3.0

-   Option hinzugefügt, um den Lagernabonnenten auf Produktebene zu deaktivieren

# 1.2.4

-   Patch zum Anwenden der Vererbung und Übersetzung von Produktdaten auf E-Mail-Vorlagen

# 1.2.3

-   Kleiner Patch zum Mail-Service

# 1.2.2

-   Unterstützung für geerbte Produktdaten hinzugefügt

# 1.2.1

-   PHP 7.3 kompatibilitätsupdate
-   Google analytics kompatibilitätsupdate

# 1.2.0

-   Konfigurationsoption hinzugefügt, um Lagerzeichnerinformationen automatisch zu entfernen, sobald alle Benachrichtigungen gesendet wurden
-   Kontext-Aktion "Details anzeigen" hinzugefügt
-   Lagerzeichnerdetails modal hinzugefügt, um anzuzeigen, welche Produkte ein Lagerzeichner abonniert hat

# 1.1.6

-   Patch für die Ablehnung der Funktion getSearchResults.

# 1.1.5

-   v6.3.0.0 kompatibilitätsupdate

# 1.1.4

-   Kleiner Patch zur Vorlagendatei

# 1.1.3

-   Kompatibilität mit CSRF-Modus AJAX hinzugefügt

# 1.1.2

-   Debug-Abhängigkeiten wurden entfernt

# 1.1.1

-   Patch für ungültige Produktionsabhängigkeit.
-   Kleine Stilkorrektur für Benachrichtigungsschaltfläche entsprechend dem Stil der 'In den Warenkorb'-Schaltfläche.

# 1.1.0

-   Das Lagerabonnementformular wurde zu den Ergebnissen der Auflistung und Suche hinzugefügt.
-   Die Bedingung "shouldNotifySubscriber" wurde um "minimalStockThreshhold" erweitert, um nur Lagerabonnenten zu benachrichtigen, wenn der Mindestbestandsschwellenwert erreicht ist.
-   Unter dem Anmeldeformular wurde ein gewisser Spielraum für eine bessere Darstellung auf der Produktdetailseite hinzugefügt.

# 1.0.1

-   Kompatibilitätskorrekturen für Shopware 6.1.0-rc3

# 1.0.0

-   Erste Version des Zeo Get Notified für Shopware 6
