<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

enum ManagementPageStatus
{
    case DeviceDenied;
    case SignInRequired;
    case Continue;
}
