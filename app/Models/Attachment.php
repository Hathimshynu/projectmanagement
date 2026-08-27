<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Attachment extends Model
{
    use HasFactory;
    protected $fillable = ['company_id', 'task_id', 'uploaded_by', 'name', 'path', 'mime_type'];
}
