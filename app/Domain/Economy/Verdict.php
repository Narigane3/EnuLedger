<?php

namespace App\Domain\Economy;

/** The profitability light (CDC §5.13). Indicative: it relies on prices typed by the player. */
enum Verdict: string
{
    case Profitable = 'profitable';
    case Borderline = 'borderline';
    case Loss = 'loss';
    case Unknown = 'unknown';
}
