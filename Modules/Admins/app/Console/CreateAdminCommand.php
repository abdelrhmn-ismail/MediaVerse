<?php

declare(strict_types=1);

namespace Modules\Admins\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Modules\Admins\Services\AdminUserService;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates a Super Admin for the admin panel.
 *
 *   php artisan mediaverse:admin
 *   php artisan mediaverse:admin --name="Jane" --email=jane@example.com --password=secret123
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'mediaverse:admin
        {--name= : Full name}
        {--email= : Login email}
        {--password= : Password (at least 8 characters)}';

    protected $description = 'Create a Super Admin user for the admin panel';

    public function handle(AdminUserService $admins): int
    {
        $data = [
            'name' => $this->option('name') ?? text('Name', required: true),
            'email' => $this->option('email') ?? text('Email', required: true),
            'password' => $this->option('password') ?? password('Password (min. 8 characters)', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = $admins->createSuperAdmin($data['name'], $data['email'], $data['password']);

        $this->components->info("Super Admin {$user->email} created. Log in at ".url('/admin'));

        return self::SUCCESS;
    }
}
