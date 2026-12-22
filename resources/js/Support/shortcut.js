/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

/**
 * The letter a key press stands for, in lower case, or null where it stands
 * for none: the Latin letter the key makes where it makes one (so "z" is
 * undo on an AZERTY keyboard, whose "z" is at the place of "w"), else the
 * letter at its place on a US keyboard (so "я" on a Russian one is "z").
 * Of the two, the key wins: a press is one letter, never two.
 */
export function letterOf(event) {
    if (typeof event.key === 'string' && /^[a-z]$/i.test(event.key)) {
        return event.key.toLowerCase()
    }

    return /^Key([A-Z])$/.exec(event.code ?? '')?.[1].toLowerCase() ?? null
}
