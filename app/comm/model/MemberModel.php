<?php

namespace app\comm\model;

use app\comm\model\im\UserModel;
use app\comm\model\member\MemberRateModel;
use app\comm\model\proxy\ProxyLevelConfigModel;
use app\comm\service\pub\PubMqOnChain;
use extend\snowflake\SnowFlake;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Onchain\Wallet;
use support\Db;
use Exception;

class MemberModel extends BaseModel
{
    use SoftDeletes;
    protected static $cache_key_info = 'member:info:%d';
    const DELETED_AT = 'deleted_at';
    protected $table = 'member';
    protected $primaryKey = 'uuid';
    protected $dates = [];
    protected $fillable = [
        'uuid',
        'account',
        'phone',
        'password',
        'idName',
        'idCard',
        'avatar',
        'nickname',
        'last_login_time',
        'rechargeTime',
        'stockScaleValue',
        'stockScaleRemark',
        'reg_verify',
        'level',
        'agentLevel'
    ];
    public $incrementing = false;

    protected static function booted()
    {
    }


   
}