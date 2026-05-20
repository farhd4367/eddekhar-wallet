<?php

namespace App\Enums;

enum PayrollEventStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Processed  = 'processed';
    case Failed     = 'failed';
    case Skipped    = 'skipped';
}
