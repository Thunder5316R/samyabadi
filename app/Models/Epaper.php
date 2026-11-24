<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Epaper extends Model
{
    protected $fillable = ['edition_date', 'pdf_path', 'size_bytes', 'uploaded_by'];

    protected function casts(): array
    {
        return ['edition_date' => 'date'];
    }
}
