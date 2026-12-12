<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum AdminRole: string
{
    use EnumHelpers;

    case SuperAdministrator = 'Super Administrator';
    case PlatformAdministrator = 'Platform Administrator';
    case MarketplaceManager = 'Marketplace Manager';
    case VerificationOfficer = 'Verification Officer';
    case SupportAgent = 'Support Agent';
    case FinanceOfficer = 'Finance Officer';
    case ContentManager = 'Content Manager';
    case ProviderOperationsManager = 'Provider Operations Manager';
    case ReadOnlyAuditor = 'Read-Only Auditor';
    // Worker roles added beyond the blueprint:
    case DisputeResolver = 'Dispute Resolver';
    case FulfillmentOperator = 'Fulfillment Operator';

    public const GUARD = 'admin';
}