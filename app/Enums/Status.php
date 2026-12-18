<?php

namespace App\Enums;

enum Status: string
{
    case Todo = 'todo';
    case Progress = 'progress';
    case Done = 'done';
}
