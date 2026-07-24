<?php

namespace LaraBoom\Model;

use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use LaraBoom\Auth\Account;
use Laravel\Sanctum\HasApiTokens;

class AuthUser extends ResourceModel implements
    AuthenticatableContract,
    AuthorizableContract,
    CanResetPasswordContract
{
    use Authenticatable;
    use Authorizable;
    use CanResetPassword;
    use HasApiTokens;
    use MustVerifyEmail;
    use Notifiable;

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $definition = Account::definition();

        if ($definition !== null) {
            $this->applyDefinition($definition);

            return;
        }

        $this->setTable('users');
        $this->mergeCasts([
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ]);
    }
}
