<?php

namespace App\Services;

class ResourceAuthorizationService
{
    public function role(): string
    {
        $user = auth()->user();

        return (string) ($user?->peran ?? $user?->role ?? '');
    }

    public function canManage(array $resource): bool
    {
        return ! ($resource['read_only'] ?? false)
            && in_array($this->role(), $resource['manage'], true);
    }

    public function canModerate(array $resource, $row = null): bool
    {
        if ($resource['read_only'] ?? false) {
            return false;
        }

        $roles = $resource['moderasi'] ?? $resource['manage'];
        if (in_array($this->role(), $roles, true)) {
            return true;
        }

        if ($row && $this->canManage($resource) && isset($row->id_pembuat)) {
            return (int) $row->id_pembuat === (int) auth()->id();
        }

        return false;
    }

    public function canRead(array $resource): bool
    {
        return in_array($this->role(), $resource['read'], true);
    }

    public function canEditField(array $field): bool
    {
        return ! isset($field['oleh']) || in_array($this->role(), $field['oleh'], true);
    }
}
