<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SsoIdentity extends Model
{
    protected $connection = 'mysql_sso';

    protected $table = 'tb_sso_identity';

    public $timestamps = true;

    protected $guarded = [];
}
