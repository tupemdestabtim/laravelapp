<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dusun extends Model
{
    use HasFactory;

    protected $table = 'dusun';

    protected $fillable = [
        'nama_dusun',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function wajibPajak()
    {
        return $this->hasMany(WajibPajak::class);
    }
}
