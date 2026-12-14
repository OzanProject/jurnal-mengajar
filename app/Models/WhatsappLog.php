<?php

namespace App\Models;

use App\Enums\WhatsappLogStatus;
use App\Enums\WhatsappLogType;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class WhatsappLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'recipient_phone',
        'recipient_name',
        'type',
        'message',
        'status',
        'response_payload',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WhatsappLogType::class,
            'status' => WhatsappLogStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    protected function recipientPhone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => PhoneNormalizer::normalize($value),
        );
    }
}
