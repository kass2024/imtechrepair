<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreChatTurn extends Model
{
    protected $fillable = ['request_id', 'customer_message', 'assistant_reply', 'products', 'actions', 'status', 'response_code'];

    protected function casts(): array
    {
        return ['products' => 'array', 'actions' => 'array', 'response_code' => 'integer'];
    }

    public function answer(): array
    {
        return [
            'reply' => $this->assistant_reply,
            'products' => $this->products ?? [],
            'actions' => $this->actions ?? [],
        ];
    }
}
