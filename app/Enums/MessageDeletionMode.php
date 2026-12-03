<?php

namespace App\Enums;

enum MessageDeletionMode: string
{
    
    case Me = 'me';

    
    case Everyone = 'everyone';
}
