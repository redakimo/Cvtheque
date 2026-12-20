<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cv extends Model
{
    use SoftDeletes;

    protected $table = 'cvs';

    protected $fillable = [
        'candidate_id', 'title', 'template', 'language',
        'file_path', 'is_primary', 'is_public',
        'views', 'downloads', 'generated_at', 'custom_data',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_public' => 'boolean',
            'generated_at' => 'datetime',
            'custom_data' => 'array',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        if ($this->file_path) {
            return \App\Support\PrivateFile::url($this->file_path);
        }
        return null;
    }
}
