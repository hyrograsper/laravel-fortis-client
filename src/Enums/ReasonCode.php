<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Enums;

use Hyrograsper\Fortis\Support\Scalar;

enum ReasonCode: int
{
    case Approved = 1000;
    case AuthCompleted = 1001;
    case Forced = 1002;
    case AuthOnlyDeclined = 1003;
    case ValidationFailure = 1004;
    case ProcessorResponseInvalid = 1005;
    case Voided = 1200;
    case PartialApproval = 1201;
    case ApprovedOptionalFieldsMissing = 1240;
    case AccountDeactivatedForFraud = 1301;
    case GenericDecline = 1500;
    case Call = 1510;
    case TransactionNotPermittedTerminal = 1518;
    case PickupCard = 1520;
    case RetryTransaction = 1530;
    case CommunicationError = 1531;
    case SetupIssue = 1540;
    case DeviceNotSignatureCapable = 1541;
    case CouldNotDetokenize = 1588;
    case OtherReason = 1599;
    case ProcessorGenericDecline = 1601;
    case ProcessorCall = 1602;
    case NoReply = 1603;
    case PickupCardNoFraud = 1604;
    case PickupCardFraud = 1605;
    case PickupCardLost = 1606;
    case PickupCardStolen = 1607;
    case AccountError = 1608;
    case AlreadyReversed = 1609;
    case BadPin = 1610;
    case CashbackExceeded = 1611;
    case CashbackNotAvailable = 1612;
    case CidError = 1613;
    case DateError = 1614;
    case DoNotHonor = 1615;
    case InsufficientFunds = 1616;
    case InvalidServiceCode = 1618;
    case ExceededActivityLimit = 1619;
    case Violation = 1620;
    case EncryptionError = 1621;
    case CardExpired = 1622;
    case Renter = 1623;
    case SecurityViolation = 1624;
    case CardNotPermitted = 1625;
    case TransactionNotPermitted = 1626;
    case SystemError = 1627;
    case BadMerchantId = 1628;
    case DuplicateBatch = 1629;
    case BatchRejected = 1630;
    case AccountClosed = 1631;
    case PinTriesExceeded = 1632;
    case RequiredFieldsMissing = 1640;
    case PreviouslyDeclined = 1641;
    case ContactSupport = 1650;
    case ThrottleLimitHit = 1651;
    case MaxAttemptsExceeded = 1652;
    case ContactSupportAlternate = 1653;
    case OnlineReversalFailed = 1654;
    case AvsAutoReversal = 1655;
    case CvvAutoReversal = 1656;
    case PartialAuthAutoReversal = 1657;
    case ExpiredAuthorization = 1658;
    case PartialApprovalNotSupported = 1659;
    case BankAccountError = 1660;
    case DeclinedAuthIncrement = 1661;
    case ProcessorCannotSettle = 1662;
    case ManagerNeeded = 1663;
    case TokenNotFound = 1664;
    case ContactNotFound = 1665;
    case AmountError = 1666;
    case ActionNotAllowed = 1667;
    case OriginalAuthorizationNotValid = 1668;
    case ChipReject = 1701;
    case IncorrectCvv = 1800;
    case DuplicateTransaction = 1801;
    case MidTidNotRegistered = 1802;
    case StopRecurring = 1803;
    case NoTransactionsInBatch = 1804;
    case BatchDoesNotExist = 1805;

