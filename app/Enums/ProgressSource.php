<?php

namespace App\Enums;

/** Where the progress of a period comes from. */
enum ProgressSource: string
{
    case ScenesWritten = 'scenes_written';
    case DatesPlanned = 'dates_planned';
    case DepartmentWork = 'department_work';
    case Manual = 'manual';
    case None = 'none';
}
