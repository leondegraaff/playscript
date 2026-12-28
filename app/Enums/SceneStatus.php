<?php

namespace App\Enums;

enum SceneStatus: string
{
    /** Only in the scene plan; see Scene::booted(). */
    case Planned = 'planned';
    case Sketch = 'sketch';
    case Written = 'written';
    case Processed = 'processed';
}
