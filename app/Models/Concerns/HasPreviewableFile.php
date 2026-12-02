<?php

namespace App\Models\Concerns;

trait HasPreviewableFile
{
    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf'
            || str_ends_with(strtolower($this->original_name), '.pdf');
    }

    public function isImage(): bool
    {
        $ext = strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));

        return str_starts_with((string) $this->mime, 'image/')
            || in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true);
    }

    public function isPreviewable(): bool
    {
        return $this->isPdf() || $this->isImage();
    }
}
