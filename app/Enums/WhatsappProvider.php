<?php

namespace App\Enums;

enum WhatsappProvider: string
{
    case Fonnte = 'fonnte';
    case Wablas = 'wablas';
    case Starsender = 'starsender';
    case MetaCloud = 'meta_cloud';

    public function label(): string
    {
        return match ($this) {
            self::Fonnte => 'Fonnte',
            self::Wablas => 'Wablas',
            self::Starsender => 'Starsender',
            self::MetaCloud => 'WhatsApp Cloud API (Meta)',
        };
    }

    public function defaultEndpoint(): string
    {
        return match ($this) {
            self::Fonnte => 'https://api.fonnte.com/send',
            self::Wablas => 'https://pati.wablas.com/api/send-message',
            self::Starsender => 'https://api.starsender.online/api/send',
            self::MetaCloud => 'https://graph.facebook.com/v21.0/PHONE_NUMBER_ID/messages',
        };
    }
}
