<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case OPERATOR = 'operator';
    case CUSTOMER = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator',
            self::OPERATOR => 'Logistics Operator',
            self::CUSTOMER => 'Customer',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::ADMIN => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            self::OPERATOR => 'bg-sky-50 text-sky-700 ring-sky-200',
            self::CUSTOMER => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    }
}
