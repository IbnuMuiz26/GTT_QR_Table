<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DiningTable extends Model {
    use \App\Models\Concerns\BelongsToStore;
    protected $guarded = [];
}