    public static function tryFromNullable(mixed $value): ?self
    {
        $code = Scalar::integer($value);

        return $code === null ? null : self::tryFrom($code);
    }

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'CC - Approved',
            self::AuthCompleted => 'AuthCompleted',
            self::Forced => 'Forced',
            self::AuthOnlyDeclined => 'AuthOnly Declined',
            self::ValidationFailure => 'Validation Failure (System Run Trx)',
            self::ProcessorResponseInvalid => 'Processor Response Invalid',
            self::Voided => 'Voided',
            self::PartialApproval => 'Partial Approval',
            self::ApprovedOptionalFieldsMissing => 'Approved, optional fields are missing (Paya ACH only)',
            self::AccountDeactivatedForFraud => 'Account Deactivated for Fraud',
            self::GenericDecline => 'Generic Decline',
            self::Call => 'Call',
            self::TransactionNotPermittedTerminal => 'Transaction Not Permitted - Terminal',
            self::PickupCard => 'Pickup Card',
            self::RetryTransaction => 'Retry Trx',
            self::CommunicationError => 'Communication Error',
            self::SetupIssue => 'Setup Issue, contact Support',
            self::DeviceNotSignatureCapable => 'Device is not signature capable',
            self::CouldNotDetokenize => 'Data could not be de-tokenized',
            self::OtherReason => 'Other Reason',
            self::ProcessorGenericDecline => 'Generic Decline',
            self::ProcessorCall => 'Call',
            self::NoReply => 'No Reply',
            self::PickupCardNoFraud => 'Pickup Card - No Fraud',
            self::PickupCardFraud => 'Pickup Card - Fraud',
            self::PickupCardLost => 'Pickup Card - Lost',
            self::PickupCardStolen => 'Pickup Card - Stolen',
            self::AccountError => 'Account Error',
            self::AlreadyReversed => 'Already Reversed',
            self::BadPin => 'Bad PIN',
            self::CashbackExceeded => 'Cashback Exceeded',
            self::CashbackNotAvailable => 'Cashback Not Available',
            self::CidError => 'CID Error',
            self::DateError => 'Date Error',
            self::DoNotHonor => 'Do Not Honor',
            self::InsufficientFunds => 'NSF',
            self::InvalidServiceCode => 'Invalid Service Code',
            self::ExceededActivityLimit => 'Exceeded activity limit',
            self::Violation => 'Violation',
            self::EncryptionError => 'Encryption Error',
            self::CardExpired => 'Card Expired',
            self::Renter => 'Renter',
            self::SecurityViolation => 'Security Violation',
            self::CardNotPermitted => 'Card Not Permitted',
            self::TransactionNotPermitted => 'Trans Not Permitted',
            self::SystemError => 'System Error',
            self::BadMerchantId => 'Bad Merchant ID',
            self::DuplicateBatch => 'Duplicate Batch (Already Closed)',
            self::BatchRejected => 'Batch Rejected',
            self::AccountClosed => 'Account Closed',
            self::PinTriesExceeded => 'PIN tries exceeded',
            self::RequiredFieldsMissing => 'Required fields are missing (ACH only)',
            self::PreviouslyDeclined => 'Previously declined transaction (1640)',
            self::ContactSupport => 'Contact Support',
            self::ThrottleLimitHit => 'Max Sending - Throttle Limit Hit (ACH only)',
            self::MaxAttemptsExceeded => 'Max Attempts Exceeded',
            self::ContactSupportAlternate => 'Contact Support',
            self::OnlineReversalFailed => 'Voided - Online Reversal Failed',
            self::AvsAutoReversal => 'Decline (AVS Auto Reversal)',
            self::CvvAutoReversal => 'Decline (CVV Auto Reversal)',
            self::PartialAuthAutoReversal => 'Decline (Partial Auth Auto Reversal)',
            self::ExpiredAuthorization => 'Expired Authorization',
            self::PartialApprovalNotSupported => 'Declined - Partial Approval not Supported',
            self::BankAccountError => 'Bank Account Error, please delete and re-add Token',
            self::DeclinedAuthIncrement => 'Declined AuthIncrement',
            self::ProcessorCannotSettle => 'Auto Reversal - Processor can\'t settle',
            self::ManagerNeeded => 'Manager Needed (Needs override transaction)',
            self::TokenNotFound => 'Token Not Found: Sharing Group Unavailable',
            self::ContactNotFound => 'Contact Not Found: Sharing Group Unavailable',
            self::AmountError => 'Amount Error',
            self::ActionNotAllowed => 'Action Not Allowed in Current State',
            self::OriginalAuthorizationNotValid => 'Original Authorization Not Valid',
            self::ChipReject => 'Chip Reject',
            self::IncorrectCvv => 'Incorrect CVV',
            self::DuplicateTransaction => 'Duplicate Transaction',
            self::MidTidNotRegistered => 'MID/TID Not Registered',
            self::StopRecurring => 'Stop Recurring',
            self::NoTransactionsInBatch => 'No Transactions in Batch',
            self::BatchDoesNotExist => 'Batch Does Not Exist',
        };
    }
}
