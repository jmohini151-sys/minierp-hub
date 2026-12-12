<?php

namespace App\Enums;

enum WebhookStatus: string
{
    case RECEIVED = 'received';
    case PROCESSING = 'processing';
    case PROCESSED = 'processed';
    case DUPLICATE = 'duplicate';
    case FAILED = 'failed';
}