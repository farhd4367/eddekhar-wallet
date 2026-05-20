<?php

namespace App\Enums;

enum TransactionType: string
{
    case Credit            = 'credit';
    case Debit             = 'debit';
    case TransferIn        = 'transfer_in';
    case TransferOut       = 'transfer_out';
    case PayrollDeposit    = 'payroll_deposit';
    case Withdrawal        = 'withdrawal';
    case Refund            = 'refund';
    case Fee               = 'fee';
    case Reservation       = 'reservation';
    case ReservationRelease = 'reservation_release';

    public function label(): string
    {
        return match($this) {
            self::Credit             => 'Credit',
            self::Debit              => 'Debit',
            self::TransferIn         => 'Transfer In',
            self::TransferOut        => 'Transfer Out',
            self::PayrollDeposit     => 'Payroll Deposit',
            self::Withdrawal         => 'Withdrawal',
            self::Refund             => 'Refund',
            self::Fee                => 'Fee',
            self::Reservation        => 'Reservation',
            self::ReservationRelease => 'Reservation Release',
        };
    }

    public function isCredit(): bool
    {
        return in_array($this, [
            self::Credit,
            self::TransferIn,
            self::PayrollDeposit,
            self::Refund,
            self::ReservationRelease,
        ]);
    }
}
