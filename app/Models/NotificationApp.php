<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotificationApp extends Model {
    use \App\Models\Concerns\BelongsToStore;
    protected $table = 'notifications_app';
    protected $guarded = [];
    public function sender() { return $this->belongsTo(User::class, 'created_by'); }
}
