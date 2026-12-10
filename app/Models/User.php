<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'Users';
    protected $primaryKey = 'UserID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'UserID',
        'Name',
        'Email',
        'Password',
        'PhoneNumber',
        'Role',
    ];

    protected $hidden = [
        'Password',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'PhoneNumber' => 'integer',
        ];
    }

    // Relasi
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'UserID', 'UserID');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'UserID', 'UserID');
    }

    // Helper methods
    public function isAdmin()
    {
        return strtolower((string) $this->getRawOriginal('Role')) === 'admin';
    }

    public function isKasir()
    {
        return strtolower((string) $this->getRawOriginal('Role')) === 'kasir';
    }

    public function isStockist()
    {
        return strtolower((string) $this->getRawOriginal('Role')) === 'stockist';
    }

    public function getNameAttribute(): ?string
    {
        return $this->getRawOriginal('Name');
    }

    public function getRoleAttribute(): ?string
    {
        return $this->getRawOriginal('Role');
    }

    public function getPhoneAttribute(): ?int
    {
        $phone = $this->getRawOriginal('PhoneNumber');

        return $phone === null ? null : (int) $phone;
    }
}
