<?php

declare(strict_types=1);

namespace Eppresso\Enum;

enum PostalInfoType: string
{
    case Loc = 'loc';
    case Int = 'int';
}
