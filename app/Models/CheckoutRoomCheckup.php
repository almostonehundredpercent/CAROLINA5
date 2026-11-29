<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckoutRoomCheckup extends Model
{
    public const CHECKS = [
        'Cleaning' => ['floor' => 'Floor', 'linens' => 'Bed and linens', 'bathroom' => 'Bathroom', 'surfaces' => 'Surfaces', 'trash' => 'Trash removed'],
        'Equipment and fixtures' => ['cooling' => 'AC / fan', 'tv' => 'TV and remote', 'electrical' => 'Lights and outlets', 'locks' => 'Door locks', 'furniture' => 'Furniture', 'plumbing' => 'Plumbing'],
        'Supplies' => ['towels' => 'Towels', 'hygiene' => 'Hygiene kits', 'water' => 'Bottled water', 'tissue' => 'Tissue'],
    ];
    protected $fillable = ['booking_id', 'room_id', 'room_block_id', 'due_at', 'cleaned', 'items_checked',
        'supplies_checked', 'findings', 'resupply', 'completed_at', 'completed_by', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array', 'due_at' => 'datetime', 'completed_at' => 'datetime', 'cleaned' => 'boolean', 'items_checked' => 'boolean', 'supplies_checked' => 'boolean'];
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public static function start(Booking $booking, RoomBlock $block): void
    {
        static::firstOrCreate(['booking_id' => $booking->id], [
            'room_id' => $block->room_id, 'room_block_id' => $block->id, 'due_at' => $block->ends_at,
        ]);
    }
}
