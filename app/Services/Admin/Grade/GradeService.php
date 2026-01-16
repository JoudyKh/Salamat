<?php

namespace App\Services\Admin\Grade;

use App\Http\Resources\GradeResource;
use App\Models\Grade;
use Illuminate\Support\Facades\DB;

class GradeService
{
    public function getAll($trashOnly)
    {
        $grades = Grade::
        // where('governorate_id', $governorate->id)->
            withCount('students')
            ->orderByDesc($trashOnly ? 'deleted_at' : 'created_at');

        if ($trashOnly) {
            $grades->onlyTrashed();
        }
        $grades =
            request()->boolean('get') ?
            $grades->get() :
            $grades->paginate(config('app.pagination_limit'));

        return success(GradeResource::collection($grades));
    }
    public function store( array $data): Grade
    {
        // if (request()->hasFile('image')) {
        //     $data['image'] = request()->file('image')->storePublicly('governorates', 'public');
        // }
        return Grade::create($data);
    }
    public function update(Grade &$grade, array $data): bool
    {
        // if (request()->has('image') and $city->image and Storage::disk('public')->exists($city->image)) {
        //     Storage::disk('public')->delete($city->image);
        // }
        // if (request()->hasFile('image')) {
        //     $data['image'] = request()->file('image')->storePublicly('governorates', 'public');
        // }
        return $grade->update($data);
    }
    public function delete(Grade $grade, $force): ?bool
    {
        if ($grade->students()->exists()) {
            return error(__('messages.grade_has_students'));
        }

        DB::transaction(function () use (&$grade, $force) {
            if ($force) {
                return $grade->forceDelete();
            } else {
                return $grade->deleteOrFail();
            }
        });

        return success();
    }
}
