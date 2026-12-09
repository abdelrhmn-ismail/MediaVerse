<?php

declare(strict_types=1);

return [
    'admin_user' => [
        'model' => 'admin user',
        'plural' => 'admin users',
        'nav' => 'Admin users',
    ],
    'admin_user_form' => [
        'keep_password' => 'Leave empty to keep the current password.',
    ],
    'errors' => [
        'last_super_admin_cannot_demoted' => 'The last Super Admin cannot be demoted.',
        'cannot_delete_own_account_last_super' => 'You cannot delete your own account or the last Super Admin.',
    ],
];
