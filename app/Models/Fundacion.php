<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fundacion extends Model
{
    protected $table = 'fundacion';

    protected $primaryKey = 'id_fundacion';

    public $timestamps = false;

    protected $fillable = ['nombre'];
}
