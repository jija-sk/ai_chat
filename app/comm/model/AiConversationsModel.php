<?php

namespace app\comm\model;

use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversationsModel extends BaseModel
{
    protected $table = 'ai_conversations';
    protected $primaryKey = 'id';
    // protected $keyType = 'string';
    // public $incrementing = false;
    // protected $dateFormat = 'Y-m-d H:i:s';
    protected $dates =[];
    protected $fillable = [
        'id',
        'member_uuid',
        'title',
    ];

    // protected static function booted()
    // {
    // }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessagesModel::class, 'conversation_id', 'id');
    }
}
