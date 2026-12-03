<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

return [
    'title' => 'Editor della pagina: :title',
    'open' => 'Apri l’editor della pagina',
    'back' => 'Torna al modulo',
    'save_draft' => 'Salva bozza',
    'publish' => 'Pubblica',
    'failed' => 'Operazione non riuscita. Controlla la connessione e riprova.',
    'leave' => 'Le modifiche non sono salvate. Uscire dall’editor e perderle?',
    'stale' => 'La pagina pubblicata è cambiata dopo l’inizio di questa bozza. La pubblicazione chiederà conferma prima di sostituire quelle modifiche.',
    'hidden' => 'Questa pagina è disattivata: pubblicarla non la mostra sul sito.',
    'palette' => 'Blocchi',
    'palette_hint' => 'Trascina un blocco in una colonna oppure premilo per metterlo dopo l’elemento selezionato.',
    'add_type' => 'Aggiungi blocco: :type',
    'column_full' => 'Qui non c’è posto per un altro blocco.',
    'structure' => 'Struttura della pagina',
    'drop_here' => 'Trascina qui un blocco',
    'has_error' => 'Errore',
    'not_drawn' => 'Non ancora visibile nella pagina',
    'settings' => 'Impostazioni',
    'nothing_selected' => 'Seleziona una sezione, una colonna o un blocco per cambiarne le impostazioni.',
    'move_to' => 'Sposta nella colonna',
    'move' => 'Sposta',
    'status' => [
        'published' => 'Pubblicata',
        'unsaved' => 'Modifiche non salvate',
        'draft' => 'Bozza salvata il :date, non pubblicata',
        'draft_by' => 'Bozza salvata il :date da :author, non pubblicata',
    ],
    'notices' => [
        'draft' => 'La bozza è salvata. Il sito mostra la pagina pubblicata.',
        'publish' => 'Pubblicata.',
        'discard' => 'Le modifiche sono state annullate.',
        'version' => 'La versione è aperta nell’editor. Pubblicala perché compaia sul sito.',
    ],
    'discard' => [
        'button' => 'Annulla modifiche',
        'title' => 'Annullare le modifiche?',
        'question' => 'La bozza e le modifiche non salvate vengono rimosse; l’editor torna alla pagina pubblicata.',
    ],
    'conflicts' => [
        'draft' => 'Qualcuno ha salvato o eliminato la bozza di questa pagina dopo che l’hai aperta.',
        'published' => 'La pagina pubblicata è cambiata dopo l’inizio di questa modifica.',
    ],
    'conflict' => [
        'title' => 'La pagina è stata modificata altrove',
        'hint' => 'Caricando la pagina più recente le modifiche non salvate vanno perse. Continuando, le tue modifiche sostituiscono le altre.',
        'reload' => 'Carica la pagina più recente',
        'force' => 'Continua comunque',
    ],
    'versions' => [
        'button' => 'Versioni',
        'title' => 'Versioni precedenti della pagina',
        'hint' => 'Aprire una versione non cambia nulla sul sito finché non la pubblichi.',
        'replaces' => 'Aprire una versione sostituisce le modifiche non salvate.',
        'open' => 'Apri nell’editor',
        'current' => 'pubblicata ora',
    ],
    'view' => [
        'label' => 'Vista',
        'canvas' => 'Area di lavoro',
        'outline' => 'Struttura',
    ],
    'preview' => [
        'title' => 'Anteprima',
        'updating' => 'Aggiornamento…',
        'hint' => 'Fai clic sulla pagina per selezionarne una parte.',
        'failed' => 'Impossibile mostrare l’anteprima.',
        'selected' => 'Selezionato: :place',
    ],
    'screens' => [
        'label' => 'Larghezza dello schermo',
        'on' => [
            'desktop' => 'Su computer',
            'tablet' => 'Su tablet',
            'phone' => 'Su telefono',
        ],
        'hint' => [
            'desktop' => 'Tablet e telefoni seguono queste impostazioni finché non ne hanno di proprie.',
            'tablet' => 'Per schermi larghi fino a 1024 pixel. Ciò che non è impostato segue il computer; i telefoni seguono queste impostazioni.',
            'phone' => 'Per schermi larghi fino a 640 pixel. Ciò che non è impostato segue il tablet e il computer. Una colonna occupa tutta la larghezza finché la sua larghezza non è impostata qui.',
        ],
        'every' => 'Su tutti gli schermi',
        'inherit' => 'Non impostato: :value',
        'as_structure' => 'Come nella struttura',
        'order_hint' => 'Lo sposta solo sullo schermo. La tastiera e i lettori di schermo mantengono l’ordine della struttura.',
        'hidden' => 'Nascosto su questo schermo',
    ],
    'templates' => [
        'title' => 'Inizia la pagina',
        'hint' => 'Una pagina vuota o un modello pronto. Il modello viene copiato nella pagina: sostituisci testi e immagini con i tuoi.',
        'empty' => 'Vuota',
        'empty_hint' => 'Aggiungi tu sezioni e blocchi.',
        'copying' => 'Copia del modello…',
        'unknown' => 'Questo modello non è più disponibile. Ricarica la pagina.',
    ],
    'sections' => [
        'open' => 'Sezione pronta',
        'title' => 'Sezioni pronte',
        'hint' => 'La sezione viene copiata nella pagina come normali sezioni e blocchi: sostituisci testi e immagini con i tuoi. Prende i colori e i caratteri del sito.',
        'search' => 'Cerca',
        'where' => 'Dove inserirla',
        'top' => 'In cima alla pagina',
        'after' => 'Dopo la sezione :number',
        'end' => 'In fondo alla pagina',
        'categories' => 'Categorie',
        'all' => 'Tutte',
        'found' => ':count sezione|:count sezioni',
        'nothing' => 'Nessuna sezione corrisponde alla ricerca.',
        'copying' => 'Copia della sezione…',
        'full' => 'La pagina ha già il numero massimo di sezioni.',
        'unknown' => 'Questa sezione non è più disponibile. Ricarica la pagina.',
    ],
    'said' => [
        'added' => 'Aggiunto: :place',
        'moved' => 'Spostato, ora in: :place',
        'removed' => 'Rimosso: :place',
        'template' => 'Modello aggiunto: :place',
        'section' => 'Sezione aggiunta: :place',
    ],
    'count' => [
        'sections' => ':count sezione|:count sezioni',
        'blocks' => ':count blocco|:count blocchi',
        'empty' => 'La pagina non ha ancora blocchi.',
    ],
];
