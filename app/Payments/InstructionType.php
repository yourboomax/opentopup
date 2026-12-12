<?php

namespace App\Payments;

enum InstructionType: string
{
    // Transfer to a bank account or e-wallet number shown on the invoice.
    case Transfer = 'transfer';

    // Pay to a generated virtual account or payment code.
    case VirtualAccount = 'virtual_account';

    // Scan a QRIS code rendered from qr_string.
    case Qris = 'qris';

    // Continue on the gateway's hosted checkout page.
    case Redirect = 'redirect';
}
