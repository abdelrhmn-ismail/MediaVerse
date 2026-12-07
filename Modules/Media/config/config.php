<?php

declare(strict_types=1);

/*
| Merged into config('media') next to the storage settings of config/media.php:
| read as config('media.library.upload_folder').
*/
return [
    'library' => [
        // Files uploaded straight into the library go to sites/{site}/library/{Y}/{m}.
        'upload_folder' => 'library',

        // How many images the "Choose from library" picker lists (newest first, or matching the search).
        'picker_limit' => 50,
    ],
];
