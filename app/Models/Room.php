<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
   use HasFactory;

protected $fillable = ['name', 'is_closed', 'closure_reason'];

protected function casts(): array
{
    return ['is_closed' => 'boolean'];
}

}