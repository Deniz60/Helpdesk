<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Agent    = 'agent';
    case Admin    = 'admin';

    public function label(): string
    {
        return match($this) {
            UserRole::Customer => 'Müşteri',
            UserRole::Agent    => 'Destek Uzmanı',
            UserRole::Admin    => 'Yönetici',
        };
    }

    public function isAdmin(): bool
    {
        return $this === UserRole::Admin;
    }

    public function isAgent(): bool
    {
        return $this === UserRole::Agent;
    }

    public function isCustomer(): bool
    {
        return $this === UserRole::Customer;
    }
}
