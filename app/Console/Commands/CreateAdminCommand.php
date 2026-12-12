<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdminCommand extends Command
{
    protected $signature = 'store:admin {--email= : Email address of the admin}';

    protected $description = 'Create an admin account, or promote and reset an existing one';

    public function handle(): int
    {
        $email = $this->option('email') ?: text('Email', required: true);
        $name = text('Name', default: 'Store Admin', required: true);
        $password = password('Password (min. 12 characters)', required: true);

        $validator = Validator::make(compact('email', 'name', 'password'), [
            'email' => ['required', 'email', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill(['name' => $name, 'password' => $password, 'is_admin' => true])->save();

        $this->info("Admin {$user->email} is ready. Sign in at ".route('admin.login'));

        return self::SUCCESS;
    }
}
