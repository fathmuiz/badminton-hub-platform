<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'filename',
    'format',
    'file_path',
    'size_bytes',
    'size_label',
    'tables',
    'created_by',
    'created_by_name',
    'status',
])]
class BackupLog extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Transform backup log model for Blade & Alpine frontend consumption.
     *
     * @return array{
     *     id: int,
     *     filename: string,
     *     format: string,
     *     size: string,
     *     tables: string,
     *     createdBy: string,
     *     createdAt: string,
     *     status: string,
     *     downloadUrl: string|null
     * }
     */
    public function toFrontendArray(): array
    {
        $createdAt = $this->created_at
            ? $this->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
            : now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

        return [
            'id' => $this->id,
            'filename' => $this->filename,
            'format' => $this->format,
            'size' => $this->size_label,
            'tables' => $this->tables,
            'createdBy' => $this->created_by_name,
            'createdAt' => $createdAt,
            'status' => $this->status,
            'downloadUrl' => $this->file_path ? route('admin.backup.download', $this->id) : null,
        ];
    }
}
