<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

enum Role: string
{
    case Director = 'director';
    case Manager = 'manager';
    case Digiter = 'digiter';
    case Staff = 'staff';
    case Cashier = 'cashier';
    case Accountant = 'accountant';
}
