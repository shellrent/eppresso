<?php

declare(strict_types=1);

namespace Eppresso\Enum;

enum HostAddressType: string
{
    case V4 = 'v4';
    case V6 = 'v6';
}
