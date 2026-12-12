<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum ProxyAbuseCategory: string
{
    use EnumHelpers;

    case Fraud = 'fraud';
    case UnauthorizedAccess = 'unauthorized_access';
    case Spam = 'spam';
    case CredentialStuffing = 'credential_stuffing';
    case AttackOrDdos = 'attack_or_ddos';
    case IllegalContent = 'illegal_content';
    case BanEvasion = 'ban_evasion';
    case TermsViolation = 'terms_violation';
    case Other = 'other';
}