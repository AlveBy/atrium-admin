<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

// Machine-translated from English; needs review by a native speaker.

/*
 * The built-in help of the panel's own pages (see docs/module-help.md).
 */
return [
    'guide' => 'https://atrium.alve-soft.com/docs',

    'pages' => [
        'dashboard' => [
            'summary' => 'Der erste Bildschirm des Admin-Bereichs: letzte Änderungen, Geschwindigkeit der Website und die Kacheln der Module.',
            'about' => 'Das Dashboard bündelt, was einen täglichen Blick wert ist. Jedes Modul kann eine eigene Kachel hinzufügen, und jede Kachel führt zu ihrem Bereich. Was eine Kachel zeigt, hängt davon ab, was Ihre Rollen Sie sehen lassen.',
            'steps' => [
                'Wählen Sie links im Menü einen Bereich, um mit der Arbeit zu beginnen.',
                'Wählen Sie die Website in der Kopfzeile: Listen und Kacheln zeigen dann die Einträge dieser Website.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'Die Websites, die dieser Admin-Bereich verwaltet, jede mit ihrer Domain oder ihrem Ordner und eigenen Sprachen.',
            'about' => 'Ein Admin-Bereich und eine Datenbank können viele Websites bedienen. Eine Website wird über ihre Domain (shop.example.com) oder einen Ordner darauf (example.com/shop/) erkannt. Die Einträge der meisten Module gehören zu einer Website; die Website, an der Sie arbeiten, wählen Sie in der Kopfzeile.',
            'steps' => [
                'Öffnen Sie die erste Website und prüfen Sie Adresse und Namen.',
                'Fügen Sie bei Bedarf eine weitere Website mit eigener Domain oder eigenem Ordner hinzu.',
                'Weisen Sie jedem Administrator unter „Administratoren“ die Websites zu, an denen er arbeiten darf.',
            ],
            'empty' => 'Hier erscheinen die Websites dieser Installation. Mindestens eine gibt es immer.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'Die Sprachen, in denen die Inhalte geschrieben werden. Die Sprache des Admin-Bereichs selbst wählen Sie in der Kopfzeile.',
            'about' => 'Jedes übersetzbare Feld eines Eintrags hat in jeder dieser Sprachen einen Wert, und die Website hat in jeder eine Version. Eine Sprache ist die Standardsprache: Ein Feld, das in einer anderen Sprache leer bleibt, zeigt den Wert aus der Standardsprache.',
            'steps' => [
                'Prüfen Sie die Standardsprache.',
                'Fügen Sie die Sprachen hinzu, die Ihre Besucher lesen.',
                'Öffnen Sie einen Eintrag und wechseln Sie die Sprache über dem Formular, um seine Übersetzung auszufüllen.',
            ],
            'empty' => 'Hier erscheinen die Inhaltssprachen. Fügen Sie die erste hinzu: Die Website braucht mindestens eine.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'Die Personen, die sich in diesem Admin-Bereich anmelden, mit ihren Rollen und den Websites, die sie öffnen dürfen.',
            'about' => 'Ein Administrator erhält seine Rechte über Rollen: Eine Rolle legt fest, welche Bereiche er sieht und was er dort tun darf. Ein Superadmin darf alles. Jeder Administrator kann außerdem auf einige der Websites beschränkt werden.',
            'steps' => [
                'Legen Sie zuerst die Rollen an, falls die mitgelieferten nicht reichen.',
                'Fügen Sie einen Administrator mit E-Mail-Adresse und Rolle hinzu.',
                'Beschränken Sie ihn auf einige Websites, wenn er die anderen nicht sehen soll.',
            ],
            'empty' => 'Hier erscheinen die Administratoren. Legen Sie für jede Person, die im Admin-Bereich arbeitet, einen an.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Rechtesätze: welche Bereiche eine Rolle sieht und ob sie dort anlegen, bearbeiten und löschen darf.',
            'about' => 'Eine Rolle wird Administratoren zugewiesen. Für jeden Bereich gibt sie Ansehen, Anlegen, Bearbeiten und Löschen einzeln frei, dazu die eigenen Rechte des Bereichs, etwa das Moderieren von Bewertungen. Ein Administrator mit mehreren Rollen hat die Rechte aller dieser Rollen.',
            'steps' => [
                'Legen Sie eine Rolle an, benannt nach einer Aufgabe, etwa „Redakteur“ oder „Manager“.',
                'Haken Sie die Bereiche an, die sie freigibt, und was sie in jedem tun darf.',
                'Weisen Sie die Rolle unter „Administratoren“ den Administratoren zu.',
            ],
            'empty' => 'Hier erscheinen die Rollen. Legen Sie für jede Art von Tätigkeit im Admin-Bereich eine an.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Schlüssel für Programme und KI-Assistenten, die Inhalte über die API lesen oder ändern.',
            'about' => 'Ein Token öffnet die API unter /api/v1 und die MCP-Adresse für KI-Assistenten. Er darf nur die Bereiche lesen oder schreiben, die Sie auswählen, und nie mehr als sein Besitzer. Der Token wird nur einmal angezeigt, beim Erstellen.',
            'steps' => [
                'Erstellen Sie einen Token und wählen Sie die Bereiche, die er lesen oder schreiben darf.',
                'Legen Sie ein Ablaufdatum fest, wenn das Programm ihn nur eine Zeit lang braucht.',
                'Kopieren Sie den Token sofort: Er wird nicht noch einmal angezeigt.',
            ],
            'empty' => 'Hier erscheinen Ihre API-Tokens. Erstellen Sie für jedes Programm oder jeden Assistenten einen eigenen.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Wer was wann geändert hat, in jedem Bereich, mit den alten und den neuen Werten.',
            'about' => 'Jedes Anlegen, Ändern, Löschen und Wiederherstellen wird hier festgehalten, mit der Person und der Quelle: Admin-Bereich, API, Import oder Befehl. Jeder Eintrag listet die geänderten Felder auf, was sie waren und was sie jetzt sind.',
            'steps' => [
                'Filtern Sie nach Modul, Administrator oder Zeitraum, um eine Änderung zu finden.',
                'Öffnen Sie den Datensatz aus seinem Eintrag, um ihn im aktuellen Zustand zu sehen.',
                'Holen Sie einen gelöschten Datensatz aus dem „Papierkorb“ zurück.',
            ],
            'empty' => 'Änderungen erscheinen hier, sobald jemand einen Eintrag speichert.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Gelöschte Einträge, hier aufbewahrt, damit sie zurückgeholt werden können.',
            'about' => 'Ein in einem Bereich gelöschter Eintrag landet zuerst hier. „Wiederherstellen“ bringt ihn an seinen Platz zurück; „Endgültig löschen“ entfernt ihn samt Dateien und Versionen, und das lässt sich nicht rückgängig machen. Die Website kann alte Einträge hier nach einigen Tagen von selbst löschen.',
            'steps' => [
                'Suchen Sie den Eintrag über sein Modul.',
                'Stellen Sie ihn wieder her oder löschen Sie ihn endgültig, wenn er nicht mehr gebraucht wird.',
            ],
            'empty' => 'Hier erscheinen Einträge, die in einem beliebigen Bereich gelöscht wurden.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Welche Karte die Website zeigt (OpenStreetMap, Yandex oder Google) und die Schlüssel dafür, je Website.',
            'about' => 'Kartenfelder in Formularen, die Karten auf Eintragsseiten und der Kartenblock des Seitenbaukastens nutzen alle den hier gewählten Anbieter. OpenStreetMap braucht keinen Schlüssel; Yandex Maps und Google Maps brauchen den Schlüssel Ihres Kontos.',
            'steps' => [
                'Wählen Sie die Website in der Kopfzeile.',
                'Wählen Sie den Anbieter und fügen Sie seinen Schlüssel ein, falls er einen braucht.',
                'Speichern Sie und öffnen Sie zur Kontrolle eine Seite mit einer Karte.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'Die installierten Module: ein- oder ausschalten und ihre Einstellungen ändern.',
            'about' => 'Ein Modul ist ein Paket, das dem Admin-Bereich Bereiche und der Website Seiten hinzufügt, etwa „Neuigkeiten“ oder „Bewertungen“. Ein ausgeschaltetes Modul blendet seine Bereiche und Seiten aus, behält aber seine Einträge und Einstellungen. Die Einstellungen eines Moduls öffnen Sie aus seiner Zeile.',
            'steps' => [
                'Öffnen Sie die Einstellungen eines Moduls aus seiner Zeile.',
                'Schalten Sie Module aus, die die Website nicht nutzt, damit das Menü kurz bleibt.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'Wie gut der Cache arbeitet und wie viel er enthält; leeren Sie ihn für ein Modul, eine Website oder alles.',
            'about' => 'Die Website hält fertige Kopien von Einträgen und Listen bereit, damit Seiten schnell öffnen. Beim Speichern wird genau das geleert, was sich geändert hat, daher ist manuelles Leeren selten nötig: nach einem Deployment oder wenn eine Seite etwas Veraltetes zeigt.',
            'steps' => [
                'Sehen Sie sich die Trefferquote an: Je höher, desto schneller die Website.',
                'Leeren Sie lieber ein Modul oder eine Website als alles.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Alle Bilder und Dateien, die in den Admin-Bereich hochgeladen wurden, um sie zu finden und wiederzuverwenden.',
            'about' => 'In beliebigen Formularen hochgeladene Dateien landen hier, nach Sammlungen sortiert. Eine hier gewählte Datei kommt in ein Feld eines anderen Eintrags, ohne zweimal hochgeladen zu werden. Entfernen Sie eine Datei erst, wenn kein Eintrag sie mehr nutzt: Ein Eintrag, der sie nutzt, verliert sein Bild.',
            'steps' => [
                'Laden Sie Dateien hoch oder filtern Sie nach Bildern und Dokumenten, um eine zu finden.',
                'Suchen Sie nach dem Namen, um eine früher hochgeladene Datei zu finden.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
