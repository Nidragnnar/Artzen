<?php

namespace App\Enums;

// Onde o artista conversa com o cliente
enum ContactPlatform: string
{
    case Discord = 'discord';
    case Instagram = 'instagram';
    case X = 'x';
    case Bluesky = 'bluesky';
    case WhatsApp = 'whatsapp';
    case Telegram = 'telegram';
    case Email = 'email';
    case VGen = 'vgen';
    case KoFi = 'kofi';
    case Fiverr = 'fiverr';
    case Other = 'other';
}
