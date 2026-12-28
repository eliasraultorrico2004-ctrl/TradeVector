<?php

namespace App\Enums;

/** Estados operativos de una cuenta; no ejecutan borrado ni anonimización. */
enum AccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case ClosureRequested = 'closure_requested';
}
