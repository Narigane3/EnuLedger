<?php

namespace App\Domain\Admin;

enum ReferenceType: string
{
    case Classes = 'classes';
    case Servers = 'servers';
    case Slots = 'slots';
}
