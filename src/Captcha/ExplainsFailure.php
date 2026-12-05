<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Captcha;

/**
 * A captcha that tells why its last verify() failed: the form shows that
 * instead of "the answer is wrong" (sent too fast, the service did not answer).
 */
interface ExplainsFailure
{
    /** The translation key of the reason the last check failed. */
    public function failure(): string;
}
