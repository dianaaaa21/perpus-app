<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'nis_nim',
        'no_hp',
        'foto', // baris baru: mengizinkan kolom foto diisi[cite: 15]
    ];

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}