<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\AcademicSystem;
use App\Core\Contracts\Data\ClassSchedule;
use App\Modules\Facility\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class RoomService
{
    public function __construct(private readonly AcademicSystem $academic) {}

    /** @return Collection<int, Room> */
    public function activeRooms(): Collection
    {
        return Room::query()->where('is_active', true)->orderBy('code')->get();
    }

    /** @return list<ClassSchedule> */
    public function classSchedules(CarbonInterface $date): array
    {
        return $this->academic->classSchedules($date);
    }
}
