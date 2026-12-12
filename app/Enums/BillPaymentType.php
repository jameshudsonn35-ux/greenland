<?php

namespace App\Enums;

enum BillPaymentType: string
{
    case Airtime = 'bill_airtime';
    case Data = 'bill_data';
    case Electricity = 'bill_electricity';
    case CableTv = 'bill_cable_tv';
    case Internet = 'bill_internet';
    case Education = 'bill_education';
    case Epin = 'bill_epin';
    case Betting = 'bill_betting';
    case Esim = 'bill_esim';
    case Insurance = 'bill_insurance';
    case Tax = 'bill_tax';
    case Water = 'bill_water';
    case Waste = 'bill_waste';
    case Transport = 'bill_transport';

    public function capability(): string
    {
        return $this->value;
    }

    public function label(): string
    {
        return match ($this) {
            self::Airtime => __('Airtime'),
            self::Data => __('Mobile data'),
            self::Electricity => __('Electricity'),
            self::CableTv => __('Cable TV'),
            self::Internet => __('Internet'),
            self::Education => __('Education'),
            self::Epin => __('ePIN'),
            self::Betting => __('Betting'),
            self::Esim => __('eSIM'),
            self::Insurance => __('Insurance'),
            self::Tax => __('Tax and government'),
            self::Water => __('Water'),
            self::Waste => __('Waste and municipal'),
            self::Transport => __('Transport'),
        };
    }
}
