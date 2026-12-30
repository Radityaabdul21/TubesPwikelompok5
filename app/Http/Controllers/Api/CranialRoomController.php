<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CranialRoomActionRequest;
use App\Services\CranialRoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CranialRoomController extends Controller
{
    public function __construct(private CranialRoomService $rooms) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:24'], 'total_cards' => ['nullable', 'integer', 'in:6,12']]);

        return $this->rooms->create(trim($data['name']), (int) ($data['total_cards'] ?? 6));
    }

    public function join(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:24'], 'code' => ['required', 'string', 'size:6', 'regex:/^[A-Za-z0-9]+$/'], 'total_cards' => ['nullable', 'integer', 'in:0']]);

        return $this->rooms->join(trim($data['name']), strtoupper($data['code']));
    }

    public function show(Request $request, string $room): JsonResponse
    {
        return $this->rooms->state($room, $request->bearerToken());
    }

    public function action(CranialRoomActionRequest $request, string $room): JsonResponse
    {
        return $this->rooms->action($room, $request->bearerToken(), $request->validated());
    }

    public function review(Request $request, string $room, string $result): JsonResponse
    {
        return $this->rooms->review($room, $result, $request->bearerToken());
    }
}
