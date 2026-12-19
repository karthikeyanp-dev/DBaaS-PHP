<?php

namespace App\Auth;

/**
 * Admin can do everything; Editor changes content only: no enquiries, people, form recipients or redirects
 * (BUILD-PLAN.md, "Security").
 */
enum Role: string
{
    case Admin = 'admin';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Editor => 'Editor',
        };
    }
}
