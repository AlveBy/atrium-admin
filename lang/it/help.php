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
            'summary' => 'La prima schermata del pannello: modifiche recenti, velocità del sito e i riquadri dei moduli.',
            'about' => 'La dashboard raccoglie ciò che vale la pena guardare ogni giorno. Ogni modulo può aggiungere un proprio riquadro, e ogni riquadro porta alla sezione di cui parla. Ciò che un riquadro mostra dipende da quello che i tuoi ruoli ti permettono di vedere.',
            'steps' => [
                'Scegli una sezione nel menu a sinistra per iniziare a lavorare.',
                'Scegli il sito nell’intestazione: elenchi e riquadri mostrano i record di quel sito.',
            ],
            'related' => ['activity', 'modules'],
        ],
        'sites' => [
            'summary' => 'I siti gestiti da questo pannello, ognuno con il suo dominio o la sua cartella e le sue lingue.',
            'about' => 'Un solo pannello e un solo database possono servire molti siti. Un sito si riconosce dal dominio (shop.example.com) o da una cartella al suo interno (example.com/shop/). I record della maggior parte dei moduli appartengono a un sito; scegli il sito su cui lavori nell’intestazione.',
            'steps' => [
                'Apri il primo sito e controlla il suo indirizzo e il suo nome.',
                'Aggiungi un altro sito quando ti serve, con il suo dominio o la sua cartella.',
                'In «Amministratori», assegna a ogni amministratore i siti su cui può lavorare.',
            ],
            'empty' => 'Qui compaiono i siti di questa installazione. Ce n’è sempre almeno uno.',
            'related' => ['languages', 'users'],
        ],
        'languages' => [
            'summary' => 'Le lingue in cui sono scritti i contenuti. La lingua del pannello si sceglie nell’intestazione.',
            'about' => 'Ogni campo traducibile di un record ha un valore in ciascuna di queste lingue, e il sito ha una versione in ciascuna. Una lingua è quella predefinita: un campo lasciato vuoto in un’altra lingua mostra il valore di quella predefinita.',
            'steps' => [
                'Controlla la lingua predefinita.',
                'Aggiungi le lingue che leggono i tuoi visitatori.',
                'Apri un record e cambia la lingua sopra il modulo di modifica per compilarne la traduzione.',
            ],
            'empty' => 'Qui compaiono le lingue dei contenuti. Aggiungi la prima: il sito ne ha bisogno di almeno una.',
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#content-languages-and-sites',
        ],
        'users' => [
            'summary' => 'Le persone che accedono a questo pannello, con i loro ruoli e i siti che possono aprire.',
            'about' => 'Un amministratore riceve i permessi dai ruoli: un ruolo dice quali sezioni vede e cosa può fare in ciascuna. Un superadmin può fare tutto. Ogni amministratore può anche essere limitato ad alcuni siti.',
            'steps' => [
                'Crea prima i ruoli, se quelli predefiniti non bastano.',
                'Aggiungi un amministratore con un indirizzo e-mail e un ruolo.',
                'Limitalo ad alcuni siti, se non deve vedere gli altri.',
            ],
            'empty' => 'Qui compaiono gli amministratori. Aggiungine uno per ogni persona che lavora nel pannello.',
            'related' => ['roles', 'sites', 'api-tokens'],
        ],
        'roles' => [
            'summary' => 'Insiemi di permessi: quali sezioni vede un ruolo e se può creare, modificare ed eliminare.',
            'about' => 'Un ruolo si assegna agli amministratori. Per ogni sezione abilita separatamente la visualizzazione, la creazione, la modifica e l’eliminazione, più i permessi propri della sezione, come la moderazione delle recensioni. Un amministratore con più ruoli ha i permessi di tutti.',
            'steps' => [
                'Crea un ruolo con il nome di una mansione, come Redattore o Responsabile.',
                'Spunta le sezioni che apre e cosa può fare in ciascuna.',
                'Assegna il ruolo agli amministratori in «Amministratori».',
            ],
            'empty' => 'Qui compaiono i ruoli. Creane uno per ogni tipo di lavoro nel pannello.',
            'related' => ['users'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules#permissions',
        ],
        'api-tokens' => [
            'summary' => 'Chiavi per programmi e assistenti IA che leggono o modificano i contenuti tramite l’API.',
            'about' => 'Un token apre l’API su /api/v1 e l’indirizzo MCP per gli assistenti IA. Può leggere o scrivere solo le sezioni che scegli, e mai più di quanto può il suo proprietario. Il token viene mostrato una sola volta, quando viene creato.',
            'steps' => [
                'Crea un token e scegli le sezioni che può leggere o scrivere.',
                'Imposta una data di scadenza, se il programma ne ha bisogno solo per un po’.',
                'Copia subito il token: non verrà mostrato di nuovo.',
            ],
            'empty' => 'Qui compaiono i tuoi token API. Creane uno per ogni programma o assistente.',
            'related' => ['users', 'roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#api-tokens',
        ],
        'activity' => [
            'summary' => 'Chi ha cambiato cosa e quando, in ogni sezione, con i valori vecchi e nuovi.',
            'about' => 'Ogni creazione, modifica, eliminazione e ripristino viene registrato qui, con chi l’ha fatto e da dove: il pannello, l’API, un’importazione o un comando. Ogni voce elenca i campi cambiati, com’erano e come sono ora.',
            'steps' => [
                'Filtra per modulo, amministratore o date per trovare una modifica.',
                'Apri il record dalla sua voce per vederlo com’è ora.',
                'Recupera un record eliminato dal «Cestino».',
            ],
            'empty' => 'Le modifiche compaiono qui non appena qualcuno salva un record.',
            'related' => ['trash'],
            'guide' => 'https://atrium.alve-soft.com/docs/history',
        ],
        'trash' => [
            'summary' => 'I record eliminati, conservati qui per poterli recuperare.',
            'about' => 'Un record eliminato in una sezione finisce prima qui. «Ripristina» lo rimette dov’era; «Elimina definitivamente» lo rimuove con i suoi file e le sue versioni, e non si può annullare. Il sito può eliminare da sé i record vecchi dopo alcuni giorni.',
            'steps' => [
                'Trova il record in base al suo modulo.',
                'Ripristinalo, oppure eliminalo definitivamente se non serve.',
            ],
            'empty' => 'Qui compaiono i record eliminati in qualsiasi sezione.',
            'related' => ['activity'],
            'guide' => 'https://atrium.alve-soft.com/docs/history#trash',
        ],
        'map-settings' => [
            'summary' => 'Quale mappa mostra il sito (OpenStreetMap, Yandex o Google) e le sue chiavi, per ogni sito.',
            'about' => 'I campi mappa nei moduli di modifica, le mappe nelle pagine dei record e il blocco mappa del costruttore del sito usano tutti il fornitore scelto qui. OpenStreetMap non richiede chiavi; Yandex Maps e Google Maps richiedono la chiave del tuo account.',
            'steps' => [
                'Scegli il sito nell’intestazione.',
                'Scegli il fornitore e incolla la sua chiave, se ne serve una.',
                'Salva e apri una pagina con una mappa per controllare.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/maps',
        ],
        'modules' => [
            'summary' => 'I moduli installati: disattivali o attivali e cambia le loro impostazioni.',
            'about' => 'Un modulo è un pacchetto che aggiunge sezioni al pannello e pagine al sito, come Notizie o Recensioni. Disattivarlo nasconde le sue sezioni e pagine ma conserva i suoi record e le sue impostazioni. Le impostazioni di un modulo si aprono dalla sua riga.',
            'steps' => [
                'Apri le impostazioni di un modulo dalla sua riga.',
                'Disattiva un modulo che il sito non usa, per tenere il menu corto.',
            ],
            'related' => ['roles'],
            'guide' => 'https://atrium.alve-soft.com/docs/modules',
        ],
        'cache' => [
            'summary' => 'Quanto bene funziona la cache e quanto contiene; svuotala per un modulo, un sito o tutto.',
            'about' => 'Il sito tiene copie pronte di record ed elenchi, così le pagine si aprono in fretta. Un salvataggio svuota esattamente ciò che ha cambiato, quindi svuotarla a mano serve di rado: dopo un deploy, o quando una pagina mostra qualcosa di vecchio.',
            'steps' => [
                'Guarda la percentuale di successo: più è alta, più il sito è veloce.',
                'Svuota un modulo o un sito anziché tutto.',
            ],
            'related' => ['sites'],
            'guide' => 'https://atrium.alve-soft.com/docs/cache',
        ],
        'filemanager' => [
            'summary' => 'Ogni immagine e file caricato nel pannello, per trovarlo e riusarlo.',
            'about' => 'I file caricati in qualsiasi modulo di modifica arrivano qui, divisi in raccolte. Un file scelto da qui va nel campo di un altro record senza essere caricato due volte. Rimuovi un file solo quando nessun record lo usa più: un record che lo usa perderebbe la sua immagine.',
            'steps' => [
                'Carica i file, oppure filtra per immagini e documenti per trovarne uno.',
                'Cerca per nome per trovare un file caricato in precedenza.',
            ],
            'guide' => 'https://atrium.alve-soft.com/docs/configuration#files-and-images',
        ],
    ],
];
