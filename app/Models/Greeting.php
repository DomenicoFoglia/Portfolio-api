<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Casts;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'message', 'visitor_hash', 'is_hidden'])]
#[Casts(['is_hidden' => 'boolean'])]
#[Hidden(['visitor_hash', 'is_hidden'])]

class Greeting extends Model
{

}