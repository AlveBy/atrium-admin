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
            'summary' => 'Pierwszy ekran panelu: ostatnie zmiany, szybkość witryny i kafelki modułów.',
            'about' => 'Pulpit zbiera to, na co warto spojrzeć każdego dnia. Każdy moduł może dodać własny kafelek, a każdy kafelek prowadzi do sekcji, której dotyczy. To, co pokazuje kafelek, zależy od tego, co pozwalają Ci widzieć Twoje role.',
            'steps' => [
                'Wybierz sekcję w menu po lewej, aby zacząć pracę.',
                'Wybierz witrynę w nagłówku: listy i kafelki pokazują rekordy tej witryny.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'Witryny obsługiwane przez ten panel, każda ze swoją domeną lub folderem i własnymi językami.',
            'about' => 'Jeden panel i jedna baza danych mogą obsługiwać wiele witryn. Witrynę rozpoznaje się po domenie (shop.example.com) lub po folderze w niej (example.com/shop/). Rekordy większości modułów należą do jednej witryny; witrynę, na której pracujesz, wybierasz w nagłówku.',
            'steps' => [
                'Otwórz pierwszą witrynę i sprawdź jej adres i nazwę.',
                'Dodaj kolejną witrynę, gdy jest potrzebna, z własną domeną lub folderem.',
                'W sekcji „Administratorzy” przypisz każdemu administratorowi witryny, na których może pracować.',
            ],
            'empty' => 'Tutaj pojawiają się witryny tej instalacji. Zawsze jest co najmniej jedna.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'Języki, w których pisane są treści. Język samego panelu wybiera się w nagłówku.',
            'about' => 'Każde tłumaczone pole rekordu ma wartość w każdym z tych języków, a witryna ma wersję w każdym z nich. Jeden język jest domyślny: pole pozostawione puste w innym języku pokazuje wartość z języka domyślnego.',
            'steps' => [
                'Sprawdź język domyślny.',
                'Dodaj języki, w których czytają Twoi odwiedzający.',
                'Otwórz rekord i przełącz język nad formularzem, aby uzupełnić tłumaczenie.',
            ],
            'empty' => 'Tutaj pojawiają się języki treści. Dodaj pierwszy: witryna potrzebuje co najmniej jednego.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'Osoby, które logują się do tego panelu, z ich rolami i witrynami, które mogą otwierać.',
            'about' => 'Administrator otrzymuje uprawnienia z ról: rola określa, które sekcje widzi i co może w nich robić. Superadmin może wszystko. Każdego administratora można też ograniczyć do wybranych witryn.',
            'steps' => [
                'Najpierw utwórz role, jeśli wbudowane nie wystarczą.',
                'Dodaj administratora z adresem e-mail i rolą.',
                'Ogranicz go do wybranych witryn, jeśli nie powinien widzieć pozostałych.',
            ],
            'empty' => 'Tutaj pojawiają się administratorzy. Dodaj po jednym dla każdej osoby pracującej w panelu.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Zestawy uprawnień: które sekcje widzi rola i czy może w nich tworzyć, edytować i usuwać.',
            'about' => 'Rolę nadaje się administratorom. Dla każdej sekcji osobno otwiera przeglądanie, tworzenie, edycję i usuwanie, a także uprawnienia samej sekcji, takie jak moderowanie opinii. Administrator z kilkoma rolami ma uprawnienia wszystkich z nich.',
            'steps' => [
                'Utwórz rolę nazwaną od stanowiska, na przykład Redaktor lub Menedżer.',
                'Zaznacz sekcje, które otwiera, i co może robić w każdej z nich.',
                'Nadaj rolę administratorom w sekcji „Administratorzy”.',
            ],
            'empty' => 'Tutaj pojawiają się role. Utwórz po jednej dla każdego rodzaju pracy w panelu.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Klucze dla programów i asystentów AI, które czytają lub zmieniają treści przez API.',
            'about' => 'Token otwiera API pod adresem /api/v1 oraz adres MCP dla asystentów AI. Może czytać lub zapisywać tylko wybrane przez Ciebie sekcje i nigdy więcej niż jego właściciel. Token jest pokazywany tylko raz, przy tworzeniu.',
            'steps' => [
                'Utwórz token i wybierz sekcje, które może czytać lub zapisywać.',
                'Ustaw datę wygaśnięcia, jeśli program potrzebuje go tylko na jakiś czas.',
                'Od razu skopiuj token: nie zostanie pokazany ponownie.',
            ],
            'empty' => 'Tutaj pojawiają się Twoje tokeny API. Utwórz po jednym dla każdego programu lub asystenta.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Kto, co i kiedy zmienił, w każdej sekcji, ze starymi i nowymi wartościami.',
            'about' => 'Każde utworzenie, zmiana, usunięcie i przywrócenie jest tu zapisywane, razem z tym, kto to zrobił i skąd: z panelu, przez API, importem lub poleceniem. Każdy wpis wymienia zmienione pola, ich dawne i obecne wartości.',
            'steps' => [
                'Filtruj według modułu, administratora lub dat, aby znaleźć zmianę.',
                'Otwórz rekord z jego wpisu, aby zobaczyć, jak wygląda teraz.',
                'Przywróć usunięty rekord z „Kosza”.',
            ],
            'empty' => 'Zmiany pojawiają się tutaj, gdy tylko ktoś zapisze rekord.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'Usunięte rekordy, przechowywane tutaj, aby można je było przywrócić.',
            'about' => 'Rekord usunięty w sekcji trafia najpierw tutaj. „Przywróć” odkłada go tam, gdzie był; „Usuń na stałe” usuwa go razem z plikami i wersjami, i tego nie da się cofnąć. Witryna może sama usuwać stąd stare rekordy po kilku dniach.',
            'steps' => [
                'Znajdź rekord według jego modułu.',
                'Przywróć go albo usuń na stałe, jeśli nie jest potrzebny.',
            ],
            'empty' => 'Tutaj pojawiają się rekordy usunięte w dowolnej sekcji.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Jaką mapę pokazuje witryna (OpenStreetMap, Yandex lub Google) i jej klucze, osobno dla każdej witryny.',
            'about' => 'Pola map w formularzach, mapy na stronach rekordów i blok mapy w kreatorze witryny korzystają z wybranego tutaj dostawcy. OpenStreetMap nie wymaga klucza; Yandex Maps i Google Maps wymagają klucza Twojego konta.',
            'steps' => [
                'Wybierz witrynę w nagłówku.',
                'Wybierz dostawcę i wklej jego klucz, jeśli jest potrzebny.',
                'Zapisz i otwórz stronę z mapą, aby to sprawdzić.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'Zainstalowane moduły: wyłączaj je lub włączaj i zmieniaj ich ustawienia.',
            'about' => 'Moduł to pakiet, który dodaje sekcje do panelu i strony do witryny, na przykład Aktualności lub Opinie. Wyłączenie modułu ukrywa jego sekcje i strony, ale zachowuje jego rekordy i ustawienia. Ustawienia modułu otwiera się z jego wiersza.',
            'steps' => [
                'Otwórz ustawienia modułu z jego wiersza.',
                'Wyłącz moduł, którego witryna nie używa, aby menu było krótsze.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'Jak dobrze działa cache i ile przechowuje; wyczyść go dla jednego modułu, jednej witryny lub całości.',
            'about' => 'Witryna przechowuje gotowe kopie rekordów i list, dzięki czemu strony otwierają się szybko. Każdy zapis czyści dokładnie to, co zmienił, więc ręczne czyszczenie jest rzadko potrzebne: po wdrożeniu albo gdy strona pokazuje coś nieaktualnego.',
            'steps' => [
                'Spójrz na współczynnik trafień: im wyższy, tym szybsza witryna.',
                'Czyść jeden moduł lub jedną witrynę zamiast wszystkiego.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Wszystkie obrazy i pliki przesłane do panelu, aby je znaleźć i użyć ponownie.',
            'about' => 'Pliki przesłane w dowolnym formularzu trafiają tutaj, podzielone na kolekcje. Plik wybrany stąd trafia do pola innego rekordu bez ponownego przesyłania. Usuń plik dopiero wtedy, gdy żaden rekord go już nie używa: rekord, który go używa, straci swój obraz.',
            'steps' => [
                'Prześlij pliki albo filtruj według obrazów i dokumentów, aby znaleźć któryś z nich.',
                'Szukaj po nazwie, aby znaleźć wcześniej przesłany plik.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
