<?php

namespace Modules\Content\Services;

use Modules\Content\Models\ContactMessage;

class ContactService
{
    /** @param array{name: string, email: string, message: string} $data */
    public function createMessage(array $data): ContactMessage
    {
        return ContactMessage::query()->create([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'message' => trim($data['message']),
        ]);
    }

    public function markAsRead(ContactMessage $message): ContactMessage
    {
        $message->forceFill(['read_at' => $message->read_at ?? now()])->save();

        return $message;
    }

    public function countUnread(): int
    {
        return ContactMessage::query()->unread()->count();
    }
}
