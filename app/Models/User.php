<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'id_user';

    public const MAKS_GAGAL_LOGIN = 5;

    protected $fillable = ['username', 'name', 'email', 'password', 'role', 'status', 'gagal_login', 'terkunci_pada'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['terkunci_pada' => 'datetime'];

    public function isTerkunci(): bool
    {
        return $this->terkunci_pada !== null;
    }

    public function isAktif(): bool
    {
        return $this->status === 'Aktif';
    }

    public function isMenunggu(): bool
    {
        return $this->status === 'Menunggu';
    }

    /** Status untuk tampilan: Aktif | Terkunci | Non-Aktif | Menunggu. */
    public function labelStatus(): string
    {
        return match (true) {
            $this->isMenunggu() => 'Menunggu',
            ! $this->isAktif() => 'Non-Aktif',
            $this->isTerkunci() => 'Terkunci',
            default => 'Aktif',
        };
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function inisial(): string
    {
        return strtoupper(substr($this->name, 0, 2));
    }

    public function namaDepan(): string
    {
        return explode(' ', trim($this->name))[0];
    }
}
