<?php

namespace app\comm\model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiMessagesModel extends BaseModel
{
    protected $table = 'ai_messages';
    protected $primaryKey = 'id';
    // protected $dateFormat = 'Y-m-d H:i:s';
    const UPDATED_AT = null;
    protected $fillable = [
        'conversation_id',
        'role',
        'content',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversationsModel::class, 'conversation_id', 'id');
    }
}
